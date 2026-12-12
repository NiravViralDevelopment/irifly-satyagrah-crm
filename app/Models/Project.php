<?php

namespace App\Models;

use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Models\Concerns\BelongsToCompany;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\CarbonInterface;

/**
 * A project or site inside a group, such as "Bhavya Villa".
 *
 * @property int $id
 * @property int $company_id
 * @property string $name
 * @property string|null $code
 * @property ProjectType $type
 * @property ProjectStatus $status
 * @property string|null $locality
 * @property string|null $city
 * @property string|null $address
 * @property string|null $rera_number
 * @property int|null $total_units
 * @property CarbonInterface|null $possession_date
 * @property string|null $description
 * @property int|null $created_by
 */
class Project extends Model
{
    use BelongsToCompany;

    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $guarded = ['id', 'company_id'];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'type' => ProjectType::class,
            'status' => ProjectStatus::class,
            'total_units' => 'integer',
            'possession_date' => 'date',
        ];
    }

    /**
     * People limited to this project (owners and admins always see every project).
     *
     * @return BelongsToMany<User, $this>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    /**
     * @return HasMany<Lead, $this>
     */
    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    /**
     * @return HasMany<Property, $this>
     */
    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }

    /**
     * @return HasMany<Inquiry, $this>
     */
    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Projects this user may work in.
     *
     * @param  Builder<Project>  $query
     */
    public function scopeAccessibleTo(Builder $query, User $user): void
    {
        $ids = $user->restrictedProjectIds();

        if ($ids !== null) {
            $query->whereIn('id', $ids);
        }
    }
}
