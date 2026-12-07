import { Link } from '@inertiajs/react';
import { Building2, ImageIcon, PencilLine } from 'lucide-react';
import type { ReactNode } from 'react';
import { OwnerAvatar, StatusBadge } from '@/design-system';
import {
    describeFacts,
    describeListingPrice,
    statusWash,
} from '@/lib/property';
import { cn } from '@/lib/utils';
import { show as propertyShow } from '@/routes/properties';
import type { Property } from '@/types/crm';

/**
 * A listing as a card: photo, price, what and where. Used on the listings page
 * and wherever listings are suggested to a customer.
 */
export function PropertyCard({
    property,
    selected,
    onSelectedChange,
    footer,
    compact = false,
    onRename,
}: {
    property: Property;
    /** When set, a checkbox for bulk actions. */
    selected?: boolean;
    onSelectedChange?: (selected: boolean) => void;
    /** Extra line under the card, such as why it matches. */
    footer?: ReactNode;
    compact?: boolean;
    /** When set, a small button to change the unit number or name. */
    onRename?: () => void;
}) {
    const p = property;

    return (
        <article
            className={cn(
                'group relative flex flex-col overflow-hidden rounded-lg border bg-surface has-[a:focus-visible]:outline-2 has-[a:focus-visible]:outline-offset-2 has-[a:focus-visible]:outline-focus',
                selected
                    ? 'border-tide ring-1 ring-tide'
                    : 'border-line hover:border-line-strong',
                !selected && statusWash(p.status.value),
            )}
        >
            <div className="relative aspect-[4/3] bg-surface-sunken">
                {p.cover ? (
                    <img
                        src={p.cover.thumbUrl}
                        alt=""
                        loading="lazy"
                        className="size-full object-cover"
                    />
                ) : p.unitNumber ? (
                    <div className="flex size-full flex-col items-center justify-center gap-0.5 text-ink-muted">
                        <span className="text-[11px] font-medium">
                            {p.propertyType.label}
                        </span>
                        <span className="max-w-full truncate px-3 text-4xl leading-tight font-semibold tracking-tight text-ink tabular-nums">
                            {p.unitNumber}
                        </span>
                        <span className="text-[11px]">No photos yet</span>
                    </div>
                ) : (
                    <div className="flex size-full flex-col items-center justify-center gap-1.5 text-ink-muted">
                        <Building2
                            className="size-7"
                            strokeWidth={1.5}
                            aria-hidden="true"
                        />
                        <span className="text-xs">No photos yet</span>
                    </div>
                )}
                {p.photoCount > 1 && (
                    <span className="absolute right-2 bottom-2 flex items-center gap-1 rounded-sm bg-ink/70 px-1.5 py-0.5 text-[11px] font-medium text-white tabular-nums">
                        <ImageIcon className="size-3" aria-hidden="true" />
                        {p.photoCount}
                    </span>
                )}
                {onSelectedChange && (
                    <label className="absolute top-2 left-2 z-10 flex size-7 cursor-pointer items-center justify-center rounded-md bg-surface/90 shadow-sm">
                        <input
                            type="checkbox"
                            checked={selected ?? false}
                            onChange={(e) => onSelectedChange(e.target.checked)}
                            aria-label={`Select ${p.name}`}
                            className="size-4 accent-tide"
                        />
                    </label>
                )}
            </div>

            <div
                className={cn(
                    'flex flex-1 flex-col gap-1',
                    compact ? 'p-3' : 'p-4',
                    p.status.value === 'withdrawn' && 'opacity-80',
                )}
            >
                <div className="flex items-start justify-between gap-2">
                    <p className="text-lg leading-6 font-semibold text-ink tabular-nums">
                        {describeListingPrice(p)}
                    </p>
                    <StatusBadge tone={p.status.tone}>
                        {p.status.label}
                    </StatusBadge>
                </div>
                {p.dealCustomer?.label && (
                    <p className="truncate text-[13px] font-medium text-shoal-ink">
                        {p.dealCustomer.label} {p.dealCustomer.name}
                    </p>
                )}
                {p.unitNumber && (
                    <div className="flex items-center gap-1">
                        <span className="rounded-sm bg-ink/[0.06] px-1.5 py-0.5 text-xs font-semibold text-ink tabular-nums">
                            Unit {p.unitNumber}
                        </span>
                        {onRename && (
                            <button
                                type="button"
                                onClick={onRename}
                                aria-label={`Change the number of unit ${p.unitNumber}`}
                                title="Change unit number"
                                className="relative z-10 inline-flex h-6 shrink-0 items-center gap-1 rounded-sm px-1.5 text-xs font-medium text-tide-ink hover:bg-surface-sunken focus-visible:outline-2 focus-visible:outline-focus"
                            >
                                <PencilLine
                                    className="size-3.5"
                                    aria-hidden="true"
                                />
                                Change
                            </button>
                        )}
                    </div>
                )}
                <div className="flex items-center gap-1">
                    <h3 className="min-w-0 truncate text-sm font-medium text-ink">
                        <Link
                            href={propertyShow(p.id)}
                            className="after:absolute after:inset-0 after:content-[''] focus-visible:outline-none"
                        >
                            {p.name}
                        </Link>
                    </h3>
                    {onRename && !p.unitNumber && (
                        <button
                            type="button"
                            onClick={onRename}
                            aria-label={
                                p.project
                                    ? `Give ${p.name} a unit number`
                                    : `Rename ${p.name}`
                            }
                            title={
                                p.project ? 'Give it a unit number' : 'Rename'
                            }
                            className="relative z-10 inline-flex size-6 shrink-0 items-center justify-center rounded-sm text-ink-muted hover:bg-surface-sunken hover:text-ink focus-visible:outline-2 focus-visible:outline-focus"
                        >
                            <PencilLine
                                className="size-3.5"
                                aria-hidden="true"
                            />
                        </button>
                    )}
                </div>
                <p className="text-[13px] text-ink-muted">{describeFacts(p)}</p>
                <p className="text-[13px] text-ink-muted">
                    {[p.locality, p.city].filter(Boolean).join(', ')}
                </p>
                {!compact && (
                    <div className="mt-auto flex items-center justify-between pt-2 text-xs text-ink-muted">
                        <span className="tabular-nums">
                            {p.reference}, {p.listingType.label.toLowerCase()}
                        </span>
                        {p.assignee && (
                            <OwnerAvatar
                                initials={p.assignee.initials}
                                name={p.assignee.name}
                                avatar={p.assignee.avatar}
                            />
                        )}
                    </div>
                )}
                {footer && <div className="relative z-10 mt-1">{footer}</div>}
            </div>
        </article>
    );
}
