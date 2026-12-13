import { Head, Link, router } from '@inertiajs/react';
import { CollectionsReport } from '@/components/reports/collections-report';
import { ConstructionReport } from '@/components/reports/construction-report';
import { InventoryReport } from '@/components/reports/inventory-report';
import { LeadsReport } from '@/components/reports/leads-report';
import { MarketingReport } from '@/components/reports/marketing-report';
import { SalesReport } from '@/components/reports/sales-report';
import { TeamReport } from '@/components/reports/team-report';
import { PageHeader, SelectInput } from '@/design-system';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import { index as reportsIndex } from '@/routes/reports';
import type {
    CollectionsData,
    ConstructionData,
    InventoryData,
    LeadsData,
    MarketingData,
    ReportsProps,
    SalesData,
    TeamData,
} from '@/types/reports';

/**
 * Reports: one report at a time, for the chosen period and the project in the
 * switcher. Inventory is always as it stands today, so it has no period.
 */
export default function Reports({
    scope,
    report,
    reports,
    period,
    periods,
    today,
    data,
}: ReportsProps) {
    const snapshot = report === 'inventory';
    const where = scope ?? 'All projects';

    return (
        <>
            <Head title="Reports" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="Reports"
                    description={
                        snapshot
                            ? `${where}, as of ${formatDate(today)}`
                            : `${where}, ${period.description}`
                    }
                    actions={
                        snapshot ? null : (
                            <SelectInput
                                aria-label="Period"
                                value={period.value}
                                onChange={(e) =>
                                    router.get(
                                        reportsIndex().url,
                                        { report, range: e.target.value },
                                        {
                                            preserveScroll: true,
                                            preserveState: true,
                                            replace: true,
                                        },
                                    )
                                }
                                options={periods}
                                className="w-auto min-w-44"
                            />
                        )
                    }
                />

                <nav
                    aria-label="Reports"
                    className="-mx-1 flex gap-1 overflow-x-auto border-b border-line px-1"
                >
                    {reports.map((r) => {
                        const active = r.value === report;

                        return (
                            <Link
                                key={r.value}
                                href={
                                    reportsIndex({
                                        query: {
                                            report: r.value,
                                            range: period.value,
                                        },
                                    }).url
                                }
                                preserveScroll
                                aria-current={active ? 'page' : undefined}
                                className={cn(
                                    '-mb-px border-b-2 px-3 py-2.5 text-sm whitespace-nowrap transition-colors',
                                    active
                                        ? 'border-tide font-medium text-ink'
                                        : 'border-transparent text-ink-muted hover:text-ink',
                                )}
                            >
                                {r.label}
                            </Link>
                        );
                    })}
                </nav>

                {report === 'leads' && (
                    <LeadsReport data={data as LeadsData} period={period} />
                )}
                {report === 'marketing' && (
                    <MarketingReport
                        data={data as MarketingData}
                        period={period}
                    />
                )}
                {report === 'sales' && (
                    <SalesReport data={data as SalesData} period={period} />
                )}
                {report === 'collections' && (
                    <CollectionsReport
                        data={data as CollectionsData}
                        period={period}
                        today={today}
                    />
                )}
                {report === 'inventory' && (
                    <InventoryReport
                        data={data as InventoryData}
                        period={period}
                    />
                )}
                {report === 'team' && (
                    <TeamReport data={data as TeamData} period={period} />
                )}
                {report === 'construction' && (
                    <ConstructionReport
                        data={data as ConstructionData}
                        period={period}
                    />
                )}
            </div>
        </>
    );
}
