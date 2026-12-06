import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { cn } from '@/lib/utils';
import type { Paginated } from '@/types/crm';

/** "Showing 26–50 of 132" with previous and next links that keep filters and scroll. */
export function Pagination({
    page,
    noun = 'results',
}: {
    page: Paginated<unknown>;
    noun?: string;
}) {
    const { meta, links } = page;

    if (meta.total === 0) {
        return null;
    }

    const button =
        'inline-flex h-control-sm items-center gap-1 rounded-md border border-line-strong bg-surface px-2.5 text-[13px] font-medium text-ink hover:bg-surface-sunken';

    return (
        <nav
            aria-label="Pages"
            className="flex flex-wrap items-center justify-between gap-3 border-t border-line px-4 py-3 text-[13px] text-ink-muted"
        >
            <span className="tabular-nums">
                Showing {meta.from}–{meta.to} of {meta.total} {noun}
            </span>
            {meta.lastPage > 1 && (
                <div className="flex items-center gap-2">
                    {links.prev ? (
                        <Link
                            href={links.prev}
                            preserveState
                            preserveScroll
                            className={button}
                        >
                            <ChevronLeft
                                className="size-4"
                                aria-hidden="true"
                            />
                            Previous
                        </Link>
                    ) : (
                        <span
                            aria-disabled="true"
                            className={cn(
                                button,
                                'pointer-events-none text-ink-disabled',
                            )}
                        >
                            <ChevronLeft
                                className="size-4"
                                aria-hidden="true"
                            />
                            Previous
                        </span>
                    )}
                    <span className="tabular-nums">
                        Page {meta.currentPage} of {meta.lastPage}
                    </span>
                    {links.next ? (
                        <Link
                            href={links.next}
                            preserveState
                            preserveScroll
                            className={button}
                        >
                            Next
                            <ChevronRight
                                className="size-4"
                                aria-hidden="true"
                            />
                        </Link>
                    ) : (
                        <span
                            aria-disabled="true"
                            className={cn(
                                button,
                                'pointer-events-none text-ink-disabled',
                            )}
                        >
                            Next
                            <ChevronRight
                                className="size-4"
                                aria-hidden="true"
                            />
                        </span>
                    )}
                </div>
            )}
        </nav>
    );
}
