import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, PackageSearch } from 'lucide-react';
import { Tile } from '@/components/construction/tile';
import { EmptyState, PageHeader, Panel, StatusBadge } from '@/design-system';
import { withUnit } from '@/lib/construction';
import { formatDate, formatINR } from '@/lib/format';
import { index as materialsIndex } from '@/routes/construction/materials';
import type { Material, StockMovement, StockPosition } from '@/types/crm';

type Props = {
    scope: string | null;
    material: Material;
    position: StockPosition;
    movements: StockMovement[];
    can: { manage: boolean };
};

/** Where one material stands on this project, and the entries behind it. */
export default function MaterialPage({
    scope,
    material,
    position,
    movements,
}: Props) {
    const unit = material.unit.short;

    return (
        <>
            <Head title={material.name} />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <Link
                    href={materialsIndex().url}
                    className="inline-flex items-center gap-1.5 text-[13px] text-ink-muted hover:text-ink"
                >
                    <ArrowLeft className="size-4" />
                    Materials
                </Link>

                <PageHeader
                    title={material.name}
                    description={[
                        material.category.label,
                        material.code,
                        material.hsn ? `HSN ${material.hsn}` : null,
                        scope ?? 'All projects',
                    ]
                        .filter(Boolean)
                        .join(' · ')}
                    actions={
                        material.isLow ? (
                            <StatusBadge tone="amber">Running low</StatusBadge>
                        ) : null
                    }
                />

                <div className="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                    <Tile
                        label="On site"
                        value={withUnit(position.inHand, unit)}
                        hint={
                            material.reorderLevel > 0
                                ? `Reorder at ${withUnit(material.reorderLevel, unit)}`
                                : 'No reorder level set'
                        }
                        tone={material.isLow ? 'amber' : undefined}
                    />
                    <Tile
                        label="Worth"
                        value={formatINR(position.value)}
                        hint={
                            position.rate > 0
                                ? `${formatINR(position.rate)} a ${material.unit.one} on average`
                                : 'Nothing in stock'
                        }
                    />
                    <Tile
                        label="Taken in"
                        value={withUnit(position.received, unit)}
                        hint={`${formatINR(position.receivedValue)} in all`}
                    />
                    <Tile
                        label="Issued"
                        value={withUnit(position.issued, unit)}
                        hint={`${formatINR(position.issuedValue)} to the work`}
                    />
                </div>

                {(position.returned !== 0 || position.adjusted !== 0) && (
                    <p className="text-[13px] text-ink-muted">
                        {position.returned !== 0 &&
                            `${withUnit(position.returned, unit)} came back to store. `}
                        {position.adjusted < 0 &&
                            `A count took ${withUnit(-position.adjusted, unit)} off.`}
                        {position.adjusted > 0 &&
                            `A count added ${withUnit(position.adjusted, unit)}.`}
                    </p>
                )}

                <Panel title="Every movement">
                    {movements.length === 0 ? (
                        <EmptyState
                            icon={PackageSearch}
                            title="Nothing has moved yet"
                            description="Take a delivery in against this material and its history starts here."
                        />
                    ) : (
                        <ul className="divide-y divide-line">
                            {movements.map((m) => (
                                <li
                                    key={m.id}
                                    className="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 px-5 py-3"
                                >
                                    <span className="flex min-w-0 items-baseline gap-2">
                                        <StatusBadge tone={m.kind.tone}>
                                            {m.kind.label}
                                        </StatusBadge>
                                        <span className="truncate text-sm text-ink">
                                            {m.order
                                                ? `Order ${m.order.reference}`
                                                : (m.issuedTo ??
                                                  m.milestone?.name ??
                                                  m.party?.name ??
                                                  (m.challan
                                                      ? `Challan ${m.challan}`
                                                      : ''))}
                                        </span>
                                    </span>
                                    <span className="flex shrink-0 items-baseline gap-4">
                                        <span className="text-[13px] text-ink-muted">
                                            {formatDate(m.happenedOn)}
                                        </span>
                                        <span className="w-28 text-right text-sm text-ink tabular-nums">
                                            {m.quantity > 0 ? '+' : ''}
                                            {withUnit(m.quantity, m.unit)}
                                        </span>
                                        <span className="w-24 text-right text-[13px] text-ink-muted tabular-nums">
                                            {formatINR(Math.abs(m.amount))}
                                        </span>
                                    </span>
                                    {m.notes && (
                                        <span className="w-full text-[13px] text-ink-muted">
                                            {m.notes}
                                        </span>
                                    )}
                                </li>
                            ))}
                        </ul>
                    )}
                </Panel>

                {material.notes && (
                    <Panel title="Notes">
                        <p className="px-5 py-4 text-sm whitespace-pre-line text-ink">
                            {material.notes}
                        </p>
                    </Panel>
                )}
            </div>
        </>
    );
}
