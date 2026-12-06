import { useState } from 'react';
import PasswordInput from '@/components/password-input';
import { FormDialog, FormSheet } from '@/components/platform/form-sheet';
import { ProjectFields } from '@/components/platform/project-fields';
import { Input } from '@/components/ui/input';
import {
    Field,
    MoneyInput,
    PhoneInput,
    SelectInput,
    TextArea,
} from '@/design-system';
import { formatINR } from '@/lib/format';
import { planPrice, quote } from '@/lib/platform';
import {
    status as groupStatus,
    subscription as groupSubscription,
    update as groupUpdate,
} from '@/routes/admin/groups';
import { store as storePayment } from '@/routes/admin/groups/payments';
import {
    store as storeProject,
    update as updateProject,
} from '@/routes/admin/groups/projects';
import {
    store as storeUser,
    update as updateUser,
} from '@/routes/admin/groups/users';
import type { Option } from '@/types/crm';
import type {
    GroupDetail,
    Plan,
    PlatformOptions,
    Project,
} from '@/types/platform';

type Open = { open: boolean; onOpenChange: (open: boolean) => void };

const isoDate = (value: string | null) => (value ? value.slice(0, 10) : '');
const today = () => new Date().toISOString().slice(0, 10);

/** Change the plan, billing, end date or extra users by hand, without a payment. */
export function SubscriptionDialog({
    group,
    plans,
    options,
    ...open
}: Open & { group: GroupDetail; plans: Plan[]; options: PlatformOptions }) {
    const trial = group.subscription.phase === 'trial';

    return (
        <FormDialog
            {...open}
            title="Change plan or dates"
            description="Use this for upgrades agreed outside Irifly, extensions and corrections. To record money received, use Record payment instead."
            form={groupSubscription.form(group.id)}
            submitLabel="Save subscription"
            formKey={group.id}
        >
            {({ errors }) => (
                <>
                    <Field label="Plan" htmlFor="s-plan" error={errors.plan_id}>
                        <SelectInput
                            id="s-plan"
                            name="plan_id"
                            defaultValue={String(group.plan?.id ?? '')}
                            options={plans.map((p) => ({
                                value: String(p.id),
                                label: p.name,
                            }))}
                        />
                    </Field>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Billing"
                            htmlFor="s-cycle"
                            error={errors.billing_cycle}
                        >
                            <SelectInput
                                id="s-cycle"
                                name="billing_cycle"
                                defaultValue={group.billingCycle.value}
                                options={options.billingCycles}
                            />
                        </Field>
                        <Field
                            label="Running as"
                            htmlFor="s-phase"
                            error={errors.phase}
                        >
                            <SelectInput
                                id="s-phase"
                                name="phase"
                                defaultValue={trial ? 'trial' : 'active'}
                                options={[
                                    { value: 'active', label: 'Paid' },
                                    { value: 'trial', label: 'Free trial' },
                                ]}
                            />
                        </Field>
                        <Field
                            label="Ends on"
                            htmlFor="s-ends"
                            error={errors.ends_on}
                        >
                            <Input
                                id="s-ends"
                                name="ends_on"
                                type="date"
                                required
                                defaultValue={
                                    isoDate(
                                        trial
                                            ? group.trialEndsAt
                                            : group.currentPeriodEndsAt,
                                    ) || today()
                                }
                            />
                        </Field>
                        <Field
                            label="Extra users"
                            htmlFor="s-extra"
                            error={errors.extra_users}
                        >
                            <Input
                                id="s-extra"
                                name="extra_users"
                                type="number"
                                min={0}
                                max={500}
                                defaultValue={group.extraUsers}
                            />
                        </Field>
                    </div>
                    <Field
                        label="Note for the audit log"
                        htmlFor="s-note"
                        error={errors.note}
                        optional
                    >
                        <Input
                            id="s-note"
                            name="note"
                            maxLength={255}
                            placeholder="Upgrade agreed on call with owner"
                        />
                    </Field>
                </>
            )}
        </FormDialog>
    );
}

/** Money received directly: bank transfer, cash, cheque or UPI outside the QR flow. */
export function PaymentSheet({
    group,
    plans,
    options,
    gstPercent,
    ...open
}: Open & {
    group: GroupDetail;
    plans: Plan[];
    options: PlatformOptions;
    gstPercent: number;
}) {
    const [planId, setPlanId] = useState(
        String(group.plan?.id ?? plans[0]?.id ?? ''),
    );
    const [cycle, setCycle] = useState(group.billingCycle.value);
    const [periods, setPeriods] = useState(1);
    const plan = plans.find((p) => String(p.id) === planId) ?? null;
    const price = plan ? planPrice(plan, cycle) : null;
    const expected = price === null ? null : price * periods;
    const [amount, setAmount] = useState<number | null>(null);
    const charged = amount ?? expected;
    const totals = charged === null ? null : quote(charged, gstPercent);

    return (
        <FormSheet
            {...open}
            title="Record payment"
            description="The group's paid period runs on from its current end date, or from today if it has ended. The group gets an email with the receipt."
            form={storePayment.form(group.id)}
            submitLabel="Record payment"
            formKey={group.id}
        >
            {({ errors }) => (
                <>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Plan"
                            htmlFor="pay-plan"
                            error={errors.plan_id}
                        >
                            <SelectInput
                                id="pay-plan"
                                name="plan_id"
                                value={planId}
                                onChange={(e) => {
                                    setPlanId(e.target.value);
                                    setAmount(null);
                                }}
                                options={plans.map((p) => ({
                                    value: String(p.id),
                                    label: p.name,
                                }))}
                            />
                        </Field>
                        <Field
                            label="Billing"
                            htmlFor="pay-cycle"
                            error={errors.billing_cycle}
                        >
                            <SelectInput
                                id="pay-cycle"
                                name="billing_cycle"
                                value={cycle}
                                onChange={(e) => {
                                    setCycle(e.target.value);
                                    setAmount(null);
                                }}
                                options={options.billingCycles}
                            />
                        </Field>
                        <Field
                            label={
                                cycle === 'yearly'
                                    ? 'Years paid'
                                    : 'Months paid'
                            }
                            htmlFor="pay-periods"
                            error={errors.periods}
                        >
                            <Input
                                id="pay-periods"
                                name="periods"
                                type="number"
                                min={1}
                                max={36}
                                value={periods}
                                onChange={(e) => {
                                    setPeriods(
                                        Math.max(
                                            1,
                                            Number(e.target.value) || 1,
                                        ),
                                    );
                                    setAmount(null);
                                }}
                            />
                        </Field>
                        <Field
                            label="Paid on"
                            htmlFor="pay-on"
                            error={errors.paid_on}
                        >
                            <Input
                                id="pay-on"
                                name="paid_on"
                                type="date"
                                defaultValue={today()}
                                max={today()}
                                required
                            />
                        </Field>
                    </div>
                    <MoneyInput
                        key={`${planId}-${cycle}-${periods}`}
                        label="Amount received, before GST"
                        name="amount"
                        defaultValue={expected}
                        error={errors.amount}
                        onValueChange={setAmount}
                    />
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Paid by"
                            htmlFor="pay-method"
                            error={errors.method}
                        >
                            <SelectInput
                                id="pay-method"
                                name="method"
                                defaultValue="bank_transfer"
                                options={options.paymentMethods}
                            />
                        </Field>
                        <Field
                            label="Transaction reference"
                            htmlFor="pay-ref"
                            error={errors.transaction_reference}
                            optional
                        >
                            <Input
                                id="pay-ref"
                                name="transaction_reference"
                                maxLength={60}
                            />
                        </Field>
                    </div>
                    <Field
                        label="Notes"
                        htmlFor="pay-notes"
                        error={errors.notes}
                        optional
                    >
                        <TextArea
                            id="pay-notes"
                            name="notes"
                            rows={2}
                            maxLength={1000}
                        />
                    </Field>
                    {totals && (
                        <dl className="grid grid-cols-[1fr_auto] gap-y-1 rounded-md bg-surface-sunken px-3 py-2 text-sm">
                            <dt className="text-ink-muted">Amount</dt>
                            <dd className="text-right tabular-nums">
                                {formatINR(totals.amount)}
                            </dd>
                            <dt className="text-ink-muted">
                                GST at {gstPercent}%
                            </dt>
                            <dd className="text-right tabular-nums">
                                {formatINR(totals.gstAmount)}
                            </dd>
                            <dt className="font-medium text-ink">
                                Total received
                            </dt>
                            <dd className="text-right font-medium tabular-nums">
                                {formatINR(totals.total)}
                            </dd>
                        </dl>
                    )}
                </>
            )}
        </FormSheet>
    );
}

export type StatusAction = 'suspend' | 'reactivate' | 'cancel';

const statusCopy: Record<
    StatusAction,
    { title: string; description: string; submit: string }
> = {
    suspend: {
        title: 'Suspend group',
        description:
            'Everyone in the group sees a paused screen with your reason until you reactivate it. Their data is kept.',
        submit: 'Suspend group',
    },
    cancel: {
        title: 'Cancel group',
        description:
            'Use this when a group leaves Irifly. Sign-in stops; data is kept and you can reactivate later.',
        submit: 'Cancel group',
    },
    reactivate: {
        title: 'Reactivate group',
        description:
            'The group can sign in again. If its paid period has ended, it goes straight to its grace period or renewal screen.',
        submit: 'Reactivate group',
    },
};

export function StatusDialog({
    group,
    action,
    ...open
}: Open & { group: GroupDetail; action: StatusAction }) {
    const copy = statusCopy[action];

    return (
        <FormDialog
            {...open}
            title={copy.title}
            description={copy.description}
            form={groupStatus.form(group.id)}
            submitLabel={copy.submit}
            destructive={action !== 'reactivate'}
            formKey={action}
        >
            {({ errors }) => (
                <>
                    <input type="hidden" name="action" value={action} />
                    {action !== 'reactivate' && (
                        <Field
                            label="Reason the group will see"
                            htmlFor="st-reason"
                            error={errors.reason}
                        >
                            <Input
                                id="st-reason"
                                name="reason"
                                required
                                maxLength={255}
                                placeholder="Payment for December is pending"
                            />
                        </Field>
                    )}
                </>
            )}
        </FormDialog>
    );
}

export function DetailsSheet({
    group,
    ...open
}: Open & { group: GroupDetail }) {
    return (
        <FormSheet
            {...open}
            title="Edit group details"
            form={groupUpdate.form(group.id)}
            submitLabel="Save details"
            formKey={group.id}
        >
            {({ errors }) => (
                <>
                    <Field
                        label="Group or company name"
                        htmlFor="d-name"
                        error={errors.name}
                    >
                        <Input
                            id="d-name"
                            name="name"
                            required
                            maxLength={150}
                            defaultValue={group.name}
                        />
                    </Field>
                    <Field
                        label="Contact person"
                        htmlFor="d-contact"
                        error={errors.contact_name}
                        optional
                    >
                        <Input
                            id="d-contact"
                            name="contact_name"
                            maxLength={120}
                            defaultValue={group.contactName ?? ''}
                        />
                    </Field>
                    <Field
                        label="Billing email"
                        htmlFor="d-email"
                        error={errors.email}
                        optional
                    >
                        <Input
                            id="d-email"
                            name="email"
                            type="email"
                            defaultValue={group.email ?? ''}
                        />
                    </Field>
                    <Field
                        label="Office phone"
                        htmlFor="d-phone"
                        error={errors.phone}
                        optional
                    >
                        <Input
                            id="d-phone"
                            name="phone"
                            maxLength={20}
                            defaultValue={group.phone ?? ''}
                        />
                    </Field>
                    <Field
                        label="City"
                        htmlFor="d-city"
                        error={errors.city}
                        optional
                    >
                        <Input
                            id="d-city"
                            name="city"
                            maxLength={100}
                            defaultValue={group.city ?? ''}
                        />
                    </Field>
                    <Field
                        label="GSTIN"
                        htmlFor="d-gstin"
                        error={errors.gstin}
                        optional
                    >
                        <Input
                            id="d-gstin"
                            name="gstin"
                            maxLength={15}
                            className="uppercase"
                            defaultValue={group.gstin ?? ''}
                        />
                    </Field>
                    <Field
                        label="Billing address"
                        htmlFor="d-address"
                        error={errors.address}
                        optional
                    >
                        <Input
                            id="d-address"
                            name="address"
                            maxLength={255}
                            defaultValue={group.address ?? ''}
                        />
                    </Field>
                    <Field
                        label="Time zone"
                        htmlFor="d-tz"
                        error={errors.timezone}
                        hint="Dates and follow-ups use this."
                    >
                        <Input
                            id="d-tz"
                            name="timezone"
                            required
                            defaultValue={group.timezone}
                        />
                    </Field>
                    <Field
                        label="Private notes"
                        htmlFor="d-notes"
                        error={errors.admin_notes}
                        optional
                        hint="Only platform admins see these."
                    >
                        <TextArea
                            id="d-notes"
                            name="admin_notes"
                            rows={4}
                            maxLength={5000}
                            defaultValue={group.adminNotes ?? ''}
                        />
                    </Field>
                </>
            )}
        </FormSheet>
    );
}

export function GroupUserSheet({
    group,
    roles,
    ...open
}: Open & { group: GroupDetail; roles: Option[] }) {
    return (
        <FormSheet
            {...open}
            title={`Add user to ${group.name}`}
            description={`${group.users} of ${group.userLimit} users in use. They can sign in straight away with the password you set.`}
            form={storeUser.form(group.id)}
            submitLabel="Add user"
            formKey={group.id}
        >
            {({ errors }) => (
                <>
                    <Field
                        label="Full name"
                        htmlFor="u-name"
                        error={errors.name}
                    >
                        <Input
                            id="u-name"
                            name="name"
                            required
                            maxLength={120}
                            autoComplete="off"
                        />
                    </Field>
                    <Field label="Email" htmlFor="u-email" error={errors.email}>
                        <Input
                            id="u-email"
                            name="email"
                            type="email"
                            required
                            autoComplete="off"
                        />
                    </Field>
                    <PhoneInput
                        label="Mobile number (optional)"
                        name="phone"
                        error={errors.phone}
                    />
                    <Field label="Role" htmlFor="u-role" error={errors.role}>
                        <SelectInput
                            id="u-role"
                            name="role"
                            defaultValue="agent"
                            options={roles}
                        />
                    </Field>
                    <Field
                        label="Password"
                        htmlFor="u-password"
                        error={errors.password}
                    >
                        <PasswordInput
                            id="u-password"
                            name="password"
                            required
                            autoComplete="new-password"
                        />
                    </Field>
                </>
            )}
        </FormSheet>
    );
}

export type UserChange =
    | { kind: 'password'; userId: number; name: string }
    | { kind: 'role'; userId: number; name: string; role: string };

export function GroupUserDialog({
    group,
    change,
    roles,
    ...open
}: Open & { group: GroupDetail; change: UserChange; roles: Option[] }) {
    return (
        <FormDialog
            {...open}
            title={
                change.kind === 'password'
                    ? `New password for ${change.name}`
                    : `Change ${change.name}'s role`
            }
            description={
                change.kind === 'password'
                    ? 'Share it with them privately. They can change it in Settings.'
                    : 'Owners and admins see every project; managers and agents can be limited to some.'
            }
            form={updateUser.form({ group: group.id, user: change.userId })}
            submitLabel={
                change.kind === 'password' ? 'Set password' : 'Save role'
            }
            formKey={`${change.kind}-${change.userId}`}
        >
            {({ errors }) => (
                <>
                    <input type="hidden" name="action" value={change.kind} />
                    {change.kind === 'password' ? (
                        <Field
                            label="New password"
                            htmlFor="uc-password"
                            error={errors.password}
                        >
                            <PasswordInput
                                id="uc-password"
                                name="password"
                                required
                                autoComplete="new-password"
                            />
                        </Field>
                    ) : (
                        <Field
                            label="Role"
                            htmlFor="uc-role"
                            error={errors.role}
                        >
                            <SelectInput
                                id="uc-role"
                                name="role"
                                defaultValue={change.role}
                                options={roles}
                            />
                        </Field>
                    )}
                </>
            )}
        </FormDialog>
    );
}

export function GroupProjectSheet({
    group,
    project,
    options,
    ...open
}: Open & {
    group: GroupDetail;
    project: Project | null;
    options: PlatformOptions;
}) {
    return (
        <FormSheet
            {...open}
            title={
                project
                    ? `Edit ${project.name}`
                    : `Add project to ${group.name}`
            }
            description={
                project
                    ? undefined
                    : `${group.projects} of ${group.projectLimit ?? 'unlimited'} projects in use.`
            }
            form={
                project
                    ? updateProject.form({
                          group: group.id,
                          project: project.id,
                      })
                    : storeProject.form(group.id)
            }
            submitLabel={project ? 'Save project' : 'Add project'}
            formKey={project?.id ?? 'new'}
        >
            {({ errors }) => (
                <ProjectFields
                    project={project}
                    options={options}
                    errors={errors}
                />
            )}
        </FormSheet>
    );
}
