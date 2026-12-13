<?php

namespace App\Actions\Telephony;

use App\Actions\FollowUps\FollowUpService;
use App\Actions\Leads\AutoAssignLead;
use App\Actions\Leads\SaveLead;
use App\Enums\ActivityType;
use App\Enums\CallDirection;
use App\Enums\CallStatus;
use App\Enums\CallStep;
use App\Enums\CustomerActivityType;
use App\Enums\FollowUpType;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Jobs\Telephony\StoreCallRecording;
use App\Models\Call;
use App\Models\Campaign;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\LeadAssignmentSetting;
use App\Models\TelephonySetting;
use App\Models\User;
use App\Telephony\CallEvent;
use App\Telephony\TelephonyException;
use App\Telephony\TelephonyManager;
use Illuminate\Support\Facades\DB;

/**
 * Everything that happens to a call: placing it from the CRM, applying what the
 * provider reports about it, and, once it is over, writing it to the lead's or
 * customer's timeline, planning a call-back for a missed call and fetching the
 * recording for transcription.
 *
 * Webhooks arrive without a signed-in user, so the company scope is off there:
 * every lookup in this class filters by company itself.
 */
final class CallService
{
    public function __construct(
        private TelephonyManager $telephony,
        private FollowUpService $followUps,
        private SaveLead $saveLead,
    ) {}

    /**
     * Click-to-call: ring the salesperson's own phone, then the customer.
     *
     * @throws TelephonyException
     */
    public function place(TelephonySetting $settings, User $by, Lead|Customer $subject, string $customerNumber): Call
    {
        if (! $settings->isReady()) {
            throw new TelephonyException('Calling from Irifly is not set up for your group yet.');
        }

        if ($by->phone === null) {
            throw new TelephonyException('Add your mobile number to your profile first, so the call can ring you.');
        }

        $call = new Call([
            'direction' => CallDirection::Outbound,
            'status' => CallStatus::Queued,
            'provider' => $settings->provider,
            'customer_number' => $customerNumber,
            'agent_number' => $by->phone,
            'started_at' => now(),
        ]);
        $call->forceFill([
            'company_id' => $subject->company_id,
            'project_id' => $subject->project_id,
            'lead_id' => $subject instanceof Lead ? $subject->id : $this->leadFor($subject->company_id, $customerNumber)?->id,
            'customer_id' => $subject instanceof Customer ? $subject->id : $subject->customer_id,
            'user_id' => $by->id,
            'created_by' => $by->id,
        ])->save();

        $callback = route('telephony.webhooks.status', ['token' => $settings->webhook_token]);

        try {
            $sid = $this->telephony->provider($settings->provider)->connect($settings, $call, $callback);
        } catch (TelephonyException $e) {
            $call->forceFill(['status' => CallStatus::Failed, 'ended_at' => now(), 'processing_error' => mb_substr($e->getMessage(), 0, 500)])->save();

            throw $e;
        }

        $call->forceFill(['provider_call_id' => $sid])->save();

        return $call;
    }

    /** A status update for a call we placed. Returns the call it was about, or null. */
    public function applyStatus(TelephonySetting $settings, CallEvent $event): ?Call
    {
        $call = $this->find($settings->company_id, $event);

        if ($call === null) {
            return null;
        }

        $this->update($call, $event);
        $this->finishIfOver($settings, $call);

        return $call;
    }

    /**
     * An update about an incoming call: the call starting, then ending. The first
     * one creates the call, matched to the lead or customer with that number;
     * an unknown caller becomes a new lead when the group wants that.
     */
    public function applyIncoming(TelephonySetting $settings, CallEvent $event): ?Call
    {
        if ($event->customerNumber === null) {
            return null;
        }

        $call = DB::transaction(function () use ($settings, $event): Call {
            $call = $this->find($settings->company_id, $event);

            if ($call === null) {
                $call = new Call([
                    'direction' => CallDirection::Inbound,
                    'status' => CallStatus::InProgress,
                    'provider' => $settings->provider,
                    'provider_call_id' => $event->providerCallId,
                    'customer_number' => $event->customerNumber,
                    'line_number' => $event->lineNumber,
                    'started_at' => $event->startedAt ?? now(),
                ]);
                $campaign = Campaign::forLine($settings->company_id, $event->lineNumber);
                $call->forceFill(['company_id' => $settings->company_id, 'campaign_id' => $campaign?->id]);
                $this->attachSubject($settings, $call, $campaign);
                $call->save();
            }

            $this->update($call, $event);

            return $call;
        });

        $this->finishIfOver($settings, $call);

        return $call;
    }

    /**
     * Who an incoming call should ring, in order: the caller's own salesperson,
     * then people from the lead rotation, then managers. At most three numbers,
     * each in +91 form. Empty when nobody has a phone number on their profile.
     *
     * Exotel asks this from the Connect applet, after the incoming webhook has
     * already matched the caller (or made them a lead and handed it out).
     *
     * @return array{numbers: list<string>, campaign: Campaign|null, subject: Lead|Customer|null}
     */
    public function routeIncoming(TelephonySetting $settings, ?string $providerCallId, ?string $caller, ?string $line): array
    {
        $companyId = $settings->company_id;
        $call = $providerCallId !== null
            ? Call::query()->withoutGlobalScopes()->where('company_id', $companyId)->where('provider_call_id', $providerCallId)->first()
            : null;

        $subject = null;

        if ($call !== null) {
            $subject = ($call->customer_id !== null ? Customer::query()->withoutGlobalScopes()->whereNull('deleted_at')->find($call->customer_id) : null)
                ?? ($call->lead_id !== null ? Lead::query()->withoutGlobalScopes()->whereNull('deleted_at')->find($call->lead_id) : null);
        } elseif ($caller !== null) {
            $subject = $this->customerFor($companyId, $caller) ?? $this->leadFor($companyId, $caller);
        }

        $campaign = $call?->campaign_id !== null
            ? Campaign::query()->withoutGlobalScopes()->find($call->campaign_id)
            : Campaign::forLine($companyId, $line);

        $people = [];

        if ($subject?->assigned_to !== null) {
            $people[] = User::query()->where('company_id', $companyId)->where('is_active', true)->find($subject->assigned_to);
        }

        $rotation = LeadAssignmentSetting::query()->withoutGlobalScopes()->where('company_id', $companyId)->first();

        if ($rotation !== null && $rotation->enabled) {
            $lead = $subject instanceof Lead ? $subject : null;
            array_push($people, ...AutoAssignLead::eligible($rotation, $lead));
        }

        array_push($people, ...User::query()->where('company_id', $companyId)->where('is_active', true)
            ->whereIn('role', [UserRole::Owner, UserRole::Admin, UserRole::Manager])
            ->orderByRaw('case role when ? then 0 when ? then 1 else 2 end', [UserRole::Manager->value, UserRole::Admin->value])
            ->orderBy('id')->get()->all());

        $numbers = [];

        foreach ($people as $person) {
            if ($person === null || $person->phone === null || in_array($person->phone, $numbers, true)) {
                continue;
            }

            // Someone limited to some projects only takes callers from those projects.
            if ($subject !== null && $subject->project_id !== null && ! $subject->isInProjectsOf($person)) {
                continue;
            }

            $numbers[] = $person->phone;

            if (count($numbers) === 3) {
                break;
            }
        }

        return ['numbers' => $numbers, 'campaign' => $campaign, 'subject' => $subject];
    }

    /** Write a finished call to the timeline, once, and start the work that follows. */
    public function finishIfOver(TelephonySetting $settings, Call $call): void
    {
        if (! $call->status->isFinal()) {
            return;
        }

        // Providers can repeat a webhook: only the first update that finds the call unlogged goes on.
        $claimed = Call::query()->withoutGlobalScopes()->whereKey($call->id)->whereNull('logged_at')->update(['logged_at' => now()]);

        if ($claimed !== 1) {
            return;
        }

        $call->refresh();
        $this->logOnTimeline($call);
        $this->markContacted($call);

        if ($call->direction === CallDirection::Inbound && $call->status === CallStatus::Missed && $settings->missed_call_follow_ups) {
            $this->planCallBack($call);
        }

        if ($call->recording_url !== null && $settings->record_calls && $call->status === CallStatus::Completed) {
            $call->forceFill(['recording_status' => CallStep::Pending])->save();
            StoreCallRecording::dispatch($call->id);
        }
    }

    /** The salesperson's own remarks on a call, typed or dictated. */
    public function saveNotes(Call $call, ?string $notes): void
    {
        $call->forceFill(['notes' => $notes])->save();
    }

    private function update(Call $call, CallEvent $event): void
    {
        // Never move a finished call back to "live" when webhooks arrive out of order.
        if (! ($call->status->isFinal() && ! $event->status->isFinal())) {
            $call->status = $event->status;
        }

        if ($event->agentNumber !== null && $call->user_id === null) {
            $agent = $this->agentFor($call->company_id, $event->agentNumber);
            $call->forceFill(['agent_number' => $event->agentNumber, 'user_id' => $agent?->id]);
        }

        $call->started_at = $event->startedAt ?? $call->started_at;
        $call->ended_at = $event->endedAt ?? ($event->status->isFinal() ? ($call->ended_at ?? now()) : $call->ended_at);
        $call->duration_seconds = $event->durationSeconds ?? $call->duration_seconds;
        $call->talk_seconds = $event->talkSeconds ?? $call->talk_seconds;
        $call->recording_url = $event->recordingUrl ?? $call->recording_url;
        $call->line_number ??= $event->lineNumber;

        if ($call->status === CallStatus::Completed && $call->answered_at === null && $call->ended_at !== null) {
            $call->answered_at = $call->ended_at->subSeconds((int) $call->talk_seconds);
        }

        if ($call->duration_seconds === null && $call->ended_at !== null && $call->status->isFinal()) {
            $call->duration_seconds = (int) max(0, $call->started_at->diffInSeconds($call->ended_at));
        }

        $call->save();
    }

    private function find(int $companyId, CallEvent $event): ?Call
    {
        $query = Call::query()->withoutGlobalScopes()->where('company_id', $companyId);

        if ($event->callId !== null) {
            $byId = (clone $query)->whereKey($event->callId)->first();

            if ($byId !== null) {
                return $byId;
            }
        }

        return $query->where('provider_call_id', $event->providerCallId)->first();
    }

    /**
     * Link an incoming call to the caller's customer profile and lead, or make
     * them a lead. A call to a campaign's own number tags a new lead with that
     * campaign and its source, and an existing lead that has no campaign yet.
     */
    private function attachSubject(TelephonySetting $settings, Call $call, ?Campaign $campaign = null): void
    {
        $customer = $this->customerFor($call->company_id, $call->customer_number);
        $lead = $this->leadFor($call->company_id, $call->customer_number);

        if ($customer === null && $lead === null && $settings->leads_from_unknown_callers) {
            $lead = $this->leadFromCaller($call, $campaign);
        } elseif ($lead !== null && $campaign !== null && $lead->campaign_id === null) {
            $lead->forceFill(['campaign_id' => $campaign->id])->save();
        }

        $call->forceFill([
            'customer_id' => $customer?->id,
            'lead_id' => $lead?->id,
            'project_id' => $customer->project_id ?? $lead->project_id ?? $campaign?->project_id,
        ]);
    }

    private function customerFor(int $companyId, string $number): ?Customer
    {
        return Customer::query()->withoutGlobalScopes()->whereNull('deleted_at')
            ->where('company_id', $companyId)
            ->where(fn ($q) => $q->where('mobile', $number)->orWhere('alternate_mobile', $number))
            ->latest('id')->first();
    }

    private function leadFor(int $companyId, string $number): ?Lead
    {
        return Lead::query()->withoutGlobalScopes()->whereNull('deleted_at')
            ->where('company_id', $companyId)->where('mobile', $number)->latest('id')->first();
    }

    private function agentFor(int $companyId, string $number): ?User
    {
        return User::query()->where('company_id', $companyId)->where('is_active', true)->where('phone', $number)->first();
    }

    /** A new caller is a new lead, so nobody who rings the office is forgotten. */
    private function leadFromCaller(Call $call, ?Campaign $campaign = null): ?Lead
    {
        $owner = User::query()->where('company_id', $call->company_id)->where('is_active', true)
            ->where('role', UserRole::Owner)->orderBy('id')->first();

        // Only Indian mobiles can be leads; landlines and foreign numbers stay on the call log.
        if ($owner === null || ! preg_match('/^\+91[6-9]\d{9}$/', $call->customer_number)) {
            return null;
        }

        return $this->saveLead->create([
            'name' => 'Caller '.substr($call->customer_number, 3),
            'mobile' => $call->customer_number,
            'source' => ($campaign->source ?? LeadSource::PhoneCall)->value,
            'campaign_id' => $campaign?->id,
            'project_id' => $campaign?->project_id,
            'status' => LeadStatus::New->value,
            'notes' => $campaign !== null
                ? "Added automatically from a call to the {$campaign->name} number."
                : 'Added automatically from an incoming call.',
        ], $owner);
    }

    private function logOnTimeline(Call $call): void
    {
        $meta = array_filter([
            'call_id' => $call->id,
            'direction' => $call->direction->value,
            'status' => $call->status->value,
            'talk_seconds' => $call->talk_seconds,
            'campaign' => $call->campaign_id !== null ? Campaign::query()->withoutGlobalScopes()->whereKey($call->campaign_id)->value('name') : null,
        ], fn ($v): bool => $v !== null);
        $agent = $call->user_id !== null ? User::query()->find($call->user_id) : null;

        $call->lead()->withoutGlobalScopes()->whereNull('deleted_at')->first()?->log(ActivityType::Call, $agent, $call->notes, $meta);
        $call->customer()->withoutGlobalScopes()->whereNull('deleted_at')->first()?->log(CustomerActivityType::Call, $agent, $call->notes, $meta);
    }

    /** A call someone answered counts as contact, as a call logged by hand does. */
    private function markContacted(Call $call): void
    {
        if ($call->status !== CallStatus::Completed || (int) $call->talk_seconds <= 0) {
            return;
        }

        $at = $call->ended_at ?? now();

        foreach ([Lead::class => $call->lead_id, Customer::class => $call->customer_id] as $model => $id) {
            if ($id === null) {
                continue;
            }

            $model::query()->withoutGlobalScopes()->whereKey($id)
                ->where(fn ($q) => $q->whereNull('last_contacted_at')->orWhere('last_contacted_at', '<', $at))
                ->update(['last_contacted_at' => $at]);
        }
    }

    private function planCallBack(Call $call): void
    {
        $subject = $call->customer()->withoutGlobalScopes()->whereNull('deleted_at')->first()
            ?? $call->lead()->withoutGlobalScopes()->whereNull('deleted_at')->first();

        if ($subject === null) {
            return;
        }

        $by = ($subject->assigned_to !== null ? User::query()->where('is_active', true)->find($subject->assigned_to) : null)
            ?? User::query()->where('company_id', $call->company_id)->where('is_active', true)->where('role', UserRole::Owner)->orderBy('id')->first();

        if ($by === null) {
            return;
        }

        $time = $call->started_at->setTimezone($subject->company->timezone ?? 'Asia/Kolkata')->format('g:i a');
        $followUp = $this->followUps->schedule($subject, now(), $by, [
            'type' => FollowUpType::Call,
            'notes' => "Missed call at {$time}. Call them back.",
            'assigned_to' => $subject->assigned_to ?? $by->id,
        ]);

        $call->forceFill(['follow_up_id' => $followUp->id])->save();
    }
}
