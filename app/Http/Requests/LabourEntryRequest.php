<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Support\CurrentCompany;
use App\Support\IndianInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** A day's labour on site. Rates come in as rupees and are kept in paise. */
class LabourEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->canManageConstruction();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'skilled_rate' => IndianInput::rupees($this->input('skilled_rate')) ?? 0,
            'unskilled_rate' => IndianInput::rupees($this->input('unskilled_rate')) ?? 0,
            'skilled' => $this->filled('skilled') ? $this->input('skilled') : 0,
            'unskilled' => $this->filled('unskilled') ? $this->input('unskilled') : 0,
            'contractor_id' => $this->filled('contractor_id') ? $this->input('contractor_id') : null,
            'milestone_id' => $this->filled('milestone_id') ? $this->input('milestone_id') : null,
            'notes' => $this->filled('notes') ? $this->input('notes') : null,
        ]);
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
            'contractor_id' => ['nullable', 'integer', $inCompany('construction_parties')->where('kind', 'contractor')->whereNull('deleted_at')],
            'milestone_id' => ['nullable', 'integer', $inCompany('construction_milestones')],
            'worked_on' => ['required', 'date', 'before_or_equal:'.CurrentCompany::today()],
            'skilled' => ['required', 'integer', 'min:0', 'max:5000'],
            'unskilled' => ['required', 'integer', 'min:0', 'max:5000'],
            'skilled_rate' => ['required', 'integer', 'min:0', 'max:1000000'],
            'unskilled_rate' => ['required', 'integer', 'min:0', 'max:1000000'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'worked_on.before_or_equal' => 'Labour cannot be recorded for a day that has not come yet.',
            'skilled_rate.integer' => 'Enter the day rate in rupees, such as 850.',
            'unskilled_rate.integer' => 'Enter the day rate in rupees, such as 600.',
        ];
    }

    /**
     * Validated data with the rates and the day's cost in paise.
     *
     * @return array<string, mixed>
     */
    public function labourData(): array
    {
        $data = $this->validated();
        $data['skilled_rate'] = (int) $data['skilled_rate'] * 100;
        $data['unskilled_rate'] = (int) $data['unskilled_rate'] * 100;

        return $data;
    }
}
