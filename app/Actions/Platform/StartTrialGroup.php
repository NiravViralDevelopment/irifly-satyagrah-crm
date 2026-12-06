<?php

namespace App\Actions\Platform;

use App\Enums\GroupStatus;
use App\Models\Company;
use App\Models\Plan;
use App\Support\Platform;
use Illuminate\Support\Str;

/** A group created by someone signing up themselves: a free trial on the trial plan. */
final class StartTrialGroup
{
    public function handle(string $name, ?string $email): Company
    {
        $plan = Plan::query()->where('code', Platform::get('trial_plan'))->first()
            ?? Plan::query()->orderBy('sort_order')->first();

        $company = new Company([
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'email' => $email,
            'status' => GroupStatus::Trial,
            'trial_ends_at' => now()->addDays(Platform::trialDays()),
        ]);
        $company->plan_id = $plan?->id;
        $company->save();

        return $company;
    }
}
