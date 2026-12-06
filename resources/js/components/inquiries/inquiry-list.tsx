import { Link } from '@inertiajs/react';
import { Panel, StatusBadge } from '@/design-system';
import { formatDate } from '@/lib/format';
import { show as inquiryShow } from '@/routes/inquiries';
import type { Inquiry } from '@/types/crm';

/** Inquiries from a person or about a listing, for the side of a record page. */
export function InquiryList({
    inquiries,
    empty,
    title = 'Inquiries',
}: {
    inquiries: Inquiry[];
    empty: string;
    title?: string;
}) {
    return (
        <Panel title={title}>
            {inquiries.length === 0 ? (
                <p className="px-4 py-4 text-sm text-ink-muted">{empty}</p>
            ) : (
                <ul className="divide-y divide-line">
                    {inquiries.map((i) => (
                        <li key={i.id}>
                            <Link
                                href={inquiryShow(i.id)}
                                className="flex items-center justify-between gap-3 px-4 py-2.5 hover:bg-surface-sunken/60"
                            >
                                <span className="min-w-0">
                                    <span className="block truncate text-sm font-medium text-ink">
                                        {i.property?.name ??
                                            i.message ??
                                            i.name}
                                    </span>
                                    <span className="block text-[13px] text-ink-muted tabular-nums">
                                        {i.reference},{' '}
                                        {i.channel.label.toLowerCase()},{' '}
                                        {formatDate(i.receivedAt)}
                                    </span>
                                </span>
                                <StatusBadge tone={i.status.tone}>
                                    {i.status.label}
                                </StatusBadge>
                            </Link>
                        </li>
                    ))}
                </ul>
            )}
        </Panel>
    );
}
