<?php

namespace App\Http\Requests;

use App\Enums\CustomerType;
use App\Enums\LeadSource;
use App\Enums\PreferredContact;
use App\Models\Customer;
use App\Models\User;
use App\Support\IndianInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validation for adding and editing a customer's profile. Mobiles leave as +91XXXXXXXXXX.
 * When adding, an optional first requirement can come with the profile (see RequirementRequest::rulesFor).
 */
class CustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $customer = $this->route('customer');

        return $customer instanceof Customer
            ? $this->user()->can('update', $customer)
            : $this->user()->can('create', Customer::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'mobile' => IndianInput::mobileDigits($this->input('mobile')),
            'alternate_mobile' => IndianInput::mobileDigits($this->input('alternate_mobile')),
            'email' => $this->filled('email') ? strtolower(trim((string) $this->input('email'))) : null,
            'pincode' => $this->filled('pincode') ? preg_replace('/\s+/', '', (string) $this->input('pincode')) : null,
            'assigned_to' => $this->filled('assigned_to') ? $this->input('assigned_to') : null,
            'date_of_birth' => $this->filled('date_of_birth') ? $this->input('date_of_birth') : null,
        ]);

        if ($this->wantsRequirement()) {
            $requirement = (array) $this->input('requirement', []);
            $this->merge(['requirement' => [...$requirement, ...RequirementRequest::normalise($requirement)]]);
        }
    }

    /** Adding a customer can include their first requirement. */
    public function wantsRequirement(): bool
    {
        return ! $this->route('customer') instanceof Customer && $this->boolean('add_requirement');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();

        return [
            'type' => ['required', Rule::enum(CustomerType::class)],
            'name' => ['required', 'string', 'max:150'],
            'mobile' => ['required', 'regex:/^[6-9]\d{9}$/'],
            'alternate_mobile' => ['nullable', 'regex:/^[6-9]\d{9}$/', 'different:mobile'],
            'email' => ['nullable', 'email:rfc', 'max:255'],
            'preferred_contact' => ['required', Rule::enum(PreferredContact::class)],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'regex:/^[1-9]\d{5}$/'],
            'occupation' => ['nullable', 'string', 'max:120'],
            'organisation' => ['nullable', 'string', 'max:150'],
            'date_of_birth' => ['nullable', 'date', 'before:today', 'after:1900-01-01'],
            'source' => ['required', Rule::enum(LeadSource::class)],
            'assigned_to' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('company_id', $user->company_id)->where('is_active', true),
            ],
            'notes' => ['nullable', 'string', 'max:5000'],
            'add_requirement' => ['nullable', 'boolean'],
            ...($this->wantsRequirement()
                ? ['requirement' => ['array'], ...RequirementRequest::rulesFor(
                    $this->input('requirement.budget_from'),
                    $this->input('requirement.area_from'),
                    'requirement.',
                )]
                : []),
        ];
    }

    /**
     * One profile per mobile number in a company, ignoring deleted customers.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('mobile')) {
                    return;
                }

                $customer = $this->route('customer');
                $customerId = $customer instanceof Customer ? $customer->getKey() : null;

                $existing = Customer::query()
                    ->withoutGlobalScopes()
                    ->where('company_id', $this->user()->company_id)
                    ->where('mobile', '+91'.$this->input('mobile'))
                    ->whereNull('deleted_at')
                    ->when($customerId !== null, fn ($q) => $q->whereKeyNot($customerId))
                    ->first(['id', 'name']);

                if ($existing) {
                    $validator->errors()->add('mobile', "{$existing->name} already has this mobile number.");
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'mobile.regex' => 'Enter a 10-digit Indian mobile number.',
            'alternate_mobile.regex' => 'Enter a 10-digit Indian mobile number.',
            'alternate_mobile.different' => 'The alternate number is the same as the main mobile.',
            'pincode.regex' => 'Enter a 6-digit PIN code.',
            'date_of_birth.before' => 'Date of birth must be in the past.',
            'assigned_to.exists' => 'Choose an active member of your team.',
            ...RequirementRequest::messagesFor('requirement.'),
        ];
    }

    /**
     * Validated profile data ready to save.
     *
     * @return array<string, mixed>
     */
    public function customerData(): array
    {
        $data = collect($this->validated())->except(['requirement', 'add_requirement'])->all();
        $data['mobile'] = '+91'.$data['mobile'];
        $data['alternate_mobile'] = $data['alternate_mobile'] ? '+91'.$data['alternate_mobile'] : null;

        if (! $this->user()->canManageLeads()) {
            unset($data['assigned_to']);
        }

        return $data;
    }

    /**
     * The first requirement, ready to save, or null.
     *
     * @return array<string, mixed>|null
     */
    public function requirementData(): ?array
    {
        if (! $this->wantsRequirement()) {
            return null;
        }

        $requirement = (array) $this->validated('requirement', []);
        unset($requirement['status']);

        return RequirementRequest::toStorage($requirement);
    }
}
