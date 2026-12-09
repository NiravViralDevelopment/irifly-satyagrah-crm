<?php

namespace App\Reports;

use App\Enums\ListingType;
use App\Enums\PropertyStatus;
use App\Models\Property;
use App\Support\ProjectNames;

/**
 * Units by project and status, as they stand today. Values are listed prices
 * of units for sale; rentals are counted but not valued, since their price
 * is a monthly rent.
 */
final class InventoryReport
{
    /** @return array<string, mixed> */
    public static function data(ReportContext $ctx): array
    {
        $units = Property::query()->visibleTo($ctx->user)->inProject($ctx->projectId)
            ->toBase()
            ->selectRaw('project_id, status, listing_type, count(*) as n, coalesce(sum(price), 0) as v')
            ->groupBy('project_id', 'status', 'listing_type')
            ->get();

        $keys = [...array_map(fn (PropertyStatus $s): string => $s->value, PropertyStatus::cases()), 'total', 'availableValue', 'soldValue'];

        /** @var array<int, array<string, int>> $counts */
        $counts = [];
        /** @var array<int, string> $names */
        $names = [];

        foreach ($units as $row) {
            $key = $row->project_id === null ? 0 : (int) $row->project_id;
            $names[$key] ??= $key === 0 ? 'No project' : (ProjectNames::ref($key)['name'] ?? 'Removed project');
            $counts[$key] ??= array_fill_keys($keys, 0);

            $n = (int) $row->n;
            $value = (int) $row->v;
            $status = (string) $row->status;
            $forSale = (string) $row->listing_type === ListingType::Sell->value;

            $counts[$key]['total'] += $n;

            if (array_key_exists($status, $counts[$key])) {
                $counts[$key][$status] += $n;
            }

            if ($forSale && $status === PropertyStatus::Available->value) {
                $counts[$key]['availableValue'] += $value;
            }

            if ($forSale && in_array($status, [PropertyStatus::Sold->value, PropertyStatus::Booked->value], true)) {
                $counts[$key]['soldValue'] += $value;
            }
        }

        asort($names);

        $rows = [];
        $totals = array_fill_keys($keys, 0);

        foreach ($names as $key => $name) {
            $rows[] = ['name' => $name, ...$counts[$key]];

            foreach ($counts[$key] as $k => $v) {
                $totals[$k] += $v;
            }
        }

        return [
            'statuses' => array_map(fn (PropertyStatus $s): array => ['value' => $s->value, 'label' => $s->label()], PropertyStatus::cases()),
            'projects' => $rows,
            'totals' => ['name' => 'All projects', ...$totals],
        ];
    }

    /** @return array{headers: list<string>, rows: list<list<string|int>>} */
    public static function csv(ReportContext $ctx): array
    {
        $data = self::data($ctx);
        $statuses = PropertyStatus::cases();

        /** @var list<array<string, string|int>> $rows */
        $rows = $data['projects'];
        /** @var array<string, string|int> $totals */
        $totals = $data['totals'];
        $projects = [...$rows, $totals];

        $out = [];
        foreach ($projects as $p) {
            $row = [(string) $p['name'], (int) $p['total']];
            foreach ($statuses as $s) {
                $row[] = (int) $p[$s->value];
            }
            $row[] = Csv::rupees((int) $p['availableValue']);
            $row[] = Csv::rupees((int) $p['soldValue']);
            $out[] = $row;
        }

        return [
            'headers' => ['Project', 'Units', ...array_map(fn (PropertyStatus $s): string => $s->label(), $statuses), 'Unsold stock, listed (Rs)', 'Booked and sold, listed (Rs)'],
            'rows' => $out,
        ];
    }
}
