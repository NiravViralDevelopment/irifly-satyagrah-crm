<?php

namespace App\Models;

use App\Enums\MaterialCategory;
use App\Enums\MaterialUnit;
use App\Models\Concerns\BelongsToCompany;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Something the group buys for its sites. Shared across projects, so a rate
 * negotiated once is on hand everywhere.
 *
 * @property int $id
 * @property int $company_id
 * @property string $name
 * @property string|null $code
 * @property MaterialUnit $unit
 * @property MaterialCategory $category
 * @property string|null $hsn
 * @property int $rate  paise per unit
 * @property int $reorder_level  thousandths
 * @property string|null $notes
 * @property bool $is_active
 * @property int|null $created_by
 * @property CarbonInterface $created_at
 */
class Material extends Model
{
    use BelongsToCompany;
    use SoftDeletes;

    protected $guarded = ['id', 'company_id'];

    protected function casts(): array
    {
        return [
            'unit' => MaterialUnit::class,
            'category' => MaterialCategory::class,
            'rate' => 'integer',
            'reorder_level' => 'integer',
            'is_active' => 'boolean',
            'created_by' => 'integer',
        ];
    }

    /**
     * @return HasMany<StockMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * Search by name, code or HSN, and narrow by category.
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
                    ->orWhere('code', 'like', $like)
                    ->orWhere('hsn', 'like', $like);
            });
        }

        $query
            ->when($filters['category'] ?? null, fn (Builder $q, string $v) => $q->where('category', $v))
            ->when(($filters['active'] ?? null) === 'no', fn (Builder $q) => $q->where('is_active', false))
            ->when(($filters['active'] ?? null) === 'yes', fn (Builder $q) => $q->where('is_active', true));
    }

    /**
     * @param  Builder<$this>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where($query->getModel()->qualifyColumn('is_active'), true);
    }
}
