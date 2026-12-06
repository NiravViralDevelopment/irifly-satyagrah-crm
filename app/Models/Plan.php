<?php

namespace App\Models;

use App\Enums\BillingCycle;
use App\Enums\Module;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A subscription plan the super admin manages: price, limits and modules.
 *
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string|null $description
 * @property int $monthly_price  paise, before GST
 * @property int|null $yearly_price  paise, before GST
 * @property int $user_limit
 * @property int|null $project_limit  null = unlimited
 * @property list<string> $modules
 * @property bool $is_active
 * @property bool $is_public
 * @property int $sort_order
 */
class Plan extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'monthly_price' => 'integer',
            'yearly_price' => 'integer',
            'user_limit' => 'integer',
            'project_limit' => 'integer',
            'modules' => 'array',
            'is_active' => 'boolean',
            'is_public' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return HasMany<Company, $this>
     */
    public function companies(): HasMany
    {
        return $this->hasMany(Company::class);
    }

    public function includes(Module $module): bool
    {
        return in_array($module->value, $this->modules ?? [], true);
    }

    /** Price for one billing period, before GST, or null when the plan is not sold that way. */
    public function priceFor(BillingCycle $cycle): ?int
    {
        return $cycle === BillingCycle::Monthly ? $this->monthly_price : $this->yearly_price;
    }

    /** What a month costs on average, for MRR. */
    public function monthlyEquivalent(BillingCycle $cycle): int
    {
        $price = $this->priceFor($cycle) ?? $this->monthly_price;

        return $cycle === BillingCycle::Yearly ? intdiv($price, 12) : $price;
    }
}
