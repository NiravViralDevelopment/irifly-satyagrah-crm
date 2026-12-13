import { Head, Link, router } from '@inertiajs/react';
import { Building2, LayoutGrid, Search } from 'lucide-react';
import { useMemo, useState } from 'react';
import { Tile } from '@/components/construction/tile';
import { STATUS_STYLES, UnitTile } from '@/components/units/unit-tile';
import { UnitSheet } from '@/components/units/unit-sheet';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { EmptyState, PageHeader, Panel, SelectInput } from '@/design-system';
import { formatINRShort } from '@/lib/format';
import { floorLabel, groupUnits, matchesUnit } from '@/lib/unit-grid';
import type { GridUnit } from '@/lib/unit-grid';
import { cn } from '@/lib/utils';
import { index as projectsIndex } from '@/routes/projects';
import { index as propertiesIndex } from '@/routes/properties';
import { grid } from '@/routes/units';
import type { Option } from '@/types/crm';

type Props = {
    project: { id: number; name: string; place: string | null } | null;
    projects: Option[];
    units: GridUnit[];
    truncated: boolean;
    statuses: Option[];
    can: { sell: boolean; manageProjects: boolean };
};

const TILE_GRID = 'grid grid-cols-[repeat(auto-fill,minmax(6.5rem,1fr))] gap-2';

export default function UnitGrid({
    project,
    projects,
    units,
    truncated,
    statuses,
    can,
}: Props) {
    const [term, setTerm] = useState('');
    const [only, setOnly] = useState<string | null>(null);
    const [open, setOpen] = useState<GridUnit | null>(null);

    const label = (status: string) =>
        statuses.find((s) => s.value === status)?.label ?? status;
    const groups = useMemo(() => groupUnits(units), [units]);
    const counts = useMemo(() => {
        const c: Record<string, number> = {};

        for (const u of units) {
            c[u.status] = (c[u.status] ?? 0) + 1;
        }

        return c;
    }, [units]);
    const availableValue = units
        .filter((u) => u.status === 'available')
        .reduce((sum, u) => sum + u.price, 0);
    const taken = (counts.booked ?? 0) + (counts.sold ?? 0);
    const sellable = units.length - (counts.withdrawn ?? 0);
    const dimmed = (u: GridUnit) =>
        (only !== null && u.status !== only) || !matchesUnit(u, term);
    const shown = units.filter((u) => !dimmed(u)).length;

    const tile = (u: GridUnit) => (
        <UnitTile
            key={u.id}
            unit={u}
            statusLabel={label(u.status)}
            dimmed={dimmed(u)}
            onOpen={() => setOpen(u)}
        />
    );

    return (
        <>
            <Head title="Unit grid" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="Unit grid"
                    description={
                        project
                            ? `Every unit of ${project.name}${project.place ? `, ${project.place}` : ''}, coloured by availability.`
                            : 'Every unit of a project on one screen.'
                    }
                    actions={
                        <>
                            {projects.length > 1 && project && (
                                <SelectInput
                                    aria-label="Project"
                                    wrapperClassName="w-64"
                                    value={String(project.id)}
                                    onChange={(e) =>
                                        router.get(
                                            grid({
                                                query: {
                                                    project: e.target.value,
                                                },
                                            }).url,
                                        )
                                    }
                                    options={projects}
                                />
                            )}
                            <Button variant="outline" asChild>
                                <Link href={propertiesIndex()}>
                                    <Building2 />
                                    List view
                                </Link>
                            </Button>
                        </>
                    }
                />

                {project === null || units.length === 0 ? (
                    <Panel>
                        <EmptyState
                            icon={LayoutGrid}
                            title={
                                project === null
                                    ? 'No projects yet'
                                    : `${project.name} has no units yet`
                            }
                            description={
                                can.manageProjects
                                    ? 'Add a project and its units on the Projects page, then they appear here.'
                                    : 'Ask an owner or admin to add the project’s units.'
                            }
                            action={
                                can.manageProjects && (
                                    <Button variant="outline" asChild>
                                        <Link href={projectsIndex()}>
                                            Go to Projects
                                        </Link>
                                    </Button>
                                )
                            }
                        />
                    </Panel>
                ) : (
                    <>
                        <div className="grid grid-cols-3 gap-2 sm:gap-3">
                            <Tile
                                label="Available"
                                value={String(counts.available ?? 0)}
                                hint={
                                    availableValue > 0
                                        ? `Worth ${formatINRShort(availableValue)} at list price`
                                        : `Of ${units.length} units`
                                }
                            />
                            <Tile
                                label="Booked or sold"
                                value={String(taken)}
                                hint={
                                    sellable > 0
                                        ? `${Math.round((taken / sellable) * 100)}% of the project`
                                        : 'Nothing on sale'
                                }
                            />
                            <Tile
                                label="Units in the project"
                                value={String(units.length)}
                                hint={
                                    truncated
                                        ? 'Showing the first 3,000'
                                        : `${groups.length} ${groups.length === 1 ? 'group' : 'groups'}`
                                }
                            />
                        </div>

                        <Panel>
                            <div className="flex flex-wrap items-center gap-2 border-b border-line px-4 py-3">
                                <div className="relative min-w-48 flex-1">
                                    <Search
                                        className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-ink-muted"
                                        aria-hidden="true"
                                    />
                                    <Input
                                        type="search"
                                        value={term}
                                        onChange={(e) =>
                                            setTerm(e.target.value)
                                        }
                                        placeholder="Find a unit or customer"
                                        aria-label="Find a unit"
                                        className="pl-8"
                                    />
                                </div>
                                <div
                                    className="flex flex-wrap gap-1.5"
                                    role="group"
                                    aria-label="Show only"
                                >
                                    {statuses
                                        .filter(
                                            (s) => (counts[s.value] ?? 0) > 0,
                                        )
                                        .map((s) => {
                                            const active = only === s.value;

                                            return (
                                                <button
                                                    key={s.value}
                                                    type="button"
                                                    aria-pressed={active}
                                                    onClick={() =>
                                                        setOnly(
                                                            active
                                                                ? null
                                                                : s.value,
                                                        )
                                                    }
                                                    className={cn(
                                                        'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-medium',
                                                        active
                                                            ? 'border-tide bg-tide-soft text-tide-ink'
                                                            : 'border-line-strong text-ink hover:bg-surface-sunken',
                                                    )}
                                                >
                                                    <span
                                                        aria-hidden="true"
                                                        className={cn(
                                                            'size-2 rounded-full',
                                                            STATUS_STYLES[
                                                                s.value
                                                            ]?.dot,
                                                        )}
                                                    />
                                                    {s.label}
                                                    <span className="text-ink-muted tabular-nums">
                                                        {counts[s.value]}
                                                    </span>
                                                </button>
                                            );
                                        })}
                                </div>
                            </div>

                            {(only !== null || term.trim() !== '') && (
                                <p className="border-b border-line px-4 py-2 text-xs text-ink-muted">
                                    {shown === 0
                                        ? 'No unit matches. The others are faded.'
                                        : `${shown} of ${units.length} units match; the rest are faded.`}
                                </p>
                            )}

                            <div className="flex flex-col gap-6 p-4">
                                {groups.map((group) => (
                                    <section
                                        key={group.key}
                                        aria-label={group.title}
                                    >
                                        <h2 className="mb-2 flex items-baseline gap-2 text-sm font-semibold text-ink">
                                            {group.title}
                                            <span className="text-xs font-normal text-ink-muted">
                                                {group.units.length}{' '}
                                                {group.units.length === 1
                                                    ? 'unit'
                                                    : 'units'}
                                            </span>
                                        </h2>
                                        {group.floors ? (
                                            <div className="flex flex-col gap-2">
                                                {group.floors.map((row) => (
                                                    <div
                                                        key={String(row.floor)}
                                                        className="grid gap-2 sm:grid-cols-[6.5rem_1fr] sm:items-center"
                                                    >
                                                        <p className="text-xs text-ink-muted">
                                                            {floorLabel(
                                                                row.floor,
                                                            )}
                                                        </p>
                                                        <div
                                                            className={
                                                                TILE_GRID
                                                            }
                                                        >
                                                            {row.units.map(
                                                                tile,
                                                            )}
                                                        </div>
                                                    </div>
                                                ))}
                                            </div>
                                        ) : (
                                            <div className={TILE_GRID}>
                                                {group.units.map(tile)}
                                            </div>
                                        )}
                                    </section>
                                ))}
                            </div>
                        </Panel>
                    </>
                )}
            </div>

            <UnitSheet
                unit={open}
                statusLabel={open ? label(open.status) : ''}
                canSell={can.sell}
                onClose={() => setOpen(null)}
            />
        </>
    );
}
