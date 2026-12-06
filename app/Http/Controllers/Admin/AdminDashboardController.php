<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Enums\SubscriptionPhase;
use App\Http\Controllers\Controller;
use App\Http\Presenters\PlatformPresenter;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Payment;
use App\Models\Plan;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The platform at a glance: groups by subscription state, monthly recurring
 * revenue, payments to verify, renewals coming up and recent activity.
 */
class AdminDashboardController extends Controller
{
    public function __invoke(): Response
    {
        $phases = array_fill_keys(array_column(SubscriptionPhase::cases(), 'value'), 0);
        $mrr = 0;
        $renewals = [];
        $lapsed = [];

        Company::query()->with('plan')->chunkById(500, function ($companies) use (&$phases, &$mrr, &$renewals, &$lapsed): void {
            foreach ($companies as $company) {
                $subscription = $company->subscription();
                $phases[$subscription->phase->value]++;

                if (in_array($subscription->phase, [SubscriptionPhase::Active, SubscriptionPhase::Grace], true) && $company->plan) {
                    $mrr += $company->plan->monthlyEquivalent($company->billing_cycle);
                }

                $days = $subscription->daysLeft();

                if ($subscription->phase->allowsAccess() && $days !== null && $days <= 14) {
                    $renewals[] = PlatformPresenter::group($company);
                }

                if (in_array($subscription->phase, [SubscriptionPhase::Expired, SubscriptionPhase::Grace], true)) {
                    $lapsed[] = PlatformPresenter::group($company);
                }
            }
        });

        usort($renewals, fn (array $a, array $b): int => strcmp((string) $a['subscription']['endsAt'], (string) $b['subscription']['endsAt']));

        $months = collect(range(5, 0))->map(function (int $back): array {
            $start = CarbonImmutable::now()->startOfMonth()->subMonthsNoOverflow($back);

            return [
                'month' => $start->format('M Y'),
                'total' => (int) Payment::query()
                    ->where('status', PaymentStatus::Verified)
                    ->whereBetween('paid_at', [$start, $start->endOfMonth()])
                    ->sum('total'),
            ];
        })->all();

        return Inertia::render('admin/dashboard', [
            'phases' => $phases,
            'totalGroups' => array_sum($phases),
            'mrr' => $mrr,
            'revenue' => $months,
            'pendingPayments' => Payment::query()->with(['company', 'requester'])
                ->where('status', PaymentStatus::Submitted)->oldest('submitted_at')->limit(5)->get()
                ->map(fn (Payment $p): array => PlatformPresenter::payment($p, withGroup: true))->all(),
            'pendingCount' => Payment::query()->where('status', PaymentStatus::Submitted)->count(),
            'renewals' => array_slice($renewals, 0, 8),
            'lapsed' => array_slice($lapsed, 0, 8),
            'planMix' => Plan::query()->withCount('companies')->orderBy('sort_order')->get()
                ->map(fn (Plan $p): array => ['name' => $p->name, 'groups' => (int) $p->companies_count])->all(),
            'activity' => AuditLog::query()->with(['user', 'company'])->latest('created_at')->latest('id')->limit(8)->get()
                ->map(fn (AuditLog $l): array => PlatformPresenter::audit($l))->all(),
        ]);
    }
}
