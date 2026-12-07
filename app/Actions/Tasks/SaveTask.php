<?php

namespace App\Actions\Tasks;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Property;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

/**
 * Add, change and complete tasks. Managers can give a task to anyone in the
 * group; sales agents keep tasks for themselves.
 */
final class SaveTask
{
    /**
     * @param  array<string, mixed>  $data  validated by TaskRequest
     * @param  array{due_at: CarbonInterface|null, has_time: bool}  $deadline
     */
    public function create(array $data, array $deadline, User $by): Task
    {
        $task = new Task([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'priority' => TaskPriority::tryFrom((string) ($data['priority'] ?? '')) ?? TaskPriority::Medium,
            'status' => TaskStatus::Todo,
            ...$deadline,
        ]);
        $task->forceFill([
            'company_id' => $by->company_id,
            'created_by' => $by->id,
            'assigned_to' => $this->assignee($by, $data['assigned_to'] ?? null),
        ]);
        $this->relate($task, $data, $by);
        $task->save();

        $status = TaskStatus::tryFrom((string) ($data['status'] ?? ''));

        if ($status !== null && $status !== TaskStatus::Todo) {
            $this->setStatus($task, $status, $by);
        }

        return $task;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array{due_at: CarbonInterface|null, has_time: bool}  $deadline
     */
    public function update(Task $task, array $data, array $deadline, User $by): Task
    {
        $task->fill([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'priority' => TaskPriority::from($data['priority']),
            ...$deadline,
        ]);

        if ($by->canManageLeads() && array_key_exists('assigned_to', $data)) {
            $task->assigned_to = $data['assigned_to'] === null ? null : (int) $data['assigned_to'];
        }

        if (array_key_exists('related_type', $data)) {
            $this->relate($task, $data, $by);
        }

        $task->save();

        if (! empty($data['status'])) {
            $this->setStatus($task, TaskStatus::from($data['status']), $by);
        }

        return $task;
    }

    public function setStatus(Task $task, TaskStatus $status, User $by): Task
    {
        if ($task->status === $status) {
            return $task;
        }

        $task->forceFill([
            'status' => $status,
            'completed_at' => $status === TaskStatus::Done ? now() : null,
            'completed_by' => $status === TaskStatus::Done ? $by->id : null,
        ])->save();

        return $task;
    }

    /**
     * Link the task to a lead, customer or listing this person can see, and file it under that project.
     *
     * @param  array<string, mixed>  $data
     */
    private function relate(Task $task, array $data, User $by): void
    {
        $task->lead_id = $task->customer_id = $task->property_id = null;
        $task->unsetRelation('lead')->unsetRelation('customer')->unsetRelation('property');
        $type = $data['related_type'] ?? null;
        $id = isset($data['related_id']) ? (int) $data['related_id'] : null;

        if ($type !== null && $id !== null) {
            $record = match ($type) {
                'lead' => Lead::query()->find((int) $id),
                'customer' => Customer::query()->find((int) $id),
                'property' => Property::query()->find((int) $id),
                default => null,
            };

            if ($record === null || ! $by->can('view', $record)) {
                throw ValidationException::withMessages(['related_id' => 'Choose one of your own leads, customers or listings.']);
            }

            $task->{$type.'_id'} = $record->id;
        }

        if (array_key_exists('project_id', $data)) {
            $task->project_id = $data['project_id'] === null ? null : (int) $data['project_id'];
        }

        // A task about a lead or listing in a project belongs to that project unless one was chosen.
        $task->project_id ??= $task->lead->project_id ?? $task->property?->project_id;
    }

    private function assignee(User $by, mixed $requested): int
    {
        return $by->canManageLeads() && $requested !== null ? (int) $requested : $by->id;
    }
}
