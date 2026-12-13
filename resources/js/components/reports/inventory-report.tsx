import { Tile } from '@/components/construction/tile';
import { Panel } from '@/design-system';
import { formatINRShort } from '@/lib/format';
import { cn } from '@/lib/utils';
import type {
    InventoryData,
    InventoryRow,
    ReportPeriod,
} from '@/types/reports';
import { DownloadButton } from './download-button';

const n = (row: InventoryRow, key: string) => Number(row[key] ?? 0);

/** Units by project and status, as they stand today. */
export function InventoryReport({
    data,
    period,
}: {
    data: InventoryData;
    period: ReportPeriod;
}) {
    const { totals } = data;
    const placed = n(totals, 'booked') + n(totals, 'sold');

    return (
        <div className="flex flex-col gap-6">
            <div className="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                <Tile
                    label="Units"
                    value={totals.total.toLocaleString('en-IN')}
                    hint={`Across ${data.projects.length} ${data.projects.length === 1 ? 'project' : 'projects'}`}
                />
                <Tile
                    label="Available"
                    value={n(totals, 'available').toLocaleString('en-IN')}
                    hint={`${formatINRShort(totals.availableValue)} at listed prices`}
                />
                <Tile
                    label="Booked and sold"
                    value={placed.toLocaleString('en-IN')}
                    hint={`${formatINRShort(totals.soldValue)} at listed prices`}
                />
                <Tile
                    label="Rented"
                    value={n(totals, 'rented').toLocaleString('en-IN')}
                    hint={`${n(totals, 'withdrawn')} withdrawn from sale`}
                />
            </div>

            <Panel
                title="Units by project, today"
                actions={
                    <DownloadButton file="inventory" range={period.value} />
                }
            >
                {data.projects.length === 0 ? (
                    <p className="px-5 py-6 text-sm text-ink-muted">
                        No units yet. Units added to a project, or listed as
                        properties, show here by status.
                    </p>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="border-b border-line text-left text-xs text-ink-muted">
                                    <th
                                        scope="col"
                                        className="px-5 py-2.5 font-medium"
                                    >
                                        Project
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-3 py-2.5 text-right font-medium"
                                    >
                                        Units
                                    </th>
                                    {data.statuses.map((s) => (
                                        <th
                                            key={s.value}
                                            scope="col"
                                            className="px-3 py-2.5 text-right font-medium"
                                        >
                                            {s.label}
                                        </th>
                                    ))}
                                    <th
                                        scope="col"
                                        className="px-5 py-2.5 text-right font-medium"
                                    >
                                        Unsold stock
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {[...data.projects, totals].map((row, i) => {
                                    const isTotal = i === data.projects.length;

                                    return (
                                        <tr
                                            key={row.name}
                                            className={cn(
                                                'border-b border-line last:border-0',
                                                isTotal &&
                                                    'bg-surface-sunken font-semibold',
                                            )}
                                        >
                                            <th
                                                scope="row"
                                                className="px-5 py-2.5 text-left font-medium text-ink"
                                            >
                                                {row.name}
                                            </th>
                                            <td className="px-3 py-2.5 text-right tabular-nums">
                                                {row.total}
                                            </td>
                                            {data.statuses.map((s) => (
                                                <td
                                                    key={s.value}
                                                    className={cn(
                                                        'px-3 py-2.5 text-right tabular-nums',
                                                        n(row, s.value) === 0 &&
                                                            'text-ink-muted',
                                                    )}
                                                >
                                                    {n(row, s.value)}
                                                </td>
                                            ))}
                                            <td className="px-5 py-2.5 text-right tabular-nums">
                                                {formatINRShort(
                                                    row.availableValue,
                                                )}
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </table>
                    </div>
                )}
                <p className="border-t border-line px-5 py-3 text-[13px] text-ink-muted">
                    Values are listed prices of units for sale. Rentals are
                    counted but not valued.
                </p>
            </Panel>
        </div>
    );
}
