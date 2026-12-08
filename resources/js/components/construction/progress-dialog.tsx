import { useState } from 'react';
import { FormDialog } from '@/components/platform/form-sheet';
import { Input } from '@/components/ui/input';
import { Field, TextArea } from '@/design-system';
import { report } from '@/routes/construction/milestones';
import type { Milestone } from '@/types/crm';

/** Report how far a stage has got, as at a date. */
export function ProgressDialog({
    milestone,
    onClose,
}: {
    milestone: Milestone | null;
    onClose: () => void;
}) {
    const [progress, setProgress] = useState(milestone?.progress ?? 0);
    const today = new Date().toISOString().slice(0, 10);

    if (!milestone) {
        return null;
    }

    return (
        <FormDialog
            open
            onOpenChange={(next) => !next && onClose()}
            title={`Progress on ${milestone.name}`}
            description="Each report is kept, so the stage has a history of how it moved."
            form={report.form(milestone.id)}
            submitLabel="Save progress"
            formKey={`progress-${milestone.id}`}
        >
            {({ errors }) => (
                <>
                    <Field
                        label="Done so far"
                        htmlFor="p-progress"
                        error={errors.progress}
                    >
                        <div className="flex items-center gap-3">
                            <input
                                id="p-progress"
                                name="progress"
                                type="range"
                                min={0}
                                max={100}
                                step={5}
                                value={progress}
                                onChange={(e) =>
                                    setProgress(Number(e.target.value))
                                }
                                className="h-2 flex-1 cursor-pointer appearance-none rounded-full bg-surface-sunken accent-tide"
                            />
                            <span className="w-12 text-right text-sm font-semibold text-ink tabular-nums">
                                {progress}%
                            </span>
                        </div>
                    </Field>

                    {progress >= 100 && (
                        <p className="rounded-md bg-shoal-soft px-3 py-2 text-[13px] text-shoal-ink">
                            At 100% the stage is marked done, and today becomes
                            its actual end date if it has none.
                        </p>
                    )}

                    <Field
                        label="As at"
                        htmlFor="p-date"
                        error={errors.reported_on}
                    >
                        <Input
                            id="p-date"
                            name="reported_on"
                            type="date"
                            required
                            max={today}
                            defaultValue={today}
                            aria-invalid={errors.reported_on ? true : undefined}
                        />
                    </Field>

                    <Field
                        label="Note"
                        htmlFor="p-note"
                        error={errors.note}
                        optional
                    >
                        <TextArea
                            id="p-note"
                            name="note"
                            rows={2}
                            maxLength={1000}
                            placeholder="Second lift poured, curing until Friday."
                        />
                    </Field>
                </>
            )}
        </FormDialog>
    );
}
