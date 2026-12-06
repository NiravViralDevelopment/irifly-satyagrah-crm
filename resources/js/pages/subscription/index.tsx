import { Head, Link, router } from '@inertiajs/react';
import { Check, Clock, Receipt, XCircle } from 'lucide-react';
import { useState } from 'react';
import { Stat } from '@/components/platform/stat';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { DataTable, PageHeader, Panel, StatusBadge } from '@/design-system';
import type { Column } from '@/design-system';
import { formatDate, formatINR } from '@/lib/format';
import {
    describeEnd,
    planPrice,
    quote,
    usage,
    yearlySaving,
} from '@/lib/platform';
import { cn } from '@/lib/utils';
import { pay, receipt, store } from '@/routes/subscription';
import type { Option } from '@/types/crm';
import type {
    ModuleValue,
    Payment,
    Plan,
    SubscriptionState,
} from '@/types/platform';

type Props = {
    group: {
        name: string;
        plan: Plan | null;
        billingCycle: Option;
        subscription: SubscriptionState;
        usage: {
            users: number;
            userLimit: number;
            projects: number;
            projectLimit: number | null;
        };
    };
    plans: Plan[];
    open: Payment | null;
    payments: Payment[];
    gstPercent: number;
    upiReady: boolean;
    support: { email: string; phone: string };
};

const moduleLabels: Record<ModuleValue, string> = {
    dashboard: 'Dashboard',
    leads: 'Leads',
    customers: 'Customers',
    properties: 'Properties',
    inquiries: 'Inquiries',
    follow_ups: 'Follow-ups',
    site_visits: 'Site visits',
    agents: 'Agents',
    deals: 'Deals',
    tasks: 'Tasks',
    documents: 'Documents',
    expenses: 'Expenses',
    reports: 'Reports',
    users_roles: 'Roles and permissions',
    branches: 'Branches',
};

function OpenPayment({ payment }: { payment: Payment }) {
    if (payment.status.value === 'awaiting') {
        return (
            <div
                role="status"
                className="flex flex-wrap items-center gap-3 rounded-lg border border-tide/30 bg-tide-soft px-4 py-3 text-sm text-tide-ink"
            >
                <Clock className="size-4 shrink-0" aria-hidden="true" />
                <span className="flex-1">
                    You started paying {formatINR(payment.total)} for{' '}
                    {payment.planName},{' '}
                    {payment.billingCycle.label.toLowerCase()}. Finish it to
                    extend your plan.
                </span>
                <Button size="sm" asChild>
                    <Link href={pay(payment.id)}>Continue to pay</Link>
                </Button>
            </div>
        );
    }

    if (payment.status.value === 'submitted') {
        return (
            <div
                role="status"
                className="flex items-start gap-3 rounded-lg border border-amber/30 bg-amber-soft px-4 py-3 text-sm text-amber-ink"
            >
                <Clock className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                <span>
                    Irifly is checking your payment of{' '}
                    {formatINR(payment.total)} (UPI reference{' '}
                    {payment.transactionReference}). This usually takes up to a
                    working day. You will get an email when it is confirmed, and
                    your plan is extended from the day it ends.
                </span>
            </div>
        );
    }

    return (
        <div
            role="alert"
            className="flex flex-wrap items-start gap-3 rounded-lg border border-coral/30 bg-coral-soft px-4 py-3 text-sm text-coral-ink"
        >
            <XCircle className="mt-0.5 size-4 shrink-0" aria-hidden="true" />
            <span className="flex-1">
                Your payment {payment.reference} of {formatINR(payment.total)}{' '}
                could not be confirmed
                {payment.rejectionReason
                    ? `: ${payment.rejectionReason}`
                    : '.'}{' '}
                If you paid, send the right UPI reference. Otherwise choose a
                plan below to pay again.
            </span>
            <Button size="sm" variant="outline" asChild>
                <Link href={pay(payment.id)}>Send the right reference</Link>
            </Button>
        </div>
    );
}

export default function SubscriptionIndex({
    group,
    plans,
    open,
    payments,
    gstPercent,
    upiReady,
    support,
}: Props) {
    const [cycle, setCycle] = useState(
        group.billingCycle.value === 'yearly' ? 'yearly' : 'monthly',
    );
    const [busy, setBusy] = useState<number | null>(null);
    const [error, setError] = useState<string | null>(null);
    const sub = group.subscription;
    const ended = sub.phase === 'grace' || sub.phase === 'expired';
    const checking = open?.status.value === 'submitted';

    const choose = (plan: Plan) => {
        setBusy(plan.id);
        setError(null);
        router.post(
            store().url,
            { plan_id: plan.id, billing_cycle: cycle },
            {
                onError: (errors) =>
                    setError(
                        Object.values(errors)[0] ??
                            'That did not work. Try again.',
                    ),
                onFinish: () => setBusy(null),
            },
        );
    };

    const columns: Column<Payment>[] = [
        {
            key: 'ref',
            header: 'Payment',
            cell: (p) => (
                <div>
                    <span className="font-medium text-ink tabular-nums">
                        {p.reference}
                    </span>
                    <span className="block text-[13px] text-ink-muted">
                        {p.planName}, {p.billingCycle.label.toLowerCase()}
                    </span>
                </div>
            ),
        },
        {
            key: 'period',
            header: 'Period',
            className: 'hidden md:table-cell whitespace-nowrap',
            cell: (p) =>
                p.periodStart && p.periodEnd ? (
                    `${formatDate(p.periodStart)} to ${formatDate(p.periodEnd)}`
                ) : (
                    <span className="text-ink-muted">Not started</span>
                ),
        },
        {
            key: 'total',
            header: 'Total',
            align: 'right',
            cell: (p) => (
                <span className="font-medium tabular-nums">
                    {formatINR(p.total)}
                </span>
            ),
        },
        {
            key: 'status',
            header: 'Status',
            cell: (p) => (
                <StatusBadge tone={p.status.tone}>{p.status.label}</StatusBadge>
            ),
        },
        {
            key: 'receipt',
            header: 'Receipt',
            align: 'right',
            cell: (p) =>
                p.status.value === 'verified' ? (
                    <Button variant="ghost" size="sm" asChild>
                        <a
                            href={receipt(p.id).url}
                            target="_blank"
                            rel="noopener"
                        >
                            <Receipt />
                            Open
                        </a>
                    </Button>
                ) : null,
        },
    ];

    return (
        <>
            <Head title="Subscription" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="Subscription"
                    description={`${group.name}'s Irifly plan, renewals and receipts.`}
                />

                {ended && (
                    <p
                        role="alert"
                        className="rounded-lg bg-coral-soft px-4 py-3 text-sm text-coral-ink"
                    >
                        {sub.phase === 'expired'
                            ? 'Your plan has ended, so the CRM is closed for your team. Your data is safe. Renew below to open it again straight away after Irifly confirms the payment.'
                            : `Your plan ended on ${formatDate(sub.endsAt ?? '')}. Your team can keep working until ${formatDate(sub.graceEndsAt ?? '')}. Renew before then to avoid a pause.`}
                    </p>
                )}

                {open && <OpenPayment payment={open} />}

                <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <Stat
                        label="Current plan"
                        value={group.plan?.name ?? 'None'}
                        hint={
                            <StatusBadge tone={sub.tone}>
                                {sub.label}
                            </StatusBadge>
                        }
                    />
                    <Stat
                        label={
                            sub.phase === 'trial' ? 'Trial ends' : 'Paid until'
                        }
                        value={
                            sub.endsAt ? formatDate(sub.endsAt) : 'No end date'
                        }
                        hint={describeEnd(sub) ?? undefined}
                    />
                    <Stat
                        label="Users"
                        value={usage(group.usage.users, group.usage.userLimit)}
                        hint="Active people in your team"
                    />
                    <Stat
                        label="Projects"
                        value={usage(
                            group.usage.projects,
                            group.usage.projectLimit,
                        )}
                    />
                </div>

                <Panel
                    title={
                        sub.phase === 'trial'
                            ? 'Choose a plan'
                            : 'Renew or change plan'
                    }
                    actions={
                        <div
                            role="radiogroup"
                            aria-label="Billing"
                            className="flex rounded-md border border-line-strong p-0.5"
                        >
                            {[
                                { value: 'monthly', label: 'Monthly' },
                                { value: 'yearly', label: 'Yearly' },
                            ].map((c) => (
                                <button
                                    key={c.value}
                                    type="button"
                                    role="radio"
                                    aria-checked={cycle === c.value}
                                    onClick={() => setCycle(c.value)}
                                    className={cn(
                                        'rounded-sm px-3 py-1 text-[13px] font-medium',
                                        cycle === c.value
                                            ? 'bg-tide text-on-tide'
                                            : 'text-ink-muted hover:text-ink',
                                    )}
                                >
                                    {c.label}
                                </button>
                            ))}
                        </div>
                    }
                >
                    <div className="flex flex-col gap-4 p-4">
                        {!upiReady && (
                            <p className="rounded-md bg-amber-soft px-3 py-2 text-sm text-amber-ink">
                                Online payment is not set up yet. Contact Irifly
                                {support.phone ? ` on ${support.phone}` : ''}
                                {support.email
                                    ? ` or at ${support.email}`
                                    : ''}{' '}
                                to renew.
                            </p>
                        )}
                        {error && (
                            <p
                                role="alert"
                                className="rounded-md bg-coral-soft px-3 py-2 text-sm text-coral-ink"
                            >
                                {error}
                            </p>
                        )}
                        <div className="grid gap-4 lg:grid-cols-3">
                            {plans.map((plan) => {
                                const price = planPrice(plan, cycle);
                                const current = plan.id === group.plan?.id;
                                const saving =
                                    cycle === 'yearly'
                                        ? yearlySaving(plan)
                                        : null;
                                const tooSmall =
                                    plan.userLimit < group.usage.users;

                                return (
                                    <article
                                        key={plan.id}
                                        className={cn(
                                            'flex flex-col rounded-lg border bg-surface',
                                            current
                                                ? 'border-tide'
                                                : 'border-line',
                                        )}
                                    >
                                        <div className="flex flex-1 flex-col gap-3 px-5 py-4">
                                            <div className="flex items-start justify-between gap-2">
                                                <h3 className="text-lg font-semibold text-ink">
                                                    {plan.name}
                                                </h3>
                                                {current && (
                                                    <StatusBadge tone="tide">
                                                        Your plan
                                                    </StatusBadge>
                                                )}
                                            </div>
                                            {price === null ? (
                                                <p className="text-sm text-ink-muted">
                                                    Not sold yearly
                                                </p>
                                            ) : (
                                                <div>
                                                    <p className="text-2xl font-semibold text-ink tabular-nums">
                                                        {formatINR(price)}
                                                        <span className="text-sm font-normal text-ink-muted">
                                                            {cycle === 'yearly'
                                                                ? ' a year'
                                                                : ' a month'}
                                                        </span>
                                                    </p>
                                                    <p className="text-xs text-ink-muted">
                                                        {formatINR(
                                                            quote(
                                                                price,
                                                                gstPercent,
                                                            ).total,
                                                        )}{' '}
                                                        with {gstPercent}% GST
                                                        {saving
                                                            ? `. Saves ${saving}% against monthly.`
                                                            : ''}
                                                    </p>
                                                </div>
                                            )}
                                            <p className="text-sm text-ink">
                                                {plan.userLimit} users,{' '}
                                                {plan.projectLimit === null
                                                    ? 'unlimited projects'
                                                    : `${plan.projectLimit} ${plan.projectLimit === 1 ? 'project' : 'projects'}`}
                                            </p>
                                            <ul className="flex flex-col gap-1 text-sm">
                                                {plan.modules.map((m) => (
                                                    <li
                                                        key={m}
                                                        className="flex items-center gap-2 text-ink"
                                                    >
                                                        <Check
                                                            className="size-4 shrink-0 text-tide-ink"
                                                            aria-hidden="true"
                                                        />
                                                        {moduleLabels[m]}
                                                    </li>
                                                ))}
                                            </ul>
                                        </div>
                                        <div className="border-t border-line px-5 py-3">
                                            <Button
                                                className="w-full"
                                                variant={
                                                    current
                                                        ? 'default'
                                                        : 'outline'
                                                }
                                                disabled={
                                                    !upiReady ||
                                                    price === null ||
                                                    busy !== null ||
                                                    checking ||
                                                    tooSmall
                                                }
                                                onClick={() => choose(plan)}
                                            >
                                                {busy === plan.id && (
                                                    <Spinner />
                                                )}
                                                {current
                                                    ? `Renew ${plan.name}`
                                                    : `Move to ${plan.name}`}
                                            </Button>
                                            {tooSmall && (
                                                <p className="mt-2 text-xs text-ink-muted">
                                                    You have {group.usage.users}{' '}
                                                    active users. Turn some off
                                                    in Team first.
                                                </p>
                                            )}
                                        </div>
                                    </article>
                                );
                            })}
                        </div>
                        <p className="text-xs text-ink-muted">
                            A renewal starts when your current period ends, so
                            paying early loses no days. A new plan applies as
                            soon as the payment is confirmed. Your leads,
                            customers and listings are kept whichever plan you
                            choose.
                        </p>
                    </div>
                </Panel>

                <Panel title="Payments and receipts">
                    <DataTable
                        columns={columns}
                        rows={payments}
                        rowKey={(p) => String(p.id)}
                        empty={
                            <p className="px-4 py-6 text-sm text-ink-muted">
                                No payments yet. Receipts appear here once
                                Irifly confirms a payment.
                            </p>
                        }
                    />
                </Panel>
            </div>
        </>
    );
}
