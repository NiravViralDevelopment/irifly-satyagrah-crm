<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Reports\Leaderboard;
use App\Support\CurrentProject;
use App\Support\ReportPeriod;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The sales leaderboard. Everyone in the group sees the same ranking, for
 * the chosen period and the project in the switcher.
 */
class LeaderboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $ctx = ReportController::context($request);

        return Inertia::render('leaderboard', [
            'scope' => CurrentProject::get()?->name,
            'period' => [
                'value' => $ctx->period->value,
                'label' => $ctx->period->label,
                'description' => $ctx->period->describe(),
            ],
            'periods' => ReportPeriod::options(),
            ...Leaderboard::data($ctx, (string) $request->query('by', '')),
        ]);
    }
}
