<?php

namespace App\Reports;

use App\Enums\PurchaseOrderStatus;
use App\Enums\SiteExpenseCategory;
use App\Enums\StockMovementKind;
use App\Models\ConstructionMilestone;
use App\Models\LabourEntry;
use App\Models\PurchaseOrder;
use App\Models\SiteExpense;
use App\Models\StockMovement;
use App\Support\ProjectNames;
use App\Support\SiteProgress;

/**
 * Site cost by project for the period: labour, site expenses and material
 * issued to the work, which together are what the work cost; purchase orders
 * placed, which are commitments rather than cost; and progress today.
 * Material bought but not yet issued sits in stock, so it is not counted as
 * cost here.
 */
final class ConstructionReport
{
    /** @return array<string, mixed> */
    public static function data(ReportContext $ctx): array
    {
        [$from, $to] = $ctx->dates();
        $user = $ctx->user;
        $pid = $ctx->projectId;

        $labour = Grouped::by(LabourEntry::query()->withinProjectsOf($user)->inProject($pid)
            ->whereDate('worked_on', '>=', $from)->whereDate('worked_on', '<=', $to), 'project_id', 'amount');

        $expenseQuery = SiteExpense::query()->withinProjectsOf($user)->inProject($pid)
            ->whereDate('spent_on', '>=', $from)->whereDate('spent_on', '<=', $to);
        $expenses = Grouped::by(clone $expenseQuery, 'project_id', 'amount');
        $byCategory = Grouped::by(clone $expenseQuery, 'category', 'amount');

        // Issues are stored negative; the cost of material used is their size.
        $issued = Grouped::by(StockMovement::query()->withinProjectsOf($user)->inProject($pid)
            ->where('kind', StockMovementKind::Issue)
            ->whereDate('happened_on', '>=', $from)->whereDate('happened_on', '<=', $to), 'project_id', 'amount');

        $ordered = Grouped::by(PurchaseOrder::query()->withinProjectsOf($user)->inProject($pid)
            ->where('status', '!=', PurchaseOrderStatus::Cancelled)
            ->whereDate('ordered_on', '>=', $from)->whereDate('ordered_on', '<=', $to), 'project_id', 'total');

        $stages = [];
        foreach (ConstructionMilestone::query()->withinProjectsOf($user)->inProject($pid)->get(['project_id', 'progress', 'weight']) as $m) {
            $stages[$m->project_id][] = ['progress' => $m->progress, 'weight' => $m->weight];
        }

        $ids = array_unique(array_map('intval', [
            ...array_keys($labour), ...array_keys($expenses), ...array_keys($issued), ...array_keys($ordered), ...array_keys($stages),
        ]));

        $rows = [];
        foreach ($ids as $id) {
            $labourCost = $labour[$id]['total'] ?? 0;
            $expenseCost = $expenses[$id]['total'] ?? 0;
            $materialCost = abs($issued[$id]['total'] ?? 0);

            $rows[] = [
                'name' => ProjectNames::ref($id)['name'] ?? 'Removed project',
                'progress' => isset($stages[$id]) ? SiteProgress::overall($stages[$id]) : null,
                'labour' => $labourCost,
                'expenses' => $expenseCost,
                'materials' => $materialCost,
                'cost' => $labourCost + $expenseCost + $materialCost,
                'ordered' => $ordered[$id]['total'] ?? 0,
            ];
        }
        usort($rows, fn (array $a, array $b): int => $b['cost'] <=> $a['cost']);

        $totals = ['labour' => 0, 'expenses' => 0, 'materials' => 0, 'cost' => 0, 'ordered' => 0];
        foreach ($rows as $row) {
            foreach (array_keys($totals) as $k) {
                $totals[$k] += $row[$k];
            }
        }

        $categories = [];
        $expenseTotal = $totals['expenses'];
        foreach (SiteExpenseCategory::cases() as $category) {
            if (isset($byCategory[$category->value])) {
                $categories[] = [
                    'label' => $category->label(),
                    'amount' => $byCategory[$category->value]['total'],
                    'count' => $byCategory[$category->value]['n'],
                    'share' => Grouped::percent($byCategory[$category->value]['total'], $expenseTotal),
                ];
            }
        }
        usort($categories, fn (array $a, array $b): int => $b['amount'] <=> $a['amount']);

        return ['projects' => $rows, 'totals' => $totals, 'categories' => $categories];
    }

    /** @return array{headers: list<string>, rows: list<list<string|int>>} */
    public static function csv(ReportContext $ctx): array
    {
        $data = self::data($ctx);

        /** @var list<array{name: string, progress: int|null, labour: int, expenses: int, materials: int, cost: int, ordered: int}> $projects */
        $projects = $data['projects'];
        /** @var array{labour: int, expenses: int, materials: int, cost: int, ordered: int} $t */
        $t = $data['totals'];

        $rows = array_map(fn (array $p): array => [
            $p['name'], $p['progress'] === null ? '' : $p['progress'].'%',
            Csv::rupees($p['labour']), Csv::rupees($p['expenses']), Csv::rupees($p['materials']), Csv::rupees($p['cost']), Csv::rupees($p['ordered']),
        ], $projects);
        $rows[] = ['All projects', '', Csv::rupees($t['labour']), Csv::rupees($t['expenses']), Csv::rupees($t['materials']), Csv::rupees($t['cost']), Csv::rupees($t['ordered'])];

        return [
            'headers' => ['Project', 'Progress today', 'Labour (Rs)', 'Site expenses (Rs)', 'Material issued (Rs)', 'Cost of work (Rs)', 'Purchase orders placed (Rs)'],
            'rows' => $rows,
        ];
    }
}
