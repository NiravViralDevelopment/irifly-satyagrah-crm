<?php

namespace App\Http\Requests;

use App\Enums\PaymentMode;
use App\Enums\SiteExpenseCategory;
use App\Models\User;
use App\Support\CurrentCompany;
use App\Support\IndianInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Money spent on site. Amounts come in as rupees and are kept in paise. */
class SiteExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->canManageConstruction();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'amount' => IndianInput::rupees($this->input('amount')),
            ...collect(['milestone_id', 'party_id', 'paid_mode', 'bill_number', 'notes'])
                ->mapWithKeys(fn (string $k): array => [$k => $this->filled($k) ? $this->input($k) : null])
                ->all(),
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
            'milestone_id' => ['nullable', 'integer', $inCompany('construction_milestones')],
            'party_id' => ['nullable', 'integer', $inCompany('construction_parties')->whereNull('deleted_at')],
            'category' => ['required', Rule::enum(SiteExpenseCategory::class)],
            'title' => ['required', 'string', 'max:160'],
            'amount' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'spent_on' => ['required', 'date', 'before_or_equal:'.CurrentCompany::today()],
            'paid_mode' => ['nullable', Rule::enum(PaymentMode::class)],
            'bill_number' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.required' => 'Enter what was spent.',
            'amount.integer' => 'Enter the amount in rupees, such as 45,000.',
            'spent_on.before_or_equal' => 'An expense cannot be dated in the future.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function expenseData(): array
    {
        $data = $this->validated();
        $data['amount'] = (int) $data['amount'] * 100;

        return $data;
    }
}
