<?php

namespace App\Models;

use App\Actions\StoreProfileImage;
use App\Enums\BillingCycle;
use App\Enums\GroupStatus;
use App\Enums\Module;
use App\Support\Subscription;
use Carbon\CarbonInterface;
use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A group: one client of the Irifly platform (a tenant), such as "Bhavya Group".
 * Everything a group owns carries its company_id. A group can run several projects.
 *
 * @property int $id
 * @property string $name
 * @property string|null $logo_path
 * @property string $slug
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $city
 * @property int|null $plan_id
 * @property BillingCycle $billing_cycle
 * @property GroupStatus $status
 * @property string $timezone
 * @property CarbonInterface|null $current_period_ends_at
 * @property int $extra_users
 * @property array<string, bool>|null $module_overrides
 * @property string|null $contact_name
 * @property string|null $address
 * @property string|null $status_reason
 * @property string|null $admin_notes
 * @property bool $daily_sales_report managers get the evening email
 * @property bool $is_demo a sample-data group, allowed demo integrations
 * @property CarbonInterface $created_at
 */
class Company extends Model
{
    /** The group's logo, or null. */
    public function logoUrl(): ?string
    {
        return StoreProfileImage::url($this->logo_path);
    }

    /** @use HasFactory<CompanyFactory> */
    use HasFactory;

    protected $fillable = [
        'name', 'slug', 'phone', 'email', 'city', 'status', 'timezone',
        'contact_name', 'address',
    ];

    protected $attributes = [
        'billing_cycle' => 'monthly',
        'status' => 'pending',
        'timezone' => 'Asia/Kolkata',
        'extra_users' => 0,
    ];

    protected function casts(): array
    {
        return [
            'plan_id' => 'integer',
            'billing_cycle' => BillingCycle::class,
            'status' => GroupStatus::class,
            'current_period_ends_at' => 'datetime',
            'extra_users' => 'integer',
            'module_overrides' => 'array',
            'daily_sales_report' => 'boolean',
            'is_demo' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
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

    /**
     * @return HasMany<Project, $this>
     */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function subscription(): Subscription
    {
        return Subscription::for($this);
    }

    /**
     * The modules this group can use: its plan's, plus any switched on, minus any switched off.
     *
     * @return list<Module>
     */
    public function modules(): array
    {
        $overrides = $this->module_overrides ?? [];

        return array_values(array_filter(
            Module::cases(),
            fn (Module $m): bool => $overrides[$m->value] ?? ($this->plan?->includes($m) ?? false),
        ));
    }

    public function hasModule(Module $module): bool
    {
        return in_array($module, $this->modules(), true);
    }

    /** Active users allowed: the plan's limit plus extra users the super admin added. */
    public function userLimit(): int
    {
        return ($this->plan->user_limit ?? 5) + $this->extra_users;
    }

    /** Projects allowed, or null for no limit. */
    public function projectLimit(): ?int
    {
        return $this->plan?->project_limit;
    }

    public function activeUserCount(): int
    {
        return $this->users()->where('is_active', true)->count();
    }

    public function hasFreeSeat(): bool
    {
        return $this->activeUserCount() < $this->userLimit();
    }

    public function canAddProject(): bool
    {
        $limit = $this->projectLimit();

        return $limit === null || Project::withoutGlobalScopes()->where('company_id', $this->id)->whereNull('deleted_at')->count() < $limit;
    }
}
