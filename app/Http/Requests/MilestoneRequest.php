<?php

namespace App\Http\Requests;

use App\Enums\MilestoneStatus;
use App\Models\ConstructionMilestone;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Adding or editing a stage of work. */
class MilestoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->canManageConstruction();
    }

    protected function prepareForValidation(): void
    {
        $this->merge(collect(['description', 'planned_start', 'planned_end', 'actual_start', 'actual_end', 'contractor_id'])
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
        $milestone = $this->route('milestone');

        return [
            'project_id' => [
                $milestone instanceof ConstructionMilestone ? 'sometimes' : 'required',
                'integer',
                Rule::exists('projects', 'id')->where('company_id', $user->company_id)->whereNull('deleted_at'),
            ],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::enum(MilestoneStatus::class)],
            'progress' => ['required', 'integer', 'min:0', 'max:100'],
            'weight' => ['required', 'integer', 'min:1', 'max:100'],
            'planned_start' => ['nullable', 'date'],
            'planned_end' => ['nullable', 'date', 'after_or_equal:planned_start'],
            'actual_start' => ['nullable', 'date'],
            'actual_end' => ['nullable', 'date', 'after_or_equal:actual_start'],
            'contractor_id' => [
                'nullable', 'integer',
                Rule::exists('construction_parties', 'id')
                    ->where('company_id', $user->company_id)
                    ->where('kind', 'contractor')
                    ->whereNull('deleted_at'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'project_id.required' => 'Choose the project this stage belongs to.',
            'planned_end.after_or_equal' => 'The planned end cannot come before the planned start.',
            'actual_end.after_or_equal' => 'The actual end cannot come before the actual start.',
            'weight.min' => 'A stage must carry a weight of at least 1.',
        ];
    }
}
