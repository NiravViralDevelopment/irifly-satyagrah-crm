import { Head, router } from '@inertiajs/react';
import { AlarmClock, Handshake, Plus, Search } from 'lucide-react';
import { useEffect, useState } from 'react';
import { BookingSheet } from '@/components/bookings/booking-sheet';
import { TabBar } from '@/components/platform/tab-bar';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    type Column,
    DataTable,
    EmptyState,
    PageHeader,
    Pagination,
    Panel,
    SelectInput,
    StatusBadge,
} from '@/design-system';
import { unitLabel } from '@/lib/bookings';
import { formatDate, formatINRShort } from '@/lib/format';
import { index as bookingsIndex, show as bookingShow } from '@/routes/bookings';
import type {
    Agent,
    Booking,
    BookingOptions,
    Option,
    Paginated,
} from '@/types/crm';

type Filters = {
    q?: string;
    status?: string;
    assigned_to?: string;
    from?: string;
    to?: string;
    dues?: string;
};

type Row = Booking & { paid: number; overdue: number };

type Props = {
    bookings: Paginated<Row>;
    counts: Record<string, number | undefined>;
    summary: {
        liveCount: number;
        liveValue: number;
        collected: number;
        outstanding: number;
        overdueCount: number;
        overdueAmount: number;
        registered: number;
    };
    filters: Filters;
    team: Agent[];
    units: Option[];
    customers: Option[];
    options: BookingOptions;
    can: { create: boolean; manage: boolean };
};

export default function BookingsIndex({
    bookings,
    counts,
    summary,
    filters,
    team,
    units,
    customers,
    options,
    can,
}: Props) {
    const [term, setTerm] = useState(filters.q ?? '');
    const [adding, setAdding] = useState(false);
    const [unitId, setUnitId] = useState('');

    // From the unit grid: /bookings?new=1&unit=12 opens the form with the unit chosen.
    useEffect(() => {
        const params = new URLSearchParams(window.location.search);

        if (params.get('new') === '1') {
            const unit = params.get('unit') ?? '';
            setUnitId(units.some((u) => u.value === unit) ? unit : '');
            setAdding(true);
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    const apply = (next: Filters) =>
        router.get(
            bookingsIndex().url,
            { ...filters, ...next },
            { preserveState: true, preserveScroll: true, replace: true },
        );

    // Search as you type, but only once typing pauses.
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

    const live = summary.liveCount;

    const columns: Column<Row>[] = [
        {
            key: 'reference',
            header: 'Sale',
            cell: (b) => (
                <span className="block">
                    <span className="block font-medium text-ink tabular-nums">
                        {b.reference}
                    </span>
                    <span className="block text-[13px] text-ink-muted">
                        {formatDate(b.bookedOn)}
                    </span>
                </span>
            ),
        },
        {
            key: 'unit',
            header: 'Unit',
            cell: (b) => (
                <span className="block min-w-0">
                    <span className="block truncate font-medium text-ink">
                        {unitLabel(b.unit)}
                    </span>
                    <span className="block truncate text-[13px] text-ink-muted">
                        {b.project?.name ?? b.unit?.locality ?? '—'}
                    </span>
                </span>
            ),
        },
        {
            key: 'customer',
            header: 'Customer',
            cell: (b) => (
                <span className="block min-w-0">
                    <span className="block truncate font-medium text-ink">
                        {b.customer?.name ?? '—'}
                    </span>
                    <span className="block text-[13px] text-ink-muted tabular-nums">
                        {b.customer?.mobile ?? ''}
                    </span>
                </span>
            ),
        },
        {
            key: 'value',
            header: 'Net value',
            className: 'text-right',
            cell: (b) => (
                <span className="block text-right font-medium text-ink tabular-nums">
                    {formatINRShort(b.netValue)}
                </span>
            ),
        },
        {
            key: 'paid',
            header: 'Paid',
            className: 'text-right',
            cell: (b) => {
                const balance = Math.max(0, b.netValue - b.paid);

                return (
                    <span className="block text-right">
                        <span className="block text-ink tabular-nums">
                            {b.paid ? formatINRShort(b.paid) : '—'}
                        </span>
                        {b.status.value === 'cancelled' ? null : b.overdue >
                          0 ? (
                            <span className="block text-[13px] text-coral-ink tabular-nums">
                                {formatINRShort(b.overdue)} overdue
                            </span>
                        ) : balance === 0 ? (
                            <span className="block text-[13px] text-shoal-ink">
                                Paid in full
                            </span>
                        ) : (
                            <span className="block text-[13px] text-ink-muted tabular-nums">
                                {formatINRShort(balance)} to go
                            </span>
                        )}
                    </span>
                );
            },
        },
        {
            key: 'status',
            header: 'Status',
            cell: (b) => (
                <StatusBadge tone={b.status.tone}>{b.status.label}</StatusBadge>
            ),
        },
    ];

    return (
        <>
            <Head title="Bookings" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="Bookings"
                    description={
                        live === 0
                            ? 'No live sales yet. Record one when a customer books a unit.'
                            : `${live} live ${live === 1 ? 'sale' : 'sales'} worth ${formatINRShort(summary.liveValue)}. Collected ${formatINRShort(summary.collected)}, ${formatINRShort(summary.outstanding)} still to come.`
                    }
                    actions={
                        can.create ? (
                            <Button onClick={() => setAdding(true)}>
                                <Plus />
                                Record a sale
                            </Button>
                        ) : null
                    }
                />

                <Panel>
                    <TabBar
                        label="Sale status"
                        tabs={[
                            {
                                value: '',
                                label: 'All',
                                count: bookings.meta.total,
                            },
                            { value: 'live', label: 'Live', count: live },
                            ...options.statuses.map((s) => ({
                                value: s.value,
                                label: s.label,
                                count: counts[s.value] ?? 0,
                            })),
                        ]}
                        value={filters.status ?? ''}
                        onChange={(status) =>
                            apply({ status: status || undefined })
                        }
                    />

                    <div className="flex flex-wrap items-center gap-2 border-b border-line p-3">
                        <div className="relative min-w-56 flex-1">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-muted" />
                            <Input
                                value={term}
                                onChange={(e) => setTerm(e.target.value)}
                                placeholder="Sale number, customer or unit"
                                aria-label="Search sales"
                                className="pl-9"
                            />
                        </div>

                        <SelectInput
                            aria-label="Sales person"
                            options={[
                                { value: 'unassigned', label: 'Unassigned' },
                                ...team.map((a) => ({
                                    value: String(a.id),
                                    label: a.name,
                                })),
                            ]}
                            placeholder="Any sales person"
                            value={filters.assigned_to ?? ''}
                            onChange={(e) =>
                                apply({
                                    assigned_to: e.target.value || undefined,
                                })
                            }
                            className="w-auto min-w-40"
                        />

                        <label className="flex items-center gap-1.5 text-[13px] text-ink-muted">
                            Booked from
                            <Input
                                type="date"
                                value={filters.from ?? ''}
                                onChange={(e) =>
                                    apply({ from: e.target.value || undefined })
                                }
                                className="w-auto"
                            />
                        </label>
                        <label className="flex items-center gap-1.5 text-[13px] text-ink-muted">
                            to
                            <Input
                                type="date"
                                value={filters.to ?? ''}
                                onChange={(e) =>
                                    apply({ to: e.target.value || undefined })
                                }
                                className="w-auto"
                            />
                        </label>

                        {(summary.overdueCount > 0 || filters.dues) && (
                            <Button
                                type="button"
                                variant={filters.dues ? 'default' : 'outline'}
                                aria-pressed={Boolean(filters.dues)}
                                onClick={() =>
                                    apply({
                                        dues: filters.dues
                                            ? undefined
                                            : 'overdue',
                                    })
                                }
                            >
                                <AlarmClock />
                                {summary.overdueCount} overdue,{' '}
                                {formatINRShort(summary.overdueAmount)}
                            </Button>
                        )}
                    </div>

                    <DataTable
                        columns={columns}
                        rows={bookings.data}
                        rowKey={(b) => String(b.id)}
                        rowLabel={(b) => `Sale ${b.reference}`}
                        onOpen={(b) => router.visit(bookingShow(b.id).url)}
                        empty={
                            <EmptyState
                                icon={Handshake}
                                title="No sales here"
                                description="Record a sale when a customer books a unit. The unit is marked booked for you."
                                action={
                                    can.create ? (
                                        <Button onClick={() => setAdding(true)}>
                                            <Plus />
                                            Record a sale
                                        </Button>
                                    ) : null
                                }
                            />
                        }
                    />
                    <Pagination page={bookings} noun="sales" />
                </Panel>
            </div>

            <BookingSheet
                open={adding}
                onClose={() => setAdding(false)}
                units={units}
                defaultUnitId={unitId}
                customers={customers}
                team={team}
                options={options}
            />
        </>
    );
}
