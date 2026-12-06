import { OwnerAvatar, Panel } from '@/design-system';
import { cn } from '@/lib/utils';
import type { DashboardTeamRow } from '@/types/crm';

/** Each teammate's numbers for the period, for owners, admins and managers. */
export function TeamTable({
    team,
    periodLabel,
    showFollowUps,
}: {
    team: DashboardTeamRow[];
    periodLabel: string;
    showFollowUps: boolean;
}) {
    return (
        <Panel title="Team" bodyClassName="p-0">
            <div className="overflow-x-auto">
                <table className="w-full text-sm">
                    <caption className="sr-only">
                        Team numbers, {periodLabel.toLowerCase()}
                    </caption>
                    <thead>
                        <tr className="border-b border-line text-left text-xs text-ink-muted">
                            <th scope="col" className="px-4 py-2.5 font-medium">
                                Person
                            </th>
                            <th
                                scope="col"
                                className="px-4 py-2.5 text-right font-medium"
                            >
                                Open leads
                            </th>
                            <th
                                scope="col"
                                className="px-4 py-2.5 text-right font-medium"
                            >
                                New
                            </th>
                            <th
                                scope="col"
                                className="px-4 py-2.5 text-right font-medium"
                            >
                                Converted
                            </th>
                            {showFollowUps && (
                                <>
                                    <th
                                        scope="col"
                                        className="hidden px-4 py-2.5 text-right font-medium sm:table-cell"
                                    >
                                        Follow-ups done
                                    </th>
                                    <th
                                        scope="col"
                                        className="px-4 py-2.5 text-right font-medium"
                                    >
                                        Overdue
                                    </th>
                                </>
                            )}
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-line">
                        {team.map((m) => (
                            <tr key={m.id}>
                                <th
                                    scope="row"
                                    className="px-4 py-2.5 text-left font-normal"
                                >
                                    <span className="flex items-center gap-2.5">
                                        <OwnerAvatar
                                            initials={m.initials}
                                            name={m.name}
                                            avatar={m.avatar}
                                        />
                                        <span className="text-ink">
                                            {m.name}
                                            {m.isYou && (
                                                <span className="text-ink-muted">
                                                    {' '}
                                                    (you)
                                                </span>
                                            )}
                                        </span>
                                    </span>
                                </th>
                                <td className="px-4 py-2.5 text-right text-ink tabular-nums">
                                    {m.openLeads}
                                </td>
                                <td className="px-4 py-2.5 text-right text-ink tabular-nums">
                                    {m.newLeads}
                                </td>
                                <td className="px-4 py-2.5 text-right font-medium text-ink tabular-nums">
                                    {m.converted}
                                </td>
                                {showFollowUps && (
                                    <>
                                        <td className="hidden px-4 py-2.5 text-right text-ink tabular-nums sm:table-cell">
                                            {m.followUpsDone}
                                        </td>
                                        <td
                                            className={cn(
                                                'px-4 py-2.5 text-right tabular-nums',
                                                m.overdue > 0
                                                    ? 'font-medium text-coral-ink'
                                                    : 'text-ink-muted',
                                            )}
                                        >
                                            {m.overdue}
                                        </td>
                                    </>
                                )}
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            <p className="border-t border-line px-4 py-2.5 text-xs text-ink-muted">
                New, converted and follow-ups done are for{' '}
                {periodLabel.toLowerCase()}. Open and overdue are as of now.
            </p>
        </Panel>
    );
}
