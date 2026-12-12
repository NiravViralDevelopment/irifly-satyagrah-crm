<?php

namespace App\Http\Requests;

use App\Models\SiteVisit;
use App\Models\User;
use App\Support\IndianInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Planning or moving a site visit. Times arrive as the group's local time
 * ("2026-12-14T11:00") and leave in UTC.
 */
class SiteVisitRequest extends FormRequest
{
    public function authorize(): bool
    {
        $visit = $this->route('siteVisit');

        return $visit instanceof SiteVisit ? $this->user()->can('update', $visit) : $this->user()->company_id !== null;
    }

    protected function prepareForValidation(): void
    {
        $timezone = $this->user()?->company->timezone ?? 'Asia/Kolkata';

        $this->merge([
            'scheduled_at' => $this->filled('scheduled_at') ? IndianInput::localDateTime((string) $this->input('scheduled_at'), $timezone) : null,
            'assigned_to' => $this->filled('assigned_to') ? $this->input('assigned_to') : null,
            'property_id' => $this->filled('property_id') ? $this->input('property_id') : null,
            'visitors' => $this->filled('visitors') ? $this->input('visitors') : null,
            'pickup' => $this->boolean('pickup'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();
        $creating = ! $this->route('siteVisit') instanceof SiteVisit;

        return [
            'subject_type' => $creating ? ['required', Rule::in(['lead', 'customer'])] : ['prohibited'],
            'subject_id' => $creating ? ['required', 'integer'] : ['prohibited'],
            'scheduled_at' => ['required', 'date', 'after:'.Carbon::now()->subYear()->toIso8601String()],
            'property_id' => ['nullable', 'integer', Rule::exists('properties', 'id')->where('company_id', $user->company_id)->whereNull('deleted_at')],
            'assigned_to' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('company_id', $user->company_id)->where('is_active', true),
            ],
            'visitors' => ['nullable', 'integer', 'min:1', 'max:50'],
            'pickup' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'scheduled_at.required' => 'Choose a date and time for the visit.',
            'scheduled_at.date' => 'Choose a date and time for the visit.',
            'subject_id.required' => 'Choose who is visiting.',
            'property_id.exists' => 'Choose a listing from your properties.',
            'assigned_to.exists' => 'Choose an active member of your team.',
            'visitors.max' => 'Up to 50 people can be recorded for one visit.',
        ];
    }

    public function scheduledAt(): Carbon
    {
        return Carbon::parse($this->validated('scheduled_at'));
    }

    /**
     * @return array{property_id: int|null, assigned_to: int|null, visitors: int|null, pickup: bool, notes: string|null}
     */
    public function details(): array
    {
        $data = $this->validated();

        return [
            'property_id' => isset($data['property_id']) ? (int) $data['property_id'] : null,
            'assigned_to' => isset($data['assigned_to']) ? (int) $data['assigned_to'] : null,
            'visitors' => isset($data['visitors']) ? (int) $data['visitors'] : null,
            'pickup' => (bool) ($data['pickup'] ?? false),
            'notes' => $data['notes'] ?? null,
        ];
    }
}
