import { Link, router } from '@inertiajs/react';
import { Copy, GitMerge } from 'lucide-react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { Button } from '@/components/ui/button';
import { Panel, StatusBadge } from '@/design-system';
import { formatDate, formatPhoneIN } from '@/lib/format';
import { show as customerShow } from '@/routes/customers';
import { merge, show as leadShow } from '@/routes/leads';
import type { LeadDuplicates } from '@/types/crm';

/**
 * Other leads with the same email, and customers with the same number or
 * email. Managers can fold a duplicate lead into this one.
 */
export function DuplicatesPanel({
    leadId,
    leadName,
    duplicates,
}: {
    leadId: number;
    leadName: string;
    duplicates: LeadDuplicates;
}) {
    const [merging, setMerging] = useState<{ id: number; name: string } | null>(
        null,
    );
    const [busy, setBusy] = useState(false);

    if (duplicates.leads.length === 0 && duplicates.customers.length === 0) {
        return null;
    }

    return (
        <Panel
            title={
                <span className="flex items-center gap-2">
                    <Copy
                        className="size-4 text-amber-ink"
                        aria-hidden="true"
                    />
                    Possible duplicates
                </span>
            }
            className="border-amber/50"
        >
            <ul className="divide-y divide-line">
                {duplicates.leads.map((d) => (
                    <li
                        key={`l-${d.id}`}
                        className="flex flex-col gap-2 px-4 py-3"
                    >
                        <div className="flex flex-wrap items-center gap-2 text-sm">
                            {d.canOpen ? (
                                <Link
                                    href={leadShow(d.id)}
                                    className="font-medium text-ink hover:underline"
                                >
                                    {d.name}
                                </Link>
                            ) : (
                                <span className="font-medium text-ink">
                                    {d.name}
                                </span>
                            )}
                            <StatusBadge tone={d.status.tone}>
                                {d.status.label}
                            </StatusBadge>
                        </div>
                        <p className="text-xs text-ink-muted">
                            Lead with the same email,{' '}
                            <span className="tabular-nums">
                                {formatPhoneIN(d.mobile)}
                            </span>
                            , added {formatDate(d.createdAt)}
                            {d.assignee && <>, with {d.assignee}</>}
                        </p>
                        {d.canMerge && (
                            <Button
                                size="sm"
                                variant="outline"
                                className="w-fit"
                                onClick={() =>
                                    setMerging({ id: d.id, name: d.name })
                                }
                            >
                                <GitMerge />
                                Merge into this lead
                            </Button>
                        )}
                    </li>
                ))}
                {duplicates.customers.map((c) => (
                    <li
                        key={`c-${c.id}`}
                        className="flex flex-col gap-1 px-4 py-3"
                    >
                        {c.canOpen ? (
                            <Link
                                href={customerShow(c.id)}
                                className="text-sm font-medium text-ink hover:underline"
                            >
                                {c.name}
                            </Link>
                        ) : (
                            <span className="text-sm font-medium text-ink">
                                {c.name}
                            </span>
                        )}
                        <p className="text-xs text-ink-muted">
                            {c.sameMobile
                                ? 'Already a customer with this mobile. Converting this lead links it to them.'
                                : 'Already a customer with this email.'}
                        </p>
                    </li>
                ))}
            </ul>

            {merging && (
                <ConfirmDialog
                    open
                    onOpenChange={(open) => !open && setMerging(null)}
                    title={`Merge ${merging.name} into ${leadName}?`}
                    description={`Their timeline, follow-ups, tasks, visits, documents and calls move to ${leadName}, blank details are filled in from them, and ${merging.name} is deleted.`}
                    confirmLabel="Merge leads"
                    processing={busy}
                    onConfirm={() => {
                        setBusy(true);
                        router.post(
                            merge(leadId).url,
                            { duplicate_id: merging.id },
                            {
                                preserveScroll: true,
                                onFinish: () => {
                                    setBusy(false);
                                    setMerging(null);
                                },
                            },
                        );
                    }}
                />
            )}
        </Panel>
    );
}
