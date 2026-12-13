import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

/**
 * The frame for pages the group's customers open from a link: the group's own
 * name and logo at the top, a small "Powered by Irifly" at the bottom.
 */
export function PublicShell({
    company,
    children,
    wide = false,
}: {
    company: { name: string | null; logo: string | null };
    children: ReactNode;
    /** Price lists need the room; forms read better narrow. */
    wide?: boolean;
}) {
    return (
        <div className="min-h-svh bg-canvas text-ink">
            <div
                className={cn(
                    'mx-auto flex min-h-svh flex-col gap-6 px-4 py-8',
                    wide ? 'max-w-5xl' : 'max-w-lg',
                )}
            >
                <header className="flex items-center gap-3">
                    {company.logo ? (
                        <img
                            src={company.logo}
                            alt=""
                            className="size-10 rounded-md border border-line object-contain"
                        />
                    ) : (
                        <span
                            className="flex size-10 items-center justify-center rounded-md bg-tide-soft text-sm font-semibold text-tide-ink"
                            aria-hidden="true"
                        >
                            {(company.name ?? '?').slice(0, 1)}
                        </span>
                    )}
                    <span className="text-base font-semibold">
                        {company.name}
                    </span>
                </header>
                <main className="flex-1">{children}</main>
                <footer className="text-center text-xs text-ink-muted">
                    Powered by Irifly
                </footer>
            </div>
        </div>
    );
}
