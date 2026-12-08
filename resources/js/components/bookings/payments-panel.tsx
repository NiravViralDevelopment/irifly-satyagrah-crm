import { router } from '@inertiajs/react';
import { CalendarRange, MoreHorizontal, Plus, Wallet } from 'lucide-react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { EmptyState, Panel, StatusBadge } from '@/design-system';
import { INSTALLMENT_STATES, paidPercent } from '@/lib/bookings';
import { formatDate, formatINR } from '@/lib/format';
import { cn } from '@/lib/utils';
import { destroy, status as paymentStatus } from '@/routes/bookings/payments';
import type { BookingLedger, BookingPayment } from '@/types/crm';

/** Paid against the net value, the balance and anything overdue. */
export function CollectionSummary({
    ledger,
    netValue,
}: {
    ledger: BookingLedger;
    netValue: number;
}) {
    const pct = paidPercent(ledger.paid, netValue);

    return (
        <div className="flex flex-col gap-3 px-4 py-4">
            <div className="flex flex-wrap items-baseline justify-between gap-2">
                <p className="text-sm text-ink-muted">
                    <span className="text-xl font-semibold text-ink tabular-nums">
                        {formatINR(ledger.paid)}
                    </span>{' '}
                    paid of{' '}
                    <span className="tabular-nums">{formatINR(netValue)}</span>
                </p>
                <p className="text-sm text-ink tabular-nums">{pct}%</p>
            </div>
            <div
                className="h-2 overflow-hidden rounded-full bg-surface-sunken"
                role="progressbar"
                aria-label="Paid so far"
                aria-valuemin={0}
                aria-valuemax={100}
                aria-valuenow={pct}
            >
                <div
                    className="h-full rounded-full bg-shoal"
                    style={{ width: `${pct}%` }}
                />
            </div>
            <dl className="grid grid-cols-2 gap-3 sm:grid-cols-3">
                <div>
                    <dt className="text-xs text-ink-muted">Balance</dt>
                    <dd className="text-sm font-semibold text-ink tabular-nums">
                        {formatINR(ledger.balance)}
                    </dd>
                </div>
                <div>
                    <dt className="text-xs text-ink-muted">Overdue</dt>
                    <dd
                        className={cn(
                            'text-sm font-semibold tabular-nums',
                            ledger.overdue > 0 ? 'text-coral-ink' : 'text-ink',
                        )}
                    >
                        {formatINR(ledger.overdue)}
                    </dd>
                </div>
                {ledger.pending > 0 && (
                    <div>
                        <dt className="text-xs text-ink-muted">
                            Cheques to clear
                        </dt>
                        <dd className="text-sm font-semibold text-amber-ink tabular-nums">
                            {formatINR(ledger.pending)}
                        </dd>
                    </div>
                )}
            </dl>
            {ledger.next && (
                <p className="text-[13px] text-ink-muted">
                    Next: {ledger.next.label},{' '}
                    <span className="text-ink tabular-nums">
                        {formatINR(ledger.next.amount)}
                    </span>
                    {ledger.next.due_on
                        ? ` due ${formatDate(ledger.next.due_on)}`
                        : ''}
                    .
                </p>
            )}
        </div>
    );
}

/** Every receipt on the sale, with clearing and removal. */
export function PaymentsPanel({
    bookingId,
    payments,
    canRecord,
    canRemove,
    onRecord,
}: {
    bookingId: number;
    payments: BookingPayment[];
    canRecord: boolean;
    canRemove: boolean;
    onRecord: () => void;
}) {
    const [removing, setRemoving] = useState<BookingPayment | null>(null);
    const [busy, setBusy] = useState(false);

    const mark = (p: BookingPayment, value: string) =>
        router.patch(
            paymentStatus({ booking: bookingId, payment: p.id }).url,
            { status: value },
            { preserveScroll: true },
        );

    return (
        <Panel
            title="Payments received"
            actions={
                canRecord ? (
                    <Button size="sm" variant="outline" onClick={onRecord}>
                        <Plus />
                        Record payment
                    </Button>
                ) : null
            }
        >
            {payments.length === 0 ? (
                <EmptyState
                    icon={Wallet}
                    title="Nothing received yet"
                    description="Record each payment as it comes in. Each gets a receipt number."
                />
            ) : (
                <ul className="divide-y divide-line">
                    {payments.map((p) => (
                        <li
                            key={p.id}
                            className="flex items-start justify-between gap-3 px-4 py-3"
                        >
                            <div className="min-w-0">
                                <p className="text-sm font-medium text-ink tabular-nums">
                                    {formatINR(p.amount)}
                                    <span className="ml-2 font-normal text-ink-muted">
                                        {p.reference}
                                    </span>
                                    {p.isToken && (
                                        <span className="ml-2 text-[13px] font-normal text-ink-muted">
                                            Token
                                        </span>
                                    )}
                                </p>
                                <p className="text-[13px] text-ink-muted">
                                    {formatDate(p.paidOn)}, {p.mode.label}
                                    {p.instrument ? `, ${p.instrument}` : ''}
                                    {p.bank ? `, ${p.bank}` : ''}
                                </p>
                                {p.notes && !p.isToken && (
                                    <p className="text-[13px] text-ink-muted">
                                        {p.notes}
                                    </p>
                                )}
                            </div>
                            <div className="flex shrink-0 items-center gap-1">
                                <StatusBadge tone={p.status.tone}>
                                    {p.status.label}
                                </StatusBadge>
                                {(canRecord || canRemove) && (
                                    <DropdownMenu>
                                        <DropdownMenuTrigger asChild>
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                aria-label={`Actions for ${p.reference}`}
                                            >
                                                <MoreHorizontal />
                                            </Button>
                                        </DropdownMenuTrigger>
                                        <DropdownMenuContent align="end">
                                            {canRecord &&
                                                p.status.value !==
                                                    'cleared' && (
                                                    <DropdownMenuItem
                                                        onSelect={() =>
                                                            mark(p, 'cleared')
                                                        }
                                                    >
                                                        Mark cleared
                                                    </DropdownMenuItem>
                                                )}
                                            {canRecord &&
                                                p.status.value !== 'bounced' &&
                                                (p.mode.value === 'cheque' ||
                                                    p.mode.value ===
                                                        'demand_draft') && (
                                                    <DropdownMenuItem
                                                        onSelect={() =>
                                                            mark(p, 'bounced')
                                                        }
                                                    >
                                                        Mark bounced
                                                    </DropdownMenuItem>
                                                )}
                                            {canRecord &&
                                                p.status.value === 'cleared' &&
                                                (p.mode.value === 'cheque' ||
                                                    p.mode.value ===
                                                        'demand_draft') && (
                                                    <DropdownMenuItem
                                                        onSelect={() =>
                                                            mark(p, 'pending')
                                                        }
                                                    >
                                                        Back to awaiting
                                                        clearance
                                                    </DropdownMenuItem>
                                                )}
                                            {canRemove && (
                                                <DropdownMenuItem
                                                    className="text-coral-ink"
                                                    onSelect={() =>
                                                        setRemoving(p)
                                                    }
                                                >
                                                    Remove receipt
                                                </DropdownMenuItem>
                                            )}
                                        </DropdownMenuContent>
                                    </DropdownMenu>
                                )}
                            </div>
                        </li>
                    ))}
                </ul>
            )}

            <ConfirmDialog
                open={removing !== null}
                onOpenChange={(o) => !o && setRemoving(null)}
                title={`Remove receipt ${removing?.reference ?? ''}?`}
                description={
                    removing?.isToken
                        ? 'This is the token. Removing it clears the token on the sale too. Use it only for a receipt entered by mistake.'
                        : 'Use this only for a receipt entered by mistake. For a cheque that failed, mark it bounced instead.'
                }
                confirmLabel="Remove receipt"
                processing={busy}
                onConfirm={() => {
                    if (!removing) {
                        return;
                    }

                    setBusy(true);
                    router.delete(
                        destroy({ booking: bookingId, payment: removing.id })
                            .url,
                        {
                            preserveScroll: true,
                            onFinish: () => {
                                setBusy(false);
                                setRemoving(null);
                            },
                        },
                    );
                }}
            />
        </Panel>
    );
}

/** The instalments and where each stands. */
export function SchedulePanel({
    ledger,
    canEdit,
    onEdit,
}: {
    ledger: BookingLedger;
    canEdit: boolean;
    onEdit: () => void;
}) {
    return (
        <Panel
            title="Payment schedule"
            actions={
                canEdit ? (
                    <Button size="sm" variant="outline" onClick={onEdit}>
                        <CalendarRange />
                        {ledger.installments.length === 0
                            ? 'Set schedule'
                            : 'Edit schedule'}
                    </Button>
                ) : null
            }
        >
            {ledger.installments.length === 0 ? (
                <EmptyState
                    icon={CalendarRange}
                    title="No schedule yet"
                    description="Split the sale into instalments with due dates to see what is due and what is overdue."
                />
            ) : (
                <>
                    <ul className="divide-y divide-line">
                        {ledger.installments.map((i, n) => {
                            const state = INSTALLMENT_STATES[i.state];

                            return (
                                <li
                                    key={n}
                                    className="flex items-center justify-between gap-3 px-4 py-2.5"
                                >
                                    <div className="min-w-0">
                                        <p className="truncate text-sm text-ink">
                                            {i.label}
                                        </p>
                                        <p className="text-[13px] text-ink-muted">
                                            {i.due_on
                                                ? `Due ${formatDate(i.due_on)}`
                                                : 'No date'}
                                            {i.state === 'part' ||
                                            (i.state === 'overdue' &&
                                                i.paid > 0)
                                                ? `, ${formatINR(i.paid)} paid`
                                                : ''}
                                        </p>
                                    </div>
                                    <div className="flex shrink-0 items-center gap-2">
                                        <span className="text-sm text-ink tabular-nums">
                                            {formatINR(i.amount)}
                                        </span>
                                        <StatusBadge tone={state.tone}>
                                            {state.label}
                                        </StatusBadge>
                                    </div>
                                </li>
                            );
                        })}
                    </ul>
                    {ledger.unscheduled > 0 && (
                        <p className="border-t border-line px-4 py-2.5 text-[13px] text-amber-ink">
                            {formatINR(ledger.unscheduled)} of the sale is not
                            in the schedule yet.
                        </p>
                    )}
                </>
            )}
        </Panel>
    );
}
