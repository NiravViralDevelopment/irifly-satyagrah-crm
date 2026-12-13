<?php

namespace App\Http\Requests;

use App\Enums\InspectionResult;
use App\Models\User;
use App\Support\CurrentCompany;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** A quality check on finished work. */
class QualityInspectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->canManageConstruction();
    }

    protected function prepareForValidation(): void
    {
        $this->merge(collect(['milestone_id', 'inspector', 'findings', 'recheck_on'])
            ->mapWithKeys(fn (string $k): array => [$k => $this->filled($k) ? $this->input($k) : null])
            ->all());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();
        $inCompany = fn (string $table) => Rule::exists($table, 'id')->where('company_id', $user->company_id);

        return [
            'project_id' => ['required', 'integer', $inCompany('projects')->whereNull('deleted_at')],
            'milestone_id' => ['nullable', 'integer', $inCompany('construction_milestones')],
            'title' => ['required', 'string', 'max:160'],
            'inspected_on' => ['required', 'date', 'before_or_equal:'.CurrentCompany::today()],
            'result' => ['required', Rule::enum(InspectionResult::class)],
            'inspector' => ['nullable', 'string', 'max:120'],
            'findings' => ['nullable', 'string', 'max:2000'],
            'recheck_on' => ['nullable', 'date', 'after_or_equal:inspected_on'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'inspected_on.before_or_equal' => 'A check cannot be dated in the future.',
            'recheck_on.after_or_equal' => 'The recheck date cannot come before the check itself.',
        ];
    }
}
