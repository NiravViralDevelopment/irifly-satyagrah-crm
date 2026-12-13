import { useState } from 'react';
import { FormDialog } from '@/components/platform/form-sheet';
import { ToggleField } from '@/components/platform/toggle-field';
import { Field, TextArea } from '@/design-system';
import { cn } from '@/lib/utils';
import { close, complete } from '@/routes/sitevisits';
import type { SiteVisit, SiteVisitOptions } from '@/types/crm';

const followUpHint: Record<string, string> = {
    hot: 'Tomorrow at 11 am, unless a call is already planned.',
    warm: 'In 3 days at 11 am, unless a call is already planned.',
    cold: 'In a week at 11 am, unless a call is already planned.',
};

/** They came: how keen were they, and what did they say. */
export function VisitedDialog({
    visit,
    options,
    onOpenChange,
}: {
    visit: SiteVisit;
    options: SiteVisitOptions;
    onOpenChange: (open: boolean) => void;
}) {
    const [interest, setInterest] = useState('');
    const lead = visit.subject?.kind === 'lead';

    return (
        <FormDialog
            open
            onOpenChange={onOpenChange}
            title={`How did ${visit.subject?.name ?? 'the visit'} go?`}
            description={
                lead
                    ? 'Saved to their timeline. A lead not yet at the site visit stage moves there.'
                    : 'Saved to their timeline.'
            }
            form={complete.form(visit.id)}
            submitLabel="Save visit"
            formKey={visit.id}
        >
            {({ errors }) => (
                <>
                    <fieldset className="flex flex-col gap-1.5">
                        <legend className="mb-1.5 text-xs font-medium text-ink-muted">
                            How interested were they
                        </legend>
                        <div className="grid grid-cols-2 gap-2">
                            {options.interests.map((o) => (
                                <label
                                    key={o.value}
                                    className={cn(
                                        'flex cursor-pointer items-center gap-2 rounded-md border px-3 py-2 text-sm',
                                        interest === o.value
                                            ? 'border-tide bg-tide-soft text-tide-ink'
                                            : 'border-line-strong text-ink hover:bg-surface-sunken',
                                    )}
                                >
                                    <input
                                        type="radio"
                                        name="interest"
                                        value={o.value}
                                        checked={interest === o.value}
                                        onChange={() => setInterest(o.value)}
                                        className="size-4 accent-tide"
                                    />
                                    {o.label}
                                </label>
                            ))}
                        </div>
                        {errors.interest && (
                            <p className="text-xs text-coral-ink" role="alert">
                                {errors.interest}
                            </p>
                        )}
                    </fieldset>
                    <Field
                        label="What they said"
                        htmlFor="sv-feedback"
                        error={errors.feedback}
                        optional
                    >
                        <TextArea
                            id="sv-feedback"
                            name="feedback"
                            rows={3}
                            maxLength={2000}
                            placeholder="Liked the 12th floor; wants a better price on parking"
                        />
                    </Field>
                    {interest !== 'not_interested' && (
                        <ToggleField
                            name="plan_follow_up"
                            label="Plan a follow-up call"
                            hint={
                                followUpHint[interest] ??
                                'Planned from how interested they were, unless a call is already planned.'
                            }
                            defaultChecked
                        />
                    )}
                </>
            )}
        </FormDialog>
    );
}

/** They did not turn up, or the visit is called off. */
export function CloseVisitDialog({
    visit,
    status,
    onOpenChange,
}: {
    visit: SiteVisit;
    status: 'no_show' | 'cancelled';
    onOpenChange: (open: boolean) => void;
}) {
    const noShow = status === 'no_show';

    return (
        <FormDialog
            open
            onOpenChange={onOpenChange}
            title={
                noShow
                    ? `${visit.subject?.name ?? 'They'} did not come?`
                    : 'Cancel this site visit?'
            }
            description={
                noShow
                    ? 'Saved to their timeline. Schedule another visit or a follow-up call next.'
                    : 'It moves to the missed list. Their timeline keeps the history.'
            }
            form={close.form(visit.id)}
            submitLabel={noShow ? 'Mark as did not come' : 'Cancel visit'}
            destructive={!noShow}
            formKey={`${visit.id}-${status}`}
        >
            {({ errors }) => (
                <>
                    <input type="hidden" name="status" value={status} />
                    <Field
                        label={noShow ? 'What happened' : 'Reason'}
                        htmlFor="sv-reason"
                        error={errors.reason ?? errors.status}
                        optional
                    >
                        <TextArea
                            id="sv-reason"
                            name="reason"
                            rows={2}
                            maxLength={200}
                            placeholder={
                                noShow
                                    ? 'Phone switched off; will call tomorrow'
                                    : 'Family visiting next month instead'
                            }
                        />
                    </Field>
                </>
            )}
        </FormDialog>
    );
}
