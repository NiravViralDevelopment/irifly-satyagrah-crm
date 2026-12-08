<?php

namespace App\Models;

use App\Enums\PartyKind;
use App\Models\Concerns\BelongsToCompany;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A contractor who works on site, or a vendor who supplies it.
 *
 * @property int $id
 * @property int $company_id
 * @property PartyKind $kind
 * @property string $name
 * @property string|null $trade
 * @property string|null $contact_person
 * @property string|null $mobile
 * @property string|null $email
 * @property string|null $gstin
 * @property string|null $city
 * @property string|null $address
 * @property string|null $notes
 * @property bool $is_active
 * @property int|null $created_by
 * @property CarbonInterface $created_at
 */
class ConstructionParty extends Model
{
    use BelongsToCompany;
    use SoftDeletes;

    protected $table = 'construction_parties';

    protected $guarded = ['id', 'company_id'];

    protected function casts(): array
    {
        return [
            'kind' => PartyKind::class,
            'is_active' => 'boolean',
            'created_by' => 'integer',
        ];
    }

    /**
     * @return HasMany<ConstructionMilestone, $this>
     */
    public function milestones(): HasMany
    {
        return $this->hasMany(ConstructionMilestone::class, 'contractor_id');
    }

    /**
     * Search by name, trade, contact or city.
     *
     * @param  Builder<$this>  $query
     * @param  array<string, mixed>  $filters
     */
    public function scopeFilter(Builder $query, array $filters): void
    {
        $term = trim((string) ($filters['q'] ?? ''));

        if ($term !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $term).'%';

            $query->where(function (Builder $q) use ($like): void {
                $q->where('name', 'like', $like)
                    ->orWhere('trade', 'like', $like)
                    ->orWhere('contact_person', 'like', $like)
                    ->orWhere('mobile', 'like', $like)
                    ->orWhere('city', 'like', $like);
            });
        }

        $query
            ->when($filters['kind'] ?? null, fn (Builder $q, string $v) => $q->where('kind', $v))
            ->when(($filters['active'] ?? null) === 'yes', fn (Builder $q) => $q->where('is_active', true))
            ->when(($filters['active'] ?? null) === 'no', fn (Builder $q) => $q->where('is_active', false));
    }
}
