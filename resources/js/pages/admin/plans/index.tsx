import { Head } from '@inertiajs/react';
import { Check, Pencil, Plus } from 'lucide-react';
import { useState } from 'react';
import { FormSection, FormSheet } from '@/components/platform/form-sheet';
import { ToggleField } from '@/components/platform/toggle-field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Field, MoneyInput, PageHeader, StatusBadge } from '@/design-system';
import { formatINR } from '@/lib/format';
import { yearlySaving } from '@/lib/platform';
import { store, update } from '@/routes/admin/plans';
import type { Plan, PlatformOptions } from '@/types/platform';

type Props = { plans: Plan[]; options: PlatformOptions };

function PlanSheet({
    plan,
    options,
    open,
    onOpenChange,
}: {
    plan: Plan | null;
    options: PlatformOptions;
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    return (
        <FormSheet
            open={open}
            onOpenChange={onOpenChange}
            wide
            title={plan ? `Edit ${plan.name}` : 'Add plan'}
            description={
                plan
                    ? 'Price changes apply to the next payment each group makes. Module changes apply at once to every group on this plan.'
                    : 'New plans show on groups’ Subscription page when they are on sale and public.'
            }
            form={plan ? update.form(plan.id) : store.form()}
            submitLabel={plan ? 'Save plan' : 'Add plan'}
            formKey={plan?.id ?? 'new'}
        >
            {({ errors }) => (
                <>
                    <FormSection title="Plan">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                label="Name"
                                htmlFor="pl-name"
                                error={errors.name}
                            >
                                <Input
                                    id="pl-name"
                                    name="name"
                                    required
                                    maxLength={80}
                                    defaultValue={plan?.name ?? ''}
                                />
                            </Field>
                            <Field
                                label="Code"
                                htmlFor="pl-code"
                                error={errors.code}
                                hint="Lowercase, used in links and exports."
                            >
                                <Input
                                    id="pl-code"
                                    name="code"
                                    required
                                    maxLength={40}
                                    defaultValue={plan?.code ?? ''}
                                />
                            </Field>
                        </div>
                        <Field
                            label="Short description"
                            htmlFor="pl-desc"
                            error={errors.description}
                            optional
                        >
                            <Input
                                id="pl-desc"
                                name="description"
                                maxLength={255}
                                defaultValue={plan?.description ?? ''}
                            />
                        </Field>
                    </FormSection>
                    <FormSection title="Price and limits">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <MoneyInput
                                label="Monthly price, before GST"
                                name="monthly_price"
                                defaultValue={plan?.monthlyPrice ?? null}
                                error={errors.monthly_price}
                            />
                            <MoneyInput
                                label="Yearly price, before GST"
                                name="yearly_price"
                                optional
                                defaultValue={plan?.yearlyPrice ?? null}
                                error={errors.yearly_price}
                            />
                            <Field
                                label="Users included"
                                htmlFor="pl-users"
                                error={errors.user_limit}
                            >
                                <Input
                                    id="pl-users"
                                    name="user_limit"
                                    type="number"
                                    min={1}
                                    max={10000}
                                    required
                                    defaultValue={plan?.userLimit ?? 5}
                                />
                            </Field>
                            <Field
                                label="Projects included"
                                htmlFor="pl-projects"
                                error={errors.project_limit}
                                hint="Leave empty for no limit."
                            >
                                <Input
                                    id="pl-projects"
                                    name="project_limit"
                                    type="number"
                                    min={1}
                                    max={10000}
                                    defaultValue={plan?.projectLimit ?? ''}
                                />
                            </Field>
                            <Field
                                label="Order on the price list"
                                htmlFor="pl-sort"
                                error={errors.sort_order}
                                optional
                            >
                                <Input
                                    id="pl-sort"
                                    name="sort_order"
                                    type="number"
                                    min={0}
                                    max={1000}
                                    defaultValue={plan?.sortOrder ?? 0}
                                />
                            </Field>
                        </div>
                    </FormSection>
                    <FormSection title="Modules">
                        {errors.modules && (
                            <p className="text-xs text-coral-ink">
                                {errors.modules}
                            </p>
                        )}
                        <div className="grid gap-2 sm:grid-cols-2">
                            {options.modules.map((m) => (
                                <label
                                    key={m.value}
                                    className="flex items-start gap-2.5 rounded-md border border-line px-3 py-2 text-sm"
                                >
                                    <input
                                        type="checkbox"
                                        name="modules[]"
                                        value={m.value}
                                        defaultChecked={
                                            plan
                                                ? plan.modules.includes(m.value)
                                                : [
                                                      'dashboard',
                                                      'leads',
                                                  ].includes(m.value)
                                        }
                                        className="mt-0.5 size-4 accent-tide"
                                    />
                                    <span>
                                        <span className="block text-ink">
                                            {m.label}
                                        </span>
                                        <span className="block text-xs text-ink-muted">
                                            {m.description}
                                        </span>
                                    </span>
                                </label>
                            ))}
                        </div>
                    </FormSection>
                    <FormSection title="Availability">
                        <ToggleField
                            name="is_active"
                            label="On sale"
                            hint="Plans off sale stay on the groups already using them."
                            defaultChecked={plan?.isActive ?? true}
                        />
                        <ToggleField
                            name="is_public"
                            label="Shown to groups"
                            hint="Hidden plans can still be given to a group from its page."
                            defaultChecked={plan?.isPublic ?? true}
                        />
                    </FormSection>
                </>
            )}
        </FormSheet>
    );
}

export default function PlansIndex({ plans, options }: Props) {
    const [editing, setEditing] = useState<Plan | null | 'new'>(null);
    const labels = Object.fromEntries(
        options.modules.map((m) => [m.value, m.label]),
    );

    return (
        <>
            <Head title="Plans" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="Plans"
                    description="What each plan costs and which modules and limits it includes. Prices are before GST."
                    actions={
                        <Button onClick={() => setEditing('new')}>
                            <Plus />
                            Add plan
                        </Button>
                    }
                />

                <div className="grid gap-4 lg:grid-cols-3">
                    {plans.map((plan) => {
                        const saving = yearlySaving(plan);

                        return (
                            <article
                                key={plan.id}
                                className="flex flex-col rounded-lg border border-line bg-surface"
                            >
                                <header className="flex items-start justify-between gap-3 border-b border-line px-5 py-4">
                                    <div>
                                        <h2 className="text-lg font-semibold text-ink">
                                            {plan.name}
                                        </h2>
                                        <p className="mt-0.5 text-sm text-ink-muted">
                                            {plan.groups ?? 0}{' '}
                                            {plan.groups === 1
                                                ? 'group'
                                                : 'groups'}
                                        </p>
                                    </div>
                                    <div className="flex flex-col items-end gap-1">
                                        {!plan.isActive && (
                                            <StatusBadge>Off sale</StatusBadge>
                                        )}
                                        {plan.isActive && !plan.isPublic && (
                                            <StatusBadge tone="amber">
                                                Hidden
                                            </StatusBadge>
                                        )}
                                        {plan.isActive && plan.isPublic && (
                                            <StatusBadge tone="tide">
                                                On sale
                                            </StatusBadge>
                                        )}
                                    </div>
                                </header>
                                <div className="flex flex-1 flex-col gap-4 px-5 py-4">
                                    <div>
                                        <p className="text-2xl font-semibold text-ink tabular-nums">
                                            {formatINR(plan.monthlyPrice)}
                                            <span className="text-sm font-normal text-ink-muted">
                                                {' '}
                                                a month
                                            </span>
                                        </p>
                                        <p className="text-sm text-ink-muted">
                                            {plan.yearlyPrice !== null
                                                ? `${formatINR(plan.yearlyPrice)} a year${saving ? `, saves ${saving}%` : ''}`
                                                : 'Not sold yearly'}
                                        </p>
                                    </div>
                                    <p className="text-sm text-ink">
                                        {plan.userLimit} users,{' '}
                                        {plan.projectLimit === null
                                            ? 'unlimited projects'
                                            : `${plan.projectLimit} ${plan.projectLimit === 1 ? 'project' : 'projects'}`}
                                    </p>
                                    <ul className="flex flex-col gap-1.5 text-sm">
                                        {plan.modules.map((m) => (
                                            <li
                                                key={m}
                                                className="flex items-center gap-2 text-ink"
                                            >
                                                <Check
                                                    className="size-4 shrink-0 text-tide-ink"
                                                    aria-hidden="true"
                                                />
                                                {labels[m] ?? m}
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                                <footer className="border-t border-line px-5 py-3">
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() => setEditing(plan)}
                                    >
                                        <Pencil />
                                        Edit plan
                                    </Button>
                                </footer>
                            </article>
                        );
                    })}
                </div>
                <p className="text-sm text-ink-muted">
                    Add-ons from the price list (WhatsApp, SMS, email, website
                    leads and extra users) are charged by hand for now: record
                    them as a payment on the group, and give extra users from
                    the group&rsquo;s Change plan or dates.
                </p>
            </div>

            <PlanSheet
                plan={editing === 'new' ? null : editing}
                options={options}
                open={editing !== null}
                onOpenChange={(open) => !open && setEditing(null)}
            />
        </>
    );
}
