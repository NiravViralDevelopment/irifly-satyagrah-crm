import { Head, router } from '@inertiajs/react';
import { BadgeCheck, FileImage, Receipt, Search, XCircle } from 'lucide-react';
import { useState } from 'react';
import { FormDialog } from '@/components/platform/form-sheet';
import { TabBar } from '@/components/platform/tab-bar';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    DataTable,
    EmptyState,
    Field,
    PageHeader,
    Pagination,
    Panel,
    StatusBadge,
} from '@/design-system';
import type { Column } from '@/design-system';
import { formatDate, formatINR, formatTime } from '@/lib/format';
import { show as groupShow } from '@/routes/admin/groups';
import {
    index as paymentsIndex,
    proof,
    receipt,
    reject,
    verify,
} from '@/routes/admin/payments';
import { edit as settingsEdit } from '@/routes/admin/settings';
import type { Paginated, Payment } from '@/types/platform';

type Props = {
    payments: Paginated<Payment>;
    counts: Partial<Record<string, number>>;
    filters: { status: string; q: string };
    upiConfigured: boolean;
};

const today = () => new Date().toISOString().slice(0, 10);

export default function PaymentsIndex({
    payments,
    counts,
    filters,
    upiConfigured,
}: Props) {
    const [q, setQ] = useState(filters.q);
    const [verifying, setVerifying] = useState<Payment | null>(null);
    const [rejecting, setRejecting] = useState<Payment | null>(null);

    const apply = (next: Partial<Props['filters']>) =>
        router.get(
            paymentsIndex().url,
            Object.fromEntries(
                Object.entries({ ...filters, ...next }).filter(([, v]) => v),
            ),
            { preserveState: true, replace: true },
        );

    const tabs = [
        {
            value: 'to_verify',
            label: 'To verify',
            count: counts.submitted ?? 0,
        },
        { value: 'verified', label: 'Verified', count: counts.verified ?? 0 },
        {
            value: 'awaiting',
            label: 'Not paid yet',
            count: counts.awaiting ?? 0,
        },
        { value: 'rejected', label: 'Rejected', count: counts.rejected ?? 0 },
        {
            value: 'cancelled',
            label: 'Cancelled',
            count: counts.cancelled ?? 0,
        },
    ];

    const columns: Column<Payment>[] = [
        {
            key: 'group',
            header: 'Group',
            className: 'min-w-48',
            cell: (p) => (
                <div className="min-w-0">
                    {p.group ? (
                        <a
                            href={groupShow(p.group.id).url}
                            className="font-medium text-ink hover:underline"
                            onClick={(e) => e.stopPropagation()}
                        >
                            {p.group.name}
                        </a>
                    ) : (
                        <span className="text-ink-muted">Removed group</span>
                    )}
                    <span className="block text-[13px] text-ink-muted tabular-nums">
                        {p.reference}, {p.planName}{' '}
                        {p.billingCycle.label.toLowerCase()}
                    </span>
                </div>
            ),
        },
        {
            key: 'total',
            header: 'Total',
            align: 'right',
            cell: (p) => (
                <div>
                    <span className="font-medium tabular-nums">
                        {formatINR(p.total)}
                    </span>
                    <span className="block text-xs text-ink-muted tabular-nums">
                        incl. {formatINR(p.gstAmount)} GST
                    </span>
                </div>
            ),
        },
        {
            key: 'utr',
            header: 'Reference',
            className: 'whitespace-nowrap',
            cell: (p) => (
                <div>
                    <span className="tabular-nums">
                        {p.transactionReference ?? (
                            <span className="text-ink-muted">None yet</span>
                        )}
                    </span>
                    <span className="block text-xs text-ink-muted">
                        {p.method.label}
                    </span>
                </div>
            ),
        },
        {
            key: 'when',
            header: filters.status === 'verified' ? 'Verified' : 'Sent',
            className: 'hidden md:table-cell whitespace-nowrap',
            cell: (p) => {
                const at =
                    filters.status === 'verified'
                        ? p.verifiedAt
                        : (p.submittedAt ?? p.createdAt);

                return at ? (
                    <div>
                        {formatDate(at)}
                        <span className="block text-xs text-ink-muted">
                            {formatTime(at)}
                            {p.requestedBy ? `, by ${p.requestedBy}` : ''}
                        </span>
                    </div>
                ) : null;
            },
        },
        {
            key: 'status',
            header: 'Status',
            cell: (p) => (
                <div className="flex flex-col items-start gap-0.5">
                    <StatusBadge tone={p.status.tone}>
                        {p.status.label}
                    </StatusBadge>
                    {p.rejectionReason && (
                        <span className="max-w-48 text-xs text-ink-muted">
                            {p.rejectionReason}
                        </span>
                    )}
                </div>
            ),
        },
        {
            key: 'actions',
            header: 'Actions',
            align: 'right',
            cell: (p) => (
                <div className="flex justify-end gap-1">
                    {p.hasProof && (
                        <Button variant="ghost" size="sm" asChild>
                            <a
                                href={proof(p.id).url}
                                target="_blank"
                                rel="noopener"
                            >
                                <FileImage />
                                Screenshot
                            </a>
                        </Button>
                    )}
                    {p.status.value === 'submitted' && (
                        <>
                            <Button size="sm" onClick={() => setVerifying(p)}>
                                <BadgeCheck />
                                Verify
                            </Button>
                            <Button
                                size="sm"
                                variant="outline"
                                onClick={() => setRejecting(p)}
                            >
                                <XCircle />
                                Reject
                            </Button>
                        </>
                    )}
                    {p.status.value === 'verified' && (
                        <Button variant="ghost" size="sm" asChild>
                            <a
                                href={receipt(p.id).url}
                                target="_blank"
                                rel="noopener"
                            >
                                <Receipt />
                                Receipt
                            </a>
                        </Button>
                    )}
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title="Payments" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="Payments"
                    description="Groups pay by UPI from their Subscription page and send the reference. Check it reached the bank, then verify to extend their plan."
                />

                {!upiConfigured && (
                    <p
                        role="status"
                        className="rounded-md bg-amber-soft px-4 py-3 text-sm text-amber-ink"
                    >
                        Groups cannot pay by QR until you add your UPI ID.{' '}
                        <a
                            href={settingsEdit().url}
                            className="font-medium underline underline-offset-2"
                        >
                            Add it in Settings
                        </a>
                        .
                    </p>
                )}

                <Panel>
                    <TabBar
                        label="Payment status"
                        tabs={tabs}
                        value={filters.status}
                        onChange={(status) => apply({ status, q: '' })}
                    />
                    <form
                        className="relative border-b border-line px-4 py-3"
                        onSubmit={(e) => {
                            e.preventDefault();
                            apply({ q });
                        }}
                    >
                        <Search
                            className="pointer-events-none absolute top-1/2 left-6.5 size-4 -translate-y-1/2 text-ink-muted"
                            aria-hidden="true"
                        />
                        <Input
                            type="search"
                            value={q}
                            onChange={(e) => setQ(e.target.value)}
                            placeholder="Search by group, receipt number or UTR"
                            aria-label="Search payments"
                            className="pl-8"
                        />
                    </form>
                    <DataTable
                        columns={columns}
                        rows={payments.data}
                        rowKey={(p) => String(p.id)}
                        empty={
                            <EmptyState
                                icon={BadgeCheck}
                                title={
                                    filters.status === 'to_verify'
                                        ? 'Nothing to verify'
                                        : 'No payments here'
                                }
                                description={
                                    filters.q
                                        ? 'Nothing matches that search.'
                                        : filters.status === 'to_verify'
                                          ? 'Payments that groups have paid and sent a reference for show here.'
                                          : undefined
                                }
                            />
                        }
                    />
                    <Pagination page={payments} noun="payments" />
                </Panel>
            </div>

            {verifying && (
                <FormDialog
                    open
                    onOpenChange={(open) => !open && setVerifying(null)}
                    title={`Verify ${formatINR(verifying.total)} from ${verifying.group?.name ?? 'this group'}`}
                    description={`Check that ${formatINR(verifying.total)} with reference ${verifying.transactionReference} reached your account. Verifying extends their ${verifying.planName} plan by ${verifying.months} ${verifying.months === 1 ? 'month' : 'months'} and emails them a receipt.`}
                    form={verify.form(verifying.id)}
                    submitLabel="Verify payment"
                    formKey={verifying.id}
                >
                    {({ errors }) => (
                        <Field
                            label="Received on"
                            htmlFor="v-paid-on"
                            error={errors.paid_on}
                            hint="The date on your bank statement."
                        >
                            <Input
                                id="v-paid-on"
                                name="paid_on"
                                type="date"
                                max={today()}
                                defaultValue={today()}
                            />
                        </Field>
                    )}
                </FormDialog>
            )}

            {rejecting && (
                <FormDialog
                    open
                    onOpenChange={(open) => !open && setRejecting(null)}
                    title="Reject payment"
                    description="The group is emailed your reason and can send the right reference or pay again."
                    form={reject.form(rejecting.id)}
                    submitLabel="Reject payment"
                    destructive
                    formKey={rejecting.id}
                >
                    {({ errors }) => (
                        <Field
                            label="Reason"
                            htmlFor="r-reason"
                            error={errors.reason}
                        >
                            <Input
                                id="r-reason"
                                name="reason"
                                required
                                maxLength={255}
                                placeholder="No payment with this UTR reached our account"
                            />
                        </Field>
                    )}
                </FormDialog>
            )}
        </>
    );
}
