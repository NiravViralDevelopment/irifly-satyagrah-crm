<?php

namespace App\Actions\Leads;

use App\Models\Customer;
use App\Models\Lead;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The same person entered twice. Two leads cannot share a mobile number (the
 * form stops that), so other leads match on email; customer profiles match
 * on mobile, alternate mobile or email. The customer a lead already became
 * is not a duplicate.
 */
final class FindDuplicates
{
    /** @return Collection<int, Lead> */
    public static function leads(Lead $lead): Collection
    {
        if ($lead->email === null || $lead->email === '') {
            return new Collection;
        }

        return Lead::query()->withoutGlobalScopes()
            ->where('company_id', $lead->company_id)
            ->whereNull('deleted_at')
            ->whereKeyNot($lead->id)
            ->whereRaw('lower(email) = ?', [mb_strtolower($lead->email)])
            ->with('assignee')
            ->latest('id')
            ->limit(10)
            ->get();
    }

    /** @return Collection<int, Customer> */
    public static function customers(Lead $lead): Collection
    {
        return Customer::query()->withoutGlobalScopes()
            ->where('company_id', $lead->company_id)
            ->whereNull('deleted_at')
            ->when($lead->customer_id !== null, fn (Builder $q) => $q->whereKeyNot($lead->customer_id))
            ->where(function (Builder $q) use ($lead): void {
                $q->where('mobile', $lead->mobile)->orWhere('alternate_mobile', $lead->mobile);

                if ($lead->email !== null && $lead->email !== '') {
                    $q->orWhereRaw('lower(email) = ?', [mb_strtolower($lead->email)]);
                }
            })
            ->latest('id')
            ->limit(10)
            ->get();
    }

    /**
     * Leads in the list that look like someone else already in the CRM.
     *
     * @param  Builder<Lead>  $query
     */
    public static function scope(Builder $query, int $companyId): void
    {
        $query->where(function (Builder $q) use ($companyId): void {
            $q->whereIn('leads.email', Lead::query()->withoutGlobalScopes()
                ->select('email')
                ->where('company_id', $companyId)
                ->whereNull('deleted_at')
                ->whereNotNull('email')
                ->where('email', '!=', '')
                ->groupBy('email')
                ->havingRaw('count(*) > 1'))
                ->orWhereExists(fn ($sub) => $sub->selectRaw('1')
                    ->from('customers')
                    ->where('customers.company_id', $companyId)
                    ->whereNull('customers.deleted_at')
                    ->where(fn ($m) => $m->whereColumn('customers.mobile', 'leads.mobile')->orWhereColumn('customers.alternate_mobile', 'leads.mobile'))
                    ->where(fn ($m) => $m->whereNull('leads.customer_id')->orWhereColumn('customers.id', '!=', 'leads.customer_id')));
        });
    }

    /** One line for the toast after saving: who this lead might be. */
    public static function warning(Lead $lead): ?string
    {
        $lead2 = self::leads($lead)->first();

        if ($lead2 !== null) {
            return "Possible duplicate: {$lead2->name} has the same email. Merge them from the lead's page.";
        }

        $customer = self::customers($lead)->first();

        return $customer !== null ? "Possible duplicate: {$customer->name} is already a customer with this number or email." : null;
    }
}
