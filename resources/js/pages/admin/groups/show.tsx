import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowLeft,
    FolderKanban,
    KeyRound,
    MoreHorizontal,
    Pencil,
    Power,
    Receipt,
    ScrollText,
    UserCog,
    UserPlus,
    Users,
    Wallet,
} from 'lucide-react';
import { useState } from 'react';
import {
    DetailsSheet,
    GroupProjectSheet,
    GroupUserDialog,
    GroupUserSheet,
    PaymentSheet,
    StatusDialog,
    SubscriptionDialog,
} from '@/components/admin/group-dialogs';
import type {
    StatusAction,
    UserChange,
} from '@/components/admin/group-dialogs';
import { ModulesEditor } from '@/components/admin/modules-editor';
import { Stat } from '@/components/platform/stat';
import { TabBar } from '@/components/platform/tab-bar';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { DataTable, EmptyState, Panel, StatusBadge } from '@/design-system';
import type { Column } from '@/design-system';
import { formatDate, formatINR, formatPhoneIN, formatTime } from '@/lib/format';
import { describeEnd, usage } from '@/lib/platform';
import { index as groupsIndex } from '@/routes/admin/groups';
import { update as updateUser } from '@/routes/admin/groups/users';
import { receipt as paymentReceipt } from '@/routes/admin/payments';
import type { Option } from '@/types/crm';
import type {
    AuditEntry,
    GroupDetail,
    Payment,
    Plan,
    PlatformOptions,
    Project,
} from '@/types/platform';

type GroupUser = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    role: Option | null;
    isActive: boolean;
    lastLoginAt: string | null;
};

type Props = {
    group: GroupDetail;
    usage: {
        leads: number;
        customers: number;
        listings: number;
        inquiries: number;
    };
    users: GroupUser[];
    projects: Project[];
    payments: Payment[];
    activity: AuditEntry[];
    plans: Plan[];
    roles: Option[];
    options: PlatformOptions;
    gstPercent: number;
};

function Detail({
    label,
    children,
}: {
    label: string;
    children: React.ReactNode;
}) {
    return (
        <div className="flex flex-col gap-0.5">
            <dt className="text-xs font-medium text-ink-muted">{label}</dt>
            <dd className="text-sm text-ink">{children}</dd>
        </div>
    );
}

export default function GroupShow({
    group,
    usage: counts,
    users,
    projects,
    payments,
    activity,
    plans,
    roles,
    options,
    gstPercent,
}: Props) {
    const [tab, setTab] = useState('overview');
    const [dialog, setDialog] = useState<
        | null
        | 'subscription'
        | 'payment'
        | 'details'
        | 'user'
        | { status: StatusAction }
        | { user: UserChange }
        | { project: Project | null }
    >(null);
    const close = (open: boolean) => !open && setDialog(null);
    const plan = plans.find((p) => p.id === group.plan?.id) ?? null;
    const paused =
        group.status.value === 'suspended' ||
        group.status.value === 'cancelled';

    const toggleUser = (u: GroupUser) =>
        router.patch(
            updateUser({ group: group.id, user: u.id }).url,
            { action: u.isActive ? 'deactivate' : 'activate' },
            { preserveScroll: true },
        );

    const userColumns: Column<GroupUser>[] = [
        {
            key: 'person',
            header: 'Person',
            className: 'min-w-56',
            cell: (u) => (
                <div className="min-w-0">
                    <span className="font-medium text-ink">{u.name}</span>
                    <span className="block truncate text-[13px] text-ink-muted">
                        {u.email}
                    </span>
                </div>
            ),
        },
        {
            key: 'role',
            header: 'Role',
            cell: (u) => u.role?.label ?? 'No role',
        },
        {
            key: 'phone',
            header: 'Mobile',
            className: 'hidden md:table-cell whitespace-nowrap',
            cell: (u) =>
                u.phone ? (
                    formatPhoneIN(u.phone)
                ) : (
                    <span className="text-ink-muted">Not added</span>
                ),
        },
        {
            key: 'login',
            header: 'Last sign-in',
            className: 'hidden lg:table-cell whitespace-nowrap',
            cell: (u) =>
                u.lastLoginAt ? (
                    formatDate(u.lastLoginAt)
                ) : (
                    <span className="text-ink-muted">Never</span>
                ),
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
            cell: (u) => (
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
                        <DropdownMenuItem
                            onSelect={() =>
                                setDialog({
                                    user: {
                                        kind: 'password',
                                        userId: u.id,
                                        name: u.name,
                                    },
                                })
                            }
                        >
                            <KeyRound />
                            Set a new password
                        </DropdownMenuItem>
                        <DropdownMenuItem
                            onSelect={() =>
                                setDialog({
                                    user: {
                                        kind: 'role',
                                        userId: u.id,
                                        name: u.name,
                                        role: u.role?.value ?? 'agent',
                                    },
                                })
                            }
                        >
                            <UserCog />
                            Change role
                        </DropdownMenuItem>
                        <DropdownMenuItem
                            className={
                                u.isActive ? 'text-coral-ink' : undefined
                            }
                            onSelect={() => toggleUser(u)}
                        >
                            <Power />
                            {u.isActive
                                ? 'Turn off account'
                                : 'Turn on account'}
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            ),
        },
    ];

    const projectColumns: Column<Project>[] = [
        {
            key: 'name',
            header: 'Project',
            className: 'min-w-48',
            cell: (p) => (
                <div>
                    <span className="font-medium text-ink">{p.name}</span>
                    <span className="block text-[13px] text-ink-muted">
                        {[p.type.label, p.locality, p.city]
                            .filter(Boolean)
                            .join(', ')}
                    </span>
                </div>
            ),
        },
        {
            key: 'status',
            header: 'Stage',
            cell: (p) => (
                <StatusBadge tone={p.status.tone}>{p.status.label}</StatusBadge>
            ),
        },
        {
            key: 'listings',
            header: 'Listings',
            align: 'right',
            cell: (p) => (
                <span className="tabular-nums">{p.counts.listings}</span>
            ),
        },
        {
            key: 'leads',
            header: 'Leads',
            align: 'right',
            cell: (p) => <span className="tabular-nums">{p.counts.leads}</span>,
        },
        {
            key: 'inquiries',
            header: 'Inquiries',
            align: 'right',
            className: 'hidden md:table-cell',
            cell: (p) => (
                <span className="tabular-nums">{p.counts.inquiries}</span>
            ),
        },
    ];

    const paymentColumns: Column<Payment>[] = [
        {
            key: 'ref',
            header: 'Payment',
            className: 'min-w-44',
            cell: (p) => (
                <div>
                    <span className="font-medium text-ink tabular-nums">
                        {p.reference}
                    </span>
                    <span className="block text-[13px] text-ink-muted">
                        {p.planName}, {p.months}{' '}
                        {p.months === 1 ? 'month' : 'months'}
                    </span>
                </div>
            ),
        },
        {
            key: 'period',
            header: 'Period',
            className: 'hidden md:table-cell whitespace-nowrap',
            cell: (p) =>
                p.periodStart && p.periodEnd ? (
                    `${formatDate(p.periodStart)} to ${formatDate(p.periodEnd)}`
                ) : (
                    <span className="text-ink-muted">Starts when verified</span>
                ),
        },
        {
            key: 'method',
            header: 'Method',
            className: 'hidden lg:table-cell',
            cell: (p) => p.method.label,
        },
        {
            key: 'total',
            header: 'Total',
            align: 'right',
            cell: (p) => (
                <span className="font-medium tabular-nums">
                    {formatINR(p.total)}
                </span>
            ),
        },
        {
            key: 'status',
            header: 'Status',
            cell: (p) => (
                <StatusBadge tone={p.status.tone}>{p.status.label}</StatusBadge>
            ),
        },
        {
            key: 'receipt',
            header: 'Receipt',
            align: 'right',
            cell: (p) =>
                p.status.value === 'verified' ? (
                    <Button variant="ghost" size="sm" asChild>
                        <a
                            href={paymentReceipt(p.id).url}
                            target="_blank"
                            rel="noopener"
                        >
                            <Receipt />
                            Open
                        </a>
                    </Button>
                ) : null,
        },
    ];

    return (
        <>
            <Head title={group.name} />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <div>
                    <Link
                        href={groupsIndex()}
                        className="inline-flex items-center gap-1 text-sm text-ink-muted hover:text-ink"
                    >
                        <ArrowLeft className="size-4" />
                        Groups
                    </Link>
                    <div className="mt-2 flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h1 className="text-[28px] leading-[34px] font-semibold tracking-[-0.01em] text-ink">
                                {group.name}
                            </h1>
                            <p className="mt-1 flex flex-wrap items-center gap-2 text-sm text-ink-muted">
                                <StatusBadge tone={group.subscription.tone}>
                                    {group.subscription.label}
                                </StatusBadge>
                                <span>
                                    {group.plan?.name ?? 'No plan'},{' '}
                                    {group.billingCycle.label.toLowerCase()}
                                </span>
                                {group.subscription.endsAt && (
                                    <span>
                                        {describeEnd(group.subscription)}
                                    </span>
                                )}
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <Button onClick={() => setDialog('payment')}>
                                <Wallet />
                                Record payment
                            </Button>
                            <Button
                                variant="outline"
                                onClick={() => setDialog('subscription')}
                            >
                                Change plan or dates
                            </Button>
                            <DropdownMenu>
                                <DropdownMenuTrigger asChild>
                                    <Button
                                        variant="outline"
                                        size="icon"
                                        aria-label="More actions"
                                    >
                                        <MoreHorizontal />
                                    </Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent
                                    align="end"
                                    className="min-w-52"
                                >
                                    <DropdownMenuItem
                                        onSelect={() => setDialog('details')}
                                    >
                                        <Pencil />
                                        Edit details
                                    </DropdownMenuItem>
                                    <DropdownMenuSeparator />
                                    {paused ? (
                                        <DropdownMenuItem
                                            onSelect={() =>
                                                setDialog({
                                                    status: 'reactivate',
                                                })
                                            }
                                        >
                                            <Power />
                                            Reactivate group
                                        </DropdownMenuItem>
                                    ) : (
                                        <>
                                            <DropdownMenuItem
                                                className="text-coral-ink"
                                                onSelect={() =>
                                                    setDialog({
                                                        status: 'suspend',
                                                    })
                                                }
                                            >
                                                <Power />
                                                Suspend group
                                            </DropdownMenuItem>
                                            <DropdownMenuItem
                                                className="text-coral-ink"
                                                onSelect={() =>
                                                    setDialog({
                                                        status: 'cancel',
                                                    })
                                                }
                                            >
                                                <Power />
                                                Cancel group
                                            </DropdownMenuItem>
                                        </>
                                    )}
                                </DropdownMenuContent>
                            </DropdownMenu>
                        </div>
                    </div>
                    {paused && group.statusReason && (
                        <p
                            role="status"
                            className="mt-3 rounded-md bg-coral-soft px-3 py-2 text-sm text-coral-ink"
                        >
                            {group.status.label}: {group.statusReason}
                        </p>
                    )}
                </div>

                <Panel>
                    <TabBar
                        label="Group sections"
                        value={tab}
                        onChange={setTab}
                        tabs={[
                            { value: 'overview', label: 'Overview' },
                            {
                                value: 'people',
                                label: 'People',
                                count: users.length,
                            },
                            {
                                value: 'projects',
                                label: 'Projects',
                                count: projects.length,
                            },
                            {
                                value: 'payments',
                                label: 'Payments',
                                count: payments.length,
                            },
                            {
                                value: 'modules',
                                label: 'Modules',
                                count: group.modules.length,
                            },
                            { value: 'activity', label: 'Activity' },
                        ]}
                    />

                    {tab === 'overview' && (
                        <div className="flex flex-col gap-6 p-4">
                            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                <Stat label="Leads" value={counts.leads} />
                                <Stat
                                    label="Customers"
                                    value={counts.customers}
                                />
                                <Stat
                                    label="Listings"
                                    value={counts.listings}
                                />
                                <Stat
                                    label="Inquiries"
                                    value={counts.inquiries}
                                />
                            </div>
                            <div className="grid gap-6 lg:grid-cols-2">
                                <section>
                                    <h2 className="mb-3 text-base font-semibold text-ink">
                                        Subscription
                                    </h2>
                                    <dl className="grid grid-cols-2 gap-4">
                                        <Detail label="Plan">
                                            {group.plan?.name ?? 'No plan'}
                                        </Detail>
                                        <Detail label="Billing">
                                            {group.billingCycle.label}
                                        </Detail>
                                        <Detail
                                            label={
                                                group.subscription.phase ===
                                                'trial'
                                                    ? 'Trial ends'
                                                    : 'Paid until'
                                            }
                                        >
                                            {group.subscription.endsAt
                                                ? formatDate(
                                                      group.subscription.endsAt,
                                                  )
                                                : 'No end date'}
                                        </Detail>
                                        <Detail label="Grace period ends">
                                            {group.subscription.graceEndsAt
                                                ? formatDate(
                                                      group.subscription
                                                          .graceEndsAt,
                                                  )
                                                : 'Not set'}
                                        </Detail>
                                        <Detail label="Users">
                                            {usage(
                                                group.users,
                                                group.userLimit,
                                            )}
                                            {group.extraUsers > 0 &&
                                                ` (${group.extraUsers} extra)`}
                                        </Detail>
                                        <Detail label="Projects">
                                            {usage(
                                                group.projects,
                                                group.projectLimit,
                                            )}
                                        </Detail>
                                    </dl>
                                </section>
                                <section>
                                    <h2 className="mb-3 text-base font-semibold text-ink">
                                        Details
                                    </h2>
                                    <dl className="grid grid-cols-2 gap-4">
                                        <Detail label="Contact">
                                            {group.contactName ?? 'Not added'}
                                        </Detail>
                                        <Detail label="Email">
                                            {group.email ?? 'Not added'}
                                        </Detail>
                                        <Detail label="Phone">
                                            {group.phone ?? 'Not added'}
                                        </Detail>
                                        <Detail label="City">
                                            {group.city ?? 'Not added'}
                                        </Detail>
                                        <Detail label="GSTIN">
                                            {group.gstin ?? 'Not added'}
                                        </Detail>
                                        <Detail label="Customer since">
                                            {formatDate(group.createdAt)}
                                        </Detail>
                                        <div className="col-span-2">
                                            <Detail label="Address">
                                                {group.address ?? 'Not added'}
                                            </Detail>
                                        </div>
                                    </dl>
                                </section>
                            </div>
                            <section>
                                <h2 className="mb-2 text-base font-semibold text-ink">
                                    Private notes
                                </h2>
                                <p className="text-sm whitespace-pre-line text-ink">
                                    {group.adminNotes ?? (
                                        <span className="text-ink-muted">
                                            None. Use Edit details to add some.
                                        </span>
                                    )}
                                </p>
                            </section>
                        </div>
                    )}

                    {tab === 'people' && (
                        <>
                            <div className="flex items-center justify-between gap-3 border-b border-line px-4 py-3">
                                <p className="text-sm text-ink-muted">
                                    {usage(group.users, group.userLimit)} active
                                    users
                                </p>
                                <Button
                                    size="sm"
                                    onClick={() => setDialog('user')}
                                >
                                    <UserPlus />
                                    Add user
                                </Button>
                            </div>
                            <DataTable
                                columns={userColumns}
                                rows={users}
                                rowKey={(u) => String(u.id)}
                                empty={
                                    <EmptyState
                                        icon={Users}
                                        title="No users"
                                        description="Add the owner first."
                                    />
                                }
                            />
                        </>
                    )}

                    {tab === 'projects' && (
                        <>
                            <div className="flex items-center justify-between gap-3 border-b border-line px-4 py-3">
                                <p className="text-sm text-ink-muted">
                                    {usage(group.projects, group.projectLimit)}{' '}
                                    projects
                                </p>
                                <Button
                                    size="sm"
                                    onClick={() => setDialog({ project: null })}
                                >
                                    <FolderKanban />
                                    Add project
                                </Button>
                            </div>
                            <DataTable
                                columns={projectColumns}
                                rows={projects}
                                rowKey={(p) => String(p.id)}
                                rowLabel={(p) => p.name}
                                onOpen={(p) => setDialog({ project: p })}
                                empty={
                                    <EmptyState
                                        icon={FolderKanban}
                                        title="No projects yet"
                                        description="Projects are the group's sites, such as a villa scheme or a tower. The group's owner can add them too."
                                    />
                                }
                            />
                        </>
                    )}

                    {tab === 'payments' && (
                        <DataTable
                            columns={paymentColumns}
                            rows={payments}
                            rowKey={(p) => String(p.id)}
                            empty={
                                <EmptyState
                                    icon={Wallet}
                                    title="No payments yet"
                                    description="Record the first payment, or wait for the group to pay by UPI from its Subscription page."
                                    action={
                                        <Button
                                            onClick={() => setDialog('payment')}
                                        >
                                            Record payment
                                        </Button>
                                    }
                                />
                            }
                        />
                    )}

                    {tab === 'modules' && (
                        <ModulesEditor
                            group={group}
                            plan={plan}
                            modules={options.modules}
                        />
                    )}

                    {tab === 'activity' &&
                        (activity.length === 0 ? (
                            <EmptyState
                                icon={ScrollText}
                                title="No activity yet"
                                description="Changes you make to this group are recorded here."
                            />
                        ) : (
                            <ul className="divide-y divide-line">
                                {activity.map((a) => (
                                    <li
                                        key={a.id}
                                        className="flex flex-wrap items-baseline justify-between gap-x-4 px-4 py-2.5 text-sm"
                                    >
                                        <span className="text-ink">
                                            {a.summary}
                                        </span>
                                        <span className="text-xs text-ink-muted">
                                            {a.by}, {formatDate(a.at)}{' '}
                                            {formatTime(a.at)}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        ))}
                </Panel>
            </div>

            <SubscriptionDialog
                group={group}
                plans={plans}
                options={options}
                open={dialog === 'subscription'}
                onOpenChange={close}
            />
            <PaymentSheet
                group={group}
                plans={plans.filter((p) => p.isActive)}
                options={options}
                gstPercent={gstPercent}
                open={dialog === 'payment'}
                onOpenChange={close}
            />
            <DetailsSheet
                group={group}
                open={dialog === 'details'}
                onOpenChange={close}
            />
            <GroupUserSheet
                group={group}
                roles={roles}
                open={dialog === 'user'}
                onOpenChange={close}
            />
            {dialog !== null &&
                typeof dialog === 'object' &&
                'status' in dialog && (
                    <StatusDialog
                        group={group}
                        action={dialog.status}
                        open
                        onOpenChange={close}
                    />
                )}
            {dialog !== null &&
                typeof dialog === 'object' &&
                'user' in dialog && (
                    <GroupUserDialog
                        group={group}
                        change={dialog.user}
                        roles={roles}
                        open
                        onOpenChange={close}
                    />
                )}
            {dialog !== null &&
                typeof dialog === 'object' &&
                'project' in dialog && (
                    <GroupProjectSheet
                        group={group}
                        project={dialog.project}
                        options={options}
                        open
                        onOpenChange={close}
                    />
                )}
        </>
    );
}
