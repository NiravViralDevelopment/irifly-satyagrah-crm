<?php

namespace App\Http\Requests;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\PropertyCategory;
use App\Models\Lead;
use App\Models\User;
use App\Support\IndianInput;
use App\Support\ProjectField;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validation for creating and editing a lead. Budgets arrive in rupees as
 * typed ("2,50,000") and leave in paise. Mobile numbers leave as +91XXXXXXXXXX.
 */
class LeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        $lead = $this->route('lead');

        return $lead instanceof Lead
            ? $this->user()->can('update', $lead)
            : $this->user()->can('create', Lead::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'mobile' => IndianInput::mobileDigits($this->input('mobile')),
            'budget_from' => IndianInput::rupees($this->input('budget_from')),
            'budget_to' => IndianInput::rupees($this->input('budget_to')),
            'email' => $this->filled('email') ? strtolower(trim((string) $this->input('email'))) : null,
            'next_follow_up_at' => $this->filled('next_follow_up_at')
                ? IndianInput::localDateTime((string) $this->input('next_follow_up_at'), $this->timezone())
                : null,
            'assigned_to' => $this->filled('assigned_to') ? $this->input('assigned_to') : null,
            'property_category' => $this->filled('property_category') ? $this->input('property_category') : null,
            'property_id' => $this->filled('property_id') ? $this->input('property_id') : null,
            'campaign_id' => $this->filled('campaign_id') ? $this->input('campaign_id') : null,
            ...ProjectField::prepare($this, ! $this->route('lead') instanceof Lead),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();
        $lead = $this->route('lead');

        return [
            'name' => ['required', 'string', 'max:150'],
            'mobile' => ['required', 'regex:/^[6-9]\d{9}$/'],
            'email' => ['nullable', 'email:rfc', 'max:255'],
            'interested_property' => ['nullable', 'string', 'max:255'],
            'property_id' => [
                'nullable',
                'integer',
                Rule::exists('properties', 'id')->where('company_id', $user->company_id)->whereNull('deleted_at'),
            ],
            'project_id' => ProjectField::rules($user),
            'campaign_id' => ['nullable', 'integer', Rule::exists('campaigns', 'id')->where('company_id', $user->company_id)],
            'budget_from' => ['nullable', 'integer', 'min:0', 'max:100000000000'],
            'budget_to' => array_filter(['nullable', 'integer', 'min:0', 'max:100000000000', is_int($this->input('budget_from')) ? 'gte:budget_from' : null]),
            'preferred_location' => ['nullable', 'string', 'max:150'],
            'property_category' => ['nullable', Rule::enum(PropertyCategory::class)],
            'source' => ['required', Rule::enum(LeadSource::class)],
            'status' => [$lead instanceof Lead ? 'sometimes' : 'nullable', Rule::enum(LeadStatus::class)],
            'lost_reason' => ['nullable', 'required_if:status,lost', 'string', 'max:255'],
            'assigned_to' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('company_id', $user->company_id)->where('is_active', true),
            ],
            'next_follow_up_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * Duplicate check on the stored form (+91XXXXXXXXXX), within the company, ignoring deleted leads.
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

                $lead = $this->route('lead');
                $leadId = $lead instanceof Lead ? $lead->getKey() : null;

                $exists = Lead::query()
                    ->withoutGlobalScopes()
                    ->where('company_id', $this->user()->company_id)
                    ->where('mobile', '+91'.$this->input('mobile'))
                    ->whereNull('deleted_at')
                    ->when($leadId !== null, fn ($q) => $q->whereKeyNot($leadId))
                    ->exists();

                if ($exists) {
                    $validator->errors()->add('mobile', 'A lead with this mobile number already exists.');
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
            'budget_to.gte' => 'Budget to must be the same as or more than budget from.',
            'lost_reason.required_if' => 'Add a reason when marking a lead as lost.',
            'assigned_to.exists' => 'Choose an active member of your team.',
            'property_id.exists' => 'Choose one of your listings.',
            'campaign_id.exists' => 'Choose one of your campaigns.',
            'project_id.exists' => ProjectField::MESSAGE,
        ];
    }

    /**
     * Validated data ready to save: mobile in E.164, budgets in paise.
     *
     * @return array<string, mixed>
     */
    public function leadData(): array
    {
        $data = $this->validated();
        $data['mobile'] = '+91'.$data['mobile'];

        foreach (['budget_from', 'budget_to'] as $key) {
            if (array_key_exists($key, $data) && $data[$key] !== null) {
                $data[$key] = (int) $data[$key] * 100;
            }
        }

        if (! $this->user()->canManageLeads()) {
            unset($data['assigned_to']);
        }

        if (array_key_exists('next_follow_up_at', $data) && $data['next_follow_up_at'] !== null) {
            $data['next_follow_up_at'] = Carbon::parse($data['next_follow_up_at']);
        }

        return $data;
    }

    private function timezone(): string
    {
        return $this->user()?->company->timezone ?? 'Asia/Kolkata';
    }
}
