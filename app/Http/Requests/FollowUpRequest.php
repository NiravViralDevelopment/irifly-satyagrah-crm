<?php

namespace App\Http\Requests;

use App\Enums\FollowUpType;
use App\Models\FollowUp;
use App\Models\User;
use App\Support\IndianInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Planning or moving a follow-up. Times arrive as the group's local time
 * ("2026-12-08T10:30") and leave in UTC.
 */
class FollowUpRequest extends FormRequest
{
    public function authorize(): bool
    {
        $followUp = $this->route('followUp');

        return $followUp instanceof FollowUp ? $this->user()->can('update', $followUp) : $this->user()->company_id !== null;
    }

    protected function prepareForValidation(): void
    {
        $timezone = $this->user()?->company?->timezone ?? 'Asia/Kolkata';

        $this->merge([
            'due_at' => $this->filled('due_at') ? IndianInput::localDateTime((string) $this->input('due_at'), $timezone) : null,
            'assigned_to' => $this->filled('assigned_to') ? $this->input('assigned_to') : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();
        $creating = ! $this->route('followUp') instanceof FollowUp;

        return [
            'subject_type' => $creating ? ['required', Rule::in(['lead', 'customer', 'inquiry'])] : ['prohibited'],
            'subject_id' => $creating ? ['required', 'integer'] : ['prohibited'],
            'type' => ['required', Rule::enum(FollowUpType::class)],
            'due_at' => ['required', 'date', 'after:'.Carbon::now()->subYear()->toIso8601String()],
            'assigned_to' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('company_id', $user->company_id)->where('is_active', true),
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'due_at.required' => 'Choose a date and time.',
            'due_at.date' => 'Choose a date and time.',
            'assigned_to.exists' => 'Choose an active member of your team.',
            'subject_id.required' => 'Choose who to follow up with.',
        ];
    }

    public function dueAt(): Carbon
    {
        return Carbon::parse($this->validated('due_at'));
    }
}
