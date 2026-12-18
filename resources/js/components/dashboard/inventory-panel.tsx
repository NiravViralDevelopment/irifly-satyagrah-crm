import { Building2 } from 'lucide-react';
import { CardLink, DashCard } from '@/components/dashboard/card';
import { EmptyState } from '@/design-system';
import { formatINRShort } from '@/lib/format';
import { cn } from '@/lib/utils';
import { index as propertiesIndex } from '@/routes/properties';
import type { DashboardInventory } from '@/types/crm';

/**
 * Sold, booked, available and rented. Checked for colour-blind and dark-mode
 * separation as a set (rose rather than cyan for rented, which sat too close
 * to the blue of available).
 */
const fill: Record<string, string> = {
    sold: 'bg-shoal',
    booked: 'bg-amber',
    available: 'bg-tide',
    rented: 'bg-rose',
};

const wash: Record<string, string> = {
    sold: 'bg-shoal-soft/70',
    booked: 'bg-amber-soft/70',
    available: 'bg-tide-soft/70',
    rented: 'bg-rose-soft/70',
};

const order = ['sold', 'booked', 'available', 'rented'];

/** One horizontal bar split by status, with 2px surface gaps between the parts. */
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
                tall ? 'h-2.5' : 'h-1.5',
            )}
            aria-hidden="true"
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
    const shown = order.filter(
        (s) => s !== 'rented' || (inventory.totals.rented ?? 0) > 0,
    );

    return (
        <DashCard
            icon={Building2}
            accent="shoal"
            title="Units"
            caption="What is sold, booked and still for sale."
            action={<CardLink href={propertiesIndex()}>Properties</CardLink>}
        >
            {inventory.total === 0 ? (
                <EmptyState
                    icon={Building2}
                    title="No units yet"
                    description="Add a project with its number of units, or add listings in Properties."
                />
            ) : (
                <div
                    className={cn(
                        'grid grid-cols-1 gap-6',
                        inventory.projects.length > 1 &&
                            'lg:grid-cols-2 lg:gap-10',
                    )}
                >
                    <div>
                        <p className="flex items-baseline gap-2">
                            <span className="text-[28px] leading-8 font-semibold tracking-[-0.02em] text-ink">
                                {inventory.total.toLocaleString('en-IN')}
                            </span>
                            <span className="text-sm text-ink-muted">
                                {scope
                                    ? `units in ${scope}`
                                    : 'units and listings'}
                            </span>
                        </p>
                        <div className="mt-3">
                            <StatusBar
                                counts={inventory.totals}
                                total={inventory.total}
                                tall
                            />
                        </div>
                        <ul
                            className={cn(
                                'mt-4 grid grid-cols-2 gap-2',
                                shown.length === 4 && 'sm:grid-cols-4',
                                shown.length === 3 && 'sm:grid-cols-3',
                            )}
                        >
                            {shown.map((s) => (
                                <li
                                    key={s}
                                    className={cn(
                                        'rounded-lg px-3 py-2.5',
                                        wash[s],
                                    )}
                                >
                                    <span className="flex items-center gap-1.5 text-xs font-medium text-ink-muted">
                                        <span
                                            className={cn(
                                                'size-2 rounded-full',
                                                fill[s],
                                            )}
                                            aria-hidden="true"
                                        />
                                        {label[s] ?? s}
                                    </span>
                                    <span className="mt-0.5 block text-lg leading-6 font-semibold text-ink">
                                        {(
                                            inventory.totals[s] ?? 0
                                        ).toLocaleString('en-IN')}
                                    </span>
                                    <span className="block text-xs text-ink-muted tabular-nums">
                                        {(value[s] ?? 0) > 0
                                            ? formatINRShort(value[s] ?? 0)
                                            : ' '}
                                    </span>
                                </li>
                            ))}
                        </ul>
                        {(inventory.values.sold > 0 ||
                            inventory.values.booked > 0 ||
                            inventory.values.available > 0) && (
                            <p className="mt-4 rounded-lg bg-surface-sunken/60 px-3 py-2.5 text-[13px] text-ink-muted">
                                <span className="font-semibold text-ink">
                                    {formatINRShort(
                                        inventory.values.sold +
                                            inventory.values.booked,
                                    )}
                                </span>{' '}
                                sold and booked so far, and{' '}
                                <span className="font-semibold text-ink">
                                    {formatINRShort(inventory.values.available)}
                                </span>{' '}
                                still for sale.
                            </p>
                        )}
                    </div>

                    {inventory.projects.length > 1 && (
                        <div className="border-t border-line/70 pt-4 lg:border-t-0 lg:border-l lg:pt-0 lg:pl-10">
                            <h3 className="text-xs font-semibold tracking-wide text-ink-muted uppercase">
                                By project
                            </h3>
                            <ul className="mt-3 flex flex-col gap-3">
                                {inventory.projects.map((p) => (
                                    <li
                                        key={p.id ?? 'none'}
                                        className="text-sm"
                                    >
                                        <div className="flex items-baseline justify-between gap-3">
                                            <span className="truncate font-medium text-ink">
                                                {p.name}
                                            </span>
                                            <span className="shrink-0 text-xs text-ink-muted tabular-nums">
                                                <span className="font-semibold text-ink">
                                                    {p.counts.available ?? 0}
                                                </span>{' '}
                                                of {p.total} available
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
                                        . Choose one on the Projects page to see
                                        it alone.
                                    </li>
                                )}
                            </ul>
                        </div>
                    )}
                </div>
            )}
        </DashCard>
    );
}
