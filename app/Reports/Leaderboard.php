<?php

namespace App\Reports;

use App\Enums\ActivityType;
use App\Enums\CallStatus;
use App\Enums\LeadStatus;
use App\Enums\Module;
use App\Enums\SiteVisitStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Call;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\SiteVisit;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * The sales leaderboard: everyone in the group ranked on one measure for the
 * period, so the whole team sees the same table. Measures for modules the
 * plan lacks are left out.
 */
final class Leaderboard
{
    /** Measure => label, in the order the tabs show them. */
    public const MEASURES = [
        'value' => 'Sales value',
        'bookings' => 'Bookings',
        'converted' => 'Converted',
        'visits' => 'Site visits',
        'worked' => 'Leads worked',
        'calls' => 'Calls',
    ];

    /** Timeline entries that are not someone working the lead. */
    private const NOT_WORK = [ActivityType::Created, ActivityType::Imported, ActivityType::Assigned, ActivityType::WebEnquiry, ActivityType::AdLead, ActivityType::Merged];

    /**
     * @return list<string> the measures this group's plan has
     */
    public static function measures(User $user): array
    {
        $company = $user->company;
        $has = fn (Module $m): bool => (bool) $company?->hasModule($m);

        return array_values(array_filter(array_keys(self::MEASURES), fn (string $m): bool => match ($m) {
            'value', 'bookings' => $has(Module::Deals),
            'visits' => $has(Module::SiteVisits),
            'calls' => $has(Module::Telephony),
            default => true,
        }));
    }

    /** @return array<string, mixed> */
    public static function data(ReportContext $ctx, string $by): array
    {
        $measures = self::measures($ctx->user);
        $by = in_array($by, $measures, true) ? $by : $measures[0];
        $range = $ctx->range();
        [$from, $to] = $ctx->dates();
        $pid = $ctx->projectId;

        $assigned = self::count(Lead::query()->inProject($pid)->whereBetween('created_at', $range), 'assigned_to');
        $converted = self::count(Lead::query()->inProject($pid)->where('status', LeadStatus::Converted)->whereBetween('converted_at', $range), 'assigned_to');

        $worked = [];
        foreach (LeadActivity::query()
            ->whereBetween('created_at', $range)
            ->whereNotNull('user_id')
            ->whereNotIn('type', self::NOT_WORK)
            ->when($pid !== null, fn (Builder $q) => $q->whereIn('lead_id', Lead::query()->inProject($pid)->select('id')))
            ->toBase()->selectRaw('user_id, count(distinct lead_id) as n')->groupBy('user_id')->get() as $row) {
            $worked[(int) $row->user_id] = (int) $row->n;
        }

        $visits = in_array('visits', $measures, true)
            ? self::count(SiteVisit::query()->inProject($pid)->where('status', SiteVisitStatus::Done)->whereBetween('completed_at', $range), 'assigned_to')
            : [];
        $calls = in_array('calls', $measures, true)
            ? self::count(Call::query()->inProject($pid)->where('status', CallStatus::Completed)->whereBetween('created_at', $range), 'user_id')
            : [];
        $sales = in_array('value', $measures, true)
            ? Grouped::by(Booking::query()->inProject($pid)->live()->datedBetween('booked_on', $from, $to)->whereNotNull('assigned_to'), 'assigned_to', 'net_value')
            : [];

        $rows = [];
        foreach (User::query()->where('company_id', $ctx->user->company_id)->where('is_active', true)->orderBy('name')->get() as $p) {
            $row = [
                'id' => $p->id,
                'name' => $p->name,
                'initials' => $p->initials(),
                'avatar' => $p->avatar,
                'role' => $p->role?->label(),
                'isYou' => $p->id === $ctx->user->id,
                'leads' => $assigned[$p->id] ?? 0,
                'worked' => $worked[$p->id] ?? 0,
                'visits' => $visits[$p->id] ?? 0,
                'calls' => $calls[$p->id] ?? 0,
                'converted' => $converted[$p->id] ?? 0,
                'bookings' => $sales[$p->id]['n'] ?? 0,
                'value' => $sales[$p->id]['total'] ?? 0,
            ];
            $row['conversion'] = Grouped::percent($row['converted'], $row['leads']);

            // Owners and admins who sold nothing and worked no leads stay off the board.
            if (array_sum(array_intersect_key($row, array_flip(['leads', 'worked', 'visits', 'calls', 'converted', 'bookings']))) === 0 && $p->role !== UserRole::Agent) {
                continue;
            }

            $rows[] = $row;
        }

        usort($rows, fn (array $a, array $b): int => [$b[$by], $b['value'], $b['converted'], $b['worked']] <=> [$a[$by], $a['value'], $a['converted'], $a['worked']]);

        // Equal scores share a place: 1, 2, 2, 4.
        $rank = 0;
        $previous = null;
        foreach ($rows as $i => $row) {
            if ($previous === null || $row[$by] !== $previous) {
                $rank = $i + 1;
                $previous = $row[$by];
            }
            $rows[$i]['rank'] = $row[$by] > 0 ? $rank : null;
        }

        return [
            'by' => $by,
            'measures' => array_map(fn (string $m): array => ['value' => $m, 'label' => self::MEASURES[$m]], $measures),
            'people' => $rows,
            'totals' => [
                'leads' => array_sum(array_column($rows, 'leads')),
                'converted' => array_sum(array_column($rows, 'converted')),
                'visits' => array_sum(array_column($rows, 'visits')),
                'bookings' => array_sum(array_column($rows, 'bookings')),
                'value' => array_sum(array_column($rows, 'value')),
            ],
        ];
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @param  literal-string  $column
     * @return array<int, int>
     */
    private static function count(Builder $query, string $column): array
    {
        $out = [];
        foreach (Grouped::by($query->whereNotNull($column), $column) as $id => $g) {
            $out[(int) $id] = $g['n'];
        }

        return $out;
    }
}
