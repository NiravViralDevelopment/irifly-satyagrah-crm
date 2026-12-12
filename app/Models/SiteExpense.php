<?php

namespace App\Models;

use App\Enums\PaymentMode;
use App\Enums\SiteExpenseCategory;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToProject;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Money spent on a site, with its bill.
 *
 * @property int $id
 * @property int $company_id
 * @property int $project_id
 * @property int|null $milestone_id
 * @property int|null $party_id
 * @property string $reference
 * @property SiteExpenseCategory $category
 * @property string $title
 * @property int $amount  paise
 * @property CarbonInterface $spent_on
 * @property PaymentMode|null $paid_mode
 * @property string|null $bill_number
 * @property string|null $notes
 * @property int|null $created_by
 * @property CarbonInterface $created_at
 */
class SiteExpense extends Model
{
    use BelongsToCompany;
    use BelongsToProject;
    use SoftDeletes;

    protected $guarded = ['id', 'company_id', 'reference'];

    protected function casts(): array
    {
        return [
            'project_id' => 'integer',
            'milestone_id' => 'integer',
            'party_id' => 'integer',
            'category' => SiteExpenseCategory::class,
            'amount' => 'integer',
            'spent_on' => 'date',
            'paid_mode' => PaymentMode::class,
            'created_by' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<ConstructionParty, $this>
     */
    public function party(): BelongsTo
    {
        return $this->belongsTo(ConstructionParty::class, 'party_id');
    }

    /**
     * @return BelongsTo<ConstructionMilestone, $this>
     */
    public function milestone(): BelongsTo
    {
        return $this->belongsTo(ConstructionMilestone::class, 'milestone_id');
    }

    /**
     * Search by title, bill number or reference, and narrow by category.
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
                $q->where('title', 'like', $like)
                    ->orWhere('reference', 'like', $like)
                    ->orWhere('bill_number', 'like', $like);
            });
        }

        $query
            ->when($filters['category'] ?? null, fn (Builder $q, string $v) => $q->where('category', $v))
            ->when($filters['party_id'] ?? null, fn (Builder $q, string $v) => $q->where('party_id', (int) $v))
            ->when($filters['from'] ?? null, fn (Builder $q, string $v) => $q->whereDate('spent_on', '>=', $v))
            ->when($filters['to'] ?? null, fn (Builder $q, string $v) => $q->whereDate('spent_on', '<=', $v));
    }
}
