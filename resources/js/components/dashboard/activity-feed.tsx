import { Link } from '@inertiajs/react';
import { Building2, History, UserRound } from 'lucide-react';
import { EmptyState, Panel } from '@/design-system';
import { whenText } from '@/lib/dashboard';
import { show as leadShow } from '@/routes/leads';
import { show as propertyShow } from '@/routes/properties';
import type { DashboardActivity } from '@/types/crm';

/** The latest changes to leads and listings the person can see. */
export function ActivityFeed({ items }: { items: DashboardActivity[] }) {
    return (
        <Panel title="Recent activity" bodyClassName="p-0">
            {items.length === 0 ? (
                <EmptyState
                    icon={History}
                    title="Nothing yet"
                    description="Changes to leads and listings appear here as your team works."
                />
            ) : (
                <ul className="divide-y divide-line">
                    {items.map((a) => {
                        const Icon = a.kind === 'lead' ? UserRound : Building2;

                        return (
                            <li key={a.id} className="flex gap-3 px-4 py-2.5">
                                <span className="mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-md bg-surface-sunken text-ink-muted">
                                    <Icon
                                        className="size-3.5"
                                        aria-hidden="true"
                                    />
                                </span>
                                <span className="min-w-0 flex-1 text-sm">
                                    <Link
                                        href={
                                            a.kind === 'lead'
                                                ? leadShow(a.subjectId)
                                                : propertyShow(a.subjectId)
                                        }
                                        className="font-medium text-ink hover:underline"
                                    >
                                        {a.subject}
                                    </Link>
                                    <span className="text-ink-muted">
                                        : {a.title}
                                    </span>
                                    {a.by && (
                                        <span className="block text-xs text-ink-muted">
                                            {a.by}
                                        </span>
                                    )}
                                </span>
                                <span className="shrink-0 text-xs text-ink-muted tabular-nums">
                                    {whenText(a.at)}
                                </span>
                            </li>
                        );
                    })}
                </ul>
            )}
        </Panel>
    );
}
