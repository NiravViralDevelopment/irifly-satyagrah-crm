import { Link } from '@inertiajs/react';
import { Building2, History, UserRound } from 'lucide-react';
import { DashCard } from '@/components/dashboard/card';
import { EmptyState } from '@/design-system';
import { whenText } from '@/lib/dashboard';
import { cn } from '@/lib/utils';
import { show as leadShow } from '@/routes/leads';
import { show as propertyShow } from '@/routes/properties';
import type { DashboardActivity } from '@/types/crm';

/** The latest changes to leads and listings the person can see, as a timeline. */
export function ActivityFeed({ items }: { items: DashboardActivity[] }) {
    // Eight keeps this card level with Lead sources beside it.
    const shown = items.slice(0, 8);

    return (
        <DashCard
            icon={History}
            accent="rose"
            title="Recent activity"
            caption="The latest changes to leads and units, newest first."
            bodyClassName="px-5 pb-3"
        >
            {items.length === 0 ? (
                <EmptyState
                    icon={History}
                    title="Nothing yet"
                    description="Changes to leads and listings appear here as your team works."
                />
            ) : (
                <ol className="relative">
                    {shown.map((a, i) => {
                        const lead = a.kind === 'lead';
                        const Icon = lead ? UserRound : Building2;

                        return (
                            <li
                                key={a.id}
                                className="relative flex gap-3 pb-4 last:pb-2"
                            >
                                {i < shown.length - 1 && (
                                    <span
                                        className="absolute top-8 bottom-0 left-[13px] w-px bg-line/80"
                                        aria-hidden="true"
                                    />
                                )}
                                <span
                                    className={cn(
                                        'relative flex size-7 shrink-0 items-center justify-center rounded-full ring-4 ring-surface',
                                        lead
                                            ? 'bg-tide-soft text-tide-ink'
                                            : 'bg-amber-soft text-amber-ink',
                                    )}
                                    aria-hidden="true"
                                >
                                    <Icon className="size-3.5" />
                                </span>
                                <div className="min-w-0 flex-1 pt-0.5 text-sm">
                                    <div className="flex items-baseline justify-between gap-3">
                                        <Link
                                            href={
                                                lead
                                                    ? leadShow(a.subjectId)
                                                    : propertyShow(a.subjectId)
                                            }
                                            className="truncate font-medium text-ink hover:underline"
                                        >
                                            {a.subject}
                                        </Link>
                                        <time
                                            dateTime={a.at}
                                            className="shrink-0 text-xs text-ink-muted tabular-nums"
                                        >
                                            {whenText(a.at)}
                                        </time>
                                    </div>
                                    <p className="text-[13px] text-ink-muted">
                                        {a.title}
                                        {a.by && (
                                            <span className="text-ink-disabled">
                                                {' '}
                                                · {a.by}
                                            </span>
                                        )}
                                    </p>
                                </div>
                            </li>
                        );
                    })}
                </ol>
            )}
        </DashCard>
    );
}
