<?php

namespace App\Http\Requests;

use App\Enums\InquiryStatus;
use App\Enums\LeadSource;
use App\Enums\PropertyCategory;
use App\Enums\PropertyType;
use App\Enums\RequirementIntent;
use App\Models\Inquiry;
use App\Models\User;
use App\Support\IndianInput;
use App\Support\ProjectField;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Recording or editing an inquiry. The mobile number is fixed once recorded,
 * because it decides which customer or lead the inquiry belongs to.
 */
class InquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $inquiry = $this->route('inquiry');

        return $inquiry instanceof Inquiry
            ? $this->user()->can('update', $inquiry)
            : $this->user()->can('create', Inquiry::class);
    }

    protected function prepareForValidation(): void
    {
        $blank = fn (string $key) => $this->filled($key) ? $this->input($key) : null;
        $timezone = $this->user()?->company?->timezone ?? 'Asia/Kolkata';

        $this->merge([
            'name' => trim((string) $this->input('name')),
            'mobile' => IndianInput::mobileDigits($this->input('mobile')),
            'email' => $this->filled('email') ? strtolower(trim((string) $this->input('email'))) : null,
            'received_at' => $this->filled('received_at')
                ? IndianInput::localDateTime((string) $this->input('received_at'), $timezone)
                : null,
            'budget_from' => IndianInput::rupees($this->input('budget_from')),
            'budget_to' => IndianInput::rupees($this->input('budget_to')),
            ...collect(['property_id', 'intent', 'property_category', 'property_type', 'bedrooms', 'assigned_to', 'status'])
                ->mapWithKeys(fn (string $k): array => [$k => $blank($k)])->all(),
            ...ProjectField::prepare($this, ! $this->route('inquiry') instanceof Inquiry),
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
            ...self::rulesFor((int) $user->company_id, $this->route('inquiry') instanceof Inquiry, $this->input('budget_from')),
            'project_id' => ProjectField::rules($user),
        ];
    }

    /**
     * Shared with the CSV import.
     *
     * @return array<string, mixed>
     */
    public static function rulesFor(int $companyId, bool $updating, mixed $budgetFrom): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'mobile' => $updating ? ['prohibited'] : ['required', 'regex:/^[6-9]\d{9}$/'],
            'email' => ['nullable', 'email:rfc', 'max:255'],
            'channel' => ['required', Rule::enum(LeadSource::class)],
            'received_at' => ['nullable', 'date', 'before_or_equal:'.Carbon::now()->addMinutes(5)->toIso8601String()],
            'message' => ['nullable', 'string', 'max:5000'],
            'property_id' => [
                'nullable',
                'integer',
                Rule::exists('properties', 'id')->where('company_id', $companyId)->whereNull('deleted_at'),
            ],
            'intent' => ['nullable', Rule::enum(RequirementIntent::class)],
            'property_category' => ['nullable', Rule::enum(PropertyCategory::class)],
            'property_type' => ['nullable', Rule::enum(PropertyType::class)],
            'bedrooms' => ['nullable', 'integer', 'min:1', 'max:20'],
            'budget_from' => ['nullable', 'integer', 'min:0', 'max:100000000000'],
            'budget_to' => array_filter(['nullable', 'integer', 'min:0', 'max:100000000000', is_int($budgetFrom) ? 'gte:budget_from' : null]),
            'locations' => ['nullable', 'string', 'max:255'],
            // Status changes go through the status panel, which records them.
            'status' => $updating ? ['prohibited'] : ['nullable', Rule::enum(InquiryStatus::class)],
            'assigned_to' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('company_id', $companyId)->where('is_active', true),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return self::messagesFor();
    }

    /**
     * @return array<string, string>
     */
    public static function messagesFor(): array
    {
        return [
            'project_id.exists' => ProjectField::MESSAGE,
            'mobile.regex' => 'Enter a 10-digit Indian mobile number.',
            'mobile.prohibited' => 'The mobile number cannot be changed after an inquiry is recorded.',
            'received_at.before_or_equal' => 'The time received cannot be in the future.',
            'budget_to.gte' => 'The upper amount must be the same as or more than the lower amount.',
            'property_id.exists' => 'Choose one of your listings.',
            'assigned_to.exists' => 'Choose an active member of your team.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function inquiryData(): array
    {
        return self::toStorage($this->validated(), $this->user());
    }

    /**
     * Mobile in E.164 and money in paise.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function toStorage(array $data, User $user): array
    {
        if (isset($data['mobile'])) {
            $data['mobile'] = '+91'.$data['mobile'];
        }

        foreach (['budget_from', 'budget_to'] as $key) {
            if (isset($data[$key])) {
                $data[$key] = (int) $data[$key] * 100;
            }
        }

        if (! $user->canManageLeads()) {
            unset($data['assigned_to']);
        }

        return $data;
    }
}
