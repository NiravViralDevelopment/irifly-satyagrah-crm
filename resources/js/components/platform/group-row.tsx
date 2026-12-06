import { Link } from '@inertiajs/react';
import { StatusBadge } from '@/design-system';
import { describeEnd } from '@/lib/platform';
import { show as groupShow } from '@/routes/admin/groups';
import type { GroupSummary } from '@/types/platform';

/** One group in a short list: name and plan, then its subscription state. */
export function GroupRow({ group }: { group: GroupSummary }) {
    return (
        <li>
            <Link
                href={groupShow(group.id)}
                className="flex items-center justify-between gap-3 px-4 py-2.5 hover:bg-surface-sunken"
            >
                <span className="min-w-0">
                    <span className="block truncate font-medium text-ink">
                        {group.name}
                    </span>
                    <span className="block truncate text-[13px] text-ink-muted">
                        {group.plan?.name ?? 'No plan'}
                        {group.city ? `, ${group.city}` : ''}
                    </span>
                </span>
                <span className="flex shrink-0 flex-col items-end gap-0.5">
                    <StatusBadge tone={group.subscription.tone}>
                        {group.subscription.label}
                    </StatusBadge>
                    <span className="text-xs text-ink-muted">
                        {describeEnd(group.subscription) ?? 'No end date'}
                    </span>
                </span>
            </Link>
        </li>
    );
}
