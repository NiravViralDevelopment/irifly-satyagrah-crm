<?php

namespace App\Http\Controllers;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Http\Presenters\LeadPresenter;
use App\Models\Lead;
use App\Support\CurrentCompany;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use App\Support\CurrentProject;

/**
 * Lead figures for the home page. The full Dashboard module (module 1) builds on this.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $tz = CurrentCompany::timezone();
        $projectId = CurrentProject::id();
        $leads = fn () => Lead::query()->visibleTo($user)->inProject($projectId);

        $byStatus = $leads()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $bySource = $leads()->toBase()->selectRaw('source, count(*) as total')->groupBy('source')->orderByDesc('total')->pluck('total', 'source');

        $open = $byStatus->except([LeadStatus::Converted->value, LeadStatus::Lost->value])->sum();
        $weekStart = now($tz)->startOfWeek()->utc();
        $monthStart = now($tz)->startOfMonth()->utc();
        $closedThisQuarter = $leads()->whereIn('status', [LeadStatus::Converted, LeadStatus::Lost])->where('updated_at', '>=', now()->subDays(90))->count();
        $convertedThisQuarter = $leads()->where('status', LeadStatus::Converted)->where('converted_at', '>=', now()->subDays(90))->count();

        $followUps = $leads()
            ->with('assignee')
            ->whereNotNull('next_follow_up_at')
            ->where('next_follow_up_at', '<=', now($tz)->endOfDay()->utc())
            ->whereNotIn('status', [LeadStatus::Converted, LeadStatus::Lost])
            ->orderBy('next_follow_up_at')
            ->limit(10)
            ->get();

        return Inertia::render('dashboard', [
            'period' => now($tz)->format('F Y'),
            'stats' => [
                ['label' => 'Open leads', 'value' => (int) $open, 'hint' => 'Not yet converted or lost'],
                ['label' => 'New this week', 'value' => $leads()->where('created_at', '>=', $weekStart)->count(), 'hint' => 'Since Monday'],
                ['label' => 'Follow-ups due today', 'value' => $leads()->whereBetween('next_follow_up_at', [now($tz)->startOfDay()->utc(), now($tz)->endOfDay()->utc()])->count(), 'hint' => 'Includes later today'],
                ['label' => 'Converted this month', 'value' => $leads()->where('status', LeadStatus::Converted)->where('converted_at', '>=', $monthStart)->count(), 'hint' => $closedThisQuarter > 0 ? round(100 * $convertedThisQuarter / $closedThisQuarter).'% of closed leads in 90 days' : 'No closed leads in 90 days'],
            ],
            'pipeline' => array_map(fn (LeadStatus $s): array => [
                'value' => $s->value,
                'label' => $s->label(),
                'tone' => $s->tone(),
                'count' => (int) ($byStatus[$s->value] ?? 0),
            ], LeadStatus::cases()),
            'sources' => $bySource->map(fn ($n, string $source): array => [
                'label' => LeadSource::tryFrom($source)?->label() ?? $source,
                'count' => (int) $n,
            ])->values()->all(),
            'followUps' => $followUps->map(fn (Lead $l): array => LeadPresenter::summary($l))->all(),
        ]);
    }
}
