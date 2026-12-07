<?php

namespace App\Http\Presenters;

use App\Enums\Module;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Property;
use App\Models\Task;
use App\Models\User;
use App\Support\ProjectNames;
use App\Support\RecordLookup;

/** Tasks as the pages need them. */
final class TaskPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function summary(Task $t): array
    {
        return [
            'id' => $t->id,
            'title' => $t->title,
            'description' => $t->description,
            'priority' => ['value' => $t->priority->value, 'label' => $t->priority->label(), 'tone' => $t->priority->tone()],
            'status' => ['value' => $t->status->value, 'label' => $t->status->label(), 'tone' => $t->status->tone()],
            'dueAt' => $t->due_at?->toIso8601String(),
            'hasTime' => $t->has_time,
            'overdue' => $t->isOverdue(),
            'assignee' => $t->assignee ? LeadPresenter::agent($t->assignee) : null,
            'creator' => $t->creator?->name,
            'creatorId' => $t->created_by,
            'completedAt' => $t->completed_at?->toIso8601String(),
            'completedBy' => $t->completer?->name,
            'project' => ProjectNames::ref($t->project_id),
            'related' => RecordLookup::describe($t->related()),
            'createdAt' => $t->created_at->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function options(): array
    {
        return [
            'priorities' => array_map(
                fn (TaskPriority $p): array => ['value' => $p->value, 'label' => $p->label(), 'tone' => $p->tone()],
                TaskPriority::cases(),
            ),
            'statuses' => array_map(
                fn (TaskStatus $s): array => ['value' => $s->value, 'label' => $s->label(), 'tone' => $s->tone()],
                TaskStatus::cases(),
            ),
        ];
    }

    /**
     * Open tasks about a lead, customer or listing, for its page.
     *
     * @return array{enabled: bool, items: list<array<string, mixed>>, options: array<string, mixed>}
     */
    public static function forRecord(Lead|Customer|Property $record, User $user): array
    {
        $enabled = (bool) $user->company?->hasModule(Module::Tasks);
        $column = match (true) {
            $record instanceof Lead => 'lead_id',
            $record instanceof Customer => 'customer_id',
            default => 'property_id',
        };

        $items = $enabled
            ? Task::query()->visibleTo($user)->open()->where($column, $record->id)
                ->with(['assignee', 'creator'])->inWorkOrder()->limit(20)->get()
                ->map(function (Task $t) use ($record, $column): array {
                    $t->setRelation(str_replace('_id', '', $column), $record);

                    return self::summary($t);
                })->all()
            : [];

        return ['enabled' => $enabled, 'items' => array_values($items), 'options' => self::options()];
    }
}
