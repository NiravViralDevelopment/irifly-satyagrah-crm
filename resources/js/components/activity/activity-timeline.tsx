import type { LucideIcon } from 'lucide-react';
import { StickyNote } from 'lucide-react';
import { formatDate, formatTime } from '@/lib/format';
import { cn } from '@/lib/utils';

type Entry = {
    id: number;
    type: string;
    title: string;
    body: string | null;
    at: string;
    by: string;
};

/** A record's history, newest first, with an icon per kind of entry. */
export function ActivityTimeline<T extends Entry>({
    items,
    icons,
    highlight,
    empty = 'Nothing has happened here yet.',
}: {
    items: T[];
    icons: Partial<Record<T['type'], LucideIcon>>;
    /** Entries to mark in teal, such as the step that realised value. */
    highlight?: (entry: T, index: number) => boolean;
    empty?: string;
}) {
    if (items.length === 0) {
        return <p className="px-4 py-6 text-sm text-ink-muted">{empty}</p>;
    }

    return (
        <ol className="flex flex-col px-4 py-2">
            {items.map((a, i) => {
                const Icon = icons[a.type as T['type']] ?? StickyNote;

                return (
                    <li key={a.id} className="relative flex gap-3 py-3">
                        {i < items.length - 1 && (
                            <span
                                aria-hidden="true"
                                className="absolute top-11 bottom-0 left-4 w-px bg-line"
                            />
                        )}
                        <span
                            className={cn(
                                'flex size-8 shrink-0 items-center justify-center rounded-full',
                                highlight?.(a, i)
                                    ? 'bg-shoal-soft text-shoal-ink'
                                    : 'bg-surface-sunken text-ink-muted',
                            )}
                        >
                            <Icon
                                className="size-4"
                                strokeWidth={1.75}
                                aria-hidden="true"
                            />
                        </span>
                        <div className="min-w-0 flex-1">
                            <div className="flex flex-wrap items-baseline justify-between gap-x-3">
                                <p className="font-medium text-ink">
                                    {a.title}
                                </p>
                                <time
                                    dateTime={a.at}
                                    className="text-[13px] text-ink-muted tabular-nums"
                                >
                                    {formatDate(a.at).slice(0, 6)},{' '}
                                    {formatTime(a.at)}
                                </time>
                            </div>
                            {a.body && (
                                <p className="mt-0.5 text-sm whitespace-pre-line text-ink">
                                    {a.body}
                                </p>
                            )}
                            <p className="mt-0.5 text-[13px] text-ink-muted">
                                {a.by}
                            </p>
                        </div>
                    </li>
                );
            })}
        </ol>
    );
}
