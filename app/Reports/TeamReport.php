<?php

namespace App\Reports;

use App\Enums\FollowUpStatus;
use App\Enums\LeadStatus;
use App\Enums\Module;
use App\Enums\TaskStatus;
use App\Models\Booking;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * What each person did in the period. Managers see the whole team; everyone
 * else sees their own row. Columns appear only for modules on the plan.
 */
final class TeamReport
{
    /** @return array<string, mixed> */
    public static function data(ReportContext $ctx): array
    {
        $company = $ctx->user->company;
        $has = [
            'followUps' => (bool) $company?->hasModule(Module::FollowUps),
            'tasks' => (bool) $company?->hasModule(Module::Tasks),
            'sales' => (bool) $company?->hasModule(Module::Deals),
        ];

        $range = $ctx->range();
        [$from, $to] = $ctx->dates();
        $startOfToday = CarbonImmutable::parse($ctx->today, $ctx->timezone)->startOfDay()->utc();
        $pid = $ctx->projectId;
        $user = $ctx->user;

        $leads = fn (): Builder => Lead::query()->visibleTo($user)->inProject($pid);
        $newLeads = self::count($leads()->whereBetween('created_at', $range), 'assigned_to');
        $converted = self::count($leads()->where('status', LeadStatus::Converted)->whereBetween('converted_at', $range), 'assigned_to');
        $open = self::count($leads()->whereNotIn('status', [LeadStatus::Converted, LeadStatus::Lost]), 'assigned_to');

        $followUps = fn (): Builder => FollowUp::query()->visibleTo($user)->inProject($pid);
        $done = $has['followUps'] ? self::count($followUps()->where('status', FollowUpStatus::Done)->whereBetween('completed_at', $range), 'completed_by') : [];
        $late = $has['followUps'] ? self::count($followUps()->where('status', FollowUpStatus::Pending)->where('due_at', '<', $startOfToday), 'assigned_to') : [];

        $tasksDone = $has['tasks']
            ? self::count(Task::query()->visibleTo($user)->inProject($pid)->where('status', TaskStatus::Done)->whereBetween('completed_at', $range), 'completed_by')
            : [];

        $sales = $has['sales']
            ? Grouped::by(Booking::query()->visibleTo($user)->inProject($pid)->live()->datedBetween('booked_on', $from, $to), 'assigned_to', 'net_value')
            : [];

        $people = User::query()->where('company_id', $user->company_id)->where('is_active', true)
            ->when(! $user->canManageLeads(), fn (Builder $q) => $q->whereKey($user->id))
            ->orderBy('name')->get();

        $rows = [];
        foreach ($people as $p) {
            $rows[] = [
                'id' => $p->id,
                'name' => $p->name,
                'role' => $p->role?->label(),
                'isYou' => $p->id === $user->id,
                'newLeads' => $newLeads[$p->id] ?? 0,
                'converted' => $converted[$p->id] ?? 0,
                'openLeads' => $open[$p->id] ?? 0,
                'followUpsDone' => $done[$p->id] ?? 0,
                'followUpsLate' => $late[$p->id] ?? 0,
                'tasksDone' => $tasksDone[$p->id] ?? 0,
                'sales' => $sales[$p->id]['n'] ?? 0,
                'salesValue' => $sales[$p->id]['total'] ?? 0,
            ];
        }

        usort($rows, fn (array $a, array $b): int => [$b['salesValue'], $b['converted'], $b['newLeads']] <=> [$a['salesValue'], $a['converted'], $a['newLeads']]);

        return ['has' => $has, 'people' => $rows];
    }

    /** @return array{headers: list<string>, rows: list<list<string|int>>} */
    public static function csv(ReportContext $ctx): array
    {
        $data = self::data($ctx);

        /** @var array{followUps: bool, tasks: bool, sales: bool} $has */
        $has = $data['has'];
        /** @var list<array{name: string, role: string|null, newLeads: int, converted: int, openLeads: int, followUpsDone: int, followUpsLate: int, tasksDone: int, sales: int, salesValue: int}> $people */
        $people = $data['people'];

        $headers = ['Name', 'Role', 'New leads', 'Converted', 'Open leads now'];
        if ($has['followUps']) {
            array_push($headers, 'Follow-ups done', 'Follow-ups overdue now');
        }
        if ($has['tasks']) {
            $headers[] = 'Tasks done';
        }
        if ($has['sales']) {
            array_push($headers, 'Sales booked', 'Sales value (Rs)');
        }

        $rows = [];
        foreach ($people as $p) {
            $row = [$p['name'], (string) $p['role'], $p['newLeads'], $p['converted'], $p['openLeads']];
            if ($has['followUps']) {
                array_push($row, $p['followUpsDone'], $p['followUpsLate']);
            }
            if ($has['tasks']) {
                $row[] = $p['tasksDone'];
            }
            if ($has['sales']) {
                array_push($row, $p['sales'], Csv::rupees($p['salesValue']));
            }
            $rows[] = $row;
        }

        return ['headers' => $headers, 'rows' => $rows];
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  literal-string  $column
     * @return array<int, int> person id => count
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
