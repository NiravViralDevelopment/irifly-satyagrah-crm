<?php

namespace Database\Seeders\Demo;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * A sales team for a demo group: one manager and three agents. They exist so
 * leads, sales and reports have people behind them. Each gets a long random
 * password nobody knows, so none of them can be signed in to; the owner can
 * reset one from Team if a second login is ever wanted.
 */
final class DemoTeamSeeder
{
    /** name, role, email local part */
    private const PEOPLE = [
        ['Neha Joshi', UserRole::Manager, 'neha.joshi'],
        ['Arjun Rao', UserRole::Agent, 'arjun.rao'],
        ['Sneha Kulkarni', UserRole::Agent, 'sneha.kulkarni'],
        ['Vikram Iyer', UserRole::Agent, 'vikram.iyer'],
    ];

    /**
     * @return array{added: int, team: list<User>}
     */
    public function run(Company $company, User $owner): array
    {
        $team = fn () => User::query()
            ->where('company_id', $company->id)
            ->where('is_active', true)
            ->whereKeyNot($owner->id)
            ->whereIn('role', [UserRole::Manager->value, UserRole::Agent->value])
            ->orderBy('id')
            ->get()
            ->all();

        if (count($team()) >= 3) {
            return ['added' => 0, 'team' => array_values($team())];
        }

        $added = 0;

        foreach (self::PEOPLE as [$name, $role, $local]) {
            if (User::query()->where('company_id', $company->id)->where('name', $name)->exists()) {
                continue;
            }

            $email = "{$local}@demo.irifly.com";

            if (User::query()->where('email', $email)->exists()) {
                $email = "{$local}.{$company->id}@demo.irifly.com";
            }

            $user = new User;
            $user->forceFill([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make(Str::random(48)),
                'company_id' => $company->id,
                'role' => $role,
                'is_active' => true,
                'email_verified_at' => now(),
            ])->save();

            $added++;
        }

        return ['added' => $added, 'team' => array_values($team())];
    }
}
