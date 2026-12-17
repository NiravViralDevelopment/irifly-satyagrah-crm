import { UsersRound } from 'lucide-react';
import { CountPill, DashCard, PersonAvatar } from '@/components/dashboard/card';
import { cn } from '@/lib/utils';
import type { DashboardTeamRow } from '@/types/crm';

const head = 'px-4 py-2.5 text-right text-xs font-medium text-ink-muted';
const cell = 'px-4 py-3 text-right tabular-nums';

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
    const maxOpen = Math.max(1, ...team.map((m) => m.openLeads));

    return (
        <DashCard
            icon={UsersRound}
            accent="iris"
            title="Team"
            caption={`New, converted and follow-ups done are for ${periodLabel.toLowerCase()}. Open leads and overdue are as of now.`}
            bodyClassName="pb-2"
        >
            <div className="overflow-x-auto">
                <table className="w-full min-w-[560px] text-sm">
                    <caption className="sr-only">
                        Team numbers, {periodLabel.toLowerCase()}
                    </caption>
                    <thead>
                        <tr className="border-y border-line/70 bg-surface-sunken/50">
                            <th
                                scope="col"
                                className="px-5 py-2.5 text-left text-xs font-medium text-ink-muted"
                            >
                                Person
                            </th>
                            <th scope="col" className={cn(head, 'w-[22%]')}>
                                Open leads
                            </th>
                            <th scope="col" className={head}>
                                New
                            </th>
                            <th scope="col" className={head}>
                                Converted
                            </th>
                            {showFollowUps && (
                                <>
                                    <th scope="col" className={head}>
                                        Follow-ups done
                                    </th>
                                    <th
                                        scope="col"
                                        className={cn(head, 'pr-5')}
                                    >
                                        Overdue
                                    </th>
                                </>
                            )}
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-line/60">
                        {team.map((m) => (
                            <tr
                                key={m.id}
                                className={cn(
                                    'hover:bg-surface-sunken/40',
                                    m.isYou && 'bg-tide-soft/25',
                                )}
                            >
                                <th
                                    scope="row"
                                    className="px-5 py-3 text-left font-normal"
                                >
                                    <span className="flex items-center gap-2.5">
                                        <PersonAvatar
                                            id={m.id}
                                            initials={m.initials}
                                            name={m.name}
                                            avatar={m.avatar}
                                        />
                                        <span className="font-medium text-ink">
                                            {m.name}
                                            {m.isYou && (
                                                <span className="font-normal text-ink-muted">
                                                    {' '}
                                                    (you)
                                                </span>
                                            )}
                                        </span>
                                    </span>
                                </th>
                                <td className={cell}>
                                    <span className="flex items-center justify-end gap-2.5">
                                        <span
                                            className="hidden h-1.5 w-20 overflow-hidden rounded-full bg-surface-sunken md:block"
                                            aria-hidden="true"
                                        >
                                            <span
                                                className="block h-full rounded-full bg-tide/70"
                                                style={{
                                                    width: `${(m.openLeads / maxOpen) * 100}%`,
                                                }}
                                            />
                                        </span>
                                        <span className="w-7 text-ink">
                                            {m.openLeads}
                                        </span>
                                    </span>
                                </td>
                                <td className={cn(cell, 'text-ink')}>
                                    {m.newLeads}
                                </td>
                                <td className={cell}>
                                    {m.converted > 0 ? (
                                        <CountPill tone="good">
                                            {m.converted}
                                        </CountPill>
                                    ) : (
                                        <span className="text-ink-muted">
                                            0
                                        </span>
                                    )}
                                </td>
                                {showFollowUps && (
                                    <>
                                        <td className={cn(cell, 'text-ink')}>
                                            {m.followUpsDone}
                                        </td>
                                        <td className={cn(cell, 'pr-5')}>
                                            {m.overdue > 0 ? (
                                                <CountPill tone="late">
                                                    {m.overdue}
                                                </CountPill>
                                            ) : (
                                                <span className="text-ink-muted">
                                                    0
                                                </span>
                                            )}
                                        </td>
                                    </>
                                )}
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </DashCard>
    );
}
