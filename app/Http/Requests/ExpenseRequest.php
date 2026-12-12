<?php

namespace App\Http\Requests;

use App\Enums\ExpenseCategory;
use App\Enums\PaymentMode;
use App\Models\Expense;
use App\Models\User;
use App\Support\IndianInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

/** A business expense. Amounts come in as rupees and are kept in paise. */
class ExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $expense = $this->route('expense');

        return $expense instanceof Expense ? $this->user()->can('update', $expense) : $this->user()->company_id !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'amount' => IndianInput::rupees($this->input('amount')),
            'remove_receipt' => $this->boolean('remove_receipt'),
            ...collect(['project_id', 'paid_to', 'paid_mode', 'bill_number', 'notes'])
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

        return [
            'project_id' => ['nullable', 'integer', Rule::exists('projects', 'id')->where('company_id', $user->company_id)->whereNull('deleted_at')],
            'category' => ['required', Rule::enum(ExpenseCategory::class)],
            'title' => ['required', 'string', 'max:160'],
            'paid_to' => ['nullable', 'string', 'max:160'],
            'amount' => ['required', 'integer', 'min:1', 'max:99999999999'],
            'spent_on' => ['required', 'date', 'before_or_equal:'.now($user->company->timezone ?? 'Asia/Kolkata')->toDateString(), 'after:2000-01-01'],
            'paid_mode' => ['nullable', Rule::enum(PaymentMode::class)],
            'bill_number' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'receipt' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'remove_receipt' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Say what the money was spent on.',
            'amount.required' => 'Enter the amount.',
            'amount.integer' => 'Enter the amount in rupees, such as 12,500.',
            'amount.min' => 'Enter the amount in rupees, such as 12,500.',
            'spent_on.before_or_equal' => 'An expense cannot be dated in the future.',
            'receipt.mimes' => 'Upload the bill as a PDF or a photo (JPG, PNG or WebP).',
            'receipt.max' => 'The bill must be 5 MB or smaller.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function expenseData(): array
    {
        $data = collect($this->validated())->except(['receipt', 'remove_receipt'])->all();
        $data['amount'] = (int) $data['amount'] * 100;

        return $data;
    }

    public function receipt(): ?UploadedFile
    {
        $file = $this->file('receipt');

        return $file instanceof UploadedFile ? $file : null;
    }
}
