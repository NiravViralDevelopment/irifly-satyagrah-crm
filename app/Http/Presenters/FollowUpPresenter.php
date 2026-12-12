<?php

namespace App\Http\Presenters;

use App\Enums\FollowUpOutcome;
use App\Enums\FollowUpType;
use App\Models\Customer;
use App\Models\FollowUp;
use App\Models\Inquiry;
use App\Models\Lead;
use App\Enums\FollowUpStatus;
use App\Enums\Module;
use App\Models\User;
use App\Support\ProjectNames;
use App\Support\RecordLookup;

/** Follow-ups as the pages need them. */
final class FollowUpPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function summary(FollowUp $f): array
    {
        return [
            'id' => $f->id,
            'type' => ['value' => $f->type->value, 'label' => $f->type->label()],
            'status' => ['value' => $f->status->value, 'label' => $f->status->label()],
            'dueAt' => $f->due_at->toIso8601String(),
            'overdue' => $f->isOverdue(),
            'notes' => $f->notes,
            'outcome' => $f->outcome ? ['value' => $f->outcome->value, 'label' => $f->outcome->label()] : null,
            'result' => $f->result,
            'completedAt' => $f->completed_at?->toIso8601String(),
            'completedBy' => $f->completer?->name,
            'assignee' => $f->assignee ? LeadPresenter::agent($f->assignee) : null,
            'project' => ProjectNames::ref($f->project_id),
            'subject' => self::subject($f->subject()),
        ];
    }

    /**
     * Who the follow-up is with, and where to open them.
     *
     * @return array{kind: string, id: int, name: string, mobile: string|null, label: string}|null
     */
    public static function subject(Lead|Customer|Inquiry|null $subject): ?array
    {
        return RecordLookup::describe($subject);
    }

    /**
     * Pending follow-ups for a customer or inquiry page, and whether the group can use follow-ups.
     *
     * @return array{enabled: bool, items: list<array<string, mixed>>, options: array<string, mixed>}
     */
    public static function forSubject(Customer|Inquiry|Lead $subject, User $user): array
    {
        $enabled = (bool) $user->company?->hasModule(Module::FollowUps);
        $column = match (true) {
            $subject instanceof Lead => 'lead_id',
            $subject instanceof Customer => 'customer_id',
            default => 'inquiry_id',
        };

        $items = $enabled
            ? FollowUp::query()->where($column, $subject->id)->where('status', FollowUpStatus::Pending)
                ->with('assignee')->orderBy('due_at')->limit(10)->get()
                ->map(function (FollowUp $f) use ($subject): array {
                    $f->setRelation(match (true) {
                        $subject instanceof Lead => 'lead',
                        $subject instanceof Customer => 'customer',
                        default => 'inquiry',
                    }, $subject);

                    return self::summary($f);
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
            'types' => FollowUpType::options(),
            'outcomes' => FollowUpOutcome::options(),
        ];
    }
}
