<?php

namespace App\Support;

use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\Lead;
use App\Models\Property;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * "Who or what is this about?" search for follow-ups and tasks: leads,
 * customers and listings this person can see, by name, mobile or reference.
 */
final class RecordLookup
{
    /**
     * @param  list<'lead'|'customer'|'property'>  $kinds
     * @return list<array{kind: string, id: int, name: string, mobile: string|null, label: string}>
     */
    public static function search(User $user, string $term, array $kinds, int $limit = 8): array
    {
        $term = trim($term);

        if (mb_strlen($term) < 2) {
            return [];
        }

        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $term).'%';
        $digits = (string) preg_replace('/\D/', '', $term);
        $byNameOrMobile = function (Builder $q) use ($like, $digits): void {
            $q->where('name', 'like', $like);

            if (strlen($digits) >= 4) {
                $q->orWhere('mobile', 'like', '%'.$digits.'%');
            }
        };

        $results = [];

        if (in_array('customer', $kinds, true)) {
            Customer::query()->visibleTo($user)->inProject(CurrentProject::id())->where($byNameOrMobile)->latest('id')->limit($limit)->get()
                ->each(function (Customer $c) use (&$results): void {
                    $results[] = self::describe($c);
                });
        }

        if (in_array('lead', $kinds, true)) {
            Lead::query()->visibleTo($user)->inProject(CurrentProject::id())->where($byNameOrMobile)->latest('id')->limit($limit)->get()
                ->each(function (Lead $l) use (&$results): void {
                    $results[] = self::describe($l);
                });
        }

        if (in_array('property', $kinds, true)) {
            Property::query()->visibleTo($user)->inProject(CurrentProject::id())
                ->where(fn (Builder $q) => $q->where('name', 'like', $like)->orWhere('reference', 'like', $like)->orWhere('project_name', 'like', $like))
                ->latest('id')->limit($limit)->get()
                ->each(function (Property $p) use (&$results): void {
                    $results[] = self::describe($p);
                });
        }

        return $results;
    }

    /**
     * @return array{kind: string, id: int, name: string, mobile: string|null, label: string}|null
     */
    public static function describe(Lead|Customer|Inquiry|Property|null $record): ?array
    {
        return match (true) {
            $record instanceof Lead => ['kind' => 'lead', 'id' => $record->id, 'name' => $record->name, 'mobile' => $record->mobile, 'label' => 'Lead, '.mb_strtolower($record->status->label())],
            $record instanceof Customer => ['kind' => 'customer', 'id' => $record->id, 'name' => $record->name, 'mobile' => $record->mobile, 'label' => 'Customer, '.mb_strtolower($record->type->label())],
            $record instanceof Inquiry => ['kind' => 'inquiry', 'id' => $record->id, 'name' => $record->name, 'mobile' => $record->mobile, 'label' => 'Inquiry '.$record->reference],
            $record instanceof Property => ['kind' => 'property', 'id' => $record->id, 'name' => $record->name, 'mobile' => null, 'label' => 'Listing '.$record->reference],
            default => null,
        };
    }
}
