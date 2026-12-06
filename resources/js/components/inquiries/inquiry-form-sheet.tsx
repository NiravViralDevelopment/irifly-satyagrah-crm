import { Form } from '@inertiajs/react';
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
import {
    Field,
    MoneyInput,
    PhoneInput,
    SelectInput,
    TextArea,
} from '@/design-system';
import { toDateTimeLocal } from '@/lib/format';
import { store, update } from '@/routes/inquiries';
import type { Agent, InquiryDetail, InquiryOptions, Option } from '@/types/crm';
import { ProjectSelect } from '@/components/platform/project-select';

/**
 * Record or edit an inquiry. Irifly links it to the customer or lead with the
 * same mobile number, or creates a new lead for someone new.
 */
export function InquiryFormSheet({
    open,
    onOpenChange,
    inquiry = null,
    team,
    options,
    propertyChoices,
    canAssign,
    defaultPropertyId = null,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    inquiry?: InquiryDetail | null;
    team: Agent[];
    options: InquiryOptions;
    propertyChoices: Option[];
    canAssign: boolean;
    /** Pre-chosen listing, when recording an inquiry from a listing's page. */
    defaultPropertyId?: string | null;
}) {
    const editing = inquiry !== null;

    return (
        <Sheet open={open} onOpenChange={onOpenChange}>
            <SheetContent
                side="right"
                className="w-full gap-0 overflow-y-auto bg-surface p-0 sm:max-w-xl"
            >
                <SheetHeader className="border-b border-line px-6 py-4">
                    <SheetTitle className="text-base font-semibold text-ink">
                        {editing
                            ? `Edit ${inquiry.reference}`
                            : 'Record inquiry'}
                    </SheetTitle>
                    <SheetDescription className="text-sm text-ink-muted">
                        {editing
                            ? 'The mobile number stays as received, because it links the inquiry to its customer or lead.'
                            : 'Irifly links it to the customer or lead with this mobile number. Someone new becomes a lead.'}
                    </SheetDescription>
                </SheetHeader>

                <Form
                    key={`${inquiry?.id ?? 'new'}-${open ? 'open' : 'closed'}`}
                    {...(editing ? update.form(inquiry.id) : store.form())}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                    className="flex flex-col"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-x-4 gap-y-4 px-6 py-5 sm:grid-cols-2">
                                <Field
                                    label="Name"
                                    htmlFor="inquiry-name"
                                    error={errors.name}
                                    className="sm:col-span-2"
                                >
                                    <Input
                                        id="inquiry-name"
                                        name="name"
                                        required
                                        maxLength={150}
                                        defaultValue={inquiry?.name ?? ''}
                                        aria-invalid={
                                            errors.name ? true : undefined
                                        }
                                    />
                                </Field>
                                {editing ? (
                                    <div className="flex flex-col gap-1.5">
                                        <span className="text-xs font-medium text-ink-muted">
                                            Mobile number
                                        </span>
                                        <span className="text-sm text-ink tabular-nums">
                                            {inquiry.mobile}
                                        </span>
                                    </div>
                                ) : (
                                    <PhoneInput
                                        label="Mobile number"
                                        name="mobile"
                                        required
                                        error={errors.mobile}
                                    />
                                )}
                                <Field
                                    label="Email"
                                    htmlFor="inquiry-email"
                                    error={errors.email}
                                    optional
                                >
                                    <Input
                                        id="inquiry-email"
                                        name="email"
                                        type="email"
                                        defaultValue={inquiry?.email ?? ''}
                                    />
                                </Field>
                                <Field
                                    label="Came in by"
                                    htmlFor="inquiry-channel"
                                    error={errors.channel}
                                >
                                    <SelectInput
                                        id="inquiry-channel"
                                        name="channel"
                                        options={options.channels}
                                        placeholder="Choose how it came in"
                                        required
                                        defaultValue={
                                            inquiry?.channel.value ?? ''
                                        }
                                        invalid={Boolean(errors.channel)}
                                    />
                                </Field>
                                <Field
                                    label="Received"
                                    htmlFor="inquiry-received"
                                    error={errors.received_at}
                                    hint={
                                        editing
                                            ? undefined
                                            : 'Leave as is if it came in just now.'
                                    }
                                >
                                    <Input
                                        id="inquiry-received"
                                        name="received_at"
                                        type="datetime-local"
                                        defaultValue={toDateTimeLocal(
                                            inquiry?.receivedAt ??
                                                new Date().toISOString(),
                                        )}
                                    />
                                </Field>
                                <ProjectSelect
                                    value={inquiry?.project}
                                    editing={editing}
                                    error={errors.project_id}
                                    className="sm:col-span-2"
                                />
                                {propertyChoices.length > 0 && (
                                    <Field
                                        label="Listing they asked about"
                                        htmlFor="inquiry-listing"
                                        error={errors.property_id}
                                        optional
                                        className="sm:col-span-2"
                                    >
                                        <SelectInput
                                            id="inquiry-listing"
                                            name="property_id"
                                            options={propertyChoices}
                                            placeholder="Not about a listing"
                                            defaultValue={
                                                inquiry?.property
                                                    ? String(
                                                          inquiry.property.id,
                                                      )
                                                    : (defaultPropertyId ?? '')
                                            }
                                        />
                                    </Field>
                                )}
                                <Field
                                    label="What they asked"
                                    htmlFor="inquiry-message"
                                    error={errors.message}
                                    className="sm:col-span-2"
                                    optional
                                >
                                    <TextArea
                                        id="inquiry-message"
                                        name="message"
                                        rows={3}
                                        maxLength={5000}
                                        defaultValue={inquiry?.message ?? ''}
                                        placeholder="Is the 3 BHK still available? Can I visit on Sunday?"
                                    />
                                </Field>
                            </div>

                            <div className="grid gap-x-4 gap-y-4 border-t border-line px-6 py-5 sm:grid-cols-2">
                                <p className="text-sm font-semibold text-ink sm:col-span-2">
                                    What they are looking for
                                    <span className="ml-1.5 font-normal text-ink-muted">
                                        (optional, used to suggest listings)
                                    </span>
                                </p>
                                <Field
                                    label="They want to"
                                    htmlFor="inquiry-intent"
                                    error={errors.intent}
                                >
                                    <SelectInput
                                        id="inquiry-intent"
                                        name="intent"
                                        options={options.intents.map((o) => ({
                                            value: o.value,
                                            label: o.label.replace(
                                                /^Wants to (.)/,
                                                (_, c: string) =>
                                                    c.toUpperCase(),
                                            ),
                                        }))}
                                        placeholder="Not known"
                                        defaultValue={
                                            inquiry?.intent?.value ?? ''
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Property type"
                                    htmlFor="inquiry-type"
                                    error={errors.property_type}
                                >
                                    <SelectInput
                                        id="inquiry-type"
                                        name="property_type"
                                        options={options.propertyTypes}
                                        placeholder="Any type"
                                        defaultValue={
                                            inquiry?.propertyType?.value ?? ''
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Category"
                                    htmlFor="inquiry-category"
                                    error={errors.property_category}
                                >
                                    <SelectInput
                                        id="inquiry-category"
                                        name="property_category"
                                        options={options.categories}
                                        placeholder="Any category"
                                        defaultValue={
                                            inquiry?.category?.value ?? ''
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Bedrooms (BHK)"
                                    htmlFor="inquiry-bhk"
                                    error={errors.bedrooms}
                                >
                                    <SelectInput
                                        id="inquiry-bhk"
                                        name="bedrooms"
                                        options={[1, 2, 3, 4, 5, 6].map(
                                            (n) => ({
                                                value: String(n),
                                                label:
                                                    n === 6
                                                        ? '6 or more'
                                                        : `${n} BHK`,
                                            }),
                                        )}
                                        placeholder="Any"
                                        defaultValue={
                                            inquiry?.bedrooms
                                                ? String(inquiry.bedrooms)
                                                : ''
                                        }
                                    />
                                </Field>
                                <MoneyInput
                                    label="Budget from"
                                    name="budget_from"
                                    defaultValue={inquiry?.budgetFrom ?? null}
                                    error={errors.budget_from}
                                    optional
                                />
                                <MoneyInput
                                    label="Budget up to"
                                    name="budget_to"
                                    defaultValue={inquiry?.budgetTo ?? null}
                                    error={errors.budget_to}
                                    optional
                                />
                                <Field
                                    label="Preferred locations"
                                    htmlFor="inquiry-locations"
                                    error={errors.locations}
                                    hint="Separate areas with commas."
                                    className="sm:col-span-2"
                                    optional
                                >
                                    <Input
                                        id="inquiry-locations"
                                        name="locations"
                                        maxLength={255}
                                        defaultValue={inquiry?.locations ?? ''}
                                    />
                                </Field>
                                {canAssign && (
                                    <Field
                                        label="Assigned to"
                                        htmlFor="inquiry-agent"
                                        error={errors.assigned_to}
                                    >
                                        <SelectInput
                                            id="inquiry-agent"
                                            name="assigned_to"
                                            options={team.map((a) => ({
                                                value: String(a.id),
                                                label: a.role
                                                    ? `${a.name} (${a.role})`
                                                    : a.name,
                                            }))}
                                            placeholder={
                                                editing
                                                    ? 'Unassigned'
                                                    : 'Whoever looks after them'
                                            }
                                            defaultValue={
                                                inquiry?.assignee
                                                    ? String(
                                                          inquiry.assignee.id,
                                                      )
                                                    : ''
                                            }
                                        />
                                    </Field>
                                )}
                            </div>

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
                                    {editing
                                        ? 'Save changes'
                                        : 'Record inquiry'}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </SheetContent>
        </Sheet>
    );
}
