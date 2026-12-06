<?php

namespace App\Models;

use App\Enums\Plan;
use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A subscribing business (broker, agency, builder). Every record belongs to one.
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $city
 * @property Plan|null $plan
 * @property string $status
 * @property string $timezone
 * @property Carbon|null $trial_ends_at
 */
#[Fillable(['name', 'slug', 'phone', 'email', 'city', 'plan', 'status', 'timezone', 'trial_ends_at'])]
class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'plan' => Plan::class,
            'trial_ends_at' => 'datetime',
        ];
    }

    /** Active users allowed on the company's plan. */
    public function userLimit(): int
    {
        return ($this->plan ?? Plan::Starter)->userLimit();
    }

    public function activeUserCount(): int
    {
        return $this->users()->where('is_active', true)->count();
    }

    public function hasFreeSeat(): bool
    {
        return $this->activeUserCount() < $this->userLimit();
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return HasMany<Lead, $this>
     */
    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }
}
