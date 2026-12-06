<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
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
        Validator::make($input, [
            ...$this->profileRules(),
            'company_name' => ['nullable', 'string', 'max:150'],
            'password' => $this->passwordRules(),
        ])->validate();

        return DB::transaction(function () use ($input): User {
            $companyName = trim($input['company_name'] ?? '') ?: $input['name']."'s company";

            $company = Company::create([
                'name' => $companyName,
                'slug' => Str::slug($companyName).'-'.Str::lower(Str::random(6)),
                'email' => $input['email'],
                'trial_ends_at' => now()->addDays(14),
            ]);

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
