<?php

namespace App\Http\Requests;

use App\Enums\BookingStatus;
use App\Enums\PaymentMode;
use App\Models\Booking;
use App\Models\User;
use App\Support\CurrentCompany;
use App\Support\IndianInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Recording or editing a sale. Money comes in as rupees and is kept in paise. */
class BookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $booking = $this->route('booking');

        return $booking instanceof Booking
            ? $this->user()->can('update', $booking)
            : $this->user()->can('create', Booking::class);
    }

    protected function prepareForValidation(): void
    {
        $blank = fn (string $key) => $this->filled($key) ? $this->input($key) : null;

        $this->merge([
            'agreement_value' => IndianInput::rupees($this->input('agreement_value')),
            'discount' => IndianInput::rupees($this->input('discount')) ?? 0,
            'other_charges' => IndianInput::rupees($this->input('other_charges')) ?? 0,
            'token_amount' => IndianInput::rupees($this->input('token_amount')),
            ...collect([
                'lead_id', 'discount_reason', 'token_paid_on', 'token_mode', 'token_reference',
                'agreement_on', 'agreement_number', 'registered_on', 'notes', 'assigned_to',
            ])->mapWithKeys(fn (string $k): array => [$k => $blank($k)])->all(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();
        $booking = $this->route('booking');
        $company = Rule::exists('customers', 'id')->where('company_id', $user->company_id)->whereNull('deleted_at');

        return [
            'property_id' => [
                'required', 'integer',
                Rule::exists('properties', 'id')->where('company_id', $user->company_id)->whereNull('deleted_at'),
                // One live sale per unit, so two agents cannot sell the same flat.
                Rule::unique('bookings', 'property_id')
                    ->where(fn ($q) => $q->where('status', '!=', BookingStatus::Cancelled->value)->whereNull('deleted_at'))
                    ->ignore($booking instanceof Booking ? $booking->id : null),
            ],
            'customer_id' => ['required', 'integer', $company],
            'lead_id' => ['nullable', 'integer', Rule::exists('leads', 'id')->where('company_id', $user->company_id)->whereNull('deleted_at')],
            'status' => ['required', Rule::enum(BookingStatus::class)],
            'booked_on' => ['required', 'date', 'before_or_equal:'.CurrentCompany::today()],

            'agreement_value' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'discount' => ['required', 'integer', 'min:0', 'lte:agreement_value'],
            'discount_reason' => ['nullable', 'string', 'max:160', 'required_with:discount_reason'],
            'other_charges' => ['required', 'integer', 'min:0', 'max:999999999999'],

            'token_amount' => ['nullable', 'integer', 'min:1', 'max:999999999999'],
            'token_paid_on' => ['nullable', 'date', 'before_or_equal:'.CurrentCompany::today(), 'required_with:token_amount'],
            'token_mode' => ['nullable', Rule::enum(PaymentMode::class), 'required_with:token_amount'],
            'token_reference' => ['nullable', 'string', 'max:80'],

            'agreement_on' => ['nullable', 'date', 'after_or_equal:booked_on'],
            'agreement_number' => ['nullable', 'string', 'max:80'],
            'registered_on' => ['nullable', 'date', 'after_or_equal:booked_on'],

            'notes' => ['nullable', 'string', 'max:2000'],
            'assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')->where('company_id', $user->company_id)->where('is_active', true)],
        ];
    }

    /**
     * Validated data ready to save: money in paise.
     *
     * @return array<string, mixed>
     */
    public function bookingData(): array
    {
        $data = $this->validated();

        foreach (['agreement_value', 'discount', 'other_charges', 'token_amount'] as $key) {
            if (isset($data[$key])) {
                $data[$key] = (int) $data[$key] * 100;
            }
        }

        if (! $this->user()->canManageLeads()) {
            unset($data['assigned_to']);
        }

        return $data;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'property_id.unique' => 'This unit is already sold or booked. Cancel that sale first.',
            'discount.lte' => 'The discount cannot be more than the agreement value.',
            'token_paid_on.required_with' => 'Say when the token was paid.',
            'token_mode.required_with' => 'Say how the token was paid.',
            'booked_on.before_or_equal' => 'A sale cannot be dated in the future.',
        ];
    }
}
