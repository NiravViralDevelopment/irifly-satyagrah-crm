import { OwnerAvatar, Panel } from '@/design-system';
import { formatINRShort } from '@/lib/format';
import { achievement, standing } from '@/lib/sales';
import { cn } from '@/lib/utils';

export type SalesTeamRow = {
    id: number;
    name: string;
    initials: string;
    avatar: string | null;
    sales: number;
    value: number;
    collected: number;
    cancelled: number;
    targetValue: number;
    targetUnits: number;
};

const tone = {
    none: 'text-ink-muted',
    behind: 'text-amber-ink',
    close: 'text-tide-ink',
    met: 'text-shoal-ink',
} as const;

/** Each sales person's numbers for the period, against their target. */
export function TeamPerformance({
    team,
    periodLabel,
}: {
    team: SalesTeamRow[];
    periodLabel: string;
}) {
    const sorted = [...team].sort((a, b) => b.value - a.value);

    return (
        <Panel title="Team performance" bodyClassName="p-0">
            <div className="overflow-x-auto">
                <table className="w-full text-sm">
                    <caption className="sr-only">
                        Sales by person, {periodLabel.toLowerCase()}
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
                                Sales
                            </th>
                            <th
                                scope="col"
                                className="px-4 py-2.5 text-right font-medium"
                            >
                                Value
                            </th>
                            <th
                                scope="col"
                                className="px-4 py-2.5 text-right font-medium"
                            >
                                Collected
                            </th>
                            <th
                                scope="col"
                                className="px-4 py-2.5 text-right font-medium"
                            >
                                Cancelled
                            </th>
                            <th
                                scope="col"
                                className="px-4 py-2.5 text-right font-medium"
                            >
                                Against target
                            </th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-line">
                        {sorted.map((p) => {
                            const pct = achievement(p.value, p.targetValue);
                            const unitsPct = achievement(
                                p.sales,
                                p.targetUnits,
                            );
                            // Value leads; units stand in when only units were set.
                            const shown = pct ?? unitsPct;

                            return (
                                <tr key={p.id}>
                                    <td className="px-4 py-2.5">
                                        <span className="flex items-center gap-2.5">
                                            <OwnerAvatar
                                                initials={p.initials}
                                                name={p.name}
                                                avatar={p.avatar}
                                            />
                                            <span className="truncate font-medium text-ink">
                                                {p.name}
                                            </span>
                                        </span>
                                    </td>
                                    <td className="px-4 py-2.5 text-right text-ink tabular-nums">
                                        {p.sales}
                                    </td>
                                    <td className="px-4 py-2.5 text-right text-ink tabular-nums">
                                        {p.value
                                            ? formatINRShort(p.value)
                                            : '—'}
                                    </td>
                                    <td className="px-4 py-2.5 text-right text-ink tabular-nums">
                                        {p.collected
                                            ? formatINRShort(p.collected)
                                            : '—'}
                                    </td>
                                    <td
                                        className={cn(
                                            'px-4 py-2.5 text-right tabular-nums',
                                            p.cancelled
                                                ? 'text-coral-ink'
                                                : 'text-ink-muted',
                                        )}
                                    >
                                        {p.cancelled || '—'}
                                    </td>
                                    <td className="px-4 py-2.5 text-right">
                                        {shown === null ? (
                                            <span className="text-ink-muted">
                                                No target
                                            </span>
                                        ) : (
                                            <span
                                                className={cn(
                                                    'tabular-nums',
                                                    tone[standing(shown)],
                                                )}
                                            >
                                                {shown}%
                                                <span className="block text-[13px] text-ink-muted">
                                                    of{' '}
                                                    {pct !== null
                                                        ? formatINRShort(
                                                              p.targetValue,
                                                          )
                                                        : `${p.targetUnits} units`}
                                                </span>
                                            </span>
                                        )}
                                    </td>
                                </tr>
                            );
                        })}
                    </tbody>
                </table>
            </div>
        </Panel>
    );
}
