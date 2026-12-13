import { Form } from '@inertiajs/react';
import { useState } from 'react';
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
import { store, update } from '@/routes/leads';
import type { Agent, LeadDetail, LeadOptions, Option } from '@/types/crm';
import { ProjectSelect } from '@/components/platform/project-select';

/**
 * Add or edit a lead in a side panel, so the list or record stays in view.
 * Status changes on an existing lead use the Status panel, which records them in the timeline.
 */
export function LeadFormSheet({
    open,
    onOpenChange,
    lead = null,
    team,
    options,
    canAssign,
    propertyChoices = [],
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    lead?: LeadDetail | null;
    team: Agent[];
    options: LeadOptions;
    canAssign: boolean;
    /** Available listings, as {value: id, label}. */
    propertyChoices?: Option[];
}) {
    const [status, setStatus] = useState<string>('new');
    const editing = lead !== null;
    const campaignOptions = options.campaigns.filter(
        (c) => c.active || c.value === String(lead?.campaign?.id),
    );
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
                        {editing ? `Edit ${lead.name}` : 'Add lead'}
                    </SheetTitle>
                    <SheetDescription className="text-sm text-ink-muted">
                        {editing
                            ? 'Changes are saved to the lead and noted in its activity.'
                            : 'Name, mobile number and source are required. Everything else can be added later.'}
                    </SheetDescription>
                </SheetHeader>

                <Form
                    key={`${lead?.id ?? 'new'}-${open ? 'open' : 'closed'}`}
                    {...(editing ? update.form(lead.id) : store.form())}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                    className="flex flex-col"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-x-4 gap-y-4 px-6 py-5 sm:grid-cols-2">
                                <Field
                                    label="Lead name"
                                    htmlFor="lead-name"
                                    error={errors.name}
                                    className="sm:col-span-2"
                                >
                                    <Input
                                        id="lead-name"
                                        name="name"
                                        required
                                        autoFocus
                                        autoComplete="off"
                                        defaultValue={lead?.name ?? ''}
                                        aria-invalid={
                                            errors.name ? true : undefined
                                        }
                                    />
                                </Field>

                                <PhoneInput
                                    label="Mobile number"
                                    name="mobile"
                                    required
                                    defaultValue={lead?.mobile}
                                    error={errors.mobile}
                                />

                                <Field
                                    label="Email"
                                    htmlFor="lead-email"
                                    error={errors.email}
                                    optional
                                >
                                    <Input
                                        id="lead-email"
                                        name="email"
                                        type="email"
                                        autoComplete="off"
                                        defaultValue={lead?.email ?? ''}
                                    />
                                </Field>

                                <ProjectSelect
                                    value={lead?.project}
                                    editing={editing}
                                    error={errors.project_id}
                                    className="sm:col-span-2"
                                />

                                {propertyChoices.length > 0 && (
                                    <Field
                                        label="Listing they asked about"
                                        htmlFor="lead-listing"
                                        error={errors.property_id}
                                        hint="Choosing a listing fills in the interest, category and location if they are empty."
                                        optional
                                        className="sm:col-span-2"
                                    >
                                        <SelectInput
                                            id="lead-listing"
                                            name="property_id"
                                            options={propertyChoices}
                                            placeholder="Not one of our listings"
                                            defaultValue={
                                                lead?.property
                                                    ? String(lead.property.id)
                                                    : ''
                                            }
                                        />
                                    </Field>
                                )}

                                <Field
                                    label="Interested in"
                                    htmlFor="lead-property"
                                    error={errors.interested_property}
                                    optional
                                    className="sm:col-span-2"
                                >
                                    <Input
                                        id="lead-property"
                                        name="interested_property"
                                        placeholder="3 BHK, Skyline Heights"
                                        defaultValue={
                                            lead?.interestedProperty ?? ''
                                        }
                                    />
                                </Field>

                                <Field
                                    label="Property category"
                                    htmlFor="lead-category"
                                    error={errors.property_category}
                                    optional
                                >
                                    <SelectInput
                                        id="lead-category"
                                        name="property_category"
                                        options={options.categories}
                                        placeholder="Not specified"
                                        defaultValue={
                                            lead?.category?.value ?? ''
                                        }
                                    />
                                </Field>

                                <Field
                                    label="Preferred location"
                                    htmlFor="lead-location"
                                    error={errors.preferred_location}
                                    optional
                                >
                                    <Input
                                        id="lead-location"
                                        name="preferred_location"
                                        placeholder="Andheri West"
                                        defaultValue={
                                            lead?.preferredLocation ?? ''
                                        }
                                    />
                                </Field>

                                <MoneyInput
                                    label="Budget from"
                                    name="budget_from"
                                    optional
                                    defaultValue={lead?.budgetFrom ?? null}
                                    error={errors.budget_from}
                                />
                                <MoneyInput
                                    label="Budget to"
                                    name="budget_to"
                                    optional
                                    defaultValue={lead?.budgetTo ?? null}
                                    error={errors.budget_to}
                                />

                                <Field
                                    label="Lead source"
                                    htmlFor="lead-source"
                                    error={errors.source}
                                >
                                    <SelectInput
                                        id="lead-source"
                                        name="source"
                                        required
                                        options={options.sources}
                                        placeholder="Choose a source"
                                        defaultValue={lead?.source.value ?? ''}
                                        invalid={Boolean(errors.source)}
                                    />
                                </Field>

                                {campaignOptions.length > 0 && (
                                    <Field
                                        label="Campaign"
                                        htmlFor="lead-campaign"
                                        error={errors.campaign_id}
                                        hint="Picking one sets the source to the campaign's."
                                        optional
                                    >
                                        <SelectInput
                                            id="lead-campaign"
                                            name="campaign_id"
                                            options={campaignOptions}
                                            placeholder="Not from a campaign"
                                            defaultValue={
                                                lead?.campaign
                                                    ? String(lead.campaign.id)
                                                    : ''
                                            }
                                            onChange={(e) => {
                                                const chosen =
                                                    options.campaigns.find(
                                                        (c) =>
                                                            c.value ===
                                                            e.target.value,
                                                    );
                                                const source =
                                                    e.target.form?.elements.namedItem(
                                                        'source',
                                                    );

                                                if (
                                                    chosen &&
                                                    source instanceof
                                                        HTMLSelectElement
                                                ) {
                                                    source.value =
                                                        chosen.source;
                                                }
                                            }}
                                        />
                                    </Field>
                                )}

                                {canAssign ? (
                                    <Field
                                        label="Assigned sales agent"
                                        htmlFor="lead-agent"
                                        error={errors.assigned_to}
                                    >
                                        <SelectInput
                                            id="lead-agent"
                                            name="assigned_to"
                                            options={teamOptions}
                                            placeholder="Unassigned"
                                            defaultValue={
                                                lead?.assignee
                                                    ? String(lead.assignee.id)
                                                    : ''
                                            }
                                        />
                                    </Field>
                                ) : (
                                    !editing && (
                                        <p className="self-end pb-2 text-xs text-ink-muted">
                                            New leads you add are assigned to
                                            you.
                                        </p>
                                    )
                                )}

                                {!editing && (
                                    <Field
                                        label="Status"
                                        htmlFor="lead-status"
                                        error={errors.status}
                                    >
                                        <SelectInput
                                            id="lead-status"
                                            name="status"
                                            options={options.statuses}
                                            value={status}
                                            onChange={(e) =>
                                                setStatus(e.target.value)
                                            }
                                        />
                                    </Field>
                                )}

                                {!editing && status === 'lost' && (
                                    <Field
                                        label="Reason lost"
                                        htmlFor="lead-lost-reason"
                                        error={errors.lost_reason}
                                    >
                                        <Input
                                            id="lead-lost-reason"
                                            name="lost_reason"
                                            placeholder="Bought elsewhere"
                                        />
                                    </Field>
                                )}

                                <Field
                                    label="Next follow-up"
                                    htmlFor="lead-followup"
                                    error={errors.next_follow_up_at}
                                    optional
                                    className={
                                        !editing && status === 'lost'
                                            ? 'sm:col-span-2'
                                            : undefined
                                    }
                                >
                                    <Input
                                        id="lead-followup"
                                        name="next_follow_up_at"
                                        type="datetime-local"
                                        defaultValue={toDateTimeLocal(
                                            lead?.nextFollowUpAt ?? null,
                                        )}
                                    />
                                </Field>

                                <Field
                                    label="Notes"
                                    htmlFor="lead-notes"
                                    error={errors.notes}
                                    optional
                                    className="sm:col-span-2"
                                >
                                    <TextArea
                                        id="lead-notes"
                                        name="notes"
                                        rows={4}
                                        placeholder="Requirements, family size, loan status, preferred floors"
                                        defaultValue={lead?.notes ?? ''}
                                    />
                                </Field>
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
                                    {editing ? 'Save changes' : 'Add lead'}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </SheetContent>
        </Sheet>
    );
}
