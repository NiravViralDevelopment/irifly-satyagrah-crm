import { Form, Head, router } from '@inertiajs/react';
import {
    KeyRound,
    MoreHorizontal,
    Pencil,
    Power,
    UserPlus,
} from 'lucide-react';
import { useState } from 'react';
import PasswordInput from '@/components/password-input';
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
import { roleHelp, UserFormSheet } from '@/components/users/user-form-sheet';
import {
    DataTable,
    Field,
    PageHeader,
    Panel,
    SelectInput,
    StatusBadge,
} from '@/design-system';
import type { Column } from '@/design-system';
import { formatPhoneIN } from '@/lib/format';
import { active, index as usersIndex, password } from '@/routes/users';
import type { Option, Seats, TeamMember } from '@/types/crm';

type Props = {
    users: TeamMember[];
    seats: Seats;
    roles: Option[];
    can: { create: boolean };
    passwordHint: string;
};

export default function UsersIndex({
    users,
    seats,
    roles,
    can,
    passwordHint,
}: Props) {
    const [adding, setAdding] = useState(false);
    const [editing, setEditing] = useState<TeamMember | null>(null);
    const [resetting, setResetting] = useState<TeamMember | null>(null);
    const [turningOff, setTurningOff] = useState<TeamMember | null>(null);
    const [handOverTo, setHandOverTo] = useState('');
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);

    const full = seats.used >= seats.limit;
    const activePeople = users.filter((u) => u.isActive);

    const setActive = (
        member: TeamMember,
        on: boolean,
        handOver: string = '',
    ) => {
        setBusy(true);
        setError(null);
        router.patch(
            active(member.id).url,
            {
                active: on,
                hand_over_to: handOver ? Number(handOver) : null,
            },
            {
                preserveScroll: true,
                onSuccess: () => setTurningOff(null),
                onError: (errors) =>
                    setError(
                        Object.values(errors)[0] ??
                            'That did not work. Try again.',
                    ),
                onFinish: () => setBusy(false),
            },
        );
    };

    const columns: Column<TeamMember>[] = [
        {
            key: 'person',
            header: 'Person',
            className: 'min-w-56',
            cell: (u) => (
                <div className="flex items-center gap-3">
                    <span
                        aria-hidden="true"
                        className="inline-flex size-8 shrink-0 items-center justify-center overflow-hidden rounded-full bg-surface-sunken text-xs font-semibold text-ink"
                    >
                        {u.avatar ? (
                            <img
                                src={u.avatar}
                                alt=""
                                className="size-full object-cover"
                            />
                        ) : (
                            u.initials
                        )}
                    </span>
                    <div className="min-w-0">
                        <span className="font-medium text-ink">
                            {u.name}
                            {u.isYou && (
                                <span className="ml-1.5 font-normal text-ink-muted">
                                    (you)
                                </span>
                            )}
                        </span>
                        <span className="block truncate text-[13px] text-ink-muted">
                            {u.email}
                        </span>
                    </div>
                </div>
            ),
        },
        {
            key: 'role',
            header: 'Role',
            cell: (u) => (
                <span title={u.role ? roleHelp[u.role.value] : undefined}>
                    {u.role?.label ?? 'No role'}
                </span>
            ),
        },
        {
            key: 'phone',
            header: 'Mobile',
            className: 'hidden md:table-cell whitespace-nowrap',
            cell: (u) =>
                u.phone ? (
                    <span className="tabular-nums">
                        {formatPhoneIN(u.phone)}
                    </span>
                ) : (
                    <span className="text-ink-muted">Not added</span>
                ),
        },
        {
            key: 'leads',
            header: 'Open leads',
            align: 'right',
            className: 'hidden sm:table-cell',
            cell: (u) => <span className="tabular-nums">{u.openLeads}</span>,
        },
        {
            key: 'status',
            header: 'Status',
            cell: (u) =>
                u.isActive ? (
                    <StatusBadge tone="tide">Active</StatusBadge>
                ) : (
                    <StatusBadge>Turned off</StatusBadge>
                ),
        },
        {
            key: 'actions',
            header: 'Actions',
            align: 'right',
            className: 'w-16',
            cell: (u) =>
                u.canUpdate ? (
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <Button
                                variant="ghost"
                                size="icon"
                                aria-label={`Actions for ${u.name}`}
                                className="size-8 text-ink-muted"
                            >
                                <MoreHorizontal />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" className="min-w-48">
                            <DropdownMenuItem onSelect={() => setEditing(u)}>
                                <Pencil />
                                Edit details and role
                            </DropdownMenuItem>
                            <DropdownMenuItem onSelect={() => setResetting(u)}>
                                <KeyRound />
                                Set a new password
                            </DropdownMenuItem>
                            {u.isActive ? (
                                <DropdownMenuItem
                                    className="text-coral-ink"
                                    onSelect={() => {
                                        setError(null);
                                        setHandOverTo('');
                                        setTurningOff(u);
                                    }}
                                >
                                    <Power />
                                    Turn off account
                                </DropdownMenuItem>
                            ) : (
                                <DropdownMenuItem
                                    disabled={busy}
                                    onSelect={() => setActive(u, true)}
                                >
                                    <Power />
                                    Turn account back on
                                </DropdownMenuItem>
                            )}
                        </DropdownMenuContent>
                    </DropdownMenu>
                ) : null,
        },
    ];

    return (
        <>
            <Head title="Users and roles" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="Users and roles"
                    count={seats.used}
                    description={`${seats.used} of ${seats.limit} users on the ${seats.plan} plan. Turned-off accounts do not count.`}
                    actions={
                        can.create && (
                            <Button
                                onClick={() => setAdding(true)}
                                disabled={full}
                            >
                                <UserPlus />
                                Add user
                            </Button>
                        )
                    }
                />

                {can.create && full && (
                    <p
                        role="status"
                        className="rounded-md border border-amber/40 bg-amber-soft px-4 py-3 text-sm text-amber-ink"
                    >
                        You are using all {seats.limit} users on the{' '}
                        {seats.plan} plan. Turn someone off to add a new person,
                        or upgrade the plan.
                    </p>
                )}

                {error && !turningOff && (
                    <p
                        role="alert"
                        className="rounded-md bg-coral-soft px-4 py-3 text-sm text-coral-ink"
                    >
                        {error}
                    </p>
                )}

                <Panel>
                    <DataTable
                        columns={columns}
                        rows={users}
                        rowKey={(u) => String(u.id)}
                        rowLabel={(u) => u.name}
                    />
                </Panel>

                <Panel title="What each role can do" bodyClassName="px-4 py-3">
                    <dl className="grid gap-3 text-sm sm:grid-cols-2">
                        {(['owner', 'admin', 'manager', 'agent'] as const).map(
                            (r) => (
                                <div key={r}>
                                    <dt className="font-medium text-ink">
                                        {
                                            {
                                                owner: 'Owner',
                                                admin: 'Admin',
                                                manager: 'Manager',
                                                agent: 'Sales agent',
                                            }[r]
                                        }
                                    </dt>
                                    <dd className="text-ink-muted">
                                        {roleHelp[r]}
                                    </dd>
                                </div>
                            ),
                        )}
                    </dl>
                </Panel>
            </div>

            {can.create && (
                <UserFormSheet
                    key={editing ? `edit-${editing.id}` : 'add'}
                    open={adding || editing !== null}
                    onOpenChange={(open) => {
                        if (!open) {
                            setAdding(false);
                            setEditing(null);
                        }
                    }}
                    member={editing}
                    roles={roles}
                    passwordHint={passwordHint}
                />
            )}

            <Dialog
                open={resetting !== null}
                onOpenChange={(open) => !open && setResetting(null)}
            >
                <DialogContent className="bg-surface sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>
                            Set a new password for {resetting?.name}
                        </DialogTitle>
                        <DialogDescription>
                            Their old password stops working. Share the new one
                            with them.
                        </DialogDescription>
                    </DialogHeader>
                    {resetting && (
                        <Form
                            {...password.form(resetting.id)}
                            options={{ preserveScroll: true }}
                            onSuccess={() => setResetting(null)}
                            className="flex flex-col gap-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <Field
                                        label="New password"
                                        htmlFor="reset-password"
                                        error={errors.password}
                                        hint={passwordHint}
                                    >
                                        <PasswordInput
                                            id="reset-password"
                                            name="password"
                                            required
                                            autoFocus
                                            autoComplete="new-password"
                                        />
                                    </Field>
                                    <Field
                                        label="Confirm new password"
                                        htmlFor="reset-password-confirmation"
                                    >
                                        <PasswordInput
                                            id="reset-password-confirmation"
                                            name="password_confirmation"
                                            required
                                            autoComplete="new-password"
                                        />
                                    </Field>
                                    <DialogFooter>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            onClick={() => setResetting(null)}
                                        >
                                            Cancel
                                        </Button>
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            {processing && <Spinner />}
                                            Set password
                                        </Button>
                                    </DialogFooter>
                                </>
                            )}
                        </Form>
                    )}
                </DialogContent>
            </Dialog>

            <Dialog
                open={turningOff !== null}
                onOpenChange={(open) => !open && setTurningOff(null)}
            >
                <DialogContent className="bg-surface sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Turn off {turningOff?.name}?</DialogTitle>
                        <DialogDescription>
                            They are signed out and cannot sign in until you
                            turn the account back on. Their history stays.
                        </DialogDescription>
                    </DialogHeader>
                    {turningOff && turningOff.openLeads > 0 && (
                        <Field
                            label={`Hand over ${turningOff.openLeads} open ${turningOff.openLeads === 1 ? 'lead' : 'leads'} to`}
                            htmlFor="hand-over-to"
                            hint="Converted and lost leads stay with them, so reports stay accurate."
                        >
                            <SelectInput
                                id="hand-over-to"
                                options={activePeople
                                    .filter((u) => u.id !== turningOff.id)
                                    .map((u) => ({
                                        value: String(u.id),
                                        label: u.role
                                            ? `${u.name} (${u.role.label})`
                                            : u.name,
                                    }))}
                                placeholder="Nobody, leave them unassigned"
                                value={handOverTo}
                                onChange={(e) => setHandOverTo(e.target.value)}
                            />
                        </Field>
                    )}
                    {error && (
                        <p role="alert" className="text-sm text-coral-ink">
                            {error}
                        </p>
                    )}
                    <DialogFooter>
                        <Button
                            variant="outline"
                            onClick={() => setTurningOff(null)}
                        >
                            Cancel
                        </Button>
                        <Button
                            className="bg-coral text-on-coral hover:bg-coral/90"
                            disabled={busy}
                            onClick={() =>
                                turningOff &&
                                setActive(turningOff, false, handOverTo)
                            }
                        >
                            {busy && <Spinner />}
                            Turn off account
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}

UsersIndex.layout = {
    breadcrumbs: [{ title: 'Users and roles', href: usersIndex() }],
};
