<?php

namespace App\Models;

use App\Actions\StoreProfileImage;
use App\Enums\UserRole;
use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property CarbonInterface|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property CarbonInterface|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property int|null $company_id
 * @property UserRole|null $role
 * @property string|null $phone
 * @property string|null $avatar_path
 * @property-read string|null $avatar  the profile photo's URL
 * @property bool $is_active
 * @property CarbonInterface|null $last_login_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token', 'avatar_path'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @var array<string, mixed> Per-request lookups, not saved. */
    private array $runtimeCache = [];

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /** The profile photo's URL travels with the user to every page (Inertia's auth.user.avatar). */
    protected $appends = ['avatar'];

    /** @return Attribute<string|null, never> */
    protected function avatar(): Attribute
    {
        return Attribute::get(fn (): ?string => StoreProfileImage::url($this->avatar_path));
    }

    /** Matches the column default, so new models are active before they are reloaded. */
    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'company_id' => 'integer',
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'is_super_admin' => 'boolean',
            'last_login_at' => 'datetime',
            /* @chisel-2fa */
            'two_factor_confirmed_at' => 'datetime',
            /* @end-chisel-2fa */
        ];
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Leads assigned to this person.
     *
     * @return HasMany<Lead, $this>
     */
    public function assignedLeads(): HasMany
    {
        return $this->hasMany(Lead::class, 'assigned_to');
    }

    public function canManageLeads(): bool
    {
        return $this->role?->canManageLeads() ?? false;
    }

    /** A platform admin at Irifly. Super admins belong to no group. */
    public function isSuperAdmin(): bool
    {
        return (bool) $this->is_super_admin;
    }

    /**
     * Projects this person is limited to.
     *
     * @return BelongsToMany<Project, $this>
     */
    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class);
    }

    /**
     * The project ids this person is limited to, or null when they see every project.
     * Owners and admins always see every project; others do unless limited to some.
     *
     * @return list<int>|null
     */
    public function restrictedProjectIds(): ?array
    {
        if ($this->role?->canManageTeam() ?? false) {
            return null;
        }

        if (! array_key_exists('restricted_project_ids', $this->runtimeCache)) {
            $ids = $this->projects()->pluck('projects.id')->map(fn ($id): int => (int) $id)->all();
            $this->runtimeCache['restricted_project_ids'] = $ids === [] ? null : $ids;
        }

        return $this->runtimeCache['restricted_project_ids'];
    }

    public function forgetProjectAccess(): void
    {
        unset($this->runtimeCache['restricted_project_ids']);
    }

    public function canManageTeam(): bool
    {
        return $this->role?->canManageTeam() ?? false;
    }

    public function canManageConstruction(): bool
    {
        return $this->role?->canManageConstruction() ?? false;
    }

    /** "Arjun Kapoor" -> "AK" */
    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $first = mb_substr($parts[0] ?? '', 0, 1);
        $last = count($parts) > 1 ? mb_substr((string) end($parts), 0, 1) : '';

        return mb_strtoupper($first.$last);
    }

    /**
     * Active people in the same company as the given user.
     *
     * @param  Builder<User>  $query
     */
    public function scopeTeammatesOf(Builder $query, User $user): void
    {
        $query->where('company_id', $user->company_id)->where('is_active', true);
    }
}
