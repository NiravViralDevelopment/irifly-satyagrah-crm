<?php

namespace App\Models\Concerns;

use App\Models\Company;
use App\Support\CurrentCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Every company-owned model uses this trait. Queries are limited to the
 * signed-in user's company, and new rows are stamped with it.
 */
trait BelongsToCompany
{
    public static function bootBelongsToCompany(): void
    {
        static::addGlobalScope('company', function (Builder $query): void {
            $companyId = CurrentCompany::id();

            if ($companyId !== null) {
                $query->where($query->getModel()->qualifyColumn('company_id'), $companyId);
            }
        });

        static::creating(function (Model $model): void {
            if (! $model->getAttribute('company_id')) {
                $model->setAttribute('company_id', CurrentCompany::id());
            }

            if (! $model->getAttribute('company_id')) {
                throw new LogicException(class_basename($model).' cannot be saved without a company.');
            }
        });

        static::updating(function (Model $model): void {
            if ($model->isDirty('company_id') && $model->getOriginal('company_id') !== null) {
                throw new LogicException('A record cannot move to another company.');
            }
        });
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
