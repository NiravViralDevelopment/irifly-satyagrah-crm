<?php

namespace Tests\Feature\Telephony;

use App\Enums\ActivityType;
use App\Enums\CallStatus;
use App\Enums\CallStep;
use App\Enums\LeadRating;
use App\Enums\LeadSource;
use App\Enums\UserRole;
use App\Enums\VisitInterest;
use App\Models\Call;
use App\Models\Company;
use App\Models\Customer;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\TelephonySetting;
use App\Models\User;
use App\Telephony\Ai\CallSummarizer;
use App\Telephony\Ai\CallSummary;
use App\Telephony\Ai\ClaudeCallSummarizer;
use App\Telephony\Ai\SarvamTranscriber;
use App\Telephony\Ai\Transcriber;
use App\Telephony\Ai\Transcript;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
use Tests\TestCase;

class TelephonyTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $owner;

    private User $agent;

    private TelephonySetting $settings;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->company = Company::factory()->onPlan('business')->create(['timezone' => 'Asia/Kolkata']);
        $this->owner = User::factory()->inCompany($this->company, UserRole::Owner)->create(['phone' => '+919800000001']);
        $this->agent = User::factory()->inCompany($this->company, UserRole::Agent)->create(['phone' => '+919800000002']);

        $this->settings = new TelephonySetting([
            'provider' => 'exotel',
            'enabled' => true,
            'account_sid' => 'irifly1',
            'api_key' => 'key-123',
            'api_token' => 'token-456',
            'subdomain' => 'api.exotel.com',
            'caller_id' => '+918047182345',
            'record_calls' => true,
            'transcribe_calls' => true,
            'missed_call_follow_ups' => true,
            'leads_from_unknown_callers' => true,
        ]);
        $this->settings->forceFill(['company_id' => $this->company->id])->save();

        $this->fakeAi();
    }

    private function fakeAi(bool $configured = true): void
    {
        $this->app->instance(Transcriber::class, new class($configured) implements Transcriber
        {
            public function __construct(private bool $configured) {}

            public function isConfigured(): bool
            {
                return $this->configured;
            }

            public function start(string $audio, string $fileName): string
            {
                return 'job-1';
            }

            public function check(string $jobId): ?Transcript
            {
                return new Transcript("Speaker 1: Namaste, 2BHK ka rate kya hai?\nSpeaker 2: 85 lakh, Sunday ko site visit karte hain.", 'hi-IN');
            }
        });

        $this->app->instance(CallSummarizer::class, new class($configured) implements CallSummarizer
        {
            public function __construct(private bool $configured) {}

            public function isConfigured(): bool
            {
                return $this->configured;
            }

            public function summarize(Call $call): CallSummary
            {
                return new CallSummary('Asked the price of a 2BHK; told ₹85 lakh.', ['Wants a 2BHK', 'Free on Sunday'], VisitInterest::Warm, 'Site visit on Sunday');
            }
        });
    }

    private function statusUrl(): string
    {
        return route('telephony.webhooks.status', ['token' => $this->settings->webhook_token]);
    }

    private function incomingUrl(array $query = []): string
    {
        return route('telephony.webhooks.incoming', ['token' => $this->settings->webhook_token, ...$query]);
    }

    private function fakeExotel(): void
    {
        Http::fake([
            'api.exotel.com/v1/Accounts/irifly1/Calls/connect.json' => Http::response(['Call' => ['Sid' => 'sid-out-1', 'Status' => 'in-progress']]),
            'recordings.exotel.com/*' => Http::response('ID3-audio-bytes'),
        ]);
    }

    private function placeCall(Lead $lead, User $as): Call
    {
        $this->actingAs($as)->post(route('calls.store'), [
            'subject_type' => 'lead',
            'subject_id' => $lead->id,
            'number' => 'mobile',
        ])->assertRedirect()->assertSessionHasNoErrors();

        return Call::query()->withoutGlobalScopes()->latest('id')->firstOrFail();
    }

    private function finish(Call $call, array $over = []): void
    {
        $this->postJson($this->statusUrl(), [
            'CallSid' => $call->provider_call_id,
            'Status' => 'completed',
            'From' => $call->agent_number,
            'To' => $call->customer_number,
            'StartTime' => '2026-12-13 11:00:00',
            'EndTime' => '2026-12-13 11:04:12',
            'Duration' => 262,
            'ConversationDuration' => 252,
            'RecordingUrl' => 'https://recordings.exotel.com/irifly1/sid-out-1.mp3',
            'CustomField' => (string) $call->id,
            ...$over,
        ])->assertOk();
    }

    public function test_click_to_call_rings_the_salesperson_then_the_lead(): void
    {
        $this->fakeExotel();
        $lead = Lead::factory()->forCompany($this->company)->create(['assigned_to' => $this->agent->id]);

        $call = $this->placeCall($lead, $this->agent);

        $this->assertSame('sid-out-1', $call->provider_call_id);
        $this->assertSame($lead->id, $call->lead_id);
        $this->assertSame($this->agent->id, $call->user_id);
        $this->assertSame(CallStatus::Queued, $call->status);

        Http::assertSent(function (HttpRequest $request) use ($lead, $call): bool {
            return str_contains($request->url(), '/Calls/connect.json')
                && $request['From'] === '+919800000002'
                && $request['To'] === $lead->mobile
                && $request['CallerId'] === '+918047182345'
                && $request['Record'] === 'true'
                && $request['CustomField'] === (string) $call->id
                && str_contains((string) $request['StatusCallback'], $this->settings->webhook_token)
                && $request->hasHeader('Authorization', 'Basic '.base64_encode('key-123:token-456'));
        });
    }

    public function test_an_agent_cannot_call_a_lead_they_do_not_handle(): void
    {
        $this->fakeExotel();
        $other = User::factory()->inCompany($this->company, UserRole::Agent)->create();
        $lead = Lead::factory()->forCompany($this->company)->create(['assigned_to' => $other->id]);

        $this->actingAs($this->agent)->post(route('calls.store'), [
            'subject_type' => 'lead',
            'subject_id' => $lead->id,
            'number' => 'mobile',
        ])->assertSessionHasErrors('subject_id');

        Http::assertNothingSent();
        $this->assertSame(0, Call::query()->withoutGlobalScopes()->count());
    }

    public function test_a_failed_call_is_kept_and_the_reason_shown(): void
    {
        Http::fake(['api.exotel.com/*' => Http::response(['RestException' => ['Message' => 'Insufficient balance']], 402)]);
        $lead = Lead::factory()->forCompany($this->company)->create(['assigned_to' => $this->agent->id]);

        $this->actingAs($this->agent)->post(route('calls.store'), [
            'subject_type' => 'lead',
            'subject_id' => $lead->id,
            'number' => 'mobile',
        ])->assertRedirect();

        $call = Call::query()->withoutGlobalScopes()->firstOrFail();
        $this->assertSame(CallStatus::Failed, $call->status);
        $this->assertStringContainsString('Insufficient balance', (string) $call->processing_error);
    }

    public function test_a_call_refused_by_an_account_rule_shows_exotels_reason(): void
    {
        Http::fake(['api.exotel.com/*' => Http::response(['RestException' => ['Status' => 403, 'Message' => 'Your account is not KYC compliant']], 403)]);
        $lead = Lead::factory()->forCompany($this->company)->create(['assigned_to' => $this->agent->id]);

        $this->actingAs($this->agent)->post(route('calls.store'), [
            'subject_type' => 'lead',
            'subject_id' => $lead->id,
            'number' => 'mobile',
        ])->assertRedirect();

        $call = Call::query()->withoutGlobalScopes()->firstOrFail();
        $this->assertSame(CallStatus::Failed, $call->status);
        $this->assertStringContainsString('not KYC compliant', (string) $call->processing_error);
        $this->assertStringNotContainsString('account details', (string) $call->processing_error);
    }

    public function test_a_finished_call_is_logged_recorded_transcribed_and_summarised(): void
    {
        $this->fakeExotel();
        $lead = Lead::factory()->forCompany($this->company)->create(['assigned_to' => $this->agent->id]);
        $call = $this->placeCall($lead, $this->agent);

        $this->finish($call);

        $call->refresh();
        $this->assertSame(CallStatus::Completed, $call->status);
        $this->assertSame(252, $call->talk_seconds);
        $this->assertSame('2026-12-13 05:30:00', $call->started_at->utc()->format('Y-m-d H:i:s'), 'Exotel times are India time.');
        $this->assertSame(CallStep::Done, $call->recording_status);
        Storage::disk('local')->assertExists((string) $call->recording_path);
        $this->assertSame(CallStep::Done, $call->transcript_status);
        $this->assertStringContainsString('2BHK', (string) $call->transcript);
        $this->assertSame('Asked the price of a 2BHK; told ₹85 lakh.', $call->summary);
        $this->assertSame(VisitInterest::Warm, $call->interest);
        $this->assertSame('Site visit on Sunday', $call->next_step);

        $this->assertTrue($lead->activities()->where('type', ActivityType::Call)->where('meta->call_id', $call->id)->exists());
        $summary = $lead->activities()->where('type', ActivityType::CallSummary)->firstOrFail();
        $this->assertStringContainsString('Next: Site visit on Sunday', (string) $summary->body);
        $this->assertSame(LeadRating::Warm, $lead->refresh()->rating, 'The summary rates the lead.');
        $this->assertSame('call', $lead->rating_source);

        Http::assertSent(fn (HttpRequest $r): bool => str_starts_with($r->url(), 'https://recordings.exotel.com/')
            && $r->hasHeader('Authorization'));

        $this->actingAs($this->agent)->get(route('leads.show', $lead))
            ->assertInertia(fn (Assert $page) => $page
                ->where('calls.enabled', true)
                ->has('calls.items', 1)
                ->where('calls.items.0.summary', 'Asked the price of a 2BHK; told ₹85 lakh.')
                ->where('calls.items.0.recording.url', route('calls.recording', $call->id)));

        $this->actingAs($this->agent)->get(route('calls.recording', $call))->assertOk();
    }

    public function test_a_repeated_webhook_logs_the_call_once(): void
    {
        $this->fakeExotel();
        $lead = Lead::factory()->forCompany($this->company)->create(['assigned_to' => $this->agent->id]);
        $call = $this->placeCall($lead, $this->agent);

        $this->finish($call);
        $this->finish($call);
        $this->finish($call, ['Status' => 'in-progress']);

        $this->assertSame(1, $lead->activities()->where('type', ActivityType::Call)->count());
        $this->assertSame(1, $lead->activities()->where('type', ActivityType::CallSummary)->count());
        $this->assertSame(CallStatus::Completed, $call->refresh()->status, 'A late "in progress" never reopens a finished call.');
    }

    public function test_an_unanswered_call_is_not_recorded(): void
    {
        $this->fakeExotel();
        $lead = Lead::factory()->forCompany($this->company)->create(['assigned_to' => $this->agent->id]);
        $call = $this->placeCall($lead, $this->agent);

        $this->finish($call, ['ConversationDuration' => 0, 'RecordingUrl' => null]);

        $call->refresh();
        $this->assertSame(CallStatus::NoAnswer, $call->status);
        $this->assertNull($call->recording_status);
        $this->assertTrue($lead->activities()->where('type', ActivityType::Call)->exists());
    }

    public function test_without_the_ai_services_the_transcript_is_skipped(): void
    {
        $this->fakeExotel();
        $this->fakeAi(configured: false);
        $lead = Lead::factory()->forCompany($this->company)->create(['assigned_to' => $this->agent->id]);
        $call = $this->placeCall($lead, $this->agent);

        $this->finish($call);

        $call->refresh();
        $this->assertSame(CallStep::Done, $call->recording_status);
        $this->assertSame(CallStep::Skipped, $call->transcript_status);
        $this->assertNull($call->summary);
    }

    public function test_recordings_are_only_fetched_from_exotel(): void
    {
        $this->fakeExotel();
        Http::fake(['*' => Http::response('nope')]);
        $lead = Lead::factory()->forCompany($this->company)->create(['assigned_to' => $this->agent->id]);
        $call = $this->placeCall($lead, $this->agent);

        // The recording job fails on the bad link; with the sync queue that surfaces in the webhook.
        $this->postJson($this->statusUrl(), [
            'CallSid' => $call->provider_call_id,
            'Status' => 'completed',
            'ConversationDuration' => 30,
            'RecordingUrl' => 'https://evil.example.com/x.mp3',
        ]);

        $this->assertSame(CallStep::Failed, $call->refresh()->recording_status);
        Http::assertNotSent(fn (HttpRequest $r): bool => str_contains($r->url(), 'evil.example.com'));
    }

    public function test_an_unknown_caller_becomes_a_lead(): void
    {
        $this->get($this->incomingUrl([
            'CallSid' => 'sid-in-1',
            'CallFrom' => '09876543210',
            'CallTo' => '08047182345',
            'DialCallStatus' => 'completed',
            'DialCallDuration' => '40',
            'DialWhomNumber' => '09800000002',
            'StartTime' => '2026-12-13 10:00:00',
            'EndTime' => '2026-12-13 10:01:00',
        ]))->assertOk()->assertSeeText('OK');

        $lead = Lead::query()->withoutGlobalScopes()->where('mobile', '+919876543210')->firstOrFail();
        $this->assertSame(LeadSource::PhoneCall, $lead->source);
        $this->assertSame($this->company->id, $lead->company_id);

        $call = Call::query()->withoutGlobalScopes()->firstOrFail();
        $this->assertSame($lead->id, $call->lead_id);
        $this->assertSame($this->agent->id, $call->user_id, 'Matched to the salesperson whose phone took the call.');
        $this->assertSame(CallStatus::Completed, $call->status);
    }

    public function test_a_known_caller_is_matched_to_their_customer_profile(): void
    {
        $customer = Customer::factory()->forCompany($this->company)->create(['mobile' => '+919876500000']);

        $this->get($this->incomingUrl(['CallSid' => 'sid-in-2', 'CallFrom' => '09876500000']))->assertOk();

        $call = Call::query()->withoutGlobalScopes()->firstOrFail();
        $this->assertSame($customer->id, $call->customer_id);
        $this->assertSame(CallStatus::InProgress, $call->status);
        $this->assertSame(0, Lead::query()->withoutGlobalScopes()->count());
    }

    public function test_a_missed_call_plans_a_call_back_and_waits_until_returned(): void
    {
        $lead = Lead::factory()->forCompany($this->company)->create(['mobile' => '+919876511111', 'assigned_to' => $this->agent->id]);

        $missed = ['CallSid' => 'sid-in-3', 'CallFrom' => '09876511111', 'StartTime' => '2026-12-13 09:00:00'];
        $this->get($this->incomingUrl($missed))->assertOk();
        $this->get($this->incomingUrl([...$missed, 'DialCallStatus' => 'no-answer']))->assertOk();

        $call = Call::query()->withoutGlobalScopes()->firstOrFail();
        $this->assertSame(CallStatus::Missed, $call->status);
        $followUp = FollowUp::query()->withoutGlobalScopes()->findOrFail($call->follow_up_id);
        $this->assertSame($lead->id, $followUp->lead_id);
        $this->assertSame($this->agent->id, $followUp->assigned_to);
        $this->assertStringStartsWith('Missed call at', (string) $followUp->notes);

        $this->actingAs($this->agent)->get(route('calls.index', ['tab' => 'missed']))
            ->assertInertia(fn (Assert $page) => $page->where('counts.missed', 1)->where('stats.missedWaiting', 1));

        // Calling them back clears it from the missed list.
        $this->fakeExotel();
        $back = $this->placeCall($lead, $this->agent);
        $this->finish($back, ['RecordingUrl' => null]);

        $this->actingAs($this->agent)->get(route('calls.index', ['tab' => 'missed']))
            ->assertInertia(fn (Assert $page) => $page->where('counts.missed', 0));
    }

    public function test_a_wrong_token_or_a_switched_off_account_is_not_found(): void
    {
        $this->postJson(route('telephony.webhooks.status', ['token' => str_repeat('a', 48)]), ['CallSid' => 'x'])->assertNotFound();

        $this->settings->forceFill(['enabled' => false])->save();
        $this->get($this->incomingUrl(['CallSid' => 'sid-in-4', 'CallFrom' => '09876522222']))->assertNotFound();
        $this->assertSame(0, Call::query()->withoutGlobalScopes()->count());
    }

    public function test_agents_cannot_hear_or_see_other_peoples_calls(): void
    {
        $this->fakeExotel();
        $other = User::factory()->inCompany($this->company, UserRole::Agent)->create(['phone' => '+919800000003']);
        $lead = Lead::factory()->forCompany($this->company)->create(['assigned_to' => $other->id]);
        $call = $this->placeCall($lead, $other);
        $this->finish($call);

        $this->actingAs($this->agent)->get(route('calls.recording', $call))->assertForbidden();
        $this->actingAs($this->agent)->patch(route('calls.update', $call), ['notes' => 'x'])->assertForbidden();
        $this->actingAs($this->agent)->get(route('calls.index'))
            ->assertInertia(fn (Assert $page) => $page->has('calls.data', 0));

        $this->actingAs($this->owner)->get(route('calls.recording', $call))->assertOk();
        $this->actingAs($this->owner)->get(route('calls.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('calls.data', 1)
                ->has('team', 1)
                ->where('team.0.talkSeconds', 252));
    }

    public function test_calls_from_another_group_are_never_shown(): void
    {
        $this->fakeExotel();
        $lead = Lead::factory()->forCompany($this->company)->create(['assigned_to' => $this->agent->id]);
        $call = $this->placeCall($lead, $this->agent);

        $outsider = User::factory()->inCompany(Company::factory()->onPlan('business')->create(), UserRole::Owner)->create();

        $this->actingAs($outsider)->get(route('calls.recording', $call))->assertNotFound();
        $this->actingAs($outsider)->get(route('calls.index'))
            ->assertInertia(fn (Assert $page) => $page->has('calls.data', 0));
    }

    public function test_notes_on_a_call_are_saved(): void
    {
        $this->fakeExotel();
        $lead = Lead::factory()->forCompany($this->company)->create(['assigned_to' => $this->agent->id]);
        $call = $this->placeCall($lead, $this->agent);

        $this->actingAs($this->agent)->patch(route('calls.update', $call), ['notes' => 'Wants east facing.'])->assertRedirect();

        $this->assertSame('Wants east facing.', $call->refresh()->notes);
    }

    public function test_only_owners_and_admins_change_telephony_settings_and_secrets_are_kept(): void
    {
        $this->actingAs($this->agent)->get(route('telephony.edit'))->assertForbidden();

        $this->actingAs($this->owner)->get(route('telephony.edit'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/telephony')
                ->where('settings.hasCredentials', true)
                ->missing('settings.apiKey')
                ->where('webhooks.status', $this->statusUrl()));

        $this->actingAs($this->owner)->put(route('telephony.update'), [
            'enabled' => '1',
            'account_sid' => 'irifly1',
            'api_key' => '',
            'api_token' => '',
            'subdomain' => 'api.in.exotel.com',
            'caller_id' => '080 4718 2346',
            'record_calls' => '0',
            'transcribe_calls' => '0',
            'missed_call_follow_ups' => '1',
            'leads_from_unknown_callers' => '0',
        ])->assertSessionHasNoErrors();

        $settings = $this->settings->refresh();
        $this->assertSame('key-123', $settings->api_key, 'A blank key keeps the saved one.');
        $this->assertSame('+918047182346', $settings->caller_id);
        $this->assertSame('api.in.exotel.com', $settings->subdomain);
        $this->assertFalse($settings->record_calls);
        $this->assertNotSame('key-123', $settings->getRawOriginal('api_key'), 'Stored encrypted.');
    }

    public function test_calls_cannot_be_turned_on_without_account_details(): void
    {
        $company = Company::factory()->onPlan('business')->create();
        $owner = User::factory()->inCompany($company, UserRole::Owner)->create();

        $this->actingAs($owner)->put(route('telephony.update'), [
            'enabled' => '1',
            'subdomain' => 'api.exotel.com',
        ])->assertSessionHasErrors('enabled');
    }

    public function test_telephony_is_locked_on_smaller_plans(): void
    {
        $company = Company::factory()->onPlan('starter')->create();
        $owner = User::factory()->inCompany($company, UserRole::Owner)->create();

        $this->actingAs($owner)->get(route('calls.index'))
            ->assertInertia(fn (Assert $page) => $page->component('module-locked')->where('module.value', 'telephony'));
        $this->actingAs($owner)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('telephony', null));
    }

    public function test_sarvam_output_becomes_speaker_turns(): void
    {
        $lines = SarvamTranscriber::lines(['diarized_transcript' => ['entries' => [
            ['transcript' => 'Hello, ', 'speaker_id' => '0'],
            ['transcript' => 'rate kya hai?', 'speaker_id' => '0'],
            ['transcript' => '85 lakh.', 'speaker_id' => '1'],
            ['transcript' => ' ', 'speaker_id' => '1'],
        ]]]);

        $this->assertSame(['Speaker 1: Hello, rate kya hai?', 'Speaker 2: 85 lakh.'], $lines);
        $this->assertSame(['Plain text'], SarvamTranscriber::lines(['transcript' => ' Plain text ']));
        $this->assertSame([], SarvamTranscriber::lines([]));
    }

    public function test_claudes_answer_is_read_and_checked(): void
    {
        $summary = ClaudeCallSummarizer::parse(json_encode([
            'summary' => ' Wants a 3BHK. ',
            'key_points' => ['- Budget ₹1.2 crore', '', '• Needs a loan'],
            'interest' => 'hot',
            'next_step' => '',
        ], JSON_THROW_ON_ERROR));

        $this->assertSame('Wants a 3BHK.', $summary->summary);
        $this->assertSame(['Budget ₹1.2 crore', 'Needs a loan'], $summary->keyPoints);
        $this->assertSame(VisitInterest::Hot, $summary->interest);
        $this->assertNull($summary->nextStep);

        $this->assertNull(ClaudeCallSummarizer::parse('{"summary":"x","key_points":[],"interest":"unclear","next_step":null}')->interest);

        $this->expectException(RuntimeException::class);
        ClaudeCallSummarizer::parse('{"summary":""}');
    }
}
