import { Link } from '@inertiajs/react';
import { Columns3, List } from 'lucide-react';
import { cn } from '@/lib/utils';
import { board, index as leadsIndex } from '@/routes/leads';
import type { LeadFilters } from '@/types/crm';
import { cleanFilters } from './lead-filter-bar';

/** List or board. Filters carry over; status and sort only mean something on the list. */
export function LeadViewSwitch({
    current,
    filters,
}: {
    current: 'list' | 'board';
    filters: LeadFilters;
}) {
    const carried = cleanFilters({
        ...filters,
        status: undefined,
        sort: undefined,
    });
    const views = [
        { key: 'list', label: 'List', icon: List, href: leadsIndex().url },
        { key: 'board', label: 'Board', icon: Columns3, href: board().url },
    ] as const;

    return (
        <nav
            aria-label="Leads view"
            className="flex h-control-md items-center rounded-md border border-line-strong bg-surface p-0.5"
        >
            {views.map((v) => {
                const active = v.key === current;
                const query = new URLSearchParams(
                    carried as Record<string, string>,
                ).toString();

                return (
                    <Link
                        key={v.key}
                        href={query ? `${v.href}?${query}` : v.href}
                        aria-current={active ? 'page' : undefined}
                        className={cn(
                            'flex h-full items-center gap-1.5 rounded-[5px] px-2.5 text-[13px] font-medium',
                            active
                                ? 'bg-tide-soft text-tide-ink'
                                : 'text-ink-muted hover:text-ink',
                        )}
                    >
                        <v.icon className="size-4" aria-hidden="true" />
                        {v.label}
                    </Link>
                );
            })}
        </nav>
    );
}
