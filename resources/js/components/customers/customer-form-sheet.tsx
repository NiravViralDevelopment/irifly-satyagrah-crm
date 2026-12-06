import { Form } from '@inertiajs/react';
import { useState } from 'react';
import { RequirementFields } from '@/components/customers/requirement-fields';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { Spinner } from '@/components/ui/spinner';
import { Field, PhoneInput, SelectInput, TextArea } from '@/design-system';
import { store, update } from '@/routes/customers';
import type {
    Agent,
    CustomerDetail,
    CustomerOptions,
    CustomerTypeValue,
} from '@/types/crm';

/**
 * Add or edit a customer's profile in a side panel. When adding, the first
 * requirement can be recorded in the same step.
 */
export function CustomerFormSheet({
    open,
    onOpenChange,
    customer = null,
    team,
    options,
    canAssign,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    customer?: CustomerDetail | null;
    team: Agent[];
    options: CustomerOptions;
    canAssign: boolean;
}) {
    const editing = customer !== null;
    const [type, setType] = useState<CustomerTypeValue>(
        customer?.type.value ?? 'buyer',
    );
    const [withRequirement, setWithRequirement] = useState(false);
    const teamOptions = team.map((a) => ({
        value: String(a.id),
        label: a.role ? `${a.name} (${a.role})` : a.name,
    }));

    return (
        <Sheet open={open} onOpenChange={onOpenChange}>
            <SheetContent
                side="right"
                className="w-full gap-0 overflow-y-auto bg-surface p-0 sm:max-w-xl"
            >
                <SheetHeader className="border-b border-line px-6 py-4">
                    <SheetTitle className="text-base font-semibold text-ink">
                        {editing ? `Edit ${customer.name}` : 'Add customer'}
                    </SheetTitle>
                    <SheetDescription className="text-sm text-ink-muted">
                        {editing
                            ? 'Changes are saved to the profile and noted in its activity.'
                            : 'Name, mobile number and source are required. Everything else can be added later.'}
                    </SheetDescription>
                </SheetHeader>

                <Form
                    key={`${customer?.id ?? 'new'}-${open ? 'open' : 'closed'}`}
                    {...(editing ? update.form(customer.id) : store.form())}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                    className="flex flex-col"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-x-4 gap-y-4 px-6 py-5 sm:grid-cols-2">
                                <Field
                                    label="Customer type"
                                    htmlFor="customer-type"
                                    error={errors.type}
                                    hint="Buyers and sellers can also have other requirements later."
                                    className="sm:col-span-2"
                                >
                                    <div
                                        role="radiogroup"
                                        aria-label="Customer type"
                                        className="flex flex-wrap gap-2"
                                    >
                                        {options.types.map((t) => (
                                            <label
                                                key={t.value}
                                                className="flex h-control-sm cursor-pointer items-center rounded-md border border-line-strong px-3 text-sm text-ink has-checked:border-tide has-checked:bg-tide-soft has-checked:font-medium has-checked:text-tide-ink has-focus-visible:outline-2 has-focus-visible:outline-offset-1 has-focus-visible:outline-focus"
                                            >
                                                <input
                                                    type="radio"
                                                    name="type"
                                                    value={t.value}
                                                    checked={type === t.value}
                                                    onChange={() =>
                                                        setType(
                                                            t.value as CustomerTypeValue,
                                                        )
                                                    }
                                                    className="sr-only"
                                                />
                                                {t.label}
                                            </label>
                                        ))}
                                    </div>
                                </Field>

                                <Field
                                    label="Full name"
                                    htmlFor="customer-name"
                                    error={errors.name}
                                    className="sm:col-span-2"
                                >
                                    <Input
                                        id="customer-name"
                                        name="name"
                                        required
                                        maxLength={150}
                                        defaultValue={customer?.name ?? ''}
                                        aria-invalid={
                                            errors.name ? true : undefined
                                        }
                                    />
                                </Field>

                                <PhoneInput
                                    label="Mobile number"
                                    name="mobile"
                                    required
                                    defaultValue={customer?.mobile ?? null}
                                    error={errors.mobile}
                                />
                                <PhoneInput
                                    label="Alternate mobile (optional)"
                                    name="alternate_mobile"
                                    defaultValue={
                                        customer?.alternateMobile ?? null
                                    }
                                    error={errors.alternate_mobile}
                                />

                                <Field
                                    label="Email"
                                    htmlFor="customer-email"
                                    error={errors.email}
                                    optional
                                >
                                    <Input
                                        id="customer-email"
                                        name="email"
                                        type="email"
                                        defaultValue={customer?.email ?? ''}
                                    />
                                </Field>
                                <Field
                                    label="Prefers to be contacted by"
                                    htmlFor="customer-contact"
                                    error={errors.preferred_contact}
                                >
                                    <SelectInput
                                        id="customer-contact"
                                        name="preferred_contact"
                                        options={options.contactMethods}
                                        defaultValue={
                                            customer?.preferredContact.value ??
                                            'call'
                                        }
                                    />
                                </Field>

                                <Field
                                    label="Address"
                                    htmlFor="customer-address"
                                    error={errors.address}
                                    className="sm:col-span-2"
                                    optional
                                >
                                    <Input
                                        id="customer-address"
                                        name="address"
                                        maxLength={255}
                                        defaultValue={customer?.address ?? ''}
                                    />
                                </Field>
                                <Field
                                    label="City"
                                    htmlFor="customer-city"
                                    error={errors.city}
                                    optional
                                >
                                    <Input
                                        id="customer-city"
                                        name="city"
                                        maxLength={100}
                                        defaultValue={customer?.city ?? ''}
                                    />
                                </Field>
                                <Field
                                    label="PIN code"
                                    htmlFor="customer-pincode"
                                    error={errors.pincode}
                                    optional
                                >
                                    <Input
                                        id="customer-pincode"
                                        name="pincode"
                                        inputMode="numeric"
                                        maxLength={7}
                                        defaultValue={customer?.pincode ?? ''}
                                        className="tabular-nums"
                                    />
                                </Field>

                                <Field
                                    label="Occupation"
                                    htmlFor="customer-occupation"
                                    error={errors.occupation}
                                    optional
                                >
                                    <Input
                                        id="customer-occupation"
                                        name="occupation"
                                        maxLength={120}
                                        defaultValue={
                                            customer?.occupation ?? ''
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Company or organisation"
                                    htmlFor="customer-organisation"
                                    error={errors.organisation}
                                    optional
                                >
                                    <Input
                                        id="customer-organisation"
                                        name="organisation"
                                        maxLength={150}
                                        defaultValue={
                                            customer?.organisation ?? ''
                                        }
                                    />
                                </Field>

                                <Field
                                    label="Date of birth"
                                    htmlFor="customer-dob"
                                    error={errors.date_of_birth}
                                    optional
                                >
                                    <Input
                                        id="customer-dob"
                                        name="date_of_birth"
                                        type="date"
                                        defaultValue={
                                            customer?.dateOfBirth ?? ''
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Source"
                                    htmlFor="customer-source"
                                    error={errors.source}
                                >
                                    <SelectInput
                                        id="customer-source"
                                        name="source"
                                        options={options.sources}
                                        placeholder="Choose a source"
                                        required
                                        defaultValue={
                                            customer?.source.value ?? ''
                                        }
                                        invalid={Boolean(errors.source)}
                                    />
                                </Field>

                                {canAssign ? (
                                    <Field
                                        label="Relationship manager"
                                        htmlFor="customer-agent"
                                        error={errors.assigned_to}
                                    >
                                        <SelectInput
                                            id="customer-agent"
                                            name="assigned_to"
                                            options={teamOptions}
                                            placeholder="Unassigned"
                                            defaultValue={
                                                customer?.assignee
                                                    ? String(
                                                          customer.assignee.id,
                                                      )
                                                    : ''
                                            }
                                        />
                                    </Field>
                                ) : (
                                    !editing && (
                                        <p className="self-end pb-2 text-xs text-ink-muted">
                                            Customers you add are assigned to
                                            you.
                                        </p>
                                    )
                                )}

                                <Field
                                    label="Notes"
                                    htmlFor="customer-notes"
                                    error={errors.notes}
                                    className="sm:col-span-2"
                                    optional
                                >
                                    <TextArea
                                        id="customer-notes"
                                        name="notes"
                                        maxLength={5000}
                                        rows={3}
                                        defaultValue={customer?.notes ?? ''}
                                    />
                                </Field>
                            </div>

                            {!editing && (
                                <div className="border-t border-line px-6 py-5">
                                    <label className="flex cursor-pointer items-center gap-2.5 text-sm font-medium text-ink">
                                        <input
                                            type="checkbox"
                                            name="add_requirement"
                                            value="1"
                                            checked={withRequirement}
                                            onChange={(e) =>
                                                setWithRequirement(
                                                    e.target.checked,
                                                )
                                            }
                                            className="size-4 accent-tide"
                                        />
                                        Add what they are looking for now
                                    </label>
                                    {withRequirement && (
                                        <div className="mt-4">
                                            <RequirementFields
                                                options={options}
                                                prefix="requirement"
                                                defaultIntent={
                                                    options.defaultIntents[type]
                                                }
                                                errors={
                                                    errors as Record<
                                                        string,
                                                        string | undefined
                                                    >
                                                }
                                            />
                                        </div>
                                    )}
                                </div>
                            )}

                            <div className="sticky bottom-0 flex justify-end gap-2 border-t border-line bg-surface px-6 py-3">
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => onOpenChange(false)}
                                >
                                    Cancel
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    {editing ? 'Save changes' : 'Add customer'}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </SheetContent>
        </Sheet>
    );
}
