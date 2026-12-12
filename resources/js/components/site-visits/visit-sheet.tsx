import { useState } from 'react';
import { SubjectPicker } from '@/components/follow-ups/subject-picker';
import { WhenField } from '@/components/follow-ups/when-field';
import { FormSheet } from '@/components/platform/form-sheet';
import { Input } from '@/components/ui/input';
import { Field, SelectInput, TextArea } from '@/design-system';
import { toDateTimeLocal } from '@/lib/format';
import { quickTimes } from '@/lib/follow-ups';
import { lookup, properties, store, update } from '@/routes/sitevisits';
import type { Agent, FollowUpSubject, SiteVisit } from '@/types/crm';

/**
 * Plan a site visit, or move one. From a lead or customer page the visitor is
 * fixed; from the Site visits page you search for them.
 */
export function VisitSheet({
    open,
    onOpenChange,
    visit = null,
    subject = null,
    team,
    canAssign,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    visit?: SiteVisit | null;
    subject?: FollowUpSubject | null;
    team: Agent[];
    canAssign: boolean;
}) {
    const editing = visit !== null;
    const [chosen, setChosen] = useState<FollowUpSubject | null>(subject);
    const [listing, setListing] = useState<FollowUpSubject | null>(
        visit?.property
            ? {
                  kind: 'property',
                  id: visit.property.id,
                  name: visit.property.name,
                  mobile: null,
                  label: `Listing ${visit.property.reference}`,
              }
            : null,
    );
    const [when, setWhen] = useState(
        editing ? toDateTimeLocal(visit.scheduledAt) : quickTimes()[2].value,
    );
    const fixed = editing ? visit.subject : subject;

    return (
        <FormSheet
            open={open}
            onOpenChange={onOpenChange}
            title={editing ? 'Change site visit' : 'Schedule a site visit'}
            description={
                fixed
                    ? `For ${fixed.name}, ${fixed.label.toLowerCase()}.`
                    : 'Who is coming, when, and what they will see. It shows on their timeline.'
            }
            form={editing ? update.form(visit.id) : store.form()}
            submitLabel={editing ? 'Save visit' : 'Schedule visit'}
            formKey={
                visit?.id ?? `new-${subject?.kind ?? ''}-${subject?.id ?? ''}`
            }
        >
            {({ errors }) => (
                <>
                    {!editing &&
                        (subject ? (
                            <>
                                <input
                                    type="hidden"
                                    name="subject_type"
                                    value={subject.kind}
                                />
                                <input
                                    type="hidden"
                                    name="subject_id"
                                    value={subject.id}
                                />
                            </>
                        ) : (
                            <SubjectPicker
                                value={chosen}
                                onChange={setChosen}
                                lookupUrl={lookup().url}
                                label="Who is visiting"
                                emptyHint="No lead or customer matches. Add them as a lead first."
                                error={errors.subject_id ?? errors.subject_type}
                                inputId="sv-subject"
                            />
                        ))}
                    <WhenField
                        id="sv-when"
                        name="scheduled_at"
                        label="When"
                        value={when}
                        onChange={setWhen}
                        error={errors.scheduled_at}
                    />
                    <SubjectPicker
                        value={listing}
                        onChange={setListing}
                        lookupUrl={properties().url}
                        label="Unit or listing to show"
                        placeholder="Unit name or listing number"
                        emptyHint="No listing matches. Leave it empty to visit the project."
                        typeName="property_kind"
                        idName="property_id"
                        error={errors.property_id}
                        inputId="sv-property"
                        optional
                    />
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="People coming"
                            htmlFor="sv-visitors"
                            error={errors.visitors}
                            optional
                        >
                            <Input
                                id="sv-visitors"
                                name="visitors"
                                type="number"
                                min={1}
                                max={50}
                                inputMode="numeric"
                                defaultValue={visit?.visitors ?? ''}
                                placeholder="2"
                            />
                        </Field>
                        {canAssign && (
                            <Field
                                label="Who takes them"
                                htmlFor="sv-assignee"
                                error={errors.assigned_to}
                            >
                                <SelectInput
                                    id="sv-assignee"
                                    name="assigned_to"
                                    placeholder="Their usual person"
                                    defaultValue={
                                        visit?.assignee
                                            ? String(visit.assignee.id)
                                            : ''
                                    }
                                    options={team.map((t) => ({
                                        value: String(t.id),
                                        label: t.name,
                                    }))}
                                />
                            </Field>
                        )}
                    </div>
                    <label className="flex items-center gap-2 text-sm text-ink">
                        <input type="hidden" name="pickup" value="0" />
                        <input
                            type="checkbox"
                            name="pickup"
                            value="1"
                            className="size-4 accent-tide"
                            defaultChecked={visit?.pickup ?? false}
                        />
                        We arrange their pickup
                    </label>
                    <Field
                        label="Notes for the visit"
                        htmlFor="sv-notes"
                        error={errors.notes}
                        optional
                    >
                        <TextArea
                            id="sv-notes"
                            name="notes"
                            rows={3}
                            maxLength={2000}
                            defaultValue={visit?.notes ?? ''}
                            placeholder="Show the 3 BHK sample flat and the east-facing units"
                        />
                    </Field>
                </>
            )}
        </FormSheet>
    );
}
