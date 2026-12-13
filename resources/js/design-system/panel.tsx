import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

/** A surface for records: line border, no shadow, radius-lg. */
export function Panel({
    title,
    actions,
    children,
    className,
    bodyClassName,
    id,
}: {
    title?: ReactNode;
    actions?: ReactNode;
    children: ReactNode;
    className?: string;
    bodyClassName?: string;
    /** For in-page links to the panel. */
    id?: string;
}) {
    return (
        <section
            id={id}
            className={cn(
                'overflow-hidden rounded-lg border border-line bg-surface',
                className,
            )}
        >
            {(title || actions) && (
                <header className="flex min-h-12 items-center justify-between gap-3 border-b border-line px-4 py-2">
                    {title && (
                        <h2 className="text-base font-semibold text-ink">
                            {title}
                        </h2>
                    )}
                    {actions && (
                        <div className="flex items-center gap-2">{actions}</div>
                    )}
                </header>
            )}
            <div className={bodyClassName}>{children}</div>
        </section>
    );
}

/** Page title row: one title per page, optional count, actions on the right. */
export function PageHeader({
    title,
    count,
    description,
    actions,
}: {
    title: string;
    count?: number;
    description?: string;
    actions?: ReactNode;
}) {
    return (
        <div className="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 className="text-[28px] leading-[34px] font-semibold tracking-[-0.01em] text-ink">
                    {title}
                    {count !== undefined && (
                        <span className="ml-2 text-xl font-normal text-ink-muted tabular-nums">
                            {count}
                        </span>
                    )}
                </h1>
                {description && (
                    <p className="mt-1 text-sm text-ink-muted">{description}</p>
                )}
            </div>
            {actions && (
                <div className="flex flex-wrap items-center gap-2">
                    {actions}
                </div>
            )}
        </div>
    );
}

/** Owner initials in a small round chip, with the full name for screen readers and on hover. */
export function OwnerAvatar({
    initials,
    name,
    avatar,
}: {
    initials: string;
    name: string;
    /** Profile photo URL; initials when there is none. */
    avatar?: string | null;
}) {
    return (
        <span
            title={name}
            className="inline-flex size-6 shrink-0 items-center justify-center overflow-hidden rounded-full bg-surface-sunken text-[11px] font-semibold text-ink"
        >
            {avatar ? (
                <img src={avatar} alt="" className="size-full object-cover" />
            ) : (
                <span aria-hidden="true">{initials}</span>
            )}
            <span className="sr-only">{name}</span>
        </span>
    );
}
