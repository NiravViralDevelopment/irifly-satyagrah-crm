import { Head, router } from '@inertiajs/react';
import {
    ClipboardCheck,
    Milestone as MilestoneIcon,
    MoreHorizontal,
    Pencil,
    Plus,
    TrendingUp,
} from 'lucide-react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { InspectionSheet } from '@/components/construction/inspection-sheet';
import { MilestoneSheet } from '@/components/construction/milestone-sheet';
import { ProgressDialog } from '@/components/construction/progress-dialog';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { EmptyState, PageHeader, Panel, StatusBadge } from '@/design-system';
import { dueText, progressTone } from '@/lib/construction';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import { destroy as destroyInspection } from '@/routes/construction/inspections';
import { destroy as destroyMilestone } from '@/routes/construction/milestones';
import type {
    ConstructionOptions,
    Milestone,
    Option,
    ProjectProgress,
    QualityInspection,
} from '@/types/crm';

type Props = {
    scope: string | null;
    milestones: Milestone[];
    progressByProject: ProjectProgress[];
    inspections: QualityInspection[];
    projects: Option[];
    contractors: Option[];
    options: ConstructionOptions;
    defaultProjectId: number | null;
    can: { manage: boolean };
};

/** Stages of work, progress against them, and the checks on finished work. */
export default function Milestones({
    scope,
    milestones,
    progressByProject,
    inspections,
    projects,
    contractors,
    options,
    defaultProjectId,
    can,
}: Props) {
    const [adding, setAdding] = useState(false);
    const [editing, setEditing] = useState<Milestone | null>(null);
    const [reporting, setReporting] = useState<Milestone | null>(null);
    const [removing, setRemoving] = useState<Milestone | null>(null);
    const [checking, setChecking] = useState(false);
    const [editingCheck, setEditingCheck] = useState<QualityInspection | null>(
        null,
    );
    const [removingCheck, setRemovingCheck] =
        useState<QualityInspection | null>(null);
    const [busy, setBusy] = useState(false);

    const today = new Date().toISOString().slice(0, 10);
    const grouped = progressByProject.map((p) => ({
        ...p,
        stageList: milestones.filter((m) => m.project?.id === p.id),
    }));

    const milestoneChoices: Option[] = milestones.map((m) => ({
        value: String(m.id),
        label: m.name,
    }));

    return (
        <>
            <Head title="Site progress" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="Site progress"
                    description={
                        milestones.length === 0
                            ? 'List the stages each project is built in, then report progress against them.'
                            : `${scope ?? 'All projects'}: ${milestones.length} ${milestones.length === 1 ? 'stage' : 'stages'} of work.`
                    }
                    actions={
                        can.manage ? (
                            <div className="flex flex-wrap items-center gap-2">
                                <Button
                                    variant="outline"
                                    onClick={() => setChecking(true)}
                                >
                                    <ClipboardCheck />
                                    Record a check
                                </Button>
                                <Button onClick={() => setAdding(true)}>
                                    <Plus />
                                    Add a stage
                                </Button>
                            </div>
                        ) : null
                    }
                />

                {milestones.length === 0 ? (
                    <Panel>
                        <EmptyState
                            icon={MilestoneIcon}
                            title="No stages yet"
                            description="Excavation, plinth, slabs, finishing: break the work into stages and give each a weight, so overall progress means something."
                            action={
                                can.manage ? (
                                    <Button onClick={() => setAdding(true)}>
                                        <Plus />
                                        Add a stage
                                    </Button>
                                ) : null
                            }
                        />
                    </Panel>
                ) : (
                    grouped.map((project) => (
                        <Panel
                            key={project.id}
                            title={project.name}
                            actions={
                                <span className="text-sm text-ink tabular-nums">
                                    {project.progress}% done
                                    {project.late > 0 && (
                                        <span className="ml-2 text-coral-ink">
                                            {project.late} late
                                        </span>
                                    )}
                                </span>
                            }
                        >
                            <ul className="divide-y divide-line">
                                {project.stageList.map((m) => (
                                    <li key={m.id} className="px-5 py-3">
                                        <div className="flex items-start justify-between gap-3">
                                            <div className="min-w-0">
                                                <p className="truncate text-sm font-medium text-ink">
                                                    {m.name}
                                                </p>
                                                <p className="truncate text-[13px] text-ink-muted">
                                                    {m.contractor?.name ??
                                                        'No contractor'}
                                                    {m.plannedEnd
                                                        ? `, planned ${formatDate(m.plannedEnd)}`
                                                        : ''}
                                                    {m.weight > 1
                                                        ? `, weight ${m.weight}`
                                                        : ''}
                                                </p>
                                            </div>
                                            <div className="flex shrink-0 items-center gap-2">
                                                <StatusBadge
                                                    tone={m.status.tone}
                                                >
                                                    {m.status.label}
                                                </StatusBadge>
                                                {can.manage && (
                                                    <DropdownMenu>
                                                        <DropdownMenuTrigger
                                                            asChild
                                                        >
                                                            <Button
                                                                variant="ghost"
                                                                size="icon"
                                                                aria-label={`Actions for ${m.name}`}
                                                            >
                                                                <MoreHorizontal />
                                                            </Button>
                                                        </DropdownMenuTrigger>
                                                        <DropdownMenuContent align="end">
                                                            <DropdownMenuItem
                                                                onSelect={() =>
                                                                    setReporting(
                                                                        m,
                                                                    )
                                                                }
                                                            >
                                                                <TrendingUp />
                                                                Report progress
                                                            </DropdownMenuItem>
                                                            <DropdownMenuItem
                                                                onSelect={() =>
                                                                    setEditing(
                                                                        m,
                                                                    )
                                                                }
                                                            >
                                                                <Pencil />
                                                                Edit stage
                                                            </DropdownMenuItem>
                                                            <DropdownMenuItem
                                                                className="text-coral-ink"
                                                                onSelect={() =>
                                                                    setRemoving(
                                                                        m,
                                                                    )
                                                                }
                                                            >
                                                                Remove stage
                                                            </DropdownMenuItem>
                                                        </DropdownMenuContent>
                                                    </DropdownMenu>
                                                )}
                                            </div>
                                        </div>

                                        <div className="mt-2 flex items-center gap-3">
                                            <div
                                                className="h-2 flex-1 overflow-hidden rounded-full bg-surface-sunken"
                                                role="progressbar"
                                                aria-label={`${m.name} progress`}
                                                aria-valuemin={0}
                                                aria-valuemax={100}
                                                aria-valuenow={m.progress}
                                            >
                                                <div
                                                    className={cn(
                                                        'h-full rounded-full',
                                                        progressTone(m),
                                                    )}
                                                    style={{
                                                        width: `${m.progress}%`,
                                                    }}
                                                />
                                            </div>
                                            <span className="w-10 text-right text-[13px] text-ink tabular-nums">
                                                {m.progress}%
                                            </span>
                                            <span
                                                className={cn(
                                                    'w-28 text-right text-[13px]',
                                                    m.isLate
                                                        ? 'text-coral-ink'
                                                        : 'text-ink-muted',
                                                )}
                                            >
                                                {dueText(m, today) ??
                                                    (m.actualEnd
                                                        ? `done ${formatDate(m.actualEnd)}`
                                                        : '')}
                                            </span>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        </Panel>
                    ))
                )}

                <Panel title="Quality checks">
                    {inspections.length === 0 ? (
                        <p className="px-5 py-4 text-sm text-ink-muted">
                            No checks recorded yet. Record one each time
                            finished work is inspected, so there is a record of
                            what was found and when.
                        </p>
                    ) : (
                        <ul className="divide-y divide-line">
                            {inspections.map((c) => (
                                <li
                                    key={c.id}
                                    className="flex items-start justify-between gap-3 px-5 py-2.5"
                                >
                                    <div className="min-w-0">
                                        <p className="truncate text-sm text-ink">
                                            {c.title}
                                        </p>
                                        <p className="truncate text-[13px] text-ink-muted">
                                            {formatDate(c.inspectedOn)}
                                            {c.project
                                                ? `, ${c.project.name}`
                                                : ''}
                                            {c.milestone
                                                ? `, ${c.milestone.name}`
                                                : ''}
                                            {c.inspector
                                                ? `, by ${c.inspector}`
                                                : ''}
                                        </p>
                                        {c.findings && (
                                            <p className="mt-0.5 text-[13px] text-ink-muted">
                                                {c.findings}
                                            </p>
                                        )}
                                    </div>
                                    <div className="flex shrink-0 items-center gap-2">
                                        <StatusBadge tone={c.result.tone}>
                                            {c.result.label}
                                        </StatusBadge>
                                        {can.manage && (
                                            <DropdownMenu>
                                                <DropdownMenuTrigger asChild>
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        aria-label={`Actions for ${c.title}`}
                                                    >
                                                        <MoreHorizontal />
                                                    </Button>
                                                </DropdownMenuTrigger>
                                                <DropdownMenuContent align="end">
                                                    <DropdownMenuItem
                                                        onSelect={() =>
                                                            setEditingCheck(c)
                                                        }
                                                    >
                                                        Edit check
                                                    </DropdownMenuItem>
                                                    <DropdownMenuItem
                                                        className="text-coral-ink"
                                                        onSelect={() =>
                                                            setRemovingCheck(c)
                                                        }
                                                    >
                                                        Remove check
                                                    </DropdownMenuItem>
                                                </DropdownMenuContent>
                                            </DropdownMenu>
                                        )}
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}
                </Panel>
            </div>

            {can.manage && (
                <>
                    <MilestoneSheet
                        open={adding}
                        onClose={() => setAdding(false)}
                        projects={projects}
                        contractors={contractors}
                        options={options}
                        defaultProjectId={defaultProjectId}
                    />
                    <MilestoneSheet
                        open={editing !== null}
                        onClose={() => setEditing(null)}
                        milestone={editing}
                        projects={projects}
                        contractors={contractors}
                        options={options}
                        defaultProjectId={defaultProjectId}
                    />
                    <ProgressDialog
                        milestone={reporting}
                        onClose={() => setReporting(null)}
                    />
                    <InspectionSheet
                        open={checking}
                        onClose={() => setChecking(false)}
                        projects={projects}
                        milestones={milestoneChoices}
                        options={options}
                        defaultProjectId={defaultProjectId}
                    />
                    <InspectionSheet
                        open={editingCheck !== null}
                        onClose={() => setEditingCheck(null)}
                        inspection={editingCheck}
                        projects={projects}
                        milestones={milestoneChoices}
                        options={options}
                        defaultProjectId={defaultProjectId}
                    />

                    <ConfirmDialog
                        open={removing !== null}
                        onOpenChange={(o) => !o && setRemoving(null)}
                        title={`Remove ${removing?.name ?? 'this stage'}?`}
                        description="Its progress reports go too. Labour and expenses recorded against it stay, but lose the link."
                        confirmLabel="Remove stage"
                        processing={busy}
                        onConfirm={() => {
                            if (!removing) {
                                return;
                            }

                            setBusy(true);
                            router.delete(destroyMilestone(removing.id).url, {
                                preserveScroll: true,
                                onFinish: () => {
                                    setBusy(false);
                                    setRemoving(null);
                                },
                            });
                        }}
                    />

                    <ConfirmDialog
                        open={removingCheck !== null}
                        onOpenChange={(o) => !o && setRemovingCheck(null)}
                        title="Remove this check?"
                        description="The record of what was found goes with it."
                        confirmLabel="Remove check"
                        processing={busy}
                        onConfirm={() => {
                            if (!removingCheck) {
                                return;
                            }

                            setBusy(true);
                            router.delete(
                                destroyInspection(removingCheck.id).url,
                                {
                                    preserveScroll: true,
                                    onFinish: () => {
                                        setBusy(false);
                                        setRemovingCheck(null);
                                    },
                                },
                            );
                        }}
                    />
                </>
            )}
        </>
    );
}
