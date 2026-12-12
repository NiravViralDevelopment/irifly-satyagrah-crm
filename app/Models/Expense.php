<?php

namespace App\Models;

use App\Enums\ExpenseCategory;
use App\Enums\ExpenseStatus;
use App\Enums\PaymentMode;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToProject;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Money the business spent outside the construction site. Amount in paise.
 *
 * @property int $id
 * @property int $company_id
 * @property int|null $project_id
 * @property string $reference
 * @property CarbonInterface $spent_on
 * @property ExpenseCategory $category
 * @property string $title
 * @property string|null $paid_to
 * @property int $amount
 * @property PaymentMode|null $paid_mode
 * @property string|null $bill_number
 * @property string|null $notes
 * @property ExpenseStatus $status
 * @property string|null $review_note
 * @property int|null $reviewed_by
 * @property CarbonInterface|null $reviewed_at
 * @property string|null $receipt_path
 * @property string|null $receipt_name
 * @property string|null $receipt_mime
 * @property int|null $created_by
 */
class Expense extends Model
{
    use BelongsToCompany;
    use BelongsToProject;
    use SoftDeletes;

    protected $guarded = ['id', 'company_id'];

    protected function casts(): array
    {
        return [
            'company_id' => 'integer',
            'project_id' => 'integer',
            'amount' => 'integer',
            'reviewed_by' => 'integer',
            'created_by' => 'integer',
            'spent_on' => 'date',
            'reviewed_at' => 'datetime',
            'category' => ExpenseCategory::class,
            'status' => ExpenseStatus::class,
            'paid_mode' => PaymentMode::class,
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Managers and above see every expense; sales agents their own claims.
     *
     * @param  Builder<Expense>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->withinProjectsOf($user);

        if (! $user->canManageLeads()) {
            $query->where('created_by', $user->id);
        }
    }

    /**
     * Search and narrow from the expenses page. Dates are Y-m-d.
     *
     * @param  Builder<Expense>  $query
     * @param  array<string, mixed>  $filters
     */
    public function scopeFilter(Builder $query, array $filters): void
    {
        $term = trim((string) ($filters['q'] ?? ''));

        if ($term !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $term).'%';
            $query->where(fn (Builder $q) => $q->where('title', 'like', $like)->orWhere('paid_to', 'like', $like)
                ->orWhere('reference', 'like', $like)->orWhere('bill_number', 'like', $like));
        }

        $query->when($filters['category'] ?? null, fn (Builder $q, string $c) => $q->where('category', $c))
            ->when($filters['status'] ?? null, fn (Builder $q, string $s) => $q->where('status', $s))
            ->when($filters['from'] ?? null, fn (Builder $q, string $d) => $q->whereDate('spent_on', '>=', $d))
            ->when($filters['to'] ?? null, fn (Builder $q, string $d) => $q->whereDate('spent_on', '<=', $d));
    }
}
