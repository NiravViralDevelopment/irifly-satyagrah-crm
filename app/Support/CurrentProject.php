<?php

namespace App\Support;

use App\Models\Project;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

/**
 * The project chosen on the Projects page, kept in the session and named at the top right.
 * Lists and the dashboard show only that project's records; null means all projects.
 */
final class CurrentProject
{
    public const SESSION_KEY = 'current_project_id';

    public static function id(): ?int
    {
        $project = self::get();

        return $project?->id;
    }

    public static function get(): ?Project
    {
        $user = Auth::user();
        $id = Session::get(self::SESSION_KEY);

        if ($user === null || $id === null) {
            return null;
        }

        // Wrapped in an array: the container treats a null instance as "not bound",
        // which broke every page when the saved project was deleted or no longer accessible.
        if (! app()->bound('irifly.current-project')) {
            app()->instance('irifly.current-project', [
                'project' => Project::query()->accessibleTo($user)->find((int) $id),
            ]);
        }

        return app('irifly.current-project')['project'];
    }

    public static function set(?int $projectId): void
    {
        $projectId === null ? Session::forget(self::SESSION_KEY) : Session::put(self::SESSION_KEY, $projectId);
        app()->forgetInstance('irifly.current-project');
    }
}
