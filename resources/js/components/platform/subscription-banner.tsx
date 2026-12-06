import { Link, usePage } from '@inertiajs/react';
import { AlertTriangle, Clock } from 'lucide-react';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import { index as subscriptionIndex } from '@/routes/subscription';

const SOON_DAYS = 7;

/**
 * A line under the top bar when the group's plan is about to end or has ended
 * and is in its grace period. Owners and admins get a link to renew.
 */
export function SubscriptionBanner() {
    const group = usePage().props.auth.company;
    const subscription = group?.subscription;

    if (!group || !subscription) {
        return null;
    }

    const days = subscription.daysLeft;
    const grace = subscription.phase === 'grace';
    const endingSoon =
        (subscription.phase === 'active' || subscription.phase === 'trial') &&
        days !== null &&
        days <= SOON_DAYS;

    if (!grace && !endingSoon) {
        return null;
    }

    const what = subscription.phase === 'trial' ? 'free trial' : 'plan';
    const message = grace
        ? `Your ${what} ended on ${formatDate(subscription.endsAt ?? '')}. The CRM closes on ${formatDate(subscription.graceEndsAt ?? '')} unless it is renewed. Your data is kept.`
        : days === 0
          ? `Your ${what} ends today.`
          : `Your ${what} ends in ${days} ${days === 1 ? 'day' : 'days'}, on ${formatDate(subscription.endsAt ?? '')}.`;

    const Icon = grace ? AlertTriangle : Clock;

    return (
        <div
            role="status"
            className={cn(
                'flex flex-wrap items-center gap-x-3 gap-y-1 border-b px-4 py-2 text-sm',
                grace
                    ? 'border-coral/30 bg-coral-soft text-coral-ink'
                    : 'border-amber/30 bg-amber-soft text-amber-ink',
            )}
        >
            <Icon className="size-4 shrink-0" aria-hidden="true" />
            <span className="min-w-0 flex-1">{message}</span>
            {group.canManage ? (
                <Link
                    href={subscriptionIndex()}
                    className="font-medium underline underline-offset-2"
                >
                    Renew now
                </Link>
            ) : (
                <span>Ask your group owner to renew.</span>
            )}
        </div>
    );
}
