import { router, usePage } from '@inertiajs/react';
import { Phone, PhoneCall } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { store as placeCall } from '@/routes/calls';
import type { FollowUpSubject } from '@/types/crm';

type Subject = { kind: 'lead' | 'customer'; id: number; name: string };

/** The lead or customer behind a follow-up or visit; inquiries and listings dial directly. */
export function callSubjectOf(subject: FollowUpSubject | null): Subject | null {
    return subject && (subject.kind === 'lead' || subject.kind === 'customer')
        ? { kind: subject.kind, id: subject.id, name: subject.name }
        : null;
}

/**
 * Call a lead or customer. When the group's telephony is set up and the
 * salesperson has a mobile on their profile, the call goes through the
 * company's number: their phone rings first, then the customer's, and the call
 * is recorded and logged. Otherwise it opens the phone's own dialler.
 */
export function CallButton({
    subject,
    mobile,
    number = 'mobile',
    variant = 'button',
    children,
}: {
    /** Without a lead or customer (an inquiry, say) the phone's dialler is used. */
    subject: Subject | null;
    mobile: string;
    /** Which of a customer's numbers to ring. */
    number?: 'mobile' | 'alternate';
    variant?: 'button' | 'icon' | 'link';
    children?: ReactNode;
}) {
    const telephony = usePage().props.telephony;
    const [busy, setBusy] = useState(false);
    const viaCrm = Boolean(subject && telephony?.ready && telephony.hasPhone);
    const label = subject ? `Call ${subject.name}` : 'Call';
    const hint =
        telephony?.ready && !telephony.hasPhone
            ? 'Your mobile is not on your profile, so this opens your own dialler and the call is not recorded. Add it under Settings, Profile.'
            : viaCrm
              ? 'Your phone rings first, then theirs. The call is recorded.'
              : undefined;

    const call = () => {
        if (!subject || busy) {
            return;
        }

        setBusy(true);
        router.post(
            placeCall().url,
            {
                subject_type: subject.kind,
                subject_id: subject.id,
                number,
            },
            { preserveScroll: true, onFinish: () => setBusy(false) },
        );
    };

    if (variant === 'link') {
        return viaCrm ? (
            <button
                type="button"
                onClick={call}
                disabled={busy}
                title={hint}
                className="text-left text-tide-ink tabular-nums hover:underline disabled:opacity-60"
            >
                {children}
            </button>
        ) : (
            <a
                href={`tel:${mobile}`}
                title={hint}
                className="text-tide-ink tabular-nums hover:underline"
            >
                {children}
            </a>
        );
    }

    const Icon = viaCrm ? PhoneCall : Phone;

    if (variant === 'icon') {
        return viaCrm ? (
            <Button
                variant="ghost"
                size="icon"
                className="size-8 text-ink-muted"
                onClick={call}
                disabled={busy}
                aria-label={label}
                title={hint}
            >
                <Icon />
            </Button>
        ) : (
            <Button
                variant="ghost"
                size="icon"
                className="size-8 text-ink-muted"
                asChild
            >
                <a href={`tel:${mobile}`} aria-label={label} title={hint}>
                    <Icon />
                </a>
            </Button>
        );
    }

    return viaCrm ? (
        <Button variant="outline" onClick={call} disabled={busy} title={hint}>
            <Icon />
            {busy ? 'Calling…' : (children ?? 'Call')}
        </Button>
    ) : (
        <Button variant="outline" asChild>
            <a href={`tel:${mobile}`} title={hint}>
                <Icon />
                {children ?? 'Call'}
            </a>
        </Button>
    );
}
