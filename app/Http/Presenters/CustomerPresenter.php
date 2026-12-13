<?php

namespace App\Http\Presenters;

use App\Enums\CustomerActivityType;
use App\Enums\CustomerType;
use App\Enums\LeadSource;
use App\Enums\PreferredContact;
use App\Enums\PropertyCategory;
use App\Enums\PropertyType;
use App\Enums\RequirementIntent;
use App\Enums\RequirementStatus;
use App\Enums\RequirementTimeline;
use App\Models\Customer;
use App\Models\CustomerActivity;
use App\Models\CustomerRequirement;
use App\Models\Lead;

/**
 * Shapes customers for the React pages (resources/js/types/crm.ts).
 * Money in paise, dates as ISO 8601 in UTC (date of birth as Y-m-d), enums as {value, label}.
 */
final class CustomerPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function summary(Customer $customer): array
    {
        $active = $customer->relationLoaded('requirements')
            ? $customer->requirements->first(fn (CustomerRequirement $r): bool => $r->status === RequirementStatus::Active)
            : null;

        return [
            'id' => $customer->id,
            'type' => ['value' => $customer->type->value, 'label' => $customer->type->label()],
            'name' => $customer->name,
            'mobile' => $customer->mobile,
            'email' => $customer->email,
            'city' => $customer->city,
            'organisation' => $customer->organisation,
            'source' => ['value' => $customer->source->value, 'label' => $customer->source->label()],
            'assignee' => $customer->assignee ? LeadPresenter::agent($customer->assignee) : null,
            'activeRequirements' => (int) ($customer->active_requirements_count ?? 0),
            'headline' => $active ? self::requirement($active) : null,
            'lastContactedAt' => $customer->last_contacted_at?->toIso8601String(),
            'createdAt' => $customer->created_at->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function detail(Customer $customer): array
    {
        return [
            ...self::summary($customer),
            'alternateMobile' => $customer->alternate_mobile,
            'preferredContact' => ['value' => $customer->preferred_contact->value, 'label' => $customer->preferred_contact->label()],
            'address' => $customer->address,
            'pincode' => $customer->pincode,
            'occupation' => $customer->occupation,
            'dateOfBirth' => $customer->date_of_birth?->format('Y-m-d'),
            'notes' => $customer->notes,
            'creator' => $customer->creator ? LeadPresenter::agent($customer->creator) : null,
            'updatedAt' => $customer->updated_at->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function requirement(CustomerRequirement $r): array
    {
        return [
            'id' => $r->id,
            'intent' => ['value' => $r->intent->value, 'label' => $r->intent->label()],
            'priceLabel' => $r->intent->priceLabel(),
            'category' => $r->property_category ? ['value' => $r->property_category->value, 'label' => $r->property_category->label()] : null,
            'propertyType' => $r->property_type ? ['value' => $r->property_type->value, 'label' => $r->property_type->label()] : null,
            'bedrooms' => $r->bedrooms,
            'budgetFrom' => $r->budget_from,
            'budgetTo' => $r->budget_to,
            'areaFrom' => $r->area_from,
            'areaTo' => $r->area_to,
            'locations' => $r->locations,
            'timeline' => $r->timeline ? ['value' => $r->timeline->value, 'label' => $r->timeline->label()] : null,
            'loanRequired' => $r->loan_required,
            'notes' => $r->notes,
            'status' => ['value' => $r->status->value, 'label' => $r->status->label(), 'tone' => $r->status->tone()],
            'createdAt' => $r->created_at->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function activity(CustomerActivity $a): array
    {
        return [
            'id' => $a->id,
            'type' => $a->type->value,
            'title' => self::activityTitle($a),
            'body' => $a->body,
            'at' => $a->created_at->toIso8601String(),
            'by' => $a->user->name ?? 'Irifly',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function linkedLead(Lead $lead): array
    {
        return [
            'id' => $lead->id,
            'name' => $lead->name,
            'status' => ['value' => $lead->status->value, 'label' => $lead->status->label(), 'tone' => $lead->status->tone()],
            'interestedProperty' => $lead->interested_property,
            'createdAt' => $lead->created_at->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function options(): array
    {
        return [
            'types' => CustomerType::options(),
            'sources' => LeadSource::options(),
            'contactMethods' => PreferredContact::options(),
            'intents' => array_map(
                fn (RequirementIntent $i): array => ['value' => $i->value, 'label' => $i->label(), 'priceLabel' => $i->priceLabel()],
                RequirementIntent::cases(),
            ),
            'categories' => PropertyCategory::options(),
            'propertyTypes' => array_map(
                fn (PropertyType $t): array => ['value' => $t->value, 'label' => $t->label(), 'hasBedrooms' => $t->hasBedrooms()],
                PropertyType::cases(),
            ),
            'timelines' => RequirementTimeline::options(),
            'requirementStatuses' => array_map(
                fn (RequirementStatus $s): array => ['value' => $s->value, 'label' => $s->label(), 'tone' => $s->tone()],
                RequirementStatus::cases(),
            ),
            'defaultIntents' => collect(CustomerType::cases())
                ->mapWithKeys(fn (CustomerType $t): array => [$t->value => $t->defaultIntent()->value])
                ->all(),
        ];
    }

    private static function activityTitle(CustomerActivity $a): string
    {
        $meta = $a->meta ?? [];
        $summary = $meta['summary'] ?? 'a requirement';

        return match ($a->type) {
            CustomerActivityType::Created => 'Customer added',
            CustomerActivityType::Imported => 'Customer imported from a spreadsheet',
            CustomerActivityType::ConvertedFromLead => 'Created from a converted lead',
            CustomerActivityType::Updated => 'Details updated',
            CustomerActivityType::Note => 'Note',
            CustomerActivityType::Call => isset($meta['call_id']) ? CallPresenter::timelineTitle($meta) : 'Call logged',
            CustomerActivityType::CallSummary => 'Call summary',
            CustomerActivityType::Assigned => isset($meta['to']) && $meta['to'] ? 'Assigned to '.$meta['to'] : 'Unassigned',
            CustomerActivityType::RequirementAdded => 'Requirement added: '.$summary,
            CustomerActivityType::RequirementUpdated => 'Requirement updated: '.$summary,
            CustomerActivityType::RequirementClosed => 'Requirement '.mb_strtolower(RequirementStatus::tryFrom($meta['status'] ?? '')?->label() ?? 'closed').': '.$summary,
            CustomerActivityType::RequirementRemoved => 'Requirement removed: '.$summary,
            CustomerActivityType::InquiryReceived => 'New inquiry '.($meta['reference'] ?? ''),
            CustomerActivityType::LeadLinked => 'Lead linked'.(isset($meta['lead']) ? ': '.$meta['lead'] : ''),
            CustomerActivityType::FollowUpScheduled => 'Follow-up scheduled',
            CustomerActivityType::FollowUpDone => 'Follow-up done',
            CustomerActivityType::PropertyDeal => trim(($meta['label'] ?? 'Property').' '.($meta['property'] ?? '')),
            CustomerActivityType::SiteVisitScheduled => 'Site visit scheduled'.(isset($meta['where']) ? ' at '.$meta['where'] : ''),
            CustomerActivityType::SiteVisitDone => self::visitTitle($meta),
            CustomerActivityType::VisitFeedback => self::feedbackTitle($meta),
            CustomerActivityType::WhatsApp => WhatsAppPresenter::timelineTitle($meta),
        };
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public static function visitTitle(array $meta): string
    {
        $title = match ($meta['status'] ?? 'done') {
            'no_show' => 'Did not come for the site visit',
            default => 'Visited the site',
        };

        return $title.(isset($meta['where']) ? ' at '.$meta['where'] : '').(isset($meta['interest']) ? ': '.mb_strtolower((string) $meta['interest']) : '');
    }

    /**
     * "Rated the site visit 4 of 5".
     *
     * @param  array<string, mixed>  $meta
     */
    public static function feedbackTitle(array $meta): string
    {
        return 'Rated the site visit '.((int) ($meta['rating'] ?? 0)).' of 5';
    }
}
