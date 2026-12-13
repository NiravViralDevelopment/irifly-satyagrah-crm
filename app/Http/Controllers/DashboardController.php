<?php

namespace App\Http\Controllers;

use App\Actions\Leads\LeadPriorities;
use App\Enums\ActivityType;
use App\Enums\FollowUpStatus;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\ListingType;
use App\Enums\Module;
use App\Enums\PropertyActivityType;
use App\Enums\PropertyStatus;
use App\Enums\TaskStatus;
use App\Http\Presenters\FollowUpPresenter;
use App\Http\Presenters\LeadPresenter;
use App\Http\Presenters\PropertyPresenter;
use App\Http\Presenters\TaskPresenter;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Project;
use App\Models\Property;
use App\Models\PropertyActivity;
use App\Models\Task;
use App\Models\User;
use App\Support\CurrentCompany;
use App\Support\CurrentProject;
use App\Support\ReportPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Module 1, the dashboard: the period's figures against the period before,
 * today's follow-ups and tasks, unit inventory by project, lead trend,
 * pipeline and sources, the team's numbers and recent activity. Everything
 * respects what the person may see and the project chosen in the switcher.
 */
class DashboardController extends Controller
{
    private const WEEKS = 12;

    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $company = $user->company;
        $tz = CurrentCompany::timezone();
        $projectId = CurrentProject::id();
        $period = ReportPeriod::make($request->query('range'), $tz);
        $now = CarbonImmutable::now($tz);

        $leads = fn (): Builder => Lead::query()->visibleTo($user)->inProject($projectId);
        $properties = fn (): Builder => Property::query()->visibleTo($user)->inProject($projectId);
        $followUps = fn (): Builder => FollowUp::query()->visibleTo($user)->inProject($projectId);
        $hasFollowUps = (bool) $company?->hasModule(Module::FollowUps);
        $hasTasks = (bool) $company?->hasModule(Module::Tasks);
        $hasProperties = (bool) $company?->hasModule(Module::Properties);
        $hasLeads = (bool) $company?->hasModule(Module::Leads);

        $current = [$period->from, $period->to];
        $previous = [$period->previousFrom, $period->previousTo];

        $count = [
            'leads' => fn (array $range): int => $leads()->whereBetween('created_at', $range)->count(),
            'converted' => fn (array $range): int => $leads()->where('status', LeadStatus::Converted)->whereBetween('converted_at', $range)->count(),
            'lost' => fn (array $range): int => LeadActivity::query()
                ->where('type', ActivityType::StatusChanged)->where('meta->to', LeadStatus::Lost->value)
                ->whereBetween('created_at', $range)
                ->whereIn('lead_id', $leads()->select('leads.id'))
                ->distinct()->count('lead_id'),
            'sold' => fn (array $range): Collection => $this->unitsMarked($properties, [PropertyStatus::Sold, PropertyStatus::Booked], $range),
            'followUpsDone' => fn (array $range): int => $followUps()->where('status', FollowUpStatus::Done)->whereBetween('completed_at', $range)->count(),
        ];

        $converted = $count['converted']($current);
        $lost = $count['lost']($current);
        $marked = $hasProperties ? $count['sold']($current) : collect();
        $markedBefore = $hasProperties ? $count['sold']($previous) : collect();
        $soldNow = $marked->where('to', PropertyStatus::Sold->value)->count();
        $bookedNow = $marked->where('to', PropertyStatus::Booked->value)->count();
        $startOfToday = $now->startOfDay()->utc();
        $endOfToday = $now->endOfDay()->utc();
        $overdueFollowUps = $hasFollowUps ? $followUps()->where('status', FollowUpStatus::Pending)->where('due_at', '<', $startOfToday)->count() : 0;

        $kpis = [
            [
                'key' => 'leads',
                'label' => 'New leads',
                'value' => $count['leads']($current),
                'previous' => $count['leads']($previous),
                'hint' => $leads()->whereNotIn('status', [LeadStatus::Converted, LeadStatus::Lost])->count().' open in all',
                'goodWhenUp' => true,
            ],
            [
                'key' => 'converted',
                'label' => 'Leads converted',
                'value' => $converted,
                'previous' => $count['converted']($previous),
                'hint' => $converted + $lost > 0
                    ? round(100 * $converted / ($converted + $lost)).'% of leads closed were won'
                    : 'No leads closed yet',
                'goodWhenUp' => true,
            ],
        ];

        if ($hasProperties) {
            $kpis[] = [
                'key' => 'units',
                'label' => 'Units sold',
                'value' => $soldNow,
                'previous' => $markedBefore->where('to', PropertyStatus::Sold->value)->count(),
                'hint' => $bookedNow.' booked, '.PropertyPresenter::inr((int) $marked->sum('price')).' in value',
                'goodWhenUp' => true,
            ];
        }

        if ($hasFollowUps) {
            $kpis[] = [
                'key' => 'followUps',
                'label' => 'Follow-ups done',
                'value' => $count['followUpsDone']($current),
                'previous' => $count['followUpsDone']($previous),
                'hint' => $overdueFollowUps === 0 ? 'None overdue' : "{$overdueFollowUps} overdue now",
                'goodWhenUp' => true,
            ];
        }

        $hour = (int) $now->format('G');

        return Inertia::render('dashboard', [
            'greeting' => ($hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening')).', '.strtok($user->name, ' '),
            'period' => [
                'value' => $period->value,
                'label' => $period->label,
                'description' => $period->describe(),
                'previousLabel' => $period->previousLabel,
            ],
            'periods' => ReportPeriod::options(),
            'scope' => CurrentProject::get()?->name,
            'kpis' => $kpis,
            'today' => [
                'followUps' => $hasFollowUps ? $this->myFollowUps($user, $projectId, $startOfToday, $endOfToday) : null,
                'tasks' => $hasTasks ? $this->myTasks($user, $projectId, $startOfToday, $endOfToday) : null,
            ],
            // Leads that need this person today, with what to do about each.
            'priorities' => $hasLeads && $user->company_id !== null
                ? array_map(LeadPresenter::priority(...), LeadPriorities::forUser((int) $user->company_id, $user->id, $projectId, CarbonImmutable::now(), $tz))
                : null,
            'inventory' => $hasProperties ? $this->inventory($properties, $projectId) : null,
            'trend' => $this->trend($leads, $now),
            'pipeline' => $this->pipeline($leads),
            'sources' => $this->sources($leads, $current),
            'team' => $user->canManageLeads() ? $this->team($user, $leads, $followUps, $current, $startOfToday, $hasFollowUps) : null,
            'activity' => $this->activity($user, $leads, $properties, $hasProperties),
        ]);
    }

    /**
     * Listings marked sold or booked in the range: one row per listing, its latest such change.
     *
     * @param  list<PropertyStatus>  $statuses
     * @param  array<int, CarbonImmutable>  $range  the start and end of the period
     * @return Collection<int, array{id: int, to: string, price: int}>
     */
    private function unitsMarked(callable $properties, array $statuses, array $range): Collection
    {
        $changes = PropertyActivity::query()
            ->where('type', PropertyActivityType::StatusChanged)
            ->whereBetween('created_at', $range)
            ->whereIn('property_id', $properties()->select('properties.id'))
            ->orderBy('created_at')->orderBy('id')
            ->get(['property_id', 'meta']);

        $last = [];

        foreach ($changes as $change) {
            $last[$change->property_id] = (string) ($change->meta['to'] ?? '');
        }

        $wanted = array_map(fn (PropertyStatus $s): string => $s->value, $statuses);
        $ids = array_keys(array_filter($last, fn (string $to): bool => in_array($to, $wanted, true)));
        $prices = Property::query()->whereIn('id', $ids)->pluck('price', 'id');

        return collect($ids)->map(fn (int $id): array => ['id' => $id, 'to' => $last[$id], 'price' => (int) ($prices[$id] ?? 0)])->values();
    }

    /**
     * @return array{items: list<array<string, mixed>>, overdue: int, today: int}
     */
    private function myFollowUps(User $user, ?int $projectId, CarbonImmutable $startOfToday, CarbonImmutable $endOfToday): array
    {
        $mine = fn (): Builder => FollowUp::query()->visibleTo($user)->inProject($projectId)->withLiveSubject()
            ->where('assigned_to', $user->id)->where('status', FollowUpStatus::Pending);

        return [
            'items' => array_values($mine()->with(['lead', 'customer', 'inquiry', 'assignee'])
                ->where('due_at', '<=', $endOfToday)->orderBy('due_at')->limit(6)->get()
                ->map(fn (FollowUp $f): array => FollowUpPresenter::summary($f))->all()),
            'overdue' => (int) $mine()->where('due_at', '<', $startOfToday)->count(),
            'today' => (int) $mine()->whereBetween('due_at', [$startOfToday, $endOfToday])->count(),
        ];
    }

    /**
     * @return array{items: list<array<string, mixed>>, overdue: int, today: int}
     */
    private function myTasks(User $user, ?int $projectId, CarbonImmutable $startOfToday, CarbonImmutable $endOfToday): array
    {
        $mine = fn (): Builder => Task::query()->visibleTo($user)->inProject($projectId)
            ->where('assigned_to', $user->id)->where('status', '!=', TaskStatus::Done->value);

        return [
            'items' => array_values($mine()->with('assignee')->whereNotNull('due_at')->where('due_at', '<=', $endOfToday)
                ->inWorkOrder()->limit(6)->get()
                ->map(fn (Task $t): array => TaskPresenter::summary($t))->all()),
            'overdue' => (int) $mine()->whereNotNull('due_at')->where('due_at', '<', $startOfToday)->count(),
            'today' => (int) $mine()->whereBetween('due_at', [$startOfToday, $endOfToday])->count(),
        ];
    }

    /**
     * Units by status, overall and per project, with the value of what is for sale.
     *
     * @return array<string, mixed>
     */
    private function inventory(callable $properties, ?int $projectId): array
    {
        $rows = $properties()->toBase()
            ->selectRaw('project_id, status, count(*) as n, sum(case when listing_type = ? then price else 0 end) as value', [ListingType::Sell->value])
            ->where('status', '!=', PropertyStatus::Withdrawn->value)
            ->groupBy('project_id', 'status')
            ->get();

        $statuses = [PropertyStatus::Available, PropertyStatus::Booked, PropertyStatus::Sold, PropertyStatus::Rented];
        $blank = array_fill_keys(array_map(fn (PropertyStatus $s): string => $s->value, $statuses), 0);
        $totals = $blank;
        $values = $blank;
        $byProject = [];

        foreach ($rows as $row) {
            $key = $row->project_id === null ? 0 : (int) $row->project_id;
            $byProject[$key] ??= $blank;
            $byProject[$key][$row->status] = (int) $row->n;
            $totals[$row->status] = ($totals[$row->status] ?? 0) + (int) $row->n;
            $values[$row->status] = ($values[$row->status] ?? 0) + (int) $row->value;
        }

        $names = Project::query()->whereIn('id', array_filter(array_keys($byProject)))->pluck('name', 'id');

        $projects = collect($byProject)
            ->map(fn (array $counts, int $id): array => [
                'id' => $id ?: null,
                'name' => $id ? (string) ($names[$id] ?? 'Project') : 'Listings outside projects',
                'counts' => $counts,
                'total' => array_sum($counts),
            ])
            ->sortBy(fn (array $p): string => ($p['id'] === null ? '1' : '0').mb_strtolower($p['name']))
            ->values();

        return [
            'statuses' => array_map(fn (PropertyStatus $s): array => ['value' => $s->value, 'label' => $s->label()], $statuses),
            'totals' => $totals,
            'total' => array_sum($totals),
            'values' => ['available' => $values['available'], 'booked' => $values['booked'], 'sold' => $values['sold']],
            // With one project chosen, the totals say it all.
            'projects' => $projectId === null ? $projects->take(8)->all() : [],
            'moreProjects' => $projectId === null ? max(0, $projects->count() - 8) : 0,
        ];
    }

    /**
     * New and converted leads in each of the last 12 weeks (weeks start on Monday).
     *
     * @return list<array{week: string, leads: int, converted: int}>
     */
    private function trend(callable $leads, CarbonImmutable $now): array
    {
        $tz = $now->getTimezone();
        $start = $now->startOfWeek()->subWeeks(self::WEEKS - 1);
        $weeks = [];

        for ($i = 0; $i < self::WEEKS; $i++) {
            $weeks[$start->addWeeks($i)->format('Y-m-d')] = ['week' => $start->addWeeks($i)->format('Y-m-d'), 'leads' => 0, 'converted' => 0];
        }

        $bucket = fn ($at): string => ($at instanceof \DateTimeInterface ? CarbonImmutable::instance($at) : CarbonImmutable::parse($at))
            ->setTimezone($tz)->startOfWeek()->format('Y-m-d');

        foreach ($leads()->where('created_at', '>=', $start->utc())->pluck('created_at') as $at) {
            $key = $bucket($at);
            isset($weeks[$key]) && $weeks[$key]['leads']++;
        }

        foreach ($leads()->where('status', LeadStatus::Converted)->where('converted_at', '>=', $start->utc())->pluck('converted_at') as $at) {
            $key = $bucket($at);
            isset($weeks[$key]) && $weeks[$key]['converted']++;
        }

        return array_values($weeks);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function pipeline(callable $leads): array
    {
        $byStatus = $leads()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return array_map(fn (LeadStatus $s): array => [
            'value' => $s->value,
            'label' => $s->label(),
            'tone' => $s->tone(),
            'count' => (int) ($byStatus[$s->value] ?? 0),
        ], LeadStatus::cases());
    }

    /**
     * Where the period's new leads came from, and how many of them converted.
     *
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $range
     * @return list<array{value: string, label: string, leads: int, converted: int}>
     */
    private function sources(callable $leads, array $range): array
    {
        return $leads()->toBase()
            ->selectRaw('source, count(*) as total, sum(case when status = ? then 1 else 0 end) as won', [LeadStatus::Converted->value])
            ->whereBetween('created_at', $range)
            ->groupBy('source')
            ->orderByDesc('total')
            ->get()
            ->map(function (object $row): array {
                /** @var object{source: string|null, total: int|string, won: int|string} $row */
                $source = (string) $row->source;

                return [
                    'value' => $source,
                    'label' => LeadSource::tryFrom($source)?->label() ?? $source,
                    'leads' => (int) $row->total,
                    'converted' => (int) $row->won,
                ];
            })->all();
    }

    /**
     * Each active teammate's numbers, for owners, admins and managers.
     *
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $range
     * @return list<array<string, mixed>>
     */
    private function team(User $user, callable $leads, callable $followUps, array $range, CarbonImmutable $startOfToday, bool $hasFollowUps): array
    {
        $by = fn (Builder $q, string $column): Collection => $q->toBase()->whereNotNull($column)
            ->selectRaw($column === 'completed_by' ? 'completed_by as person, count(*) as n' : 'assigned_to as person, count(*) as n')
            ->groupBy($column)->pluck('n', 'person');

        $open = $by($leads()->whereNotIn('status', [LeadStatus::Converted, LeadStatus::Lost]), 'assigned_to');
        $new = $by($leads()->whereBetween('created_at', $range), 'assigned_to');
        $won = $by($leads()->where('status', LeadStatus::Converted)->whereBetween('converted_at', $range), 'assigned_to');
        $done = $hasFollowUps ? $by($followUps()->where('status', FollowUpStatus::Done)->whereBetween('completed_at', $range), 'completed_by') : collect();
        $late = $hasFollowUps ? $by($followUps()->where('status', FollowUpStatus::Pending)->where('due_at', '<', $startOfToday), 'assigned_to') : collect();

        return array_values(User::query()->where('company_id', $user->company_id)->where('is_active', true)->orderBy('name')->get()
            ->map(fn (User $u): array => [
                ...LeadPresenter::agent($u),
                'isYou' => $u->id === $user->id,
                'openLeads' => (int) ($open[$u->id] ?? 0),
                'newLeads' => (int) ($new[$u->id] ?? 0),
                'converted' => (int) ($won[$u->id] ?? 0),
                'followUpsDone' => (int) ($done[$u->id] ?? 0),
                'overdue' => (int) ($late[$u->id] ?? 0),
            ])
            ->sortByDesc(fn (array $r): int => $r['converted'] * 10000 + $r['openLeads'])
            ->values()->all());
    }

    /**
     * The latest changes to leads and listings this person can see.
     *
     * @return list<array<string, mixed>>
     */
    private function activity(User $user, callable $leads, callable $properties, bool $hasProperties): array
    {
        $items = LeadActivity::query()->with(['user', 'lead'])
            ->whereIn('lead_id', $leads()->select('leads.id'))
            ->latest('created_at')->latest('id')->limit(10)->get()
            ->filter(fn (LeadActivity $a): bool => $a->lead !== null)
            ->map(fn (LeadActivity $a): array => [
                'id' => 'lead-'.$a->id,
                'kind' => 'lead',
                'subjectId' => $a->lead_id,
                'subject' => $a->lead->name,
                'title' => LeadPresenter::activity($a)['title'],
                'by' => $a->user?->name,
                'at' => $a->created_at->toIso8601String(),
            ]);

        if ($hasProperties) {
            $items = $items->concat(
                PropertyActivity::query()->with(['user', 'property'])
                    ->whereIn('property_id', $properties()->select('properties.id'))
                    ->latest('created_at')->latest('id')->limit(10)->get()
                    ->filter(fn (PropertyActivity $a): bool => $a->property !== null)
                    ->map(fn (PropertyActivity $a): array => [
                        'id' => 'property-'.$a->id,
                        'kind' => 'property',
                        'subjectId' => $a->property_id,
                        'subject' => $a->property->name,
                        'title' => PropertyPresenter::activity($a)['title'],
                        'by' => $a->user?->name,
                        'at' => $a->created_at->toIso8601String(),
                    ]),
            );
        }

        return array_values($items->sortByDesc('at')->take(10)->values()->all());
    }
}
