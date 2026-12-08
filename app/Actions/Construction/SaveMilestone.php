<?php

namespace App\Actions\Construction;

use App\Enums\MilestoneStatus;
use App\Models\ConstructionMilestone;
use App\Models\MilestoneUpdate;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Stages of work, and the progress reported against them. Reporting progress
 * moves the stage's status and dates along with it, so nobody has to keep three
 * fields in step by hand.
 */
final class SaveMilestone
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $by): ConstructionMilestone
    {
        $milestone = new ConstructionMilestone;
        $milestone->company_id = $by->company_id;
        $milestone->created_by = $by->id;
        $milestone->position = (int) ConstructionMilestone::query()
            ->where('project_id', (int) $data['project_id'])
            ->max('position') + 1;
        $this->fill($milestone, $data);
        $milestone->save();

        return $milestone;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(ConstructionMilestone $milestone, array $data, User $by): ConstructionMilestone
    {
        $this->fill($milestone, $data);
        $milestone->save();

        return $milestone;
    }

    /** Report progress as at a date, and move the stage with it. */
    public function report(ConstructionMilestone $milestone, int $progress, string $reportedOn, ?string $note, User $by): MilestoneUpdate
    {
        return DB::transaction(function () use ($milestone, $progress, $reportedOn, $note, $by): MilestoneUpdate {
            $on = CarbonImmutable::parse($reportedOn);

            $update = new MilestoneUpdate([
                'milestone_id' => $milestone->id,
                'reported_on' => $on,
                'progress' => $progress,
                'note' => $note,
                'created_by' => $by->id,
            ]);
            $update->company_id = $milestone->company_id;
            $update->save();

            $milestone->progress = $progress;

            if ($progress >= 100) {
                $milestone->status = MilestoneStatus::Done;
                $milestone->actual_end ??= $on;
            } elseif ($progress > 0 && $milestone->status === MilestoneStatus::NotStarted) {
                $milestone->status = MilestoneStatus::InProgress;
            }

            if ($progress > 0) {
                $milestone->actual_start ??= $on;
            }

            $milestone->save();

            return $update;
        });
    }

    /**
     * Put one project's stages in a new order.
     *
     * @param  list<int>  $ids  milestone ids, in the order wanted
     */
    public function reorder(int $projectId, array $ids, User $by): void
    {
        DB::transaction(function () use ($projectId, $ids): void {
            foreach (array_values($ids) as $position => $id) {
                ConstructionMilestone::query()
                    ->where('project_id', $projectId)
                    ->whereKey($id)
                    ->update(['position' => $position]);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function fill(ConstructionMilestone $milestone, array $data): void
    {
        foreach ([
            'project_id', 'name', 'description', 'status', 'weight',
            'planned_start', 'planned_end', 'actual_start', 'actual_end', 'contractor_id',
        ] as $field) {
            if (array_key_exists($field, $data)) {
                $milestone->{$field} = $data[$field];
            }
        }

        if (array_key_exists('progress', $data)) {
            $milestone->progress = max(0, min(100, (int) $data['progress']));
        }

        // A stage marked done is complete by definition.
        if ($milestone->status === MilestoneStatus::Done) {
            $milestone->progress = 100;
            $milestone->actual_end ??= CarbonImmutable::now();
        }
    }
}
