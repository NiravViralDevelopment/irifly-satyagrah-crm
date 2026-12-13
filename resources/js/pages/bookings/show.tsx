import { Head, Link } from '@inertiajs/react';
import { Ban, Building2, FileText, Pencil, Receipt, User } from 'lucide-react';
import { useState } from 'react';
import { BookingSheet } from '@/components/bookings/booking-sheet';
import { PaymentSheet } from '@/components/bookings/payment-sheet';
import {
    CollectionSummary,
    PaymentsPanel,
    SchedulePanel,
} from '@/components/bookings/payments-panel';
import { ScheduleSheet } from '@/components/bookings/schedule-sheet';
import { SignaturePanel } from '@/components/bookings/signature-panel';
import type { BookingSignatureInfo } from '@/components/bookings/signature-panel';
import { RecordDocumentsPanel } from '@/components/documents/record-documents';
import { FormDialog } from '@/components/platform/form-sheet';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Field,
    MoneyInput,
    PageHeader,
    Panel,
    StagePath,
    StatusBadge,
    TextArea,
} from '@/design-system';
import { BOOKING_STAGES, moneyLines, unitLabel } from '@/lib/bookings';
import { formatDate, formatINR } from '@/lib/format';
import {
    form as bookingForm,
    cancel as cancelBooking,
} from '@/routes/bookings';
import { show as customerShow } from '@/routes/customers';
import { show as propertyShow } from '@/routes/properties';
import type {
    Agent,
    BookingActivity,
    BookingDetail,
    BookingLedger,
    BookingOptions,
    BookingPayment,
    Option,
    RecordDocuments,
} from '@/types/crm';

type Props = {
    booking: BookingDetail;
    payments: BookingPayment[];
    ledger: BookingLedger;
    activity: BookingActivity[];
    team: Agent[];
    units: Option[];
    customers: Option[];
    options: BookingOptions;
    documents: RecordDocuments;
    signature: BookingSignatureInfo | null;
    whatsappReady: boolean;
    can: { update: boolean; cancel: boolean; removePayments: boolean };
};

export default function BookingShow({
    booking,
    payments,
    ledger,
    activity,
    team,
    units,
    customers,
    options,
    documents,
    signature,
    whatsappReady,
    can,
}: Props) {
    const [editing, setEditing] = useState(false);
    const [cancelling, setCancelling] = useState(false);
    const [paying, setPaying] = useState(false);
    const [scheduling, setScheduling] = useState(false);

    const cancelled = booking.status.value === 'cancelled';
    const stage = BOOKING_STAGES.findIndex(
        (s) => s.value === booking.status.value,
    );

    return (
        <>
            <Head title={`Sale ${booking.reference}`} />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title={`Sale ${booking.reference}`}
                    description={`${unitLabel(booking.unit)} to ${booking.customer?.name ?? 'a removed customer'}, booked ${formatDate(booking.bookedOn)}.`}
                    actions={
                        <div className="flex items-center gap-2">
                            <StatusBadge tone={booking.status.tone}>
                                {booking.status.label}
                            </StatusBadge>
                            <Button variant="outline" asChild>
                                <Link href={bookingForm(booking.id)}>
                                    <FileText />
                                    Booking form
                                </Link>
                            </Button>
                            {can.update && !cancelled && (
                                <Button
                                    variant="outline"
                                    onClick={() => setEditing(true)}
                                >
                                    <Pencil />
                                    Edit
                                </Button>
                            )}
                            {can.cancel && !cancelled && (
                                <Button
                                    variant="outline"
                                    onClick={() => setCancelling(true)}
                                >
                                    <Ban />
                                    Cancel sale
                                </Button>
                            )}
                        </div>
                    }
                />

                {cancelled ? (
                    <Panel>
                        <div className="flex flex-col gap-1 p-4">
                            <p className="text-sm font-medium text-coral-ink">
                                Cancelled on{' '}
                                {booking.cancelledOn
                                    ? formatDate(booking.cancelledOn)
                                    : 'an unknown date'}
                            </p>
                            {booking.cancellationReason && (
                                <p className="text-sm text-ink-muted">
                                    {booking.cancellationReason}
                                </p>
                            )}
                            {booking.refundAmount !== null && (
                                <p className="text-sm text-ink tabular-nums">
                                    Refunded {formatINR(booking.refundAmount)}
                                    {booking.refundedOn
                                        ? ` on ${formatDate(booking.refundedOn)}`
                                        : ''}
                                    .
                                </p>
                            )}
                        </div>
                    </Panel>
                ) : (
                    <Panel>
                        <div className="p-4">
                            <StagePath
                                stages={BOOKING_STAGES.map((s) => ({
                                    key: s.value,
                                    label: s.label,
                                }))}
                                current={stage}
                                won={booking.status.value === 'registered'}
                            />
                        </div>
                    </Panel>
                )}

                <div className="grid gap-6 lg:grid-cols-[1.4fr_1fr]">
                    <div className="flex min-w-0 flex-col gap-6">
                        <Panel title="The money">
                            <dl className="divide-y divide-line">
                                {moneyLines(booking).map((line) => (
                                    <div
                                        key={line.label}
                                        className="flex items-baseline justify-between gap-4 px-4 py-2.5"
                                    >
                                        <dt
                                            className={
                                                line.kind === 'total'
                                                    ? 'text-sm font-semibold text-ink'
                                                    : 'text-sm text-ink-muted'
                                            }
                                        >
                                            {line.label}
                                            {line.kind === 'less' &&
                                                booking.discountReason && (
                                                    <span className="block text-[13px] text-ink-muted">
                                                        {booking.discountReason}
                                                    </span>
                                                )}
                                        </dt>
                                        <dd
                                            className={`tabular-nums ${
                                                line.kind === 'total'
                                                    ? 'text-base font-semibold text-ink'
                                                    : 'text-sm text-ink'
                                            }`}
                                        >
                                            {line.kind === 'less' ? '− ' : ''}
                                            {formatINR(line.amount)}
                                        </dd>
                                    </div>
                                ))}
                            </dl>
                            {!cancelled && (
                                <div className="border-t border-line">
                                    <CollectionSummary
                                        ledger={ledger}
                                        netValue={booking.netValue}
                                    />
                                </div>
                            )}
                        </Panel>

                        {!cancelled && (
                            <SchedulePanel
                                ledger={ledger}
                                canEdit={can.update}
                                onEdit={() => setScheduling(true)}
                            />
                        )}

                        <PaymentsPanel
                            bookingId={booking.id}
                            payments={payments}
                            canRecord={can.update && !cancelled}
                            canRemove={can.removePayments}
                            onRecord={() => setPaying(true)}
                        />

                        <Panel title="Paperwork">
                            <dl className="divide-y divide-line">
                                <Row
                                    label="Token"
                                    value={
                                        booking.tokenAmount
                                            ? `${formatINR(booking.tokenAmount)}${booking.tokenMode ? `, ${booking.tokenMode.label}` : ''}${booking.tokenPaidOn ? ` on ${formatDate(booking.tokenPaidOn)}` : ''}`
                                            : 'Not taken yet'
                                    }
                                    note={booking.tokenReference}
                                />
                                <Row
                                    label="Agreement"
                                    value={
                                        booking.agreementOn
                                            ? `Signed ${formatDate(booking.agreementOn)}`
                                            : 'Not signed yet'
                                    }
                                    note={booking.agreementNumber}
                                />
                                <Row
                                    label="Registry"
                                    value={
                                        booking.registeredOn
                                            ? `Registered ${formatDate(booking.registeredOn)}`
                                            : 'Not done yet'
                                    }
                                />
                            </dl>
                        </Panel>

                        {booking.notes && (
                            <Panel title="Notes">
                                <p className="px-4 py-3 text-sm whitespace-pre-wrap text-ink">
                                    {booking.notes}
                                </p>
                            </Panel>
                        )}
                    </div>

                    <div className="flex min-w-0 flex-col gap-6">
                        <Panel title="Unit and customer">
                            <ul className="divide-y divide-line">
                                <li>
                                    {booking.unit ? (
                                        <Link
                                            href={propertyShow(booking.unit.id)}
                                            className="flex items-center gap-3 px-4 py-3 hover:bg-surface-sunken/60"
                                        >
                                            <Building2 className="size-4 shrink-0 text-ink-muted" />
                                            <span className="min-w-0">
                                                <span className="block truncate text-sm font-medium text-ink">
                                                    {unitLabel(booking.unit)}
                                                </span>
                                                <span className="block truncate text-[13px] text-ink-muted">
                                                    {booking.unit.reference},{' '}
                                                    {booking.project?.name ??
                                                        booking.unit.locality}
                                                </span>
                                            </span>
                                        </Link>
                                    ) : (
                                        <p className="px-4 py-3 text-sm text-ink-muted">
                                            The unit was removed.
                                        </p>
                                    )}
                                </li>
                                <li>
                                    {booking.customer ? (
                                        <Link
                                            href={customerShow(
                                                booking.customer.id,
                                            )}
                                            className="flex items-center gap-3 px-4 py-3 hover:bg-surface-sunken/60"
                                        >
                                            <User className="size-4 shrink-0 text-ink-muted" />
                                            <span className="min-w-0">
                                                <span className="block truncate text-sm font-medium text-ink">
                                                    {booking.customer.name}
                                                </span>
                                                <span className="block text-[13px] text-ink-muted tabular-nums">
                                                    {booking.customer.mobile}
                                                </span>
                                            </span>
                                        </Link>
                                    ) : (
                                        <p className="px-4 py-3 text-sm text-ink-muted">
                                            The customer was removed.
                                        </p>
                                    )}
                                </li>
                                <li className="flex items-center gap-3 px-4 py-3">
                                    <Receipt className="size-4 shrink-0 text-ink-muted" />
                                    <span className="text-sm text-ink">
                                        {booking.assignee
                                            ? `${booking.assignee.name} is handling this sale.`
                                            : 'No sales person yet.'}
                                    </span>
                                </li>
                            </ul>
                        </Panel>

                        <SignaturePanel
                            bookingId={booking.id}
                            signature={signature}
                            canSend={
                                can.update &&
                                !cancelled &&
                                booking.customer !== null
                            }
                            whatsappReady={whatsappReady}
                            buyerMobile={booking.customer?.mobile ?? null}
                        />

                        <RecordDocumentsPanel
                            record={{
                                kind: 'booking',
                                id: booking.id,
                                name:
                                    booking.customer?.name ?? booking.reference,
                                mobile: null,
                                label: `Sale ${booking.reference}`,
                            }}
                            documents={documents}
                            canAdd={can.update}
                        />

                        <Panel title="History">
                            <ul className="divide-y divide-line">
                                {activity.map((a) => (
                                    <li key={a.id} className="px-4 py-2.5">
                                        <p className="text-sm text-ink">
                                            {a.title}
                                        </p>
                                        {a.body && (
                                            <p className="text-[13px] text-ink-muted">
                                                {a.body}
                                            </p>
                                        )}
                                        <p className="text-[13px] text-ink-muted">
                                            {a.by ? `${a.by}, ` : ''}
                                            {formatDate(a.at)}
                                        </p>
                                    </li>
                                ))}
                            </ul>
                        </Panel>
                    </div>
                </div>
            </div>

            {can.update && !cancelled && (
                <>
                    <PaymentSheet
                        open={paying}
                        onClose={() => setPaying(false)}
                        bookingId={booking.id}
                        balance={ledger.balance}
                        suggested={ledger.next?.amount ?? null}
                        options={options}
                    />
                    <ScheduleSheet
                        open={scheduling}
                        onClose={() => setScheduling(false)}
                        bookingId={booking.id}
                        netValue={booking.netValue}
                        current={ledger.installments}
                    />
                </>
            )}

            <BookingSheet
                open={editing}
                onClose={() => setEditing(false)}
                booking={booking}
                units={units}
                customers={customers}
                team={team}
                options={options}
            />

            <FormDialog
                open={cancelling}
                onOpenChange={setCancelling}
                title={`Cancel sale ${booking.reference}`}
                description="The unit becomes available again, and the sale stays on record."
                form={cancelBooking.form(booking.id)}
                submitLabel="Cancel the sale"
                formKey={`cancel-${booking.id}`}
            >
                {({ errors }) => (
                    <>
                        <Field
                            label="Why"
                            htmlFor="c-reason"
                            error={errors.cancellation_reason}
                        >
                            <TextArea
                                id="c-reason"
                                name="cancellation_reason"
                                rows={3}
                                required
                                maxLength={255}
                                placeholder="Loan refused, customer withdrew…"
                            />
                        </Field>
                        <MoneyInput
                            label="Refund"
                            name="refund_amount"
                            optional
                            error={errors.refund_amount}
                        />
                        <Field
                            label="Refunded on"
                            htmlFor="c-refund-date"
                            error={errors.refunded_on}
                            optional
                        >
                            <Input
                                id="c-refund-date"
                                name="refunded_on"
                                type="date"
                                max={new Date().toISOString().slice(0, 10)}
                            />
                        </Field>
                    </>
                )}
            </FormDialog>
        </>
    );
}

/** One label and value line in the paperwork panel. */
function Row({
    label,
    value,
    note,
}: {
    label: string;
    value: string;
    note?: string | null;
}) {
    return (
        <div className="flex items-baseline justify-between gap-4 px-4 py-2.5">
            <dt className="text-sm text-ink-muted">{label}</dt>
            <dd className="text-right text-sm text-ink">
                {value}
                {note && (
                    <span className="block text-[13px] text-ink-muted">
                        {note}
                    </span>
                )}
            </dd>
        </div>
    );
}
