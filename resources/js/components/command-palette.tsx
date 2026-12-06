import { router, usePage } from '@inertiajs/react';
import { CornerDownLeft, Search } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import { navigationFor } from '@/components/app-navigation';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { cn } from '@/lib/utils';

/** Ctrl+K (Cmd+K on Mac) jumps anywhere. Record search joins this list once search is built. */
export function CommandPalette({
    open,
    onOpenChange,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    const [query, setQuery] = useState('');
    const [active, setActive] = useState(0);
    const { auth } = usePage().props;
    const role = auth.user?.role;
    const modules = auth.company?.modules ?? null;
    const destinations = useMemo(
        () =>
            navigationFor(role, modules)
                .flatMap((g) => g.items)
                .filter((item) => !item.locked),
        [role, modules],
    );

    useEffect(() => {
        const onKey = (e: KeyboardEvent) => {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                onOpenChange(!open);
            }
        };

        window.addEventListener('keydown', onKey);

        return () => window.removeEventListener('keydown', onKey);
    }, [open, onOpenChange]);

    const results = useMemo(
        () =>
            destinations.filter((d) =>
                d.title.toLowerCase().includes(query.trim().toLowerCase()),
            ),
        [query, destinations],
    );

    const go = (href: string) => {
        onOpenChange(false);
        setQuery('');
        router.visit(href);
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="top-[20%] translate-y-0 gap-0 overflow-hidden rounded-xl bg-surface p-0 shadow-overlay sm:max-w-lg">
                <DialogTitle className="sr-only">Search or jump to</DialogTitle>
                <DialogDescription className="sr-only">
                    Type a page name, then press Enter.
                </DialogDescription>
                <div className="flex items-center gap-2 border-b border-line px-4">
                    <Search
                        className="size-4 text-ink-muted"
                        aria-hidden="true"
                    />
                    <input
                        autoFocus
                        value={query}
                        onChange={(e) => {
                            setQuery(e.target.value);
                            setActive(0);
                        }}
                        onKeyDown={(e) => {
                            if (e.key === 'ArrowDown') {
                                e.preventDefault();
                                setActive((a) =>
                                    Math.min(a + 1, results.length - 1),
                                );
                            } else if (e.key === 'ArrowUp') {
                                e.preventDefault();
                                setActive((a) => Math.max(a - 1, 0));
                            } else if (e.key === 'Enter' && results[active]) {
                                go(results[active].href);
                            }
                        }}
                        placeholder="Search or jump to…"
                        aria-label="Search or jump to"
                        className="h-12 flex-1 bg-transparent text-ink outline-none placeholder:text-ink-muted"
                    />
                </div>
                <ul
                    className="max-h-80 overflow-y-auto p-2"
                    role="listbox"
                    aria-label="Pages"
                >
                    {results.map((d, i) => (
                        <li
                            key={d.href}
                            role="option"
                            aria-selected={i === active}
                        >
                            <button
                                type="button"
                                onMouseEnter={() => setActive(i)}
                                onClick={() => go(d.href)}
                                className={cn(
                                    'flex h-9 w-full items-center gap-3 rounded-md px-2 text-left text-sm text-ink',
                                    i === active &&
                                        'bg-tide-soft text-tide-ink',
                                )}
                            >
                                <d.icon
                                    className="size-4"
                                    strokeWidth={1.75}
                                    aria-hidden="true"
                                />
                                {d.title}
                                {i === active && (
                                    <CornerDownLeft
                                        className="ml-auto size-3.5"
                                        aria-hidden="true"
                                    />
                                )}
                            </button>
                        </li>
                    ))}
                    {results.length === 0 && (
                        <li className="px-2 py-6 text-center text-sm text-ink-muted">
                            Nothing matches “{query}”.
                        </li>
                    )}
                </ul>
            </DialogContent>
        </Dialog>
    );
}
