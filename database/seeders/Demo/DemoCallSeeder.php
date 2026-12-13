<?php

namespace Database\Seeders\Demo;

use App\Actions\Leads\RateLead;
use App\Enums\ActivityType;
use App\Enums\CallDirection;
use App\Enums\CallStatus;
use App\Enums\CallStep;
use App\Enums\LeadRating;
use App\Enums\Module;
use App\Enums\VisitInterest;
use App\Jobs\Telephony\StoreCallRecording;
use App\Models\Call;
use App\Models\Campaign;
use App\Models\Company;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;

/**
 * Two weeks of calls for a demo group: outgoing calls with recordings,
 * transcripts and summaries, unanswered and busy calls, and incoming calls
 * on the ad campaigns' own numbers. Every call is marked as demo (provider
 * "demo"); the recordings are sample conversations read by computer voices.
 */
final class DemoCallSeeder
{
    /** The sample conversations: audio file, transcript, summary, key points, interest and next step. */
    private const CONVERSATIONS = [
        'call-hot' => [
            'seconds' => 56,
            'transcript' => "Speaker 1: Hello, good morning. I am calling from the sales office about your enquiry for our 3 BHK homes. Is this a good time to talk?\nSpeaker 2: Yes, please go ahead. I saw your ad on Facebook last night.\nSpeaker 1: Thank you. The 3 BHK is about 1,300 square feet, on the ninth floor, with two parking spaces. The price starts at 92 lakh.\nSpeaker 2: That fits my budget. Do you have a home loan tie-up?\nSpeaker 1: Yes, with three banks, and we help with the papers. Would you like to see the sample flat this Saturday?\nSpeaker 2: Saturday at eleven works. I will come with my husband.\nSpeaker 1: Wonderful. I will send you the location on WhatsApp. See you on Saturday.",
            'summary' => 'Saw the Facebook ad and wants the 3 BHK at about ₹92 lakh, which fits her budget. Asked about home loans. Agreed to see the sample flat on Saturday at 11 am with her husband.',
            'points' => ['Budget fits the ₹92 lakh 3 BHK', 'Asked about bank loan tie-ups', 'Coming with her husband'],
            'interest' => VisitInterest::Hot,
            'next' => 'Send the location on WhatsApp and confirm the Saturday 11 am visit.',
        ],
        'call-warm' => [
            'seconds' => 40,
            'transcript' => "Speaker 1: Hello, this is a follow-up call about the 2 BHK flats you asked about.\nSpeaker 2: Oh yes. I liked the project, but the price is a little high for me.\nSpeaker 1: I understand. We have an offer this month, with no floor rise and a lower booking amount of 2 lakh.\nSpeaker 2: That helps. Can you send me the price list and the payment plan? I will discuss it with my family.\nSpeaker 1: Of course, I am sending it on WhatsApp now. Shall I call you again on Tuesday evening?\nSpeaker 2: Yes, Tuesday after six is fine.",
            'summary' => "Likes the project but finds the 2 BHK a little over budget. Interested in this month's offer: no floor rise and a ₹2 lakh booking amount. Will decide with the family.",
            'points' => ['Price is the main concern', 'Offer: no floor rise, ₹2 lakh to book', 'Decides with the family'],
            'interest' => VisitInterest::Warm,
            'next' => 'Send the price list and payment plan on WhatsApp; call again Tuesday after 6 pm.',
        ],
        'call-cold' => [
            'seconds' => 32,
            'transcript' => "Speaker 1: Hello, I am calling about your enquiry for a plot in our new layout.\nSpeaker 2: Yes, I did enquire, but I am not buying right now. Maybe after six months, once my current flat is sold.\nSpeaker 1: No problem at all. Shall I keep you updated about new launches?\nSpeaker 2: Yes, a message once in a while is fine. Please do not call every week.\nSpeaker 1: Understood. Thank you for your time.",
            'summary' => 'Enquired about a plot but will not buy for about six months, until the current flat is sold. Happy to get an update now and then, not weekly calls.',
            'points' => ['Buying in about six months', 'Must sell the current flat first', 'No weekly calls'],
            'interest' => VisitInterest::Cold,
            'next' => 'Send launch updates now and then; call again in six months.',
        ],
    ];

    /** Tracking numbers given to the demo ad campaigns that have none. */
    private const TRACKING = ['+918047180001', '+918047180002', '+918047180003'];

    public function __construct(private RateLead $rate) {}

    /**
     * @param  list<User>  $team
     */
    public function run(Company $company, User $owner, array $team): int
    {
        if (! $company->hasModule(Module::Telephony) || Call::query()->where('company_id', $company->id)->where('provider', 'demo')->exists()) {
            return 0;
        }

        $tz = $company->timezone ?: 'Asia/Kolkata';
        $now = CarbonImmutable::now($tz);
        $people = $team === [] ? [$owner] : $team;
        $paths = $this->recordings($company);
        $campaigns = $this->trackingNumbers($company);
        $leads = Lead::query()->where('company_id', $company->id)->whereNull('deleted_at')->inRandomOrder()->limit(20)->get()->values();

        if ($leads->isEmpty()) {
            return 0;
        }

        $plan = [
            ...array_fill(0, 2, 'call-hot'), ...array_fill(0, 2, 'call-warm'), ...array_fill(0, 2, 'call-cold'),
            'no_answer', 'no_answer', 'no_answer', 'busy', 'short', 'short', 'short',
            'inbound', 'inbound', 'inbound', 'inbound', 'missed', 'missed', 'short',
        ];
        $added = 0;

        foreach ($plan as $i => $kind) {
            $lead = $leads[$i % $leads->count()];
            $agent = $people[$i % count($people)];
            $at = $now->subDays(random_int(0, 13))->setTime(random_int(10, 19), random_int(0, 59));
            if ($at->isFuture()) {
                $at = $now->subMinutes(random_int(10, 120));
            }
            // Picked in the group's time zone, stored as UTC like every time in the database.
            $at = $at->utc();

            $campaign = $kind === 'inbound' || $kind === 'missed'
                ? ($campaigns === [] ? null : $campaigns[$i % count($campaigns)])
                : null;
            $added += $this->call($company, $lead, $agent, $kind, $at, $campaign, $paths);
        }

        return $added;
    }

    /**
     * @param  array<string, string>  $paths
     */
    private function call(Company $company, Lead $lead, User $agent, string $kind, CarbonImmutable $at, ?Campaign $campaign, array $paths): int
    {
        $conversation = self::CONVERSATIONS[$kind] ?? null;
        $inbound = in_array($kind, ['inbound', 'missed'], true);
        $answered = ! in_array($kind, ['no_answer', 'busy', 'missed'], true);
        $talk = match (true) {
            $conversation !== null => $conversation['seconds'],
            $kind === 'short' => random_int(25, 150),
            $kind === 'inbound' => random_int(60, 240),
            default => null,
        };
        $ring = random_int(6, 22);
        $status = match ($kind) {
            'no_answer' => CallStatus::NoAnswer,
            'busy' => CallStatus::Busy,
            'missed' => CallStatus::Missed,
            default => CallStatus::Completed,
        };

        $call = new Call;
        $call->forceFill([
            'company_id' => $company->id,
            'project_id' => $lead->project_id,
            'lead_id' => $lead->id,
            'campaign_id' => $campaign?->id,
            'user_id' => $kind === 'missed' ? null : $agent->id,
            'direction' => $inbound ? CallDirection::Inbound : CallDirection::Outbound,
            'status' => $status,
            'provider' => 'demo',
            'provider_call_id' => 'demo-'.bin2hex(random_bytes(10)),
            'customer_number' => $lead->mobile,
            'agent_number' => $agent->phone,
            'line_number' => $campaign?->phone_number,
            'started_at' => $at,
            'answered_at' => $answered ? $at->addSeconds($ring) : null,
            'ended_at' => $at->addSeconds($ring + ($talk ?? 0)),
            'duration_seconds' => $ring + ($talk ?? 0),
            'talk_seconds' => $answered ? $talk : null,
            'recording_status' => $conversation !== null ? CallStep::Done : null,
            'recording_path' => $conversation !== null ? $paths[$kind] : null,
            'transcript_status' => $conversation !== null ? CallStep::Done : null,
            'transcript' => $conversation['transcript'] ?? null,
            'transcript_language' => $conversation !== null ? 'en-IN' : null,
            'summary' => $conversation['summary'] ?? null,
            'key_points' => $conversation !== null ? implode("\n", $conversation['points']) : null,
            'interest' => $conversation['interest'] ?? null,
            'next_step' => $conversation['next'] ?? null,
            'logged_at' => $at->addSeconds($ring + ($talk ?? 0) + 5),
            'created_by' => $agent->id,
            'created_at' => $at,
            'updated_at' => $at,
        ])->save();

        $meta = array_filter([
            'call_id' => $call->id,
            'direction' => $call->direction->value,
            'status' => $call->status->value,
            'talk_seconds' => $call->talk_seconds,
            'campaign' => $campaign?->name,
        ], fn ($v): bool => $v !== null);
        $by = $kind === 'missed' ? null : $agent;
        $this->backdate($lead->log(ActivityType::Call, $by, null, $meta), $at->addSeconds($ring + ($talk ?? 0)));

        if ($conversation !== null) {
            $body = implode("\n", [
                $conversation['summary'],
                ...array_map(fn (string $p): string => "• {$p}", $conversation['points']),
                "Next: {$conversation['next']}",
            ]);
            $this->backdate(
                $lead->log(ActivityType::CallSummary, $agent, $body, ['call_id' => $call->id, 'interest' => $conversation['interest']->label()]),
                $at->addSeconds($ring + $talk + 90),
            );
            $this->rate->handle($lead, LeadRating::fromInterest($conversation['interest']), $agent, 'call');
        }

        if ($answered && ($lead->last_contacted_at === null || $lead->last_contacted_at->lt($at))) {
            Lead::query()->withoutGlobalScopes()->whereKey($lead->id)->update(['last_contacted_at' => $at]);
        }

        return 1;
    }

    private function backdate(LeadActivity $activity, CarbonImmutable $at): void
    {
        LeadActivity::query()->withoutGlobalScopes()->whereKey($activity->id)->update(['created_at' => $at]);
    }

    /**
     * The sample recordings copied to the group's private call folder, shared by the calls that use them.
     *
     * @return array<string, string>
     */
    private function recordings(Company $company): array
    {
        $disk = Storage::disk(StoreCallRecording::DISK);
        $paths = [];

        foreach (array_keys(self::CONVERSATIONS) as $name) {
            $path = "calls/{$company->id}/demo-{$name}.wav";
            if (! $disk->exists($path)) {
                $disk->put($path, (string) file_get_contents(__DIR__."/audio/{$name}.wav"));
            }
            $paths[$name] = $path;
        }

        return $paths;
    }

    /**
     * The demo ad campaigns, each given a sample tracking number if it has none.
     *
     * @return list<Campaign>
     */
    private function trackingNumbers(Company $company): array
    {
        $campaigns = Campaign::query()->where('company_id', $company->id)->whereNotNull('ad_platform')->orderBy('id')->limit(3)->get()->values();

        foreach ($campaigns as $i => $campaign) {
            $number = self::TRACKING[$i];
            $taken = Campaign::query()->where('company_id', $company->id)->where('phone_number', $number)->exists();

            if ($campaign->phone_number === null && ! $taken) {
                $campaign->forceFill(['phone_number' => $number])->save();
            }
        }

        return array_values($campaigns->all());
    }
}
