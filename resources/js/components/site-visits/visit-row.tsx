import { Link } from '@inertiajs/react';
import {
    Building2,
    Car,
    Check,
    MapPin,
    MessageCircle,
    MoreHorizontal,
    Pencil,
    Star,
    UserRoundX,
    Users,
    X,
} from 'lucide-react';
import { subjectHref } from '@/components/follow-ups/follow-up-row';
import { CallButton, callSubjectOf } from '@/components/calls/call-button';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { OwnerAvatar, StatusBadge } from '@/design-system';
import { formatDate, formatTime } from '@/lib/format';
import { visitWhen } from '@/lib/site-visits';
import { cn } from '@/lib/utils';
import { feedbackMessage, whatsappLink } from '@/lib/whatsapp';
import { show as propertyShow } from '@/routes/properties';
import type { SiteVisit } from '@/types/crm';

/**
 * One site visit: when, who, where and who takes them. Scheduled visits can be
 * recorded, moved, marked as did not come or cancelled.
 */
export function VisitRow({
    visit,
    showSubject = true,
    onDone,
    onEdit,
    onNoShow,
    onCancel,
}: {
    visit: SiteVisit;
    showSubject?: boolean;
    onDone?: () => void;
    onEdit?: () => void;
    onNoShow?: () => void;
    onCancel?: () => void;
}) {
    const scheduled = visit.status.value === 'scheduled';
    const when = visitWhen(visit.scheduledAt);
    const mobile = visit.subject?.mobile ?? null;
    const place = visit.property?.name ?? visit.project?.name ?? null;
    const late = scheduled && visit.needsUpdate;

    return (
        <li className="@container px-4 py-3">
            <div className="flex flex-wrap items-start gap-x-4 gap-y-2 @lg:flex-nowrap">
                <span
                    aria-hidden="true"
                    className={cn(
                        'mt-0.5 inline-flex size-8 shrink-0 items-center justify-center rounded-full',
                        late
                            ? 'bg-amber-soft text-amber-ink'
                            : scheduled
                              ? 'bg-tide-soft text-tide-ink'
                              : 'bg-surface-sunken text-ink-muted',
                    )}
                >
                    <MapPin className="size-4" />
                </span>

                <div className="min-w-0 flex-1 basis-[calc(100%-3rem)] @lg:basis-0">
                    <p className="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm">
                        <span
                            className={cn(
                                'font-medium',
                                late ? 'text-amber-ink' : 'text-ink',
                            )}
                        >
                            {scheduled
                                ? when
                                : `${formatDate(visit.scheduledAt)}, ${formatTime(visit.scheduledAt)}`}
                        </span>
                        {!scheduled && (
                            <StatusBadge tone={visit.status.tone}>
                                {visit.status.label}
                            </StatusBadge>
                        )}
                        {visit.interest && (
                            <StatusBadge tone={visit.interest.tone}>
                                {visit.interest.label}
                            </StatusBadge>
                        )}
                        {late && (
                            <span className="text-xs text-amber-ink">
                                How did it go? Record it.
                            </span>
                        )}
                    </p>
                    {showSubject && visit.subject && (
                        <p className="text-sm">
                            <Link
                                href={subjectHref(visit.subject)}
                                className="font-medium text-ink hover:underline"
                            >
                                {visit.subject.name}
                            </Link>
                            <span className="text-ink-muted">
                                {' '}
                                {visit.subject.label}
                            </span>
                        </p>
                    )}
                    <p className="flex flex-wrap items-center gap-x-3 gap-y-0.5 text-sm text-ink-muted">
                        {place && (
                            <span className="inline-flex items-center gap-1">
                                <Building2 className="size-3.5" aria-hidden />
                                {visit.property ? (
                                    <Link
                                        href={
                                            propertyShow(visit.property.id).url
                                        }
                                        className="hover:underline"
                                    >
                                        {place}
                                    </Link>
                                ) : (
                                    place
                                )}
                            </span>
                        )}
                        {visit.visitors !== null && (
                            <span className="inline-flex items-center gap-1">
                                <Users className="size-3.5" aria-hidden />
                                {visit.visitors === 1
                                    ? '1 person'
                                    : `${visit.visitors} people`}
                            </span>
                        )}
                        {visit.pickup && (
                            <span className="inline-flex items-center gap-1">
                                <Car className="size-3.5" aria-hidden />
                                Pickup arranged
                            </span>
                        )}
                    </p>
                    {visit.notes && (
                        <p className="mt-0.5 text-sm text-ink-muted">
                            {visit.notes}
                        </p>
                    )}
                    {visit.customerRating !== null && (
                        <p className="mt-0.5 flex flex-wrap items-center gap-1.5 text-sm text-ink">
                            <span
                                className="inline-flex text-amber"
                                aria-label={`They rated the visit ${visit.customerRating} of 5`}
                            >
                                {[1, 2, 3, 4, 5].map((n) => (
                                    <Star
                                        key={n}
                                        className={cn(
                                            'size-3.5',
                                            n <= (visit.customerRating ?? 0)
                                                ? 'fill-current'
                                                : 'text-line-strong',
                                        )}
                                        aria-hidden="true"
                                    />
                                ))}
                            </span>
                            {visit.customerFeedback && (
                                <span>“{visit.customerFeedback}”</span>
                            )}
                        </p>
                    )}
                    {(visit.feedback || visit.cancelReason) && (
                        <p className="mt-0.5 text-sm text-ink">
                            {visit.feedback ?? visit.cancelReason}
                            {visit.completedBy && (
                                <span className="text-ink-muted">
                                    {' '}
                                    ({visit.completedBy})
                                </span>
                            )}
                        </p>
                    )}
                </div>

                <div className="ml-12 flex shrink-0 items-center gap-1.5 @lg:ml-0">
                    {visit.assignee && (
                        <OwnerAvatar
                            initials={visit.assignee.initials}
                            name={visit.assignee.name}
                            avatar={visit.assignee.avatar}
                        />
                    )}
                    {scheduled && mobile && (
                        <>
                            <CallButton
                                subject={callSubjectOf(visit.subject)}
                                mobile={mobile}
                                variant="icon"
                            />
                            <Button
                                variant="ghost"
                                size="icon"
                                className="size-8 text-ink-muted"
                                asChild
                            >
                                <a
                                    href={`https://wa.me/${mobile.replace(/\D/g, '')}`}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    aria-label={`WhatsApp ${visit.subject?.name}`}
                                >
                                    <MessageCircle />
                                </a>
                            </Button>
                        </>
                    )}
                    {visit.feedbackUrl && mobile && (
                        <Button size="sm" variant="outline" asChild>
                            <a
                                href={whatsappLink(
                                    mobile,
                                    feedbackMessage(
                                        visit.subject?.name ?? null,
                                        place,
                                        visit.feedbackUrl,
                                    ),
                                )}
                                target="_blank"
                                rel="noopener noreferrer"
                                title="Opens WhatsApp with a message asking them to rate the visit"
                            >
                                <Star />
                                Ask for feedback
                            </a>
                        </Button>
                    )}
                    {scheduled && onDone && (
                        <Button size="sm" variant="outline" onClick={onDone}>
                            <Check />
                            Visited
                        </Button>
                    )}
                    {scheduled && (onEdit || onNoShow || onCancel) && (
                        <DropdownMenu>
                            <DropdownMenuTrigger asChild>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    className="size-8 text-ink-muted"
                                    aria-label="More actions"
                                >
                                    <MoreHorizontal />
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent
                                align="end"
                                className="min-w-48"
                            >
                                {onEdit && (
                                    <DropdownMenuItem onSelect={onEdit}>
                                        <Pencil />
                                        Change time or details
                                    </DropdownMenuItem>
                                )}
                                {onNoShow && (
                                    <DropdownMenuItem onSelect={onNoShow}>
                                        <UserRoundX />
                                        They did not come
                                    </DropdownMenuItem>
                                )}
                                {onCancel && (
                                    <DropdownMenuItem
                                        className="text-coral-ink"
                                        onSelect={onCancel}
                                    >
                                        <X />
                                        Cancel visit
                                    </DropdownMenuItem>
                                )}
                            </DropdownMenuContent>
                        </DropdownMenu>
                    )}
                </div>
            </div>
        </li>
    );
}
