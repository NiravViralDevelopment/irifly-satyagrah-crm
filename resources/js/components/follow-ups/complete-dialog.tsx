import { useState } from 'react';
import { typeWord } from '@/components/follow-ups/follow-up-row';
import { WhenField } from '@/components/follow-ups/when-field';
import { FormDialog } from '@/components/platform/form-sheet';
import { Field, SelectInput, TextArea } from '@/design-system';
import { NEEDS_ANOTHER, quickTimes } from '@/lib/follow-ups';
import { complete } from '@/routes/followups';
import type { FollowUp, FollowUpOptions } from '@/types/crm';

/** Record what happened, and plan the next follow-up in the same step. */
export function CompleteDialog({
    followUp,
    options,
    onOpenChange,
}: {
    followUp: FollowUp;
    options: FollowUpOptions;
    onOpenChange: (open: boolean) => void;
}) {
    const [outcome, setOutcome] = useState('');
    const [planNext, setPlanNext] = useState(false);
    const [touched, setTouched] = useState(false);
    const [when, setWhen] = useState(quickTimes()[2].value);
    const showNext = touched ? planNext : NEEDS_ANOTHER.includes(outcome);

    return (
        <FormDialog
            open
            onOpenChange={onOpenChange}
            title={`Done: ${typeWord(followUp.type)} with ${followUp.subject?.name ?? 'them'}`}
            description="Saved to their timeline. Plan the next one now so nobody is forgotten."
            form={complete.form(followUp.id)}
            submitLabel={showNext ? 'Save and plan next' : 'Mark as done'}
            formKey={followUp.id}
        >
            {({ errors }) => (
                <>
                    <Field
                        label="Outcome"
                        htmlFor="fd-outcome"
                        error={errors.outcome}
                        optional
                    >
                        <SelectInput
                            id="fd-outcome"
                            name="outcome"
                            placeholder="Choose what happened"
                            value={outcome}
                            onChange={(e) => setOutcome(e.target.value)}
                            options={options.outcomes}
                        />
                    </Field>
                    <Field
                        label="What happened"
                        htmlFor="fd-result"
                        error={errors.result}
                        optional
                    >
                        <TextArea
                            id="fd-result"
                            name="result"
                            rows={3}
                            maxLength={2000}
                            placeholder="Wants to visit on Sunday with family"
                        />
                    </Field>
                    <label className="flex items-center gap-2 text-sm text-ink">
                        <input
                            type="checkbox"
                            className="size-4 accent-tide"
                            checked={showNext}
                            onChange={(e) => {
                                setTouched(true);
                                setPlanNext(e.target.checked);
                            }}
                        />
                        Plan the next follow-up
                    </label>
                    {showNext && (
                        <div className="flex flex-col gap-4 rounded-md border border-line p-3">
                            <WhenField
                                id="fd-next"
                                name="next_due_at"
                                label="Next follow-up"
                                value={when}
                                onChange={setWhen}
                                error={errors.next_due_at}
                            />
                            <Field
                                label="How"
                                htmlFor="fd-next-type"
                                error={errors.next_type}
                            >
                                <SelectInput
                                    id="fd-next-type"
                                    name="next_type"
                                    defaultValue={followUp.type.value}
                                    options={options.types}
                                />
                            </Field>
                        </div>
                    )}
                </>
            )}
        </FormDialog>
    );
}
