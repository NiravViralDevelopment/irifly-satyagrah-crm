<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\IndianInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Adding someone to the company (POST) or editing their name, phone and role (PATCH).
 */
class TeamMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('user');

        return $target instanceof User
            ? $this->user()->can('update', $target)
            : $this->user()->can('create', User::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'email' => strtolower(trim((string) $this->input('email'))),
            'phone' => IndianInput::mobileDigits($this->input('phone')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $creating = ! $this->route('user') instanceof User;
        $roles = array_map(fn (UserRole $r): string => $r->value, $this->user()->role?->assignableRoles() ?? []);

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => $creating
                ? ['required', 'email', 'max:255', Rule::unique('users', 'email')]
                : ['prohibited'],
            'phone' => ['nullable', 'regex:/^[6-9]\d{9}$/'],
            'role' => ['required', Rule::in($roles)],
            'password' => $creating
                ? ['required', 'string', 'confirmed', Password::defaults()]
                : ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'Someone already uses this email in Irifly. Use another email.',
            'phone.regex' => 'Enter a 10-digit Indian mobile number.',
            'role.in' => 'Choose a role you are allowed to give.',
        ];
    }

    public function phoneE164(): ?string
    {
        $phone = $this->validated('phone');

        return $phone ? '+91'.$phone : null;
    }
}
