import { Head, Link, router } from '@inertiajs/react';
import { ScrollText, Search } from 'lucide-react';
import { useState } from 'react';
import { Input } from '@/components/ui/input';
import { EmptyState, PageHeader, Pagination, Panel } from '@/design-system';
import { formatDate, formatTime } from '@/lib/format';
import { audit } from '@/routes/admin';
import { show as groupShow } from '@/routes/admin/groups';
import type { AuditEntry, Paginated } from '@/types/platform';

export default function AuditLog({
    logs,
    filters,
}: {
    logs: Paginated<AuditEntry>;
    filters: { q: string };
}) {
    const [q, setQ] = useState(filters.q);

    return (
        <>
            <Head title="Audit log" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="Audit log"
                    description="Every change made in this console and every payment, newest first."
                />
                <Panel>
                    <form
                        className="relative border-b border-line px-4 py-3"
                        onSubmit={(e) => {
                            e.preventDefault();
                            router.get(audit().url, q ? { q } : {}, {
                                preserveState: true,
                                replace: true,
                            });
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
                            placeholder="Search the log"
                            aria-label="Search the log"
                            className="pl-8"
                        />
                    </form>
                    {logs.data.length === 0 ? (
                        <EmptyState
                            icon={ScrollText}
                            title={
                                filters.q ? 'Nothing matches' : 'No entries yet'
                            }
                        />
                    ) : (
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="border-b border-line text-left text-xs text-ink-muted">
                                    <th className="px-4 py-2.5 font-medium">
                                        When
                                    </th>
                                    <th className="px-4 py-2.5 font-medium">
                                        What happened
                                    </th>
                                    <th className="hidden px-4 py-2.5 font-medium md:table-cell">
                                        By
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-line">
                                {logs.data.map((log) => (
                                    <tr key={log.id} className="align-top">
                                        <td className="px-4 py-2.5 whitespace-nowrap text-ink-muted tabular-nums">
                                            {formatDate(log.at)}
                                            <span className="block text-xs">
                                                {formatTime(log.at)}
                                            </span>
                                        </td>
                                        <td className="px-4 py-2.5 text-ink">
                                            {log.summary}
                                            {log.group && (
                                                <Link
                                                    href={groupShow(
                                                        log.group.id,
                                                    )}
                                                    className="block text-xs text-tide-ink hover:underline"
                                                >
                                                    {log.group.name}
                                                </Link>
                                            )}
                                        </td>
                                        <td className="hidden px-4 py-2.5 text-ink-muted md:table-cell">
                                            {log.by}
                                            {log.ip && (
                                                <span className="block text-xs tabular-nums">
                                                    {log.ip}
                                                </span>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                    <Pagination page={logs} noun="entries" />
                </Panel>
            </div>
        </>
    );
}
