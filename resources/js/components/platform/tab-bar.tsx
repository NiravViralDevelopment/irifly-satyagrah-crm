import { cn } from '@/lib/utils';

export type Tab = { value: string; label: string; count?: number };

/** Underlined tabs along the top of a panel, as on the lead and listing lists. */
export function TabBar({
    tabs,
    value,
    onChange,
    label,
}: {
    tabs: Tab[];
    value: string;
    onChange: (value: string) => void;
    label: string;
}) {
    return (
        <div
            className="flex gap-1 overflow-x-auto border-b border-line px-3 pt-2"
            role="tablist"
            aria-label={label}
        >
            {tabs.map((tab) => {
                const active = value === tab.value;

                return (
                    <button
                        key={tab.value || 'all'}
                        type="button"
                        role="tab"
                        aria-selected={active}
                        onClick={() => onChange(tab.value)}
                        className={cn(
                            '-mb-px flex shrink-0 items-center gap-1.5 border-b-2 px-3 pt-1.5 pb-2.5 text-[13px] font-medium whitespace-nowrap',
                            active
                                ? 'border-tide text-tide-ink'
                                : 'border-transparent text-ink-muted hover:text-ink',
                        )}
                    >
                        {tab.label}
                        {tab.count !== undefined && (
                            <span
                                className={cn(
                                    'rounded-full px-1.5 text-xs tabular-nums',
                                    active
                                        ? 'bg-tide-soft'
                                        : 'bg-surface-sunken',
                                )}
                            >
                                {tab.count}
                            </span>
                        )}
                    </button>
                );
            })}
        </div>
    );
}
