import { Head, router } from '@inertiajs/react';
import { MoreHorizontal, Plus, Search, ShoppingCart } from 'lucide-react';
import { useEffect, useState } from 'react';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { OrderSheet } from '@/components/construction/order-sheet';
import { ReceiveSheet } from '@/components/construction/receive-sheet';
import { Tile } from '@/components/construction/tile';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import {
    EmptyState,
    PageHeader,
    Pagination,
    Panel,
    SelectInput,
    StatusBadge,
} from '@/design-system';
import { receivedPercent, withUnit } from '@/lib/construction';
import { formatDate, formatINR, formatINRShort } from '@/lib/format';
import {
    cancel,
    destroy,
    index as purchasesIndex,
    send,
} from '@/routes/construction/purchases';
import type {
    MaterialChoice,
    MaterialOptions,
    Option,
    Paginated,
    PurchaseOrder,
} from '@/types/crm';

type Filters = {
    q?: string;
    status?: string;
    vendor_id?: string;
    from?: string;
    to?: string;
};

type Props = {
    scope: string | null;
    orders: Paginated<PurchaseOrder>;
    summary: {
        open: number;
        openValue: number;
        overdue: number;
        orderedThisMonth: number;
    };
    filters: Filters;
    projects: Option[];
    vendors: Option[];
    materials: MaterialChoice[];
    options: MaterialOptions;
    defaultProjectId: number | null;
    today: string;
    can: { manage: boolean };
};

/** Orders placed with vendors and the deliveries against them (95 and 96). */
export default function Purchases({
    scope,
    orders,
    summary,
    filters,
    projects,
    vendors,
    materials,
    options,
    defaultProjectId,
    today,
    can,
}: Props) {
    const [term, setTerm] = useState(filters.q ?? '');
    const [adding, setAdding] = useState(false);
    const [editing, setEditing] = useState<PurchaseOrder | null>(null);
    const [receiving, setReceiving] = useState<PurchaseOrder | null>(null);
    const [confirming, setConfirming] = useState<{
        order: PurchaseOrder;
        action: 'cancel' | 'remove';
    } | null>(null);
    const [busy, setBusy] = useState(false);

    const apply = (next: Filters) =>
        router.get(
            purchasesIndex().url,
            { ...filters, ...next },
            { preserveState: true, preserveScroll: true, replace: true },
        );

    useEffect(() => {
        if (term === (filters.q ?? '')) {
            return;
        }

        const timer = window.setTimeout(
            () => apply({ q: term || undefined }),
            350,
        );

        return () => window.clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [term]);

    return (
        <>
            <Head title="Purchase orders" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="Purchase orders"
                    description={`What is on order for ${scope ?? 'every project'}, and what has reached the store.`}
                    actions={
                        can.manage ? (
                            <Button onClick={() => setAdding(true)}>
                                <Plus />
                                Place an order
                            </Button>
                        ) : null
                    }
                />

                <div className="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                    <Tile
                        label="Orders open"
                        value={String(summary.open)}
                        hint="Sent, waiting on delivery"
                    />
                    <Tile
                        label="Value on order"
                        value={formatINRShort(summary.openValue)}
                        hint="Still to be delivered"
                    />
                    <Tile
                        label="Past their date"
                        value={String(summary.overdue)}
                        hint="Wanted by a day that has gone"
                        tone={summary.overdue > 0 ? 'coral' : undefined}
                    />
                    <Tile
                        label="Ordered this month"
                        value={formatINRShort(summary.orderedThisMonth)}
                        hint={scope ?? 'All projects'}
                    />
                </div>

                <Panel>
                    <div className="flex flex-wrap items-center gap-2 border-b border-line p-3">
                        <div className="relative min-w-56 flex-1">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-muted" />
                            <Input
                                value={term}
                                onChange={(e) => setTerm(e.target.value)}
                                placeholder="Order number, vendor or material"
                                aria-label="Search orders"
                                className="pl-9"
                            />
                        </div>
                        <SelectInput
                            aria-label="Where the order has got to"
                            options={options.orderStatuses}
                            placeholder="Every state"
                            value={filters.status ?? ''}
                            onChange={(e) =>
                                apply({ status: e.target.value || undefined })
                            }
                            className="w-auto min-w-40"
                        />
                        <SelectInput
                            aria-label="Vendor"
                            options={vendors}
                            placeholder="Every vendor"
                            value={filters.vendor_id ?? ''}
                            onChange={(e) =>
                                apply({
                                    vendor_id: e.target.value || undefined,
                                })
                            }
                            className="w-auto min-w-40"
                        />
                    </div>

                    {orders.data.length === 0 ? (
                        <EmptyState
                            icon={ShoppingCart}
                            title="No orders yet"
                            description="Place an order with a vendor and the deliveries against it go straight onto the site's stock."
                            action={
                                can.manage ? (
                                    <Button onClick={() => setAdding(true)}>
                                        <Plus />
                                        Place an order
                                    </Button>
                                ) : null
                            }
                        />
                    ) : (
                        <ul className="divide-y divide-line">
                            {orders.data.map((order) => {
                                const done = receivedPercent(order.items);

                                return (
                                    <li key={order.id} className="px-5 py-4">
                                        <div className="flex flex-wrap items-start justify-between gap-3">
                                            <div className="min-w-0">
                                                <p className="flex items-center gap-2 text-sm font-medium text-ink">
                                                    {order.reference}
                                                    <StatusBadge
                                                        tone={order.status.tone}
                                                    >
                                                        {order.status.label}
                                                    </StatusBadge>
                                                    {order.isOverdue && (
                                                        <StatusBadge tone="coral">
                                                            Past its date
                                                        </StatusBadge>
                                                    )}
                                                </p>
                                                <p className="mt-0.5 truncate text-[13px] text-ink-muted">
                                                    {order.vendor?.name ??
                                                        'No vendor yet'}
                                                    {' · ordered '}
                                                    {formatDate(
                                                        order.orderedOn,
                                                    )}
                                                    {order.expectedOn
                                                        ? ` · wanted by ${formatDate(order.expectedOn)}`
                                                        : ''}
                                                    {order.project
                                                        ? ` · ${order.project.name}`
                                                        : ''}
                                                </p>
                                            </div>

                                            <div className="flex items-center gap-3">
                                                <span className="text-right">
                                                    <span className="block text-sm font-semibold text-ink tabular-nums">
                                                        {formatINR(order.total)}
                                                    </span>
                                                    <span className="block text-[13px] text-ink-muted tabular-nums">
                                                        {order.status.value ===
                                                            'draft' ||
                                                        order.status.value ===
                                                            'cancelled'
                                                            ? order.status.label
                                                            : `${done}% delivered`}
                                                    </span>
                                                </span>
                                                {can.manage && (
                                                    <DropdownMenu>
                                                        <DropdownMenuTrigger
                                                            asChild
                                                        >
                                                            <Button
                                                                variant="ghost"
                                                                size="icon"
                                                                aria-label={`Actions for ${order.reference}`}
                                                            >
                                                                <MoreHorizontal />
                                                            </Button>
                                                        </DropdownMenuTrigger>
                                                        <DropdownMenuContent align="end">
                                                            {order.canReceive && (
                                                                <DropdownMenuItem
                                                                    onSelect={() =>
                                                                        setReceiving(
                                                                            order,
                                                                        )
                                                                    }
                                                                >
                                                                    Take
                                                                    delivery in
                                                                </DropdownMenuItem>
                                                            )}
                                                            {order.status
                                                                .value ===
                                                                'draft' && (
                                                                <DropdownMenuItem
                                                                    onSelect={() =>
                                                                        router.post(
                                                                            send(
                                                                                order.id,
                                                                            )
                                                                                .url,
                                                                            {},
                                                                            {
                                                                                preserveScroll: true,
                                                                            },
                                                                        )
                                                                    }
                                                                >
                                                                    Send to
                                                                    vendor
                                                                </DropdownMenuItem>
                                                            )}
                                                            <DropdownMenuItem
                                                                onSelect={() =>
                                                                    setEditing(
                                                                        order,
                                                                    )
                                                                }
                                                            >
                                                                Edit
                                                            </DropdownMenuItem>
                                                            {order.status
                                                                .value !==
                                                                'cancelled' && (
                                                                <DropdownMenuItem
                                                                    onSelect={() =>
                                                                        setConfirming(
                                                                            {
                                                                                order,
                                                                                action: 'cancel',
                                                                            },
                                                                        )
                                                                    }
                                                                >
                                                                    Cancel order
                                                                </DropdownMenuItem>
                                                            )}
                                                            <DropdownMenuItem
                                                                className="text-coral-ink"
                                                                onSelect={() =>
                                                                    setConfirming(
                                                                        {
                                                                            order,
                                                                            action: 'remove',
                                                                        },
                                                                    )
                                                                }
                                                            >
                                                                Remove
                                                            </DropdownMenuItem>
                                                        </DropdownMenuContent>
                                                    </DropdownMenu>
                                                )}
                                            </div>
                                        </div>

                                        {order.items.length > 0 && (
                                            <ul className="mt-3 flex flex-col gap-1">
                                                {order.items.map((item) => (
                                                    <li
                                                        key={item.id}
                                                        className="flex flex-wrap items-baseline justify-between gap-x-4 text-[13px]"
                                                    >
                                                        <span className="truncate text-ink">
                                                            {item.name}
                                                        </span>
                                                        <span className="flex shrink-0 gap-4 text-ink-muted tabular-nums">
                                                            <span className="w-28 text-right">
                                                                {withUnit(
                                                                    item.quantity,
                                                                    item.unit,
                                                                )}
                                                            </span>
                                                            <span className="w-36 text-right">
                                                                {item.pending >
                                                                0
                                                                    ? `${withUnit(item.pending, item.unit)} to come`
                                                                    : 'all delivered'}
                                                            </span>
                                                            <span className="w-28 text-right">
                                                                {formatINR(
                                                                    item.amount,
                                                                )}
                                                            </span>
                                                        </span>
                                                    </li>
                                                ))}
                                            </ul>
                                        )}
                                    </li>
                                );
                            })}
                        </ul>
                    )}
                    <Pagination page={orders} noun="orders" />
                </Panel>
            </div>

            {can.manage && (
                <>
                    <OrderSheet
                        open={adding}
                        onClose={() => setAdding(false)}
                        projects={projects}
                        vendors={vendors}
                        materials={materials}
                        defaultProjectId={defaultProjectId}
                        today={today}
                    />
                    <OrderSheet
                        open={editing !== null}
                        onClose={() => setEditing(null)}
                        order={editing}
                        projects={projects}
                        vendors={vendors}
                        materials={materials}
                        defaultProjectId={defaultProjectId}
                        today={today}
                    />
                    <ReceiveSheet
                        open={receiving !== null}
                        onClose={() => setReceiving(null)}
                        order={receiving}
                        today={today}
                    />
                    <ConfirmDialog
                        open={confirming !== null}
                        onOpenChange={(o) => !o && setConfirming(null)}
                        title={
                            confirming?.action === 'cancel'
                                ? `Cancel ${confirming.order.reference}?`
                                : `Remove ${confirming?.order.reference ?? 'this order'}?`
                        }
                        description={
                            confirming?.action === 'cancel'
                                ? 'Anything already delivered stays on the site’s stock. The order can no longer take deliveries.'
                                : 'The order and its materials go for good. An order with deliveries against it cannot be removed; cancel it instead.'
                        }
                        confirmLabel={
                            confirming?.action === 'cancel'
                                ? 'Cancel order'
                                : 'Remove order'
                        }
                        processing={busy}
                        onConfirm={() => {
                            if (!confirming) {
                                return;
                            }

                            setBusy(true);
                            const done = {
                                preserveScroll: true,
                                onFinish: () => {
                                    setBusy(false);
                                    setConfirming(null);
                                },
                            };

                            if (confirming.action === 'cancel') {
                                router.post(
                                    cancel(confirming.order.id).url,
                                    {},
                                    done,
                                );
                            } else {
                                router.delete(
                                    destroy(confirming.order.id).url,
                                    done,
                                );
                            }
                        }}
                    />
                </>
            )}
        </>
    );
}
