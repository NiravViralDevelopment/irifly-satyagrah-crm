<?php

namespace App\Http\Controllers\Reports;

use App\Enums\Module;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Reports\CollectionsReport;
use App\Reports\ConstructionReport;
use App\Reports\Csv;
use App\Reports\InventoryReport;
use App\Reports\LeadsReport;
use App\Reports\MarketingReport;
use App\Reports\ReportContext;
use App\Reports\SalesReport;
use App\Reports\TeamReport;
use App\Support\CurrentCompany;
use App\Support\CurrentProject;
use App\Support\ReportPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Reports: leads, marketing, sales, collections, inventory, the team and construction,
 * each for the chosen period and the project in the switcher, and each
 * downloadable as a CSV. A report appears only when the plan has the module
 * it reads from.
 */
class ReportController extends Controller
{
    public const REPORTS = [
        'leads' => 'Leads',
        'marketing' => 'Marketing',
        'sales' => 'Sales',
        'collections' => 'Collections',
        'inventory' => 'Inventory',
        'team' => 'Team',
        'construction' => 'Construction',
    ];

    /** Download => the report it belongs to. */
    public const EXPORTS = [
        'leads' => 'leads',
        'campaigns' => 'marketing',
        'lead-quality' => 'marketing',
        'sales' => 'sales',
        'receipts' => 'collections',
        'dues' => 'collections',
        'inventory' => 'inventory',
        'team' => 'team',
        'construction' => 'construction',
    ];

    public function index(Request $request): Response
    {
        $user = $request->user();
        $available = self::available($user);
        $asked = (string) $request->query('report', '');
        $report = in_array($asked, $available, true) ? $asked : $available[0];
        $ctx = self::context($request);

        return Inertia::render('reports/index', [
            'scope' => CurrentProject::get()?->name,
            'report' => $report,
            'reports' => array_map(fn (string $r): array => ['value' => $r, 'label' => self::REPORTS[$r]], $available),
            'period' => [
                'value' => $ctx->period->value,
                'label' => $ctx->period->label,
                'description' => $ctx->period->describe(),
                'previousLabel' => $ctx->period->previousLabel,
            ],
            'periods' => ReportPeriod::options(),
            'today' => $ctx->today,
            'data' => match ($report) {
                'marketing' => MarketingReport::data($ctx),
                'sales' => SalesReport::data($ctx),
                'collections' => CollectionsReport::data($ctx),
                'inventory' => InventoryReport::data($ctx),
                'team' => TeamReport::data($ctx),
                'construction' => ConstructionReport::data($ctx),
                default => LeadsReport::data($ctx),
            },
        ]);
    }

    public function export(Request $request, string $export): StreamedResponse
    {
        $user = $request->user();
        $report = self::EXPORTS[$export] ?? null;

        abort_if($report === null || ! in_array($report, self::available($user), true), 404);

        $ctx = self::context($request);
        $sheet = match ($export) {
            'campaigns' => MarketingReport::campaignsCsv($ctx),
            'lead-quality' => MarketingReport::qualityCsv($ctx),
            'sales' => SalesReport::csv($ctx),
            'receipts' => CollectionsReport::receiptsCsv($ctx),
            'dues' => CollectionsReport::duesCsv($ctx),
            'inventory' => InventoryReport::csv($ctx),
            'team' => TeamReport::csv($ctx),
            'construction' => ConstructionReport::csv($ctx),
            default => LeadsReport::csv($ctx),
        };

        // Receivables and stock are as of today; the rest cover the period.
        $when = in_array($export, ['dues', 'inventory'], true) ? 'as-of-'.$ctx->today : $ctx->slug();
        $project = CurrentProject::get()?->name;
        $scope = $project === null ? '' : '-'.trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($project)), '-');

        return Csv::download("irifly-{$export}{$scope}-{$when}.csv", $sheet['headers'], $sheet['rows']);
    }

    /**
     * The reports this person's plan and role allow, in menu order.
     *
     * @return non-empty-list<string>
     */
    public static function available(User $user): array
    {
        $company = $user->company;
        $has = fn (Module $m): bool => (bool) $company?->hasModule($m);

        $out = [];
        if ($has(Module::Leads)) {
            $out[] = 'leads';
        }
        if ($has(Module::Leads) && $user->canManageLeads()) {
            $out[] = 'marketing';
        }
        if ($has(Module::Deals)) {
            array_push($out, 'sales', 'collections');
        }
        if ($has(Module::Properties)) {
            $out[] = 'inventory';
        }
        $out[] = 'team';
        if ($has(Module::Construction) && $user->canManageConstruction()) {
            $out[] = 'construction';
        }

        return $out;
    }

    public static function context(Request $request): ReportContext
    {
        $tz = CurrentCompany::timezone();
        $range = $request->query('range');

        return new ReportContext(
            user: $request->user(),
            projectId: CurrentProject::id(),
            period: ReportPeriod::make(is_string($range) ? $range : null, $tz),
            timezone: $tz,
            today: CarbonImmutable::now($tz)->toDateString(),
        );
    }
}
