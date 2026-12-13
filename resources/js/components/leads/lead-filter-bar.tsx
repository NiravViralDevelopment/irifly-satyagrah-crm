import { Search, SlidersHorizontal, X } from 'lucide-react';
import type { ReactNode } from 'react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import { SelectInput } from '@/design-system';
import { cn } from '@/lib/utils';
import type {
    Agent,
    LeadFilterKey,
    LeadFilters,
    LeadOptions,
} from '@/types/crm';

const followUpOptions = [
    { value: 'overdue', label: 'Overdue' },
    { value: 'today', label: 'Due today' },
    { value: 'upcoming', label: 'Upcoming' },
    { value: 'none', label: 'Not scheduled' },
];

/** Drop empty values so URLs stay short: ?source=website, not ?q=&source=website. */
export const cleanFilters = (f: LeadFilters): LeadFilters =>
    Object.fromEntries(
        Object.entries(f).filter(([, v]) => v !== undefined && v !== ''),
    ) as LeadFilters;

/**
 * Search and filters shared by the leads list and the board.
 * Search runs 300 ms after the last keystroke.
 */
export function LeadFilterBar({
    filters,
    options,
    team,
    canManage,
    onApply,
    onClear,
    hasFilters,
    children,
}: {
    filters: LeadFilters;
    options: LeadOptions;
    team: Agent[];
    canManage: boolean;
    onApply: (next: LeadFilters) => void;
    onClear: () => void;
    hasFilters: boolean;
    /** Extra controls at the end of the bar, such as sorting. */
    children?: ReactNode;
}) {
    const [query, setQuery] = useState(filters.q ?? '');
    const [open, setOpen] = useState(false);
    const firstRender = useRef(true);
    const active = (
        [
            'source',
            'category',
            'rating',
            'agent',
            'followup',
            'campaign',
            'dup',
        ] as LeadFilterKey[]
    ).filter((k) => filters[k]).length;

    useEffect(() => {
        if (firstRender.current) {
            firstRender.current = false;

            return;
        }

        const t = setTimeout(() => {
            if (query !== (filters.q ?? '')) {
                onApply({ q: query });
            }
        }, 300);

        return () => clearTimeout(t);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [query]);

    const teamOptions = useMemo(
        () => [
            { value: 'unassigned', label: 'Unassigned' },
            ...team.map((a) => ({ value: String(a.id), label: a.name })),
        ],
        [team],
    );

    const filterSelect = (
        key: LeadFilterKey,
        label: string,
        opts: { value: string; label: string }[],
    ) => (
        <SelectInput
            aria-label={label}
            options={opts}
            placeholder={label}
            value={filters[key] ?? ''}
            onChange={(e) => onApply({ [key]: e.target.value })}
            className={cn(
                'h-control-sm w-auto min-w-36 text-[13px]',
                filters[key] && 'border-tide bg-tide-soft text-tide-ink',
            )}
        />
    );

    return (
        <div className="flex flex-wrap items-center gap-2 px-4 py-3">
            <label className="flex h-control-sm min-w-0 flex-1 items-center gap-2 rounded-md border border-line-strong bg-surface px-2.5 focus-within:outline-2 focus-within:outline-offset-1 focus-within:outline-focus sm:w-64 sm:flex-none">
                <Search className="size-4 text-ink-muted" aria-hidden="true" />
                <input
                    value={query}
                    onChange={(e) => setQuery(e.target.value)}
                    placeholder="Name, mobile, email or location"
                    aria-label="Search leads"
                    className="min-w-0 flex-1 bg-transparent text-[13px] text-ink outline-none placeholder:text-ink-muted"
                />
            </label>
            {/* On a phone the filters fold away behind one button, so the list starts higher. */}
            <Button
                variant="outline"
                size="sm"
                className={cn(
                    'sm:hidden',
                    active > 0 && 'border-tide bg-tide-soft text-tide-ink',
                )}
                onClick={() => setOpen((o) => !o)}
                aria-expanded={open}
                aria-controls="lead-filters"
            >
                <SlidersHorizontal />
                Filters{active > 0 ? ` (${active})` : ''}
            </Button>
            <div
                id="lead-filters"
                className={cn(
                    'w-full flex-wrap items-center gap-2 sm:contents',
                    open ? 'flex' : 'hidden',
                )}
            >
                {filterSelect('source', 'Any source', options.sources)}
                {filterSelect('category', 'Any category', options.categories)}
                {filterSelect('rating', 'Any rating', [
                    ...options.ratings,
                    { value: 'none', label: 'Not rated' },
                ])}
                {canManage && filterSelect('agent', 'Any agent', teamOptions)}
                {filterSelect('followup', 'Any follow-up', followUpOptions)}
                {options.campaigns.length > 0 &&
                    filterSelect('campaign', 'Any campaign', [
                        ...options.campaigns,
                        { value: 'none', label: 'No campaign' },
                    ])}
                {filterSelect('dup', 'All leads', [
                    { value: '1', label: 'Possible duplicates' },
                ])}
                {hasFilters && (
                    <Button
                        variant="ghost"
                        size="sm"
                        className="text-tide-ink"
                        onClick={() => {
                            setQuery('');
                            onClear();
                        }}
                    >
                        <X />
                        Clear filters
                    </Button>
                )}
                {children}
            </div>
        </div>
    );
}
