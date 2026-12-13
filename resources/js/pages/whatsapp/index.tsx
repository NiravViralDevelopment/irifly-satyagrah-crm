import { Head, Link, router } from '@inertiajs/react';
import {
    Check,
    CheckCheck,
    CircleAlert,
    Clock,
    MessageCircle,
    Search,
    Settings2,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import { Tile } from '@/components/construction/tile';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    EmptyState,
    PageHeader,
    Pagination,
    Panel,
    SelectInput,
    StatusBadge,
} from '@/design-system';
import { formatDate, formatPhoneIN } from '@/lib/format';
import { show as showCustomer } from '@/routes/customers';
import { show as showLead } from '@/routes/leads';
import { index as whatsappIndex } from '@/routes/whatsapp';
import { edit as editSettings } from '@/routes/whatsapp/settings';
import type { WhatsAppMessage, WhatsAppPageProps } from '@/types/whatsapp';

const periods = [
    { value: 'today', label: 'Today' },
    { value: 'week', label: 'Last 7 days' },
    { value: 'month', label: 'Last 30 days' },
    { value: 'all', label: 'All time' },
];

const statuses = [
    { value: 'sent', label: 'Sent, not delivered yet' },
    { value: 'delivered', label: 'Delivered, not read' },
    { value: 'read', label: 'Read' },
    { value: 'failed', label: 'Failed' },
];

const timeFormat = new Intl.DateTimeFormat('en-IN', {
    hour: 'numeric',
    minute: '2-digit',
});

function percent(part: number, whole: number): number {
    return whole > 0 ? Math.round((part / whole) * 100) : 0;
}

/** WhatsApp's own ticks: one for sent, two for delivered, two blue for read. */
export function Ticks({ message }: { message: WhatsAppMessage }) {
    const { value, label } = message.status;
    const Icon =
        value === 'failed'
            ? CircleAlert
            : value === 'sent'
              ? Check
              : value === 'read' || value === 'delivered'
                ? CheckCheck
                : Clock;

    return (
        <span
            className={
                value === 'read'
                    ? 'inline-flex items-center gap-1 text-xs text-tide-ink'
                    : value === 'failed'
                      ? 'inline-flex items-center gap-1 text-xs text-coral-ink'
                      : 'inline-flex items-center gap-1 text-xs text-ink-muted'
            }
        >
            <Icon className="size-3.5" aria-hidden="true" />
            {label}
        </span>
    );
}

function byDay(rows: WhatsAppMessage[]) {
    const groups: { day: string; rows: WhatsAppMessage[] }[] = [];

    for (const row of rows) {
        const day = formatDate(row.createdAt);
        const last = groups[groups.length - 1];

        if (last && last.day === day) {
            last.rows.push(row);
        } else {
            groups.push({ day, rows: [row] });
        }
    }

    return groups;
}

function MessageRow({ message }: { message: WhatsAppMessage }) {
    const subject = message.subject;
    const name = message.recipientName ?? formatPhoneIN(message.to);

    return (
        <li className="flex flex-col gap-1.5 px-4 py-3">
            <div className="flex flex-wrap items-center gap-x-2 gap-y-1">
                {subject ? (
                    <Link
                        href={
                            subject.kind === 'lead'
                                ? showLead(subject.id)
                                : showCustomer(subject.id)
                        }
                        className="font-medium text-ink hover:underline"
                    >
                        {subject.name}
                    </Link>
                ) : (
                    <span className="font-medium text-ink">{name}</span>
                )}
                <span className="text-xs text-ink-muted tabular-nums">
                    {formatPhoneIN(message.to)}
                </span>
                {message.toTeam && (
                    <StatusBadge tone="neutral">Team</StatusBadge>
                )}
                <StatusBadge
                    tone={
                        message.trigger.value === 'manual' ? 'neutral' : 'tide'
                    }
                >
                    {message.trigger.value === 'manual'
                        ? message.sentBy
                            ? `By ${message.sentBy}`
                            : 'By hand'
                        : `Automatic: ${message.trigger.label.toLowerCase()}`}
                </StatusBadge>
                {message.demo && <StatusBadge tone="amber">Demo</StatusBadge>}
                <span className="ml-auto flex items-center gap-3">
                    <Ticks message={message} />
                    <span className="text-xs text-ink-muted tabular-nums">
                        {timeFormat.format(new Date(message.createdAt))}
                    </span>
                </span>
            </div>
            <p className="max-w-3xl rounded-lg rounded-tl-none bg-shoal-soft/60 px-3 py-2 text-sm whitespace-pre-line text-ink">
                {message.body}
            </p>
            {message.error && (
                <p className="text-xs text-coral-ink">{message.error}</p>
            )}
        </li>
    );
}

export default function WhatsAppIndex({
    messages,
    stats,
    filters,
    triggers,
    account,
}: WhatsAppPageProps) {
    const [q, setQ] = useState(filters.q ?? '');
    const waiting = messages.data.some(
        (m) => m.status.value === 'sent' || m.status.value === 'delivered',
    );

    // Delivery and read ticks arrive after sending.
    useEffect(() => {
        if (!waiting) {
            return;
        }

        const timer = window.setInterval(() => {
            if (document.visibilityState === 'visible') {
                router.reload({ only: ['messages', 'stats'] });
            }
        }, 20_000);

        return () => window.clearInterval(timer);
    }, [waiting]);

    const apply = (next: Partial<WhatsAppPageProps['filters']>) =>
        router.get(
            whatsappIndex().url,
            Object.fromEntries(
                Object.entries({ ...filters, ...next }).filter(
                    ([k, v]) => v && !(k === 'period' && v === 'week'),
                ),
            ),
            { preserveState: true, preserveScroll: true, replace: true },
        );

    const filtered = Boolean(filters.q || filters.trigger || filters.status);

    return (
        <>
            <Head title="WhatsApp" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="WhatsApp"
                    description="Messages sent from the CRM, by your team and automatically, with WhatsApp's delivery and read ticks."
                    actions={
                        account.canManage && (
                            <Button variant="outline" asChild>
                                <Link href={editSettings()}>
                                    <Settings2 />
                                    Settings
                                </Link>
                            </Button>
                        )
                    }
                />

                {account.ready && account.demo && (
                    <div className="rounded-lg border border-amber/40 bg-amber-soft px-4 py-3 text-sm text-amber-ink">
                        Demo account: messages are recorded here and on each
                        timeline, but nothing is sent to anyone. Connect your
                        WhatsApp Business account to send for real.
                    </div>
                )}
                {!account.ready && (
                    <div className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-amber/40 bg-amber-soft px-4 py-3 text-sm text-amber-ink">
                        <p>
                            {account.canManage
                                ? 'Connect your WhatsApp Business account so your team can message from the company number, and visit, booking and payment messages go out on their own.'
                                : 'WhatsApp from the CRM is not set up yet. Ask an owner or admin to connect it in Settings.'}
                        </p>
                        {account.canManage && (
                            <Button variant="outline" size="sm" asChild>
                                <Link href={editSettings()}>
                                    <Settings2 />
                                    Set up WhatsApp
                                </Link>
                            </Button>
                        )}
                    </div>
                )}

                <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <Tile
                        label="Messages"
                        value={String(stats.sent)}
                        hint={`${stats.automatic} sent automatically`}
                    />
                    <Tile
                        label="Delivered"
                        value={`${percent(stats.delivered, stats.sent)}%`}
                        hint={`${stats.delivered} of ${stats.sent}`}
                    />
                    <Tile
                        label="Read"
                        value={`${percent(stats.read, stats.sent)}%`}
                        hint={`${stats.read} opened by the customer`}
                    />
                    <Tile
                        label="Failed"
                        value={String(stats.failed)}
                        hint="Not delivered"
                        tone={stats.failed > 0 ? 'coral' : undefined}
                    />
                </div>

                <Panel>
                    <div className="flex flex-wrap items-center gap-2 border-b border-line px-4 py-3">
                        <form
                            className="relative min-w-56 flex-1"
                            onSubmit={(e) => {
                                e.preventDefault();
                                apply({ q });
                            }}
                        >
                            <Search
                                className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-ink-muted"
                                aria-hidden="true"
                            />
                            <Input
                                type="search"
                                value={q}
                                onChange={(e) => setQ(e.target.value)}
                                placeholder="Search by name, mobile or message"
                                aria-label="Search messages"
                                className="pl-8"
                            />
                        </form>
                        <SelectInput
                            aria-label="When"
                            wrapperClassName="w-40"
                            value={filters.period}
                            onChange={(e) => apply({ period: e.target.value })}
                            options={periods}
                        />
                        <SelectInput
                            aria-label="Kind"
                            wrapperClassName="w-52"
                            value={filters.trigger ?? ''}
                            onChange={(e) => apply({ trigger: e.target.value })}
                            placeholder="All messages"
                            options={triggers}
                        />
                        <SelectInput
                            aria-label="Status"
                            wrapperClassName="w-48"
                            value={filters.status ?? ''}
                            onChange={(e) => apply({ status: e.target.value })}
                            placeholder="Any status"
                            options={statuses}
                        />
                        {filtered && (
                            <Button
                                variant="ghost"
                                onClick={() => {
                                    setQ('');
                                    apply({ q: '', trigger: '', status: '' });
                                }}
                            >
                                Clear
                            </Button>
                        )}
                    </div>

                    {messages.data.length === 0 ? (
                        <EmptyState
                            icon={MessageCircle}
                            title={
                                filtered
                                    ? 'No messages match'
                                    : 'No messages yet'
                            }
                            description={
                                filtered
                                    ? 'Try another search or clear the filters.'
                                    : 'Press WhatsApp on a lead or customer to send one. Visit, booking and payment messages appear here as they go out.'
                            }
                        />
                    ) : (
                        byDay(messages.data).map((group) => (
                            <section key={group.day} aria-label={group.day}>
                                <h2 className="border-b border-line bg-surface-sunken px-4 py-1.5 text-xs font-medium text-ink-muted">
                                    {group.day}
                                </h2>
                                <ul className="divide-y divide-line">
                                    {group.rows.map((m) => (
                                        <MessageRow key={m.id} message={m} />
                                    ))}
                                </ul>
                            </section>
                        ))
                    )}
                    <Pagination page={messages} noun="messages" />
                </Panel>
            </div>
        </>
    );
}
