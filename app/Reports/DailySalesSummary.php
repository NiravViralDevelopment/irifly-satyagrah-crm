<?php

namespace App\Reports;

use App\Enums\ActivityType;
use App\Enums\BookingStatus;
use App\Enums\CallDirection;
use App\Enums\CallStatus;
use App\Enums\FollowUpStatus;
use App\Enums\LeadRating;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\Module;
use App\Enums\ReceiptStatus;
use App\Enums\SiteVisitStatus;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Call;
use App\Models\Company;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\SiteVisit;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One group's day in numbers, for the evening email to its managers: leads
 * in and how good they look, visits, conversions, bookings and money
 * received, calls, and who did best. Runs without anyone signed in, so every
 * query names the group.
 */
final class DailySalesSummary
{
    /** @return array<string, mixed> */
    public static function for(Company $company, CarbonImmutable $day): array
    {
        $tz = $company->timezone ?: 'Asia/Kolkata';
        $start = $day->setTimezone($tz)->startOfDay();
        $range = [$start->utc(), $start->endOfDay()->utc()];
        $date = $start->toDateString();
        $has = fn (Module $m): bool => $company->hasModule($m);

        /**
         * @template TModel of Model
         *
         * @param  class-string<TModel>  $model
         * @return Builder<TModel>
         */
        $q = fn (string $model): Builder => $model::query()->withoutGlobalScopes()->where('company_id', $company->id);

        $newLeads = $q(Lead::class)->whereNull('deleted_at')->whereBetween('created_at', $range);
        $bySource = [];
        foreach ((clone $newLeads)->toBase()->selectRaw('source, count(*) as n')->groupBy('source')->orderByDesc('n')->limit(3)->get() as $row) {
            $bySource[] = ['label' => LeadSource::tryFrom((string) $row->source)?->label() ?? 'Other', 'count' => (int) $row->n];
        }

        $converted = $q(Lead::class)->whereNull('deleted_at')->where('status', LeadStatus::Converted)->whereBetween('converted_at', $range);
        $lost = $q(LeadActivity::class)->where('type', ActivityType::StatusChanged)->where('meta->to', LeadStatus::Lost->value)
            ->whereBetween('created_at', $range)->distinct()->count('lead_id');

        $numbers = [
            'newLeads' => (clone $newLeads)->count(),
            'hotLeads' => (clone $newLeads)->where('rating', LeadRating::Hot)->count(),
            'unassigned' => (clone $newLeads)->whereNull('assigned_to')->count(),
            'converted' => (clone $converted)->count(),
            'lost' => $lost,
            'sources' => $bySource,
            'visitsDone' => null,
            'visitsTomorrow' => null,
            'bookings' => null,
            'bookedValue' => null,
            'received' => null,
            'callsMade' => null,
            'callsMissed' => null,
            'followUpsDone' => null,
            'followUpsOverdue' => null,
        ];

        if ($has(Module::SiteVisits)) {
            $numbers['visitsDone'] = $q(SiteVisit::class)->where('status', SiteVisitStatus::Done)->whereBetween('completed_at', $range)->count();
            $numbers['visitsTomorrow'] = $q(SiteVisit::class)->where('status', SiteVisitStatus::Scheduled)
                ->whereBetween('scheduled_at', [$start->addDay()->utc(), $start->addDay()->endOfDay()->utc()])->count();
        }

        $top = null;

        if ($has(Module::Deals)) {
            $bookings = $q(Booking::class)->whereNull('deleted_at')->where('status', '!=', BookingStatus::Cancelled)->whereDate('booked_on', $date);
            $numbers['bookings'] = (clone $bookings)->count();
            $numbers['bookedValue'] = (int) (clone $bookings)->sum('net_value');
            $numbers['received'] = (int) $q(BookingPayment::class)->where('status', ReceiptStatus::Cleared)->whereDate('paid_on', $date)->sum('amount');

            $best = (clone $bookings)->whereNotNull('assigned_to')->toBase()
                ->selectRaw('assigned_to, count(*) as n, sum(net_value) as total')->groupBy('assigned_to')->orderByDesc('total')->first();

            if ($best !== null) {
                $top = ['name' => User::query()->whereKey((int) $best->assigned_to)->value('name'), 'what' => self::plural((int) $best->n, 'booking')];
            }
        }

        if ($top === null && $numbers['converted'] > 0) {
            $best = (clone $converted)->whereNotNull('assigned_to')->toBase()
                ->selectRaw('assigned_to, count(*) as n')->groupBy('assigned_to')->orderByDesc('n')->first();

            if ($best !== null) {
                $top = ['name' => User::query()->whereKey((int) $best->assigned_to)->value('name'), 'what' => self::plural((int) $best->n, 'lead').' converted'];
            }
        }

        if ($has(Module::Telephony)) {
            $calls = $q(Call::class)->whereBetween('created_at', $range);
            $numbers['callsMade'] = (clone $calls)->where('direction', CallDirection::Outbound)->where('status', CallStatus::Completed)->count();
            $numbers['callsMissed'] = (clone $calls)->where('direction', CallDirection::Inbound)->whereIn('status', [CallStatus::Missed, CallStatus::NoAnswer])->count();
        }

        if ($has(Module::FollowUps)) {
            $numbers['followUpsDone'] = $q(FollowUp::class)->where('status', FollowUpStatus::Done)->whereBetween('completed_at', $range)->count();
            $numbers['followUpsOverdue'] = FollowUp::query()->withoutGlobalScopes()->where('company_id', $company->id)
                ->where('status', FollowUpStatus::Pending)->where('due_at', '<', $start->utc())->withLiveSubject()->count();
        }

        return $numbers + ['date' => $date, 'top' => $top];
    }

    /**
     * A day with nothing to report: no leads in, nothing converted, no visit, no booking and no money.
     *
     * @param  array<string, mixed>  $n
     */
    public static function isQuiet(array $n): bool
    {
        foreach (['newLeads', 'converted', 'lost', 'visitsDone', 'bookings', 'received', 'callsMade', 'followUpsDone'] as $k) {
            if (($n[$k] ?? 0) > 0) {
                return false;
            }
        }

        return true;
    }

    private static function plural(int $n, string $word): string
    {
        return $n === 1 ? "1 {$word}" : "{$n} {$word}s";
    }
}
