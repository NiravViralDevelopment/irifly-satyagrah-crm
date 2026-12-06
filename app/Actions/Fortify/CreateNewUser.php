<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\UserRole;
use App\Actions\Platform\StartTrialGroup;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Support\Platform;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Sign-up creates a company workspace with the new user as its owner.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        if (! Platform::signupsOpen()) {
            throw ValidationException::withMessages([
                'email' => 'New sign-ups are closed. Contact Irifly to open an account for your group.',
            ]);
        }

        Validator::make($input, [
            ...$this->profileRules(),
            'company_name' => ['nullable', 'string', 'max:150'],
            'password' => $this->passwordRules(),
        ])->validate();

        return DB::transaction(function () use ($input): User {
            $companyName = trim($input['company_name'] ?? '') ?: $input['name']."'s company";

            $company = app(StartTrialGroup::class)->handle($companyName, $input['email']);

            $user = User::create([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => $input['password'],
            ]);

            $user->forceFill(['company_id' => $company->id, 'role' => UserRole::Owner])->save();

            return $user;
        });
    }
}
