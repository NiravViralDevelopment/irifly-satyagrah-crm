import { Link } from '@inertiajs/react';
import { Building2 } from 'lucide-react';
import { EmptyState, Panel } from '@/design-system';
import { formatINRShort } from '@/lib/format';
import { cn } from '@/lib/utils';
import { index as propertiesIndex } from '@/routes/properties';
import type { DashboardInventory } from '@/types/crm';

/** The same colours as the status badges and card washes on Properties. */
const fill: Record<string, string> = {
    sold: 'bg-shoal',
    booked: 'bg-amber',
    available: 'bg-tide',
    rented: 'bg-lagoon',
};

const order = ['sold', 'booked', 'available', 'rented'];

/** One horizontal bar split by status, with 2px gaps between the parts. */
function StatusBar({
    counts,
    total,
    tall = false,
}: {
    counts: Record<string, number>;
    total: number;
    tall?: boolean;
}) {
    return (
        <span
            className={cn(
                'flex w-full gap-0.5 overflow-hidden rounded-full bg-surface-sunken',
                tall ? 'h-3' : 'h-2',
            )}
        >
            {order
                .filter((s) => (counts[s] ?? 0) > 0)
                .map((s) => (
                    <span
                        key={s}
                        className={cn(
                            'h-full first:rounded-l-full last:rounded-r-full',
                            fill[s],
                        )}
                        style={{
                            width: `${((counts[s] ?? 0) / Math.max(1, total)) * 100}%`,
                        }}
                    />
                ))}
        </span>
    );
}

/** Units by status: what is sold, booked and still available, per project. */
export function InventoryPanel({
    inventory,
    scope,
}: {
    inventory: DashboardInventory;
    scope: string | null;
}) {
    const label = Object.fromEntries(
        inventory.statuses.map((s) => [s.value, s.label]),
    );
    const value: Record<string, number | undefined> = inventory.values;

    return (
        <Panel
            title="Units"
            actions={
                <Link
                    href={propertiesIndex()}
                    className="text-sm font-medium text-tide-ink hover:underline"
                >
                    Open properties
                </Link>
            }
            bodyClassName="px-5 py-4"
        >
            {inventory.total === 0 ? (
                <EmptyState
                    icon={Building2}
                    title="No units yet"
                    description="Add a project with its number of units, or add listings in Properties."
                />
            ) : (
                <div className="flex flex-col gap-5">
                    <div>
                        <p className="text-sm text-ink-muted">
                            <span className="text-[22px] font-medium text-ink tabular-nums">
                                {inventory.total.toLocaleString('en-IN')}
                            </span>{' '}
                            {scope ? `units in ${scope}` : 'units and listings'}
                        </p>
                        <div className="mt-3">
                            <StatusBar
                                counts={inventory.totals}
                                total={inventory.total}
                                tall
                            />
                        </div>
                        <ul className="mt-3 grid grid-cols-2 gap-x-4 gap-y-2 text-sm">
                            {order
                                .filter(
                                    (s) =>
                                        s !== 'rented' ||
                                        (inventory.totals.rented ?? 0) > 0,
                                )
                                .map((s) => (
                                    <li
                                        key={s}
                                        className="flex items-start gap-2"
                                    >
                                        <span
                                            className={cn(
                                                'mt-1.5 size-2.5 shrink-0 rounded-sm',
                                                fill[s],
                                            )}
                                            aria-hidden="true"
                                        />
                                        <span>
                                            <span className="font-medium text-ink tabular-nums">
                                                {(
                                                    inventory.totals[s] ?? 0
                                                ).toLocaleString('en-IN')}
                                            </span>{' '}
                                            <span className="text-ink-muted">
                                                {(label[s] ?? s).toLowerCase()}
                                            </span>
                                            {(value[s] ?? 0) > 0 && (
                                                <span className="block text-xs text-ink-muted tabular-nums">
                                                    {formatINRShort(
                                                        value[s] ?? 0,
                                                    )}
                                                </span>
                                            )}
                                        </span>
                                    </li>
                                ))}
                        </ul>
                    </div>

                    {inventory.projects.length > 1 && (
                        <ul className="flex flex-col gap-3 border-t border-line pt-4">
                            {inventory.projects.map((p) => (
                                <li key={p.id ?? 'none'} className="text-sm">
                                    <div className="flex items-baseline justify-between gap-3">
                                        <span className="truncate text-ink">
                                            {p.name}
                                        </span>
                                        <span className="shrink-0 text-xs text-ink-muted tabular-nums">
                                            {p.counts.available ?? 0} of{' '}
                                            {p.total} available
                                        </span>
                                    </div>
                                    <div className="mt-1.5">
                                        <StatusBar
                                            counts={p.counts}
                                            total={p.total}
                                        />
                                    </div>
                                </li>
                            ))}
                            {inventory.moreProjects > 0 && (
                                <li className="text-xs text-ink-muted">
                                    And {inventory.moreProjects} more{' '}
                                    {inventory.moreProjects === 1
                                        ? 'project'
                                        : 'projects'}
                                    . Choose one in the switcher to see it
                                    alone.
                                </li>
                            )}
                        </ul>
                    )}
                </div>
            )}
        </Panel>
    );
}
