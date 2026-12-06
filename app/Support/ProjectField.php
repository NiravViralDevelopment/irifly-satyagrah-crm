<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The "Project" field on lead, listing and inquiry forms. An empty choice means
 * the whole group. A new record made without the field joins the project chosen
 * in the switcher. People limited to some projects can only pick those.
 */
final class ProjectField
{
    /**
     * Value to merge before validation, or nothing when an edit leaves the field out.
     *
     * @return array<string, int|null>
     */
    public static function prepare(FormRequest $request, bool $creating): array
    {
        if ($request->has('project_id')) {
            return ['project_id' => $request->filled('project_id') ? $request->input('project_id') : null];
        }

        return $creating ? ['project_id' => CurrentProject::id()] : [];
    }

    /**
     * @return list<mixed>
     */
    public static function rules(User $user): array
    {
        $exists = Rule::exists('projects', 'id')->where('company_id', $user->company_id)->whereNull('deleted_at');
        $ids = $user->restrictedProjectIds();

        if ($ids !== null) {
            $exists->whereIn('id', $ids);
        }

        return ['sometimes', 'nullable', 'integer', $exists];
    }

    public const MESSAGE = 'Choose one of your projects.';
}
