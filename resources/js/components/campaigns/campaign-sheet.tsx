import { FormSheet } from '@/components/platform/form-sheet';
import { ToggleField } from '@/components/platform/toggle-field';
import { Input } from '@/components/ui/input';
import { Field, MoneyInput, SelectInput, TextArea } from '@/design-system';
import { store, update } from '@/routes/campaigns';
import type { Campaign, Option } from '@/types/crm';

/** Add or edit a marketing campaign and what was spent on it. */
export function CampaignSheet({
    open,
    onClose,
    campaign = null,
    sources,
    projects,
    telephony = false,
}: {
    open: boolean;
    onClose: () => void;
    campaign?: Campaign | null;
    sources: Option[];
    projects: Option[];
    /** Whether the group calls through the CRM, so a tracking number is useful. */
    telephony?: boolean;
}) {
    const editing = campaign !== null;

    return (
        <FormSheet
            open={open}
            onOpenChange={(next) => !next && onClose()}
            title={editing ? `Edit ${campaign.name}` : 'Add a campaign'}
            description="Leads from the campaign's link are tagged with it. Update the spend as it grows to keep the cost per lead right."
            form={editing ? update.form(campaign.id) : store.form()}
            submitLabel={editing ? 'Save campaign' : 'Add campaign'}
            formKey={campaign?.id ?? 'new'}
        >
            {({ errors }) => (
                <>
                    <Field label="Name" htmlFor="c-name" error={errors.name}>
                        <Input
                            id="c-name"
                            name="name"
                            required
                            maxLength={120}
                            defaultValue={campaign?.name ?? ''}
                            placeholder="Diwali offer, Facebook"
                            aria-invalid={errors.name ? true : undefined}
                        />
                    </Field>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Runs on"
                            htmlFor="c-source"
                            error={errors.source}
                        >
                            <SelectInput
                                id="c-source"
                                name="source"
                                required
                                options={sources}
                                placeholder="Choose a source"
                                defaultValue={campaign?.source.value ?? ''}
                                invalid={Boolean(errors.source)}
                            />
                        </Field>
                        <MoneyInput
                            label="Spent so far"
                            name="spend"
                            defaultValue={campaign?.spend ?? null}
                            error={errors.spend}
                            optional
                        />
                    </div>

                    {projects.length > 0 && (
                        <Field
                            label="Project"
                            htmlFor="c-project"
                            error={errors.project_id}
                            hint="Web enquiries from the campaign join this project."
                            optional
                        >
                            <SelectInput
                                id="c-project"
                                name="project_id"
                                options={projects}
                                placeholder="The whole group"
                                defaultValue={
                                    campaign?.project
                                        ? String(campaign.project.id)
                                        : ''
                                }
                            />
                        </Field>
                    )}

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Starts"
                            htmlFor="c-starts"
                            error={errors.starts_on}
                            optional
                        >
                            <Input
                                id="c-starts"
                                name="starts_on"
                                type="date"
                                defaultValue={campaign?.startsOn ?? ''}
                            />
                        </Field>
                        <Field
                            label="Ends"
                            htmlFor="c-ends"
                            error={errors.ends_on}
                            optional
                        >
                            <Input
                                id="c-ends"
                                name="ends_on"
                                type="date"
                                defaultValue={campaign?.endsOn ?? ''}
                            />
                        </Field>
                    </div>

                    {telephony && (
                        <Field
                            label="Tracking phone number"
                            htmlFor="c-phone"
                            error={errors.phone_number}
                            hint="An extra ExoPhone used only in this campaign's ads. Callers to it are tagged with this campaign and its source, and the salesperson hears the campaign's name before the call is put through."
                            optional
                        >
                            <Input
                                id="c-phone"
                                name="phone_number"
                                type="tel"
                                inputMode="tel"
                                maxLength={20}
                                defaultValue={campaign?.phoneNumber ?? ''}
                                placeholder="080 4718 2345"
                                autoComplete="off"
                                aria-invalid={
                                    errors.phone_number ? true : undefined
                                }
                            />
                        </Field>
                    )}

                    <Field
                        label="Link code"
                        htmlFor="c-code"
                        error={errors.code}
                        hint="Goes at the end of the enquiry link and matches utm_campaign. Left blank, it is made from the name."
                        optional
                    >
                        <Input
                            id="c-code"
                            name="code"
                            maxLength={40}
                            defaultValue={campaign?.code ?? ''}
                            placeholder="diwali-facebook"
                            autoComplete="off"
                            spellCheck={false}
                        />
                    </Field>

                    <Field
                        label="Notes"
                        htmlFor="c-notes"
                        error={errors.notes}
                        optional
                    >
                        <TextArea
                            id="c-notes"
                            name="notes"
                            rows={3}
                            maxLength={2000}
                            defaultValue={campaign?.notes ?? ''}
                            placeholder="Audience, agency, creative used"
                        />
                    </Field>

                    <ToggleField
                        name="is_active"
                        label="Running"
                        hint="Switched off, the campaign leaves the lead form and its link stops tagging leads. Its numbers stay."
                        defaultChecked={campaign?.isActive ?? true}
                    />
                </>
            )}
        </FormSheet>
    );
}
