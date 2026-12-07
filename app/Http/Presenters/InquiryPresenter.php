<?php

namespace App\Http\Presenters;

use App\Enums\InquiryActivityType;
use App\Enums\InquiryStatus;
use App\Enums\LeadSource;
use App\Enums\PropertyCategory;
use App\Enums\PropertyType;
use App\Enums\RequirementIntent;
use App\Models\Inquiry;
use App\Models\InquiryActivity;
use App\Support\ProjectNames;
use Carbon\CarbonInterface;

/**
 * Shapes inquiries for the React pages (resources/js/types/crm.ts).
 */
final class InquiryPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function summary(Inquiry $i): array
    {
        return [
            'id' => $i->id,
            'reference' => $i->reference,
            'name' => $i->name,
            'mobile' => $i->mobile,
            'email' => $i->email,
            'channel' => ['value' => $i->channel->value, 'label' => $i->channel->label()],
            'receivedAt' => $i->received_at->toIso8601String(),
            'message' => $i->message,
            'property' => $i->property_id && $i->property
                ? ['id' => $i->property->id, 'reference' => $i->property->reference, 'name' => $i->property->name]
                : null,
            'project' => ProjectNames::ref($i->project_id),
            'intent' => $i->intent ? ['value' => $i->intent->value, 'label' => $i->intent->label()] : null,
            'category' => $i->property_category ? ['value' => $i->property_category->value, 'label' => $i->property_category->label()] : null,
            'propertyType' => $i->property_type ? ['value' => $i->property_type->value, 'label' => $i->property_type->label()] : null,
            'bedrooms' => $i->bedrooms,
            'budgetFrom' => $i->budget_from,
            'budgetTo' => $i->budget_to,
            'locations' => $i->locations,
            'status' => ['value' => $i->status->value, 'label' => $i->status->label(), 'tone' => $i->status->tone()],
            'respondedAt' => $i->responded_at?->toIso8601String(),
            'closedAt' => $i->closed_at?->toIso8601String(),
            'assignee' => $i->assignee ? LeadPresenter::agent($i->assignee) : null,
            'lead' => $i->lead_id ? ['id' => $i->lead_id] : null,
            'customer' => $i->customer_id ? ['id' => $i->customer_id] : null,
            'createdAt' => $i->created_at->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function detail(Inquiry $i): array
    {
        return [
            ...self::summary($i),
            'lead' => $i->lead_id && $i->lead
                ? ['id' => $i->lead->id, 'name' => $i->lead->name, 'status' => ['value' => $i->lead->status->value, 'label' => $i->lead->status->label(), 'tone' => $i->lead->status->tone()]]
                : null,
            'customer' => $i->customer_id && $i->customer
                ? ['id' => $i->customer->id, 'name' => $i->customer->name, 'type' => $i->customer->type->label()]
                : null,
            'creator' => $i->creator ? LeadPresenter::agent($i->creator) : null,
            'updatedAt' => $i->updated_at->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function activity(InquiryActivity $a): array
    {
        $meta = $a->meta ?? [];

        $title = match ($a->type) {
            InquiryActivityType::Received => ($meta['lead_created'] ?? false) ? 'Inquiry received, new lead created' : 'Inquiry received',
            InquiryActivityType::Imported => 'Inquiry imported from a spreadsheet',
            InquiryActivityType::Updated => 'Details updated',
            InquiryActivityType::Note => 'Note',
            InquiryActivityType::Call => 'Call logged',
            InquiryActivityType::StatusChanged => 'Marked as '.mb_strtolower(InquiryStatus::tryFrom($meta['to'] ?? '')?->label() ?? 'changed'),
            InquiryActivityType::Assigned => isset($meta['to']) && $meta['to'] ? 'Assigned to '.$meta['to'] : 'Unassigned',
            InquiryActivityType::RequirementSaved => 'Saved as a customer requirement',
            InquiryActivityType::FollowUpScheduled => 'Follow-up scheduled',
            InquiryActivityType::FollowUpDone => 'Follow-up done',
        };

        return [
            'id' => $a->id,
            'type' => $a->type->value,
            'title' => $title,
            'body' => $a->body,
            'at' => $a->created_at->toIso8601String(),
            'by' => $a->user?->name ?? 'Irifly',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function options(): array
    {
        return [
            'statuses' => InquiryStatus::optionsWithTone(),
            'channels' => LeadSource::options(),
            'intents' => RequirementIntent::options(),
            'categories' => PropertyCategory::options(),
            'propertyTypes' => PropertyType::options(),
        ];
    }

    /**
     * Seconds from received to first reply, averaged over the inquiries given.
     *
     * @param  iterable<Inquiry>  $inquiries
     */
    public static function averageReplySeconds(iterable $inquiries): ?int
    {
        $total = 0;
        $count = 0;

        foreach ($inquiries as $inquiry) {
            // The app uses immutable dates (AppServiceProvider), so check the shared interface.
            if ($inquiry->responded_at instanceof CarbonInterface && $inquiry->received_at instanceof CarbonInterface) {
                $total += max(0, (int) $inquiry->received_at->diffInSeconds($inquiry->responded_at, true));
                $count++;
            }
        }

        return $count === 0 ? null : intdiv($total, $count);
    }
}
