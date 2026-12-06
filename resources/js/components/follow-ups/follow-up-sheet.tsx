import { useState } from 'react';
import { WhenField } from '@/components/follow-ups/when-field';
import { SubjectPicker } from '@/components/follow-ups/subject-picker';
import { FormSheet } from '@/components/platform/form-sheet';
import { Field, SelectInput, TextArea } from '@/design-system';
import { toDateTimeLocal } from '@/lib/format';
import { quickTimes } from '@/lib/follow-ups';
import { store, update } from '@/routes/followups';
import type {
    Agent,
    FollowUp,
    FollowUpOptions,
    FollowUpSubject,
} from '@/types/crm';

/**
 * Plan a follow-up, or move one. From a lead, customer or inquiry page the
 * person is fixed; from the Follow-ups page you search for them.
 */
export function FollowUpSheet({
    open,
    onOpenChange,
    followUp = null,
    subject = null,
    team,
    canAssign,
    options,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    followUp?: FollowUp | null;
    subject?: FollowUpSubject | null;
    team: Agent[];
    canAssign: boolean;
    options: FollowUpOptions;
}) {
    const editing = followUp !== null;
    const [chosen, setChosen] = useState<FollowUpSubject | null>(subject);
    const [when, setWhen] = useState(
        editing ? toDateTimeLocal(followUp.dueAt) : quickTimes()[2].value,
    );
    const fixed = editing ? followUp.subject : subject;

    return (
        <FormSheet
            open={open}
            onOpenChange={onOpenChange}
            title={editing ? 'Change follow-up' : 'Schedule follow-up'}
            description={
                fixed
                    ? `With ${fixed.name}, ${fixed.label.toLowerCase()}.`
                    : 'Pick who, when and how. It shows on their timeline and in the morning email.'
            }
            form={editing ? update.form(followUp.id) : store.form()}
            submitLabel={editing ? 'Save follow-up' : 'Schedule follow-up'}
            formKey={
                followUp?.id ??
                `new-${subject?.kind ?? ''}-${subject?.id ?? ''}`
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
                                error={errors.subject_id ?? errors.subject_type}
                            />
                        ))}
                    <Field label="How" htmlFor="fu-type" error={errors.type}>
                        <SelectInput
                            id="fu-type"
                            name="type"
                            defaultValue={followUp?.type.value ?? 'call'}
                            options={options.types}
                        />
                    </Field>
                    <WhenField
                        id="fu-when"
                        name="due_at"
                        label="When"
                        value={when}
                        onChange={setWhen}
                        error={errors.due_at}
                    />
                    {canAssign && (
                        <Field
                            label="Who follows up"
                            htmlFor="fu-assignee"
                            error={errors.assigned_to}
                            hint={
                                editing
                                    ? undefined
                                    : 'Leave empty for the person who looks after them.'
                            }
                        >
                            <SelectInput
                                id="fu-assignee"
                                name="assigned_to"
                                placeholder="Their usual person"
                                defaultValue={
                                    followUp?.assignee
                                        ? String(followUp.assignee.id)
                                        : ''
                                }
                                options={team.map((t) => ({
                                    value: String(t.id),
                                    label: t.name,
                                }))}
                            />
                        </Field>
                    )}
                    <Field
                        label="What to talk about"
                        htmlFor="fu-notes"
                        error={errors.notes}
                        optional
                    >
                        <TextArea
                            id="fu-notes"
                            name="notes"
                            rows={3}
                            maxLength={2000}
                            defaultValue={followUp?.notes ?? ''}
                            placeholder="Share the price list for 3 BHK"
                        />
                    </Field>
                </>
            )}
        </FormSheet>
    );
}
