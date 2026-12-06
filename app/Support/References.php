<?php

namespace App\Support;

use App\Models\Company;
use Illuminate\Database\Eloquent\Model;

/**
 * Human-friendly numbers per company: P-0001 for listings, INQ-0001 for inquiries.
 * Call inside a database transaction: the company row is locked so two people
 * saving at the same moment get different numbers.
 */
final class References
{
    /**
     * @param  class-string<Model>  $model  a model with company_id and reference columns
     */
    public static function next(string $model, int $companyId, string $prefix): string
    {
        Company::query()->whereKey($companyId)->lockForUpdate()->first();

        $n = $model::withoutGlobalScopes()->where('company_id', $companyId)->count() + 1;

        do {
            $reference = $prefix.'-'.str_pad((string) $n, 4, '0', STR_PAD_LEFT);
            $taken = $model::withoutGlobalScopes()->where('company_id', $companyId)->where('reference', $reference)->exists();
            $n++;
        } while ($taken);

        return $reference;
    }
}
