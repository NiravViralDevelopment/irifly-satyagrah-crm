<?php

namespace App\Actions\Platform;

use App\Enums\GroupStatus;
use App\Models\Company;
use App\Models\Plan;
use Illuminate\Support\Str;

/**
 * A group created by someone signing up themselves (when Irifly allows it).
 * There is no free trial: the owner lands on Subscription and pays first.
 */
final class StartGroup
{
    public function handle(string $name, ?string $email): Company
    {
        $plan = Plan::query()->where('is_active', true)->where('is_public', true)->orderBy('sort_order')->first()
            ?? Plan::query()->orderBy('sort_order')->first();

        $company = new Company([
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'email' => $email,
            'status' => GroupStatus::Pending,
        ]);
        $company->plan_id = $plan?->id;
        $company->save();

        return $company;
    }
}
