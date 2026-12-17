import { Link } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import type { ComponentProps, ReactNode } from 'react';
import { cn } from '@/lib/utils';

/**
 * The dashboard's quiet accent colours. Each card keeps one, so a person
 * learns where to look without reading. Coral is kept for what is late or
 * lost, so it never appears as decoration.
 */
export type Accent = 'tide' | 'shoal' | 'amber' | 'lagoon' | 'iris' | 'rose';

export const chip: Record<Accent, string> = {
    tide: 'bg-tide-soft text-tide-ink',
    shoal: 'bg-shoal-soft text-shoal-ink',
    amber: 'bg-amber-soft text-amber-ink',
    lagoon: 'bg-lagoon-soft text-lagoon-ink',
    iris: 'bg-iris-soft text-iris-ink',
    rose: 'bg-rose-soft text-rose-ink',
};

/** A rounded square holding a card's icon, in the card's accent. */
export function IconChip({
    icon: Icon,
    accent,
    className,
}: {
    icon: LucideIcon;
    accent: Accent;
    className?: string;
}) {
    return (
        <span
            className={cn(
                'flex size-9 shrink-0 items-center justify-center rounded-[10px]',
                chip[accent],
                className,
            )}
            aria-hidden="true"
        >
            <Icon className="size-[18px]" strokeWidth={1.8} />
        </span>
    );
}

/** One dashboard card: icon, title, a plain sentence on what it shows, then the content. */
export function DashCard({
    icon,
    accent,
    title,
    caption,
    action,
    children,
    className,
    bodyClassName,
}: {
    icon: LucideIcon;
    accent: Accent;
    title: string;
    caption?: ReactNode;
    action?: ReactNode;
    children: ReactNode;
    className?: string;
    bodyClassName?: string;
}) {
    const id = `card-${title.toLowerCase().replace(/[^a-z0-9]+/g, '-')}`;

    return (
        <section
            aria-labelledby={id}
            className={cn(
                'flex min-w-0 flex-col rounded-xl border border-line/80 bg-surface shadow-raise',
                className,
            )}
        >
            <header className="flex items-start gap-3 px-5 pt-5 pb-4">
                <IconChip icon={icon} accent={accent} />
                <div className="min-w-0 flex-1">
                    <h2
                        id={id}
                        className="text-[15px] leading-5 font-semibold text-ink"
                    >
                        {title}
                    </h2>
                    {caption && (
                        <p className="mt-0.5 text-[13px] leading-5 text-ink-muted">
                            {caption}
                        </p>
                    )}
                </div>
                {action && <div className="shrink-0 pt-0.5">{action}</div>}
            </header>
            <div className={cn('flex-1', bodyClassName ?? 'px-5 pb-5')}>
                {children}
            </div>
        </section>
    );
}

/** "Open follow-ups" style link at the top right of a card. */
export function CardLink({
    children,
    className,
    ...props
}: ComponentProps<typeof Link>) {
    return (
        <Link
            {...props}
            className={cn(
                'inline-flex items-center gap-1 rounded-md text-[13px] font-medium text-tide-ink hover:underline',
                className,
            )}
        >
            {children}
        </Link>
    );
}

/** A small rounded count, e.g. "5 overdue", tinted by what it means. */
export function CountPill({
    tone,
    children,
}: {
    tone: 'late' | 'today' | 'calm' | 'good';
    children: ReactNode;
}) {
    return (
        <span
            className={cn(
                'inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium whitespace-nowrap',
                tone === 'late' && 'bg-coral-soft text-coral-ink',
                tone === 'today' && 'bg-amber-soft text-amber-ink',
                tone === 'calm' && 'bg-surface-sunken text-ink-muted',
                tone === 'good' && 'bg-shoal-soft text-shoal-ink',
            )}
        >
            {children}
        </span>
    );
}

/** The accent's soft colour on its own, for a faint glow behind a card. */
export const glow: Record<Accent, string> = {
    tide: 'bg-tide-soft',
    shoal: 'bg-shoal-soft',
    amber: 'bg-amber-soft',
    lagoon: 'bg-lagoon-soft',
    iris: 'bg-iris-soft',
    rose: 'bg-rose-soft',
};

const personAccents: Accent[] = [
    'tide',
    'iris',
    'lagoon',
    'rose',
    'amber',
    'shoal',
];

/** Initials in a soft circle; a person keeps the same colour everywhere (by id). */
export function PersonAvatar({
    id,
    initials,
    name,
    avatar,
}: {
    id: number;
    initials: string;
    name: string;
    avatar?: string | null;
}) {
    return (
        <span
            title={name}
            className={cn(
                'inline-flex size-8 shrink-0 items-center justify-center overflow-hidden rounded-full text-xs font-semibold',
                chip[personAccents[id % personAccents.length]],
            )}
        >
            {avatar ? (
                <img src={avatar} alt="" className="size-full object-cover" />
            ) : (
                <span aria-hidden="true">{initials}</span>
            )}
        </span>
    );
}
