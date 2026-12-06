import { Head, Link } from '@inertiajs/react';
import { PauseCircle } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Panel } from '@/design-system';
import { formatDate } from '@/lib/format';
import { index as subscriptionIndex } from '@/routes/subscription';
import type { SubscriptionState } from '@/types/platform';

type Props = {
    phase: SubscriptionState;
    reason: string | null;
    canRenew: boolean;
    support: { email: string; phone: string };
};

/** The CRM is closed for this group: suspended, cancelled, or the plan has run out. */
export default function AccountPaused({
    phase,
    reason,
    canRenew,
    support,
}: Props) {
    const title =
        phase.phase === 'suspended'
            ? 'Your group’s account is paused'
            : phase.phase === 'cancelled'
              ? 'Your group’s account is closed'
              : phase.phase === 'unpaid'
                ? 'Your group’s account is not active yet'
                : 'Your group’s plan has ended';

    const body =
        phase.phase === 'unpaid'
            ? 'The CRM opens as soon as a plan is paid for.'
            : phase.phase === 'expired'
              ? `The plan ended on ${formatDate(phase.endsAt ?? '')} and was not renewed, so the CRM is closed for now. Your leads, customers and listings are kept safely.`
              : 'Your leads, customers and listings are kept safely while the account is paused.';

    return (
        <>
            <Head title="Account paused" />
            <div className="mx-auto w-full max-w-2xl p-6">
                <Panel>
                    <div className="flex flex-col items-center gap-4 px-6 py-14 text-center">
                        <PauseCircle
                            className="size-10 text-ink-muted"
                            strokeWidth={1.5}
                            aria-hidden="true"
                        />
                        <h1 className="text-xl font-semibold text-ink">
                            {title}
                        </h1>
                        <p className="max-w-md text-sm text-ink-muted">
                            {body}
                        </p>
                        {reason && (
                            <p className="rounded-md bg-surface-sunken px-4 py-2 text-sm text-ink">
                                Reason from Irifly: {reason}
                            </p>
                        )}
                        {canRenew ? (
                            <Button asChild>
                                <Link href={subscriptionIndex()}>
                                    Renew the plan
                                </Link>
                            </Button>
                        ) : (
                            <p className="text-sm text-ink">
                                {phase.phase === 'expired' ||
                                phase.phase === 'unpaid'
                                    ? 'Ask your group owner or an admin to pay for a plan.'
                                    : `Contact Irifly${support.phone ? ` on ${support.phone}` : ''}${support.email ? ` or at ${support.email}` : ''}.`}
                            </p>
                        )}
                    </div>
                </Panel>
            </div>
        </>
    );
}
