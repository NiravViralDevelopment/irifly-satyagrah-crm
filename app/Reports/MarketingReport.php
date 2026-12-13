<?php

namespace App\Reports;

use App\Actions\Campaigns\CampaignStats;
use App\Enums\LeadRating;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\SiteVisitStatus;
use App\Models\Campaign;
use App\Models\Lead;
use App\Models\SiteVisit;
use Illuminate\Database\Eloquent\Builder;

/**
 * Where the money and the good leads came from. Lead quality follows the
 * leads that came in during the period: how many were rated hot, warm or
 * cold, visited a site and converted, by source. Campaigns are those that
 * ran or brought leads in the period, with everything they have brought in
 * so far against everything spent on them.
 */
final class MarketingReport
{
    /** @return array<string, mixed> */
    public static function data(ReportContext $ctx): array
    {
        $range = $ctx->range();
        [$from, $to] = $ctx->dates();
        $cohort = fn (): Builder => Lead::query()->visibleTo($ctx->user)->inProject($ctx->projectId)->whereBetween('created_at', $range);

        $ratings = Grouped::pairs($cohort(), 'source', 'rating');
        $won = Grouped::pairs($cohort()->where('status', LeadStatus::Converted), 'source', 'status');
        $visited = [];
        foreach ($cohort()->whereIn('id', SiteVisit::query()->where('status', SiteVisitStatus::Done)->whereNotNull('lead_id')->select('lead_id'))
            ->toBase()->selectRaw('source, count(*) as n')->groupBy('source')->get() as $row) {
            $visited[(string) $row->source] = (int) $row->n;
        }

        $sources = [];
        $all = ['leads' => 0, 'hot' => 0, 'warm' => 0, 'cold' => 0, 'unrated' => 0, 'visited' => 0, 'converted' => 0];

        foreach (LeadSource::cases() as $source) {
            $row = $ratings[$source->value] ?? [];
            $total = array_sum($row);

            if ($total === 0) {
                continue;
            }

            $line = [
                'value' => $source->value,
                'label' => $source->label(),
                'leads' => $total,
                'hot' => $row[LeadRating::Hot->value] ?? 0,
                'warm' => $row[LeadRating::Warm->value] ?? 0,
                'cold' => $row[LeadRating::Cold->value] ?? 0,
                'unrated' => $row[''] ?? 0,
                'visited' => $visited[$source->value] ?? 0,
                'converted' => $won[$source->value][LeadStatus::Converted->value] ?? 0,
            ];

            foreach (array_keys($all) as $k) {
                $all[$k] += $line[$k];
            }

            $line['hotShare'] = Grouped::percent($line['hot'], $total);
            $line['visitRate'] = Grouped::percent($line['visited'], $total);
            $line['conversion'] = Grouped::percent($line['converted'], $total);
            $sources[] = $line;
        }

        usort($sources, fn (array $a, array $b): int => [$b['hotShare'], $b['leads']] <=> [$a['hotShare'], $a['leads']]);

        $campaigns = self::campaigns($ctx, $from, $to);
        $spend = array_sum(array_column($campaigns, 'spend'));

        return [
            'summary' => [
                'leads' => $all['leads'],
                'hotShare' => Grouped::percent($all['hot'], $all['leads']),
                'rated' => $all['leads'] - $all['unrated'],
                'visitRate' => Grouped::percent($all['visited'], $all['leads']),
                'conversion' => Grouped::percent($all['converted'], $all['leads']),
                'campaigns' => count($campaigns),
                'spend' => $spend,
                'bookedValue' => array_sum(array_column($campaigns, 'bookedValue')),
            ],
            'sources' => $sources,
            'campaigns' => $campaigns,
        ];
    }

    /** @return array{headers: list<string>, rows: list<list<string|int>>} */
    public static function campaignsCsv(ReportContext $ctx): array
    {
        [$from, $to] = $ctx->dates();
        $rows = [];

        foreach (self::campaigns($ctx, $from, $to) as $c) {
            $rows[] = [
                Csv::cell($c['name']), $c['code'], $c['source'], $c['isActive'] ? 'Running' : 'Off',
                Csv::rupees($c['spend']), $c['leads'], $c['hot'], $c['visits'], $c['converted'], $c['bookings'],
                Csv::rupees($c['bookedValue']),
                $c['costPerLead'] === null ? '' : Csv::rupees($c['costPerLead']),
                $c['costPerBooking'] === null ? '' : Csv::rupees($c['costPerBooking']),
                $c['roi'] === null ? '' : $c['roi'],
            ];
        }

        return [
            'headers' => ['Campaign', 'Code', 'Source', 'Status', 'Spent (Rs)', 'Leads', 'Hot leads', 'Site visits', 'Converted', 'Bookings',
                'Booked value (Rs)', 'Cost per lead (Rs)', 'Cost per booking (Rs)', 'Return %'],
            'rows' => $rows,
        ];
    }

    /** @return array{headers: list<string>, rows: list<list<string|int>>} */
    public static function qualityCsv(ReportContext $ctx): array
    {
        /** @var list<array{label: string, leads: int, hot: int, warm: int, cold: int, unrated: int, visited: int, converted: int, hotShare: int, visitRate: int, conversion: int}> $sources */
        $sources = self::data($ctx)['sources'];

        return [
            'headers' => ['Source', 'Leads', 'Hot', 'Warm', 'Cold', 'Not rated', 'Visited a site', 'Converted', 'Hot %', 'Visited %', 'Converted %'],
            'rows' => array_map(fn (array $s): array => [
                $s['label'], $s['leads'], $s['hot'], $s['warm'], $s['cold'], $s['unrated'], $s['visited'], $s['converted'],
                $s['hotShare'], $s['visitRate'], $s['conversion'],
            ], $sources),
        ];
    }

    /**
     * Campaigns that ran during the period or brought leads in it, best return first.
     *
     * @return list<array<string, mixed>&array{name: string, code: string, source: string, isActive: bool, spend: int, leads: int, hot: int, visits: int, converted: int, bookings: int, bookedValue: int, costPerLead: int|null, costPerBooking: int|null, roi: int|null}>
     */
    private static function campaigns(ReportContext $ctx, string $from, string $to): array
    {
        $user = $ctx->user;
        $projectId = $ctx->projectId;

        $list = Campaign::query()
            ->withinProjectsOf($user)
            ->when($projectId !== null, fn (Builder $q) => $q->where(fn (Builder $q) => $q->whereNull('project_id')->orWhere('project_id', $projectId)))
            ->where(function (Builder $q) use ($from, $to, $ctx): void {
                $q->where(fn (Builder $q) => $q
                    ->where(fn (Builder $q) => $q->whereNull('starts_on')->orWhereDate('starts_on', '<=', $to))
                    ->where(fn (Builder $q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', $from))
                    ->where(fn (Builder $q) => $q->where('is_active', true)->orWhereNotNull('ends_on')))
                    ->orWhereHas('leads', fn (Builder $l) => $l->whereBetween('created_at', $ctx->range()));
            })
            ->get();

        $stats = CampaignStats::for(array_values(array_map('intval', $list->pluck('id')->all())), (int) $user->company_id);

        $rows = [];
        foreach ($list as $c) {
            $s = $stats[$c->id];
            $rows[] = [
                'id' => $c->id,
                'name' => $c->name,
                'code' => $c->code,
                'source' => $c->source->label(),
                'isActive' => $c->is_active,
                'spend' => $c->spend,
                ...$s,
                ...CampaignStats::ratios($c->spend, $s),
            ];
        }

        usort($rows, fn (array $a, array $b): int => [$b['roi'] ?? PHP_INT_MIN, $b['leads']] <=> [$a['roi'] ?? PHP_INT_MIN, $a['leads']]);

        return $rows;
    }
}
