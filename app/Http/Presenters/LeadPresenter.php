<?php

namespace App\Http\Presenters;

use App\Actions\Leads\RateLead;
use App\Enums\ActivityType;
use App\Enums\AdPlatform;
use App\Enums\LeadRating;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\PropertyCategory;
use App\Enums\UserRole;
use App\Models\Campaign;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\User;
use App\Support\ProjectNames;

/**
 * Shapes leads for the React pages (resources/js/types/crm.ts).
 * Money in paise, dates as ISO 8601 in UTC, enums as {value, label}.
 */
final class LeadPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function summary(Lead $lead): array
    {
        return [
            'id' => $lead->id,
            'name' => $lead->name,
            'mobile' => $lead->mobile,
            'email' => $lead->email,
            'interestedProperty' => $lead->interested_property,
            'budgetFrom' => $lead->budget_from,
            'budgetTo' => $lead->budget_to,
            'preferredLocation' => $lead->preferred_location,
            'project' => ProjectNames::ref($lead->project_id),
            'category' => $lead->property_category ? ['value' => $lead->property_category->value, 'label' => $lead->property_category->label()] : null,
            'source' => ['value' => $lead->source->value, 'label' => $lead->source->label()],
            'status' => ['value' => $lead->status->value, 'label' => $lead->status->label(), 'tone' => $lead->status->tone()],
            'rating' => $lead->rating ? ['value' => $lead->rating->value, 'label' => $lead->rating->label(), 'tone' => $lead->rating->tone()] : null,
            'campaign' => $lead->campaign_id !== null && $lead->campaign ? ['id' => $lead->campaign->id, 'name' => $lead->campaign->name] : null,
            'assignee' => $lead->assignee ? self::agent($lead->assignee) : null,
            'nextFollowUpAt' => $lead->next_follow_up_at?->toIso8601String(),
            'createdAt' => $lead->created_at->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function detail(Lead $lead): array
    {
        return self::summary($lead) + [
            'notes' => $lead->notes,
            'lostReason' => $lead->lost_reason,
            'convertedAt' => $lead->converted_at?->toIso8601String(),
            'lastContactedAt' => $lead->last_contacted_at?->toIso8601String(),
            'creator' => $lead->creator ? self::agent($lead->creator) : null,
            'customer' => $lead->customer_id && $lead->customer ? ['id' => $lead->customer->id, 'name' => $lead->customer->name] : null,
            'property' => $lead->property_id && $lead->property
                ? ['id' => $lead->property->id, 'reference' => $lead->property->reference, 'name' => $lead->property->name]
                : null,
            'updatedAt' => $lead->updated_at->toIso8601String(),
            'ratingSource' => $lead->rating_source,
            'ratingSetAt' => $lead->rating_set_at?->toIso8601String(),
            'ratingSuggestion' => ($s = RateLead::suggestion($lead)) ? ['value' => $s->value, 'label' => $s->label(), 'tone' => $s->tone()] : null,
            'utm' => $lead->utm ?: null,
        ];
    }

    /**
     * One lead from LeadPriorities, for the dashboard.
     *
     * @param  array{lead: Lead, score: int, kind: string, reason: string, step: string}  $p
     * @return array<string, mixed>
     */
    public static function priority(array $p): array
    {
        $lead = $p['lead'];

        return [
            'id' => $lead->id,
            'name' => $lead->name,
            'mobile' => $lead->mobile,
            'status' => $lead->status->label(),
            'rating' => $lead->rating ? ['value' => $lead->rating->value, 'label' => $lead->rating->label(), 'tone' => $lead->rating->tone()] : null,
            'kind' => $p['kind'],
            'reason' => $p['reason'],
            'step' => $p['step'],
        ];
    }

    /**
     * @return array{id: int, name: string, initials: string, role: string|null, avatar: string|null}
     */
    public static function agent(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'initials' => $user->initials(),
            'role' => $user->role?->label(),
            'avatar' => $user->avatar,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function activity(LeadActivity $activity): array
    {
        return [
            'id' => $activity->id,
            'type' => $activity->type->value,
            'title' => self::activityTitle($activity),
            'body' => $activity->body,
            'at' => $activity->created_at->toIso8601String(),
            'by' => $activity->user->name ?? 'Irifly',
        ];
    }

    /**
     * Options for filters and forms, so labels live in one place (the PHP enums).
     *
     * @return array<string, mixed>
     */
    public static function options(): array
    {
        return [
            'statuses' => LeadStatus::optionsWithTone(),
            'ratings' => LeadRating::optionsWithTone(),
            'sources' => LeadSource::options(),
            'categories' => PropertyCategory::options(),
            'campaigns' => Campaign::choices(),
        ];
    }

    /**
     * @return list<array{id: int, name: string, initials: string, role: string|null}>
     */
    public static function team(User $user): array
    {
        return array_values(User::query()
            ->teammatesOf($user)
            ->orderByRaw('role = ?', [UserRole::Agent->value])
            ->orderBy('name')
            ->get()
            ->map(fn (User $u): array => self::agent($u))
            ->all());
    }

    /**
     * "Marked hot after the site visit", "Rating cleared".
     *
     * @param  array<string, mixed>  $meta
     */
    public static function ratingTitle(array $meta): string
    {
        $to = LeadRating::tryFrom((string) ($meta['to'] ?? ''));

        if ($to === null) {
            return 'Rating cleared';
        }

        return 'Marked '.mb_strtolower($to->label()).match ($meta['source'] ?? 'manual') {
            'visit' => ' after the site visit',
            'call' => ' from the call summary',
            'feedback' => ' after their visit feedback',
            default => '',
        };
    }

    /**
     * "Lead created from a Google Ads lead form (Diwali search)", with "(demo)" for sample leads.
     *
     * @param  array<string, mixed>  $meta
     */
    private static function adLeadTitle(array $meta): string
    {
        $form = AdPlatform::tryFrom((string) ($meta['platform'] ?? ''))?->formLabel() ?? 'an ad lead form';
        $title = ($meta['repeat'] ?? false) ? 'Enquired again through '.$form : 'Lead created from '.$form;
        $extra = array_filter([isset($meta['campaign']) ? (string) $meta['campaign'] : null, ($meta['demo'] ?? false) ? 'demo' : null]);

        return $title.($extra === [] ? '' : ' ('.implode(', ', $extra).')');
    }

    private static function activityTitle(LeadActivity $a): string
    {
        $meta = $a->meta ?? [];

        return match ($a->type) {
            ActivityType::Created => 'Lead created',
            ActivityType::Imported => 'Lead imported from a spreadsheet',
            ActivityType::Updated => 'Details updated',
            ActivityType::Note => 'Note',
            ActivityType::Call => isset($meta['call_id']) ? CallPresenter::timelineTitle($meta) : 'Call logged',
            ActivityType::CallSummary => 'Call summary',
            ActivityType::RatingChanged => self::ratingTitle($meta),
            ActivityType::VisitFeedback => CustomerPresenter::feedbackTitle($meta),
            ActivityType::Merged => 'Merged with '.($meta['name'] ?? 'a duplicate lead'),
            ActivityType::WhatsApp => WhatsAppPresenter::timelineTitle($meta),
            ActivityType::Shared => 'Sent the price list '.($meta['title'] ?? '').' on WhatsApp',
            ActivityType::WebEnquiry => ($meta['repeat'] ?? false)
                ? 'Enquired again through the website form'.(isset($meta['campaign']) ? ' ('.$meta['campaign'].')' : '')
                : 'Lead created from the website form'.(isset($meta['campaign']) ? ' ('.$meta['campaign'].')' : ''),
            ActivityType::AdLead => self::adLeadTitle($meta),
            ActivityType::StatusChanged => 'Moved to '.(LeadStatus::tryFrom($meta['to'] ?? '')?->label() ?? 'a new status'),
            ActivityType::Assigned => isset($meta['to']) && $meta['to'] ? 'Assigned to '.$meta['to'].(($meta['auto'] ?? false) ? ' automatically' : '') : 'Unassigned',
            ActivityType::FollowUpScheduled => 'Follow-up scheduled',
            ActivityType::FollowUpDone => 'Follow-up done',
            ActivityType::SiteVisitScheduled => 'Site visit scheduled'.(isset($meta['where']) ? ' at '.$meta['where'] : ''),
            ActivityType::SiteVisitDone => CustomerPresenter::visitTitle($meta),
            ActivityType::AddedFromCustomer => 'Added from Customers',
            ActivityType::InquiryReceived => ($meta['created'] ?? false) ? 'Lead created from inquiry '.($meta['reference'] ?? '') : 'New inquiry '.($meta['reference'] ?? ''),
            ActivityType::CustomerLinked => ($meta['created'] ?? false) ? 'Customer profile created' : 'Linked to customer '.($meta['customer'] ?? ''),
        };
    }
}
