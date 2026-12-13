<?php

namespace App\Http\Presenters;

use App\Enums\Module;
use App\Enums\SiteVisitStatus;
use App\Enums\VisitInterest;
use App\Http\Controllers\SiteVisits\VisitFeedbackController;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\SiteVisit;
use App\Models\User;
use App\Support\ProjectNames;
use App\Support\RecordLookup;

/** Site visits as the pages need them. */
final class SiteVisitPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function summary(SiteVisit $v): array
    {
        $property = $v->property;

        return [
            'id' => $v->id,
            'status' => ['value' => $v->status->value, 'label' => $v->status->label(), 'tone' => $v->status->tone()],
            'scheduledAt' => $v->scheduled_at->toIso8601String(),
            'needsUpdate' => $v->needsUpdate(),
            'visitors' => $v->visitors,
            'pickup' => $v->pickup,
            'notes' => $v->notes,
            'interest' => $v->interest ? ['value' => $v->interest->value, 'label' => $v->interest->label(), 'tone' => $v->interest->tone()] : null,
            'feedback' => $v->feedback,
            'cancelReason' => $v->cancel_reason,
            'completedAt' => $v->completed_at?->toIso8601String(),
            'completedBy' => $v->completer?->name,
            'assignee' => $v->assignee ? LeadPresenter::agent($v->assignee) : null,
            'project' => ProjectNames::ref($v->project_id),
            'property' => $property ? ['id' => $property->id, 'name' => $property->name, 'reference' => $property->reference] : null,
            'subject' => RecordLookup::describe($v->subject()),
            'customerRating' => $v->customer_rating,
            'customerFeedback' => $v->customer_feedback,
            // The link to send the visitor for their own feedback, while it still works.
            'feedbackUrl' => $v->feedback_token !== null && $v->customer_feedback_at === null
                && $v->completed_at?->gt(now()->subDays(VisitFeedbackController::VALID_DAYS))
                    ? route('visit-feedback.show', $v->feedback_token)
                    : null,
        ];
    }

    /**
     * Visits for a lead or customer page, newest plan first.
     *
     * @return array{enabled: bool, items: list<array<string, mixed>>, options: array<string, mixed>}
     */
    public static function forSubject(Lead|Customer $subject, User $user): array
    {
        $enabled = (bool) $user->company?->hasModule(Module::SiteVisits);
        $column = $subject instanceof Lead ? 'lead_id' : 'customer_id';

        $items = $enabled
            ? SiteVisit::query()->where($column, $subject->id)
                ->with(['assignee', 'completer', 'property'])
                ->orderByRaw('status = ? desc', [SiteVisitStatus::Scheduled->value])
                ->latest('scheduled_at')->limit(10)->get()
                ->map(function (SiteVisit $v) use ($subject): array {
                    $v->setRelation($subject instanceof Lead ? 'lead' : 'customer', $subject);

                    return self::summary($v);
                })->all()
            : [];

        return ['enabled' => $enabled, 'items' => array_values($items), 'options' => self::options()];
    }

    /**
     * @return array<string, mixed>
     */
    public static function options(): array
    {
        return [
            'interests' => array_map(
                fn (VisitInterest $i): array => ['value' => $i->value, 'label' => $i->label(), 'tone' => $i->tone()],
                VisitInterest::cases(),
            ),
        ];
    }
}
