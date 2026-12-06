<?php

namespace App\Support;

use App\Models\Project;

/**
 * Project names for list rows, loaded once per request. A group has a handful of
 * projects, so one small query beats eager loading on every list.
 */
final class ProjectNames
{
    /** @return array{id: int, name: string}|null */
    public static function ref(?int $projectId): ?array
    {
        if ($projectId === null) {
            return null;
        }

        if (! app()->bound('irifly.project-names')) {
            app()->instance('irifly.project-names', Project::withTrashed()->pluck('name', 'id')->all());
        }

        $name = app('irifly.project-names')[$projectId] ?? null;

        return $name === null ? null : ['id' => $projectId, 'name' => $name];
    }
}
