<?php

namespace App\Reports;

use App\Enums\ActivityType;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Models\LeadActivity;
use Illuminate\Database\Eloquent\Builder;

/**
 * Where leads came from and how they turned out. Sources and the pipeline
 * follow the leads that came in during the period (a cohort); conversions
 * and losses count what happened during the period, whenever the lead came in.
 */
final class LeadsReport
{
    /** @return array<string, mixed> */
    public static function data(ReportContext $ctx): array
    {
        $range = $ctx->range();
        $cohort = self::base($ctx)->whereBetween('created_at', $range);
        $pairs = Grouped::pairs(clone $cohort, 'source', 'status');

        $converted = self::base($ctx)->where('status', LeadStatus::Converted)->whereBetween('converted_at', $range);
        $convertedCount = (clone $converted)->count();
        $lostIds = self::lostIds($ctx, $range);
        $lostCount = count($lostIds);

        $days = [];
        foreach ((clone $converted)->get(['id', 'created_at', 'converted_at']) as $lead) {
            if ($lead->converted_at !== null) {
                $days[] = max(0, (int) $lead->created_at->diffInDays($lead->converted_at));
            }
        }

        $sources = [];
        foreach (LeadSource::cases() as $source) {
            $row = $pairs[$source->value] ?? [];
            $total = array_sum($row);

            if ($total === 0) {
                continue;
            }

            $won = $row[LeadStatus::Converted->value] ?? 0;
            $lost = $row[LeadStatus::Lost->value] ?? 0;
            $sources[] = [
                'value' => $source->value,
                'label' => $source->label(),
                'leads' => $total,
                'open' => $total - $won - $lost,
                'converted' => $won,
                'lost' => $lost,
                'conversion' => Grouped::percent($won, $total),
            ];
        }

        usort($sources, fn (array $a, array $b): int => $b['leads'] <=> $a['leads']);

        $byStatus = [];
        foreach ($pairs as $statuses) {
            foreach ($statuses as $status => $n) {
                $byStatus[$status] = ($byStatus[$status] ?? 0) + $n;
            }
        }

        $pipeline = array_map(fn (LeadStatus $s): array => [
            'value' => $s->value,
            'label' => $s->label(),
            'count' => $byStatus[$s->value] ?? 0,
        ], LeadStatus::cases());

        $reasons = [];
        if ($lostIds !== []) {
            foreach (Lead::query()->whereIn('id', $lostIds)->pluck('lost_reason') as $reason) {
                $text = trim((string) $reason);
                $key = $text === '' ? 'No reason given' : mb_strtoupper(mb_substr($text, 0, 1)).mb_substr($text, 1);
                $reasons[$key] = ($reasons[$key] ?? 0) + 1;
            }
            arsort($reasons);
        }

        $newLeads = (clone $cohort)->count();

        return [
            'summary' => [
                'newLeads' => $newLeads,
                'previousNewLeads' => self::base($ctx)->whereBetween('created_at', $ctx->previousRange())->count(),
                'converted' => $convertedCount,
                'lost' => $lostCount,
                'winRate' => Grouped::percent($convertedCount, $convertedCount + $lostCount),
                'daysToConvert' => $days === [] ? null : (int) round(array_sum($days) / count($days)),
            ],
            'sources' => $sources,
            'pipeline' => $pipeline,
            'lostReasons' => array_map(
                fn (int|string $label, int $n): array => ['label' => (string) $label, 'count' => $n],
                array_keys(array_slice($reasons, 0, 8, true)),
                array_values(array_slice($reasons, 0, 8, true)),
            ),
        ];
    }

    /** @return array{headers: list<string>, rows: list<list<string|int>>} */
    public static function csv(ReportContext $ctx): array
    {
        $data = self::data($ctx);

        /** @var list<array{label: string, leads: int, open: int, converted: int, lost: int, conversion: int}> $sources */
        $sources = $data['sources'];

        return [
            'headers' => ['Source', 'Leads', 'Still open', 'Converted', 'Lost', 'Converted %'],
            'rows' => array_map(fn (array $s): array => [$s['label'], $s['leads'], $s['open'], $s['converted'], $s['lost'], $s['conversion']], $sources),
        ];
    }

    /** @return Builder<Lead> */
    private static function base(ReportContext $ctx): Builder
    {
        return Lead::query()->visibleTo($ctx->user)->inProject($ctx->projectId);
    }

    /**
     * Leads marked lost during the period, whenever they came in.
     *
     * @param  array{0: mixed, 1: mixed}  $range
     * @return list<int>
     */
    private static function lostIds(ReportContext $ctx, array $range): array
    {
        return array_values(array_map('intval', LeadActivity::query()
            ->where('type', ActivityType::StatusChanged)
            ->where('meta->to', LeadStatus::Lost->value)
            ->whereBetween('created_at', $range)
            ->whereIn('lead_id', self::base($ctx)->select('leads.id'))
            ->distinct()
            ->pluck('lead_id')
            ->all()));
    }
}
