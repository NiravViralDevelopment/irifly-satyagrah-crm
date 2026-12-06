import { Link } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import {
    CalendarClock,
    Check,
    Mail,
    MessageCircle,
    MoreHorizontal,
    Phone,
    Users,
    X,
} from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { OwnerAvatar } from '@/design-system';
import { describeFollowUp, formatDate, formatTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import { show as customerShow } from '@/routes/customers';
import { show as inquiryShow } from '@/routes/inquiries';
import { show as leadShow } from '@/routes/leads';
import { show as propertyShow } from '@/routes/properties';
import type { FollowUp, FollowUpSubject } from '@/types/crm';

export const typeIcons: Record<string, LucideIcon> = {
    call: Phone,
    whatsapp: MessageCircle,
    meeting: Users,
    email: Mail,
    other: CalendarClock,
};

/** "call", "meeting", but "WhatsApp", for use inside a sentence. */
export function typeWord(type: { value: string; label: string }): string {
    return type.value === 'whatsapp' ? type.label : type.label.toLowerCase();
}

export function subjectHref(subject: FollowUpSubject): string {
    switch (subject.kind) {
        case 'lead':
            return leadShow(subject.id).url;
        case 'customer':
            return customerShow(subject.id).url;
        case 'property':
            return propertyShow(subject.id).url;
        default:
            return inquiryShow(subject.id).url;
    }
}

/**
 * One follow-up: when, how and with whom, with call and WhatsApp one tap away.
 * Pending ones can be marked done, moved or cancelled.
 */
export function FollowUpRow({
    followUp,
    showSubject = true,
    onDone,
    onEdit,
    onCancel,
}: {
    followUp: FollowUp;
    showSubject?: boolean;
    onDone?: () => void;
    onEdit?: () => void;
    onCancel?: () => void;
}) {
    const Icon = typeIcons[followUp.type.value] ?? CalendarClock;
    const pending = followUp.status.value === 'pending';
    const due = describeFollowUp(followUp.dueAt);
    const mobile = followUp.subject?.mobile ?? null;

    return (
        <li className="flex flex-wrap items-start gap-x-4 gap-y-2 px-4 py-3 md:flex-nowrap">
            <span
                aria-hidden="true"
                className={cn(
                    'mt-0.5 inline-flex size-8 shrink-0 items-center justify-center rounded-full',
                    pending && followUp.overdue
                        ? 'bg-coral-soft text-coral-ink'
                        : 'bg-surface-sunken text-ink-muted',
                )}
            >
                <Icon className="size-4" />
            </span>

            <div className="min-w-0 flex-1 basis-[calc(100%-3rem)] md:basis-0">
                <p className="text-sm">
                    <span
                        className={cn(
                            'font-medium',
                            pending && due.overdue
                                ? 'text-coral-ink'
                                : 'text-ink',
                        )}
                    >
                        {pending
                            ? due.text
                            : `${followUp.status.label} ${followUp.completedAt ? formatDate(followUp.completedAt) : ''}`}
                    </span>
                    <span className="text-ink-muted">
                        {`: ${typeWord(followUp.type)}`}
                        {pending &&
                            due.overdue &&
                            ` planned for ${formatDate(followUp.dueAt)}, ${formatTime(followUp.dueAt)}`}
                    </span>
                </p>
                {showSubject && followUp.subject && (
                    <p className="text-sm">
                        <Link
                            href={subjectHref(followUp.subject)}
                            className="font-medium text-ink hover:underline"
                        >
                            {followUp.subject.name}
                        </Link>
                        <span className="text-ink-muted">
                            {' '}
                            {followUp.subject.label}
                            {followUp.project
                                ? `, ${followUp.project.name}`
                                : ''}
                        </span>
                    </p>
                )}
                {followUp.notes && (
                    <p className="mt-0.5 text-sm text-ink-muted">
                        {followUp.notes}
                    </p>
                )}
                {!pending && (followUp.outcome || followUp.result) && (
                    <p className="mt-0.5 text-sm text-ink">
                        {followUp.outcome && (
                            <span className="font-medium">
                                {followUp.outcome.label}.{' '}
                            </span>
                        )}
                        {followUp.result}
                        {followUp.completedBy && (
                            <span className="text-ink-muted">
                                {' '}
                                ({followUp.completedBy})
                            </span>
                        )}
                    </p>
                )}
            </div>

            <div className="ml-12 flex shrink-0 items-center gap-1.5 md:ml-0">
                {followUp.assignee && (
                    <OwnerAvatar
                        initials={followUp.assignee.initials}
                        name={followUp.assignee.name}
                        avatar={followUp.assignee.avatar}
                    />
                )}
                {pending && mobile && (
                    <>
                        <Button
                            variant="ghost"
                            size="icon"
                            className="size-8 text-ink-muted"
                            asChild
                        >
                            <a
                                href={`tel:${mobile}`}
                                aria-label={`Call ${followUp.subject?.name}`}
                            >
                                <Phone />
                            </a>
                        </Button>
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
                                aria-label={`WhatsApp ${followUp.subject?.name}`}
                            >
                                <MessageCircle />
                            </a>
                        </Button>
                    </>
                )}
                {pending && onDone && (
                    <Button size="sm" variant="outline" onClick={onDone}>
                        <Check />
                        Done
                    </Button>
                )}
                {pending && (onEdit || onCancel) && (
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
                        <DropdownMenuContent align="end" className="min-w-44">
                            {onEdit && (
                                <DropdownMenuItem onSelect={onEdit}>
                                    <CalendarClock />
                                    Change time or details
                                </DropdownMenuItem>
                            )}
                            {onCancel && (
                                <DropdownMenuItem
                                    className="text-coral-ink"
                                    onSelect={onCancel}
                                >
                                    <X />
                                    Cancel follow-up
                                </DropdownMenuItem>
                            )}
                        </DropdownMenuContent>
                    </DropdownMenu>
                )}
            </div>
        </li>
    );
}
