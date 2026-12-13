<?php

namespace App\Actions\Campaigns;

use App\Enums\BookingStatus;
use App\Enums\CallDirection;
use App\Enums\LeadRating;
use App\Enums\LeadStatus;
use App\Enums\SiteVisitStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

/**
 * What each campaign brought in: leads, hot leads, site visits done, leads
 * converted, and live bookings with their value. A visit or booking counts
 * for a campaign when it is on one of the campaign's leads, or on the
 * customer one of those leads became. Calls are incoming calls to the
 * campaign's own phone number.
 */
final class CampaignStats
{
    /**
     * @param  list<int>  $campaignIds
     * @param  array{0: CarbonInterface, 1: CarbonInterface}|null  $createdBetween  only leads that came in then
     * @return array<int, array{leads: int, hot: int, visits: int, converted: int, bookings: int, bookedValue: int, calls: int}>
     */
    public static function for(array $campaignIds, int $companyId, ?array $createdBetween = null): array
    {
        if ($campaignIds === []) {
            return [];
        }

        $leads = fn (): Builder => DB::table('leads')
            ->where('leads.company_id', $companyId)
            ->whereNull('leads.deleted_at')
            ->whereIn('leads.campaign_id', $campaignIds)
            ->when($createdBetween !== null, fn (Builder $q) => $q->whereBetween('leads.created_at', $createdBetween));

        $count = $hot = $won = $visits = $bookings = $value = $calls = [];

        $rows = $leads()
            ->groupBy('leads.campaign_id')
            ->selectRaw('leads.campaign_id as campaign_id, count(*) as n, sum(case when leads.rating = ? then 1 else 0 end) as hot, sum(case when leads.status = ? then 1 else 0 end) as won', [LeadRating::Hot->value, LeadStatus::Converted->value])
            ->get();

        foreach ($rows as $row) {
            $count[(int) $row->campaign_id] = (int) $row->n;
            $hot[(int) $row->campaign_id] = (int) $row->hot;
            $won[(int) $row->campaign_id] = (int) $row->won;
        }

        $onLead = fn (string $table): \Closure => fn (JoinClause $j) => $j->on("{$table}.lead_id", '=', 'leads.id')
            ->orOn("{$table}.customer_id", '=', 'leads.customer_id');

        $visited = $leads()
            ->join('site_visits', $onLead('site_visits'))
            ->where('site_visits.status', SiteVisitStatus::Done->value)
            ->distinct()
            ->select(['site_visits.id', 'leads.campaign_id']);

        foreach (DB::query()->fromSub($visited, 'v')->groupBy('campaign_id')->selectRaw('campaign_id, count(*) as n')->get() as $row) {
            $visits[(int) $row->campaign_id] = (int) $row->n;
        }

        $booked = $leads()
            ->join('bookings', $onLead('bookings'))
            ->whereNull('bookings.deleted_at')
            ->where('bookings.status', '!=', BookingStatus::Cancelled->value)
            ->distinct()
            ->select(['bookings.id', 'leads.campaign_id', 'bookings.net_value']);

        foreach (DB::query()->fromSub($booked, 'b')->groupBy('campaign_id')->selectRaw('campaign_id, count(*) as n, sum(net_value) as total')->get() as $row) {
            $bookings[(int) $row->campaign_id] = (int) $row->n;
            $value[(int) $row->campaign_id] = (int) $row->total;
        }

        $callRows = DB::table('calls')
            ->where('company_id', $companyId)
            ->where('direction', CallDirection::Inbound->value)
            ->whereIn('campaign_id', $campaignIds)
            ->when($createdBetween !== null, fn (Builder $q) => $q->whereBetween('started_at', $createdBetween))
            ->groupBy('campaign_id')
            ->selectRaw('campaign_id, count(*) as n')
            ->get();

        foreach ($callRows as $row) {
            $calls[(int) $row->campaign_id] = (int) $row->n;
        }

        $out = [];

        foreach ($campaignIds as $id) {
            $out[$id] = [
                'leads' => $count[$id] ?? 0,
                'hot' => $hot[$id] ?? 0,
                'visits' => $visits[$id] ?? 0,
                'converted' => $won[$id] ?? 0,
                'bookings' => $bookings[$id] ?? 0,
                'bookedValue' => $value[$id] ?? 0,
                'calls' => $calls[$id] ?? 0,
            ];
        }

        return $out;
    }

    /**
     * Cost per lead, cost per booking and return, in paise and per cent.
     * Null where there is nothing to divide by.
     *
     * @param  array{leads: int, bookings: int, bookedValue: int}  $stats
     * @return array{costPerLead: int|null, costPerBooking: int|null, roi: int|null}
     */
    public static function ratios(int $spend, array $stats): array
    {
        return [
            'costPerLead' => $spend > 0 && $stats['leads'] > 0 ? intdiv($spend, $stats['leads']) : null,
            'costPerBooking' => $spend > 0 && $stats['bookings'] > 0 ? intdiv($spend, $stats['bookings']) : null,
            // Booked value against spend: 300% means every rupee spent booked three in sales, less the rupee.
            'roi' => $spend > 0 ? (int) round(($stats['bookedValue'] - $spend) * 100 / $spend) : null,
        ];
    }
}
