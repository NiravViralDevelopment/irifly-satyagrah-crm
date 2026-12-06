import { Head, router } from '@inertiajs/react';
import { Plus, Power } from 'lucide-react';
import { useState } from 'react';
import PasswordInput from '@/components/password-input';
import { FormSheet } from '@/components/platform/form-sheet';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    DataTable,
    Field,
    PageHeader,
    Panel,
    StatusBadge,
} from '@/design-system';
import type { Column } from '@/design-system';
import { formatDate } from '@/lib/format';
import { store, toggle } from '@/routes/admin/admins';

type Admin = {
    id: number;
    name: string;
    email: string;
    isActive: boolean;
    isYou: boolean;
    lastLoginAt: string | null;
};

export default function PlatformAdmins({ admins }: { admins: Admin[] }) {
    const [adding, setAdding] = useState(false);

    const columns: Column<Admin>[] = [
        {
            key: 'person',
            header: 'Person',
            cell: (a) => (
                <div>
                    <span className="font-medium text-ink">
                        {a.name}
                        {a.isYou && (
                            <span className="ml-1.5 font-normal text-ink-muted">
                                (you)
                            </span>
                        )}
                    </span>
                    <span className="block text-[13px] text-ink-muted">
                        {a.email}
                    </span>
                </div>
            ),
        },
        {
            key: 'login',
            header: 'Last sign-in',
            className: 'hidden md:table-cell',
            cell: (a) =>
                a.lastLoginAt ? (
                    formatDate(a.lastLoginAt)
                ) : (
                    <span className="text-ink-muted">Never</span>
                ),
        },
        {
            key: 'status',
            header: 'Status',
            cell: (a) =>
                a.isActive ? (
                    <StatusBadge tone="tide">Active</StatusBadge>
                ) : (
                    <StatusBadge>Turned off</StatusBadge>
                ),
        },
        {
            key: 'actions',
            header: 'Actions',
            align: 'right',
            cell: (a) =>
                a.isYou ? null : (
                    <Button
                        variant="ghost"
                        size="sm"
                        className={a.isActive ? 'text-coral-ink' : undefined}
                        onClick={() =>
                            router.patch(
                                toggle(a.id).url,
                                {},
                                { preserveScroll: true },
                            )
                        }
                    >
                        <Power />
                        {a.isActive ? 'Turn off' : 'Turn on'}
                    </Button>
                ),
        },
    ];

    return (
        <>
            <Head title="Platform admins" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="Platform admins"
                    count={admins.length}
                    description="People at Irifly who can open this console. They see every group, so add only people who need it."
                    actions={
                        <Button onClick={() => setAdding(true)}>
                            <Plus />
                            Add admin
                        </Button>
                    }
                />
                <Panel>
                    <DataTable
                        columns={columns}
                        rows={admins}
                        rowKey={(a) => String(a.id)}
                    />
                </Panel>
            </div>

            <FormSheet
                open={adding}
                onOpenChange={setAdding}
                title="Add platform admin"
                form={store.form()}
                submitLabel="Add admin"
            >
                {({ errors }) => (
                    <>
                        <Field
                            label="Full name"
                            htmlFor="a-name"
                            error={errors.name}
                        >
                            <Input
                                id="a-name"
                                name="name"
                                required
                                maxLength={120}
                                autoComplete="off"
                            />
                        </Field>
                        <Field
                            label="Email"
                            htmlFor="a-email"
                            error={errors.email}
                        >
                            <Input
                                id="a-email"
                                name="email"
                                type="email"
                                required
                                autoComplete="off"
                            />
                        </Field>
                        <Field
                            label="Password"
                            htmlFor="a-password"
                            error={errors.password}
                        >
                            <PasswordInput
                                id="a-password"
                                name="password"
                                required
                                autoComplete="new-password"
                            />
                        </Field>
                        <Field
                            label="Confirm password"
                            htmlFor="a-password-confirmation"
                        >
                            <PasswordInput
                                id="a-password-confirmation"
                                name="password_confirmation"
                                required
                                autoComplete="new-password"
                            />
                        </Field>
                    </>
                )}
            </FormSheet>
        </>
    );
}
