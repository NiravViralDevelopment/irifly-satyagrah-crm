<?php

namespace App\Http\Presenters;

use App\Enums\CallDirection;
use App\Enums\CallStatus;
use App\Enums\CallStep;
use App\Enums\Module;
use App\Enums\VisitInterest;
use App\Models\Call;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\TelephonySetting;
use App\Models\User;
use App\Support\ProjectNames;
use App\Support\RecordLookup;

/** Calls as the pages show them. */
final class CallPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function summary(Call $c, User $viewer): array
    {
        $interest = $c->interest;

        return [
            'id' => $c->id,
            'direction' => ['value' => $c->direction->value, 'label' => $c->direction->label()],
            'status' => ['value' => $c->status->value, 'label' => $c->status->label(), 'tone' => $c->status->tone()],
            'startedAt' => $c->started_at->toIso8601String(),
            'talkSeconds' => $c->talk_seconds,
            'number' => $c->customer_number,
            'subject' => RecordLookup::describe($c->subject()),
            'agent' => $c->agent ? LeadPresenter::agent($c->agent) : null,
            'project' => ProjectNames::ref($c->project_id),
            // The campaign whose own number the customer rang.
            'campaign' => $c->campaign_id !== null && $c->campaign !== null ? ['id' => $c->campaign->id, 'name' => $c->campaign->name] : null,
            'demo' => $c->provider === 'demo',
            'recording' => [
                'status' => $c->recording_status?->value,
                'url' => $c->hasRecording() ? route('calls.recording', $c->id) : null,
            ],
            'transcript' => [
                'status' => $c->transcript_status?->value,
                'text' => $c->transcript_status === CallStep::Done ? $c->transcript : null,
                'language' => $c->transcript_language,
            ],
            'summary' => $c->summary,
            'keyPoints' => $c->keyPoints(),
            'interest' => $interest ? ['value' => $interest->value, 'label' => $interest->label(), 'tone' => $interest->tone()] : null,
            'nextStep' => $c->next_step,
            'notes' => $c->notes,
            // Why processing stopped, for managers who can do something about it.
            'problem' => $viewer->canManageLeads() ? $c->processing_error : null,
            'canRetry' => $viewer->canManageLeads() && self::canRetry($c),
            'canEdit' => $viewer->can('update', $c),
        ];
    }

    /**
     * Calls on a lead's or customer's page, newest first.
     *
     * @return array{enabled: bool, items: list<array<string, mixed>>}
     */
    public static function forSubject(Lead|Customer $subject, User $user): array
    {
        $enabled = (bool) $user->company?->hasModule(Module::Telephony);
        $column = $subject instanceof Lead ? 'lead_id' : 'customer_id';

        $items = $enabled
            ? Call::query()->visibleTo($user)->where($column, $subject->id)
                ->with(['agent', 'lead', 'customer', 'campaign'])
                ->latest('started_at')->limit(20)->get()
                ->map(fn (Call $c): array => self::summary($c, $user))->all()
            : [];

        return ['enabled' => $enabled, 'items' => array_values($items)];
    }

    /**
     * What every page needs to show Call buttons: whether calls go through the
     * group's telephony account, and whether this person can place one.
     *
     * @return array{ready: bool, hasPhone: bool}|null
     */
    public static function shared(User $user): ?array
    {
        $company = $user->company;

        if ($company === null || ! $company->hasModule(Module::Telephony)) {
            return null;
        }

        return [
            'ready' => TelephonySetting::forCompany($company->id)->isReady(),
            'hasPhone' => $user->phone !== null,
        ];
    }

    /**
     * "Outgoing call, 4 min 12 s", "Missed call".
     *
     * @param  array<string, mixed>  $meta
     */
    public static function timelineTitle(array $meta): string
    {
        $direction = CallDirection::tryFrom((string) ($meta['direction'] ?? ''));
        $status = CallStatus::tryFrom((string) ($meta['status'] ?? ''));
        $talk = (int) ($meta['talk_seconds'] ?? 0);

        $via = is_string($meta['campaign'] ?? null) ? ', via '.$meta['campaign'] : '';

        if ($status === CallStatus::Missed) {
            return 'Missed call'.$via;
        }

        $title = ($direction?->label() ?? 'Phone').' call';

        return match ($status) {
            CallStatus::Completed => $title.($talk > 0 ? ', '.self::duration($talk) : ''),
            null => $title,
            default => $title.', '.mb_strtolower($status->label()),
        }.$via;
    }

    /** 252 -> "4 min 12 s", 45 -> "45 s". */
    public static function duration(int $seconds): string
    {
        $minutes = intdiv($seconds, 60);
        $rest = $seconds % 60;

        return $minutes > 0 ? "{$minutes} min".($rest > 0 ? " {$rest} s" : '') : "{$rest} s";
    }

    /**
     * @return array<string, mixed>
     */
    public static function options(): array
    {
        return [
            'directions' => CallDirection::options(),
            'interests' => array_map(
                fn (VisitInterest $i): array => ['value' => $i->value, 'label' => $i->label(), 'tone' => $i->tone()],
                VisitInterest::cases(),
            ),
        ];
    }

    /** Recording, transcript or summary that stopped with an error and can be tried again. */
    public static function canRetry(Call $c): bool
    {
        return $c->recording_status === CallStep::Failed
            || $c->transcript_status === CallStep::Failed
            || ($c->transcript_status === CallStep::Done && $c->summary === null && $c->processing_error !== null);
    }
}
