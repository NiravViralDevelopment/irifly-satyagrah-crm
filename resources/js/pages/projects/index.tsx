import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    Building2,
    FolderKanban,
    Layers,
    LayoutGrid,
    MoreHorizontal,
    Pencil,
    Plus,
    Trash2,
    Users,
} from 'lucide-react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { FormSheet } from '@/components/platform/form-sheet';
import { ProjectFields } from '@/components/platform/project-fields';
import { UnitFields } from '@/components/platform/unit-fields';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Spinner } from '@/components/ui/spinner';
import {
    EmptyState,
    OwnerAvatar,
    PageHeader,
    Panel,
    StatusBadge,
} from '@/design-system';
import { formatDate } from '@/lib/format';
import { usage } from '@/lib/platform';
import {
    choose,
    destroy,
    members,
    store,
    units,
    update,
} from '@/routes/projects';
import { index as subscriptionIndex } from '@/routes/subscription';
import type { PlatformOptions, Project } from '@/types/platform';

type TeamMember = {
    id: number;
    name: string;
    role: string | null;
    seesAll: boolean;
};

type Props = {
    projects: Project[];
    team: TeamMember[];
    limit: number | null;
    planName: string | null;
    options: PlatformOptions;
    can: { manage: boolean };
};

function AccessDialog({
    project,
    team,
    onOpenChange,
}: {
    project: Project;
    team: TeamMember[];
    onOpenChange: (open: boolean) => void;
}) {
    const [selected, setSelected] = useState(
        new Set(project.members.map((m) => m.id)),
    );
    const [saving, setSaving] = useState(false);
    const limitable = team.filter((t) => !t.seesAll);

    const save = () => {
        setSaving(true);
        router.put(
            members(project.id).url,
            { user_ids: [...selected] },
            {
                preserveScroll: true,
                onSuccess: () => onOpenChange(false),
                onFinish: () => setSaving(false),
            },
        );
    };

    return (
        <Dialog open onOpenChange={onOpenChange}>
            <DialogContent className="bg-surface sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Who works on {project.name}</DialogTitle>
                    <DialogDescription>
                        Ticked people see only the projects they are ticked on,
                        plus records that belong to no project. People ticked on
                        no project see everything. Owners and admins always see
                        every project.
                    </DialogDescription>
                </DialogHeader>
                {limitable.length === 0 ? (
                    <p className="text-sm text-ink-muted">
                        Add managers or agents in Team first.
                    </p>
                ) : (
                    <ul className="flex max-h-80 flex-col gap-1 overflow-y-auto">
                        {limitable.map((t) => (
                            <li key={t.id}>
                                <label className="flex items-center gap-2.5 rounded-md px-2 py-1.5 text-sm hover:bg-surface-sunken">
                                    <input
                                        type="checkbox"
                                        className="size-4 accent-tide"
                                        checked={selected.has(t.id)}
                                        onChange={(e) => {
                                            const next = new Set(selected);
                                            if (e.target.checked) {
                                                next.add(t.id);
                                            } else {
                                                next.delete(t.id);
                                            }
                                            setSelected(next);
                                        }}
                                    />
                                    <span className="flex-1 text-ink">
                                        {t.name}
                                    </span>
                                    <span className="text-xs text-ink-muted">
                                        {t.role}
                                    </span>
                                </label>
                            </li>
                        ))}
                    </ul>
                )}
                <DialogFooter>
                    <Button
                        variant="outline"
                        onClick={() => onOpenChange(false)}
                    >
                        Cancel
                    </Button>
                    <Button
                        onClick={save}
                        disabled={saving || limitable.length === 0}
                    >
                        {saving && <Spinner />}
                        Save team
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

export default function ProjectsIndex({
    projects,
    team,
    limit,
    planName,
    options,
    can,
}: Props) {
    const current = usePage().props.projectScope.current;
    const [editing, setEditing] = useState<Project | null | 'new'>(null);
    const [removing, setRemoving] = useState<Project | null>(null);
    const [access, setAccess] = useState<Project | null>(null);
    const [addingUnits, setAddingUnits] = useState<Project | null>(null);
    const [withUnits, setWithUnits] = useState(true);
    const [busy, setBusy] = useState(false);
    const full = limit !== null && projects.length >= limit;

    return (
        <>
            <Head title="Projects" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="Projects"
                    count={projects.length}
                    description={`Your group's projects and sites. Leads, listings and inquiries can belong to one. Choose "Work in this project" to see only that project's records; its name shows at the top right. ${planName ? `${planName} plan: ${usage(projects.length, limit)} projects.` : ''}`}
                    actions={
                        <>
                            {current && (
                                <Button
                                    variant="outline"
                                    onClick={() =>
                                        router.post(
                                            choose().url,
                                            { project_id: null },
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    <Layers />
                                    Show all projects
                                </Button>
                            )}
                            {can.manage && (
                                <Button
                                    onClick={() => setEditing('new')}
                                    disabled={full}
                                >
                                    <Plus />
                                    Add project
                                </Button>
                            )}
                        </>
                    }
                />

                {can.manage && full && (
                    <p
                        role="status"
                        className="rounded-md bg-amber-soft px-4 py-3 text-sm text-amber-ink"
                    >
                        You are using all {limit}{' '}
                        {limit === 1 ? 'project' : 'projects'} in your plan.{' '}
                        <Link
                            href={subscriptionIndex()}
                            className="font-medium underline underline-offset-2"
                        >
                            Move to a bigger plan
                        </Link>{' '}
                        to add more.
                    </p>
                )}

                {projects.length === 0 ? (
                    <Panel>
                        <EmptyState
                            icon={FolderKanban}
                            title="No projects yet"
                            description={
                                can.manage
                                    ? 'Add each site you sell, such as a villa scheme or a tower, to keep its leads and listings together.'
                                    : 'Your group has not added any projects. Owners and admins can add them.'
                            }
                            action={
                                can.manage && (
                                    <Button onClick={() => setEditing('new')}>
                                        <Plus />
                                        Add project
                                    </Button>
                                )
                            }
                        />
                    </Panel>
                ) : (
                    <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                        {projects.map((p) => (
                            <article
                                key={p.id}
                                className="flex flex-col rounded-lg border border-line bg-surface"
                            >
                                <header className="flex items-start justify-between gap-3 px-5 pt-4">
                                    <div className="min-w-0">
                                        <h2 className="truncate text-lg font-semibold text-ink">
                                            {p.name}
                                        </h2>
                                        <p className="truncate text-sm text-ink-muted">
                                            {[
                                                p.units.typeLabel ??
                                                    p.type.label,
                                                p.locality,
                                                p.city,
                                            ]
                                                .filter(Boolean)
                                                .join(', ')}
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-1">
                                        <StatusBadge tone={p.status.tone}>
                                            {p.status.label}
                                        </StatusBadge>
                                        {can.manage && (
                                            <DropdownMenu>
                                                <DropdownMenuTrigger asChild>
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        className="size-8 text-ink-muted"
                                                        aria-label={`Actions for ${p.name}`}
                                                    >
                                                        <MoreHorizontal />
                                                    </Button>
                                                </DropdownMenuTrigger>
                                                <DropdownMenuContent
                                                    align="end"
                                                    className="min-w-48"
                                                >
                                                    <DropdownMenuItem
                                                        onSelect={() =>
                                                            setEditing(p)
                                                        }
                                                    >
                                                        <Pencil />
                                                        Edit project
                                                    </DropdownMenuItem>
                                                    <DropdownMenuItem
                                                        onSelect={() =>
                                                            setAddingUnits(p)
                                                        }
                                                    >
                                                        <LayoutGrid />
                                                        Add units
                                                    </DropdownMenuItem>
                                                    <DropdownMenuItem
                                                        onSelect={() =>
                                                            setAccess(p)
                                                        }
                                                    >
                                                        <Users />
                                                        Choose who works on it
                                                    </DropdownMenuItem>
                                                    <DropdownMenuItem
                                                        className="text-coral-ink"
                                                        onSelect={() =>
                                                            setRemoving(p)
                                                        }
                                                    >
                                                        <Trash2 />
                                                        Remove project
                                                    </DropdownMenuItem>
                                                </DropdownMenuContent>
                                            </DropdownMenu>
                                        )}
                                    </div>
                                </header>
                                <dl className="grid grid-cols-3 gap-2 px-5 py-4 text-center">
                                    {[
                                        {
                                            label: 'Available',
                                            value: p.counts.available,
                                            of: p.counts.listings,
                                        },
                                        {
                                            label: 'Leads',
                                            value: p.counts.leads,
                                        },
                                        {
                                            label: 'Inquiries',
                                            value: p.counts.inquiries,
                                        },
                                    ].map((c) => (
                                        <div
                                            key={c.label}
                                            className="rounded-md bg-surface-sunken px-2 py-2"
                                        >
                                            <dd className="text-lg font-semibold text-ink tabular-nums">
                                                {c.value}
                                                {c.of !== undefined && (
                                                    <span className="text-sm font-normal text-ink-muted">
                                                        /{c.of}
                                                    </span>
                                                )}
                                            </dd>
                                            <dt className="text-xs text-ink-muted">
                                                {c.label}
                                            </dt>
                                        </div>
                                    ))}
                                </dl>
                                <div className="flex flex-1 flex-col gap-1 px-5 pb-4 text-sm text-ink-muted">
                                    {p.reraNumber && <p>RERA {p.reraNumber}</p>}
                                    {p.possessionDate && (
                                        <p>
                                            Possession{' '}
                                            {formatDate(p.possessionDate)}
                                        </p>
                                    )}
                                    {p.totalUnits && (
                                        <p>{p.totalUnits} units</p>
                                    )}
                                </div>
                                <footer className="flex items-center justify-between gap-3 border-t border-line px-5 py-3">
                                    <span
                                        className="flex items-center gap-1"
                                        aria-label="Team limited to this project"
                                    >
                                        {p.members.length === 0 ? (
                                            <span className="text-xs text-ink-muted">
                                                Whole team
                                            </span>
                                        ) : (
                                            p.members
                                                .slice(0, 5)
                                                .map((m) => (
                                                    <OwnerAvatar
                                                        key={m.id}
                                                        initials={m.initials}
                                                        name={m.name}
                                                        avatar={m.avatar}
                                                    />
                                                ))
                                        )}
                                        {p.members.length > 5 && (
                                            <span className="text-xs text-ink-muted">
                                                +{p.members.length - 5}
                                            </span>
                                        )}
                                    </span>
                                    {current?.id === p.id ? (
                                        <StatusBadge tone="tide">
                                            Showing
                                        </StatusBadge>
                                    ) : (
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            onClick={() =>
                                                router.post(
                                                    choose().url,
                                                    { project_id: p.id },
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            <Building2 />
                                            Work in this project
                                        </Button>
                                    )}
                                </footer>
                            </article>
                        ))}
                    </div>
                )}
            </div>

            <FormSheet
                open={editing !== null}
                wide={editing === 'new'}
                onOpenChange={(open) => !open && setEditing(null)}
                title={
                    editing && editing !== 'new'
                        ? `Edit ${editing.name}`
                        : 'Add project'
                }
                form={
                    editing && editing !== 'new'
                        ? update.form(editing.id)
                        : store.form()
                }
                submitLabel={
                    editing && editing !== 'new'
                        ? 'Save project'
                        : 'Add project'
                }
                formKey={editing && editing !== 'new' ? editing.id : 'new'}
            >
                {({ errors }) => (
                    <ProjectFields
                        project={editing === 'new' ? null : editing}
                        options={options}
                        errors={errors}
                        hideUnitCount={editing === 'new' && withUnits}
                        afterName={
                            editing === 'new' && (
                                <div className="flex flex-col gap-4 rounded-lg border border-line bg-surface-sunken/50 p-4">
                                    <label className="flex items-center gap-2 text-sm font-medium text-ink">
                                        <input
                                            type="checkbox"
                                            className="size-4 accent-tide"
                                            checked={withUnits}
                                            onChange={(e) =>
                                                setWithUnits(e.target.checked)
                                            }
                                        />
                                        Create a card in Properties for each
                                        unit
                                    </label>
                                    {withUnits && (
                                        <UnitFields
                                            options={options}
                                            errors={errors}
                                        />
                                    )}
                                </div>
                            )
                        }
                    />
                )}
            </FormSheet>

            {addingUnits && (
                <FormSheet
                    open
                    onOpenChange={(open) => !open && setAddingUnits(null)}
                    wide
                    title={`Add units to ${addingUnits.name}`}
                    description={`New cards carry on from ${addingUnits.units.next}. Numbers you have changed are kept.`}
                    form={units.form(addingUnits.id)}
                    submitLabel="Add units"
                    formKey={addingUnits.id}
                >
                    {({ errors }) => (
                        <UnitFields
                            options={options}
                            errors={errors}
                            project={addingUnits}
                        />
                    )}
                </FormSheet>
            )}

            {access && (
                <AccessDialog
                    project={access}
                    team={team}
                    onOpenChange={(open) => !open && setAccess(null)}
                />
            )}

            <ConfirmDialog
                open={removing !== null}
                onOpenChange={(open) => !open && setRemoving(null)}
                title={`Remove ${removing?.name ?? 'project'}?`}
                description="Its leads, listings and inquiries stay in your group, without a project."
                confirmLabel="Remove project"
                processing={busy}
                onConfirm={() => {
                    if (!removing) {
                        return;
                    }

                    setBusy(true);
                    router.delete(destroy(removing.id).url, {
                        preserveScroll: true,
                        onSuccess: () => setRemoving(null),
                        onFinish: () => setBusy(false),
                    });
                }}
            />
        </>
    );
}
