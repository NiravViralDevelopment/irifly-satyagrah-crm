<?php

namespace App\Models\Concerns;

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Records that can belong to one of the group's projects (leads, listings, inquiries).
 * A record without a project belongs to the whole group.
 */
trait BelongsToProject
{
    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * Only the chosen project, when one is chosen in the project switcher.
     *
     * @param  Builder<static>  $query
     */
    public function scopeInProject(Builder $query, ?int $projectId): void
    {
        if ($projectId !== null) {
            $query->where($query->getModel()->qualifyColumn('project_id'), $projectId);
        }
    }

    /**
     * People limited to some projects see those projects' records and group-wide ones.
     *
     * @param  Builder<static>  $query
     */
    public function scopeWithinProjectsOf(Builder $query, User $user): void
    {
        $ids = $user->restrictedProjectIds();

        if ($ids !== null) {
            $column = $query->getModel()->qualifyColumn('project_id');
            $query->where(fn (Builder $q) => $q->whereNull($column)->orWhereIn($column, $ids));
        }
    }

    /** Whether a person limited to some projects may see this record. */
    public function isInProjectsOf(User $user): bool
    {
        $ids = $user->restrictedProjectIds();

        return $ids === null || $this->project_id === null || in_array((int) $this->project_id, $ids, true);
    }
}
