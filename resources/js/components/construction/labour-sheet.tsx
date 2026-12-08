import { useState } from 'react';
import { FormSheet } from '@/components/platform/form-sheet';
import { Input } from '@/components/ui/input';
import { Field, MoneyInput, SelectInput } from '@/design-system';
import { formatINR } from '@/lib/format';
import { store, update } from '@/routes/construction/labour';
import type { LabourEntry, Option } from '@/types/crm';

const digits = (v: string) => Number(v.replace(/[^\d]/g, '') || 0);

/** Record a day's labour on site. */
export function LabourSheet({
    open,
    onClose,
    entry = null,
    projects,
    contractors,
    milestones,
    defaultProjectId,
}: {
    open: boolean;
    onClose: () => void;
    entry?: LabourEntry | null;
    projects: Option[];
    contractors: Option[];
    milestones: Option[];
    defaultProjectId: number | null;
}) {
    const editing = entry !== null;
    const [skilled, setSkilled] = useState(String(entry?.skilled ?? ''));
    const [unskilled, setUnskilled] = useState(String(entry?.unskilled ?? ''));
    const [skilledRate, setSkilledRate] = useState<number | null>(
        entry?.skilledRate ?? null,
    );
    const [unskilledRate, setUnskilledRate] = useState<number | null>(
        entry?.unskilledRate ?? null,
    );
    const today = new Date().toISOString().slice(0, 10);

    const cost =
        digits(skilled) * (skilledRate ?? 0) +
        digits(unskilled) * (unskilledRate ?? 0);

    return (
        <FormSheet
            open={open}
            onOpenChange={(next) => !next && onClose()}
            title={editing ? 'Edit the day' : "Record a day's labour"}
            description="How many hands worked, and what each was paid for the day."
            form={editing ? update.form(entry.id) : store.form()}
            submitLabel={editing ? 'Save' : 'Record labour'}
            formKey={entry?.id ?? 'new'}
        >
            {({ errors }) => (
                <>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Project"
                            htmlFor="l-project"
                            error={errors.project_id}
                        >
                            <SelectInput
                                id="l-project"
                                name="project_id"
                                required
                                options={projects}
                                placeholder="Choose a project…"
                                defaultValue={
                                    entry?.project
                                        ? String(entry.project.id)
                                        : defaultProjectId
                                          ? String(defaultProjectId)
                                          : ''
                                }
                                invalid={Boolean(errors.project_id)}
                            />
                        </Field>
                        <Field
                            label="Day"
                            htmlFor="l-date"
                            error={errors.worked_on}
                        >
                            <Input
                                id="l-date"
                                name="worked_on"
                                type="date"
                                required
                                max={today}
                                defaultValue={entry?.workedOn ?? today}
                                aria-invalid={
                                    errors.worked_on ? true : undefined
                                }
                            />
                        </Field>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Contractor"
                            htmlFor="l-contractor"
                            error={errors.contractor_id}
                            optional
                        >
                            <SelectInput
                                id="l-contractor"
                                name="contractor_id"
                                options={contractors}
                                placeholder="Direct labour"
                                defaultValue={
                                    entry?.contractor
                                        ? String(entry.contractor.id)
                                        : ''
                                }
                                invalid={Boolean(errors.contractor_id)}
                            />
                        </Field>
                        <Field
                            label="Stage"
                            htmlFor="l-milestone"
                            error={errors.milestone_id}
                            optional
                        >
                            <SelectInput
                                id="l-milestone"
                                name="milestone_id"
                                options={milestones}
                                placeholder="Not tied to a stage"
                                defaultValue={
                                    entry?.milestone
                                        ? String(entry.milestone.id)
                                        : ''
                                }
                                invalid={Boolean(errors.milestone_id)}
                            />
                        </Field>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Skilled hands"
                            htmlFor="l-skilled"
                            error={errors.skilled}
                            optional
                        >
                            <Input
                                id="l-skilled"
                                name="skilled"
                                type="number"
                                min={0}
                                max={5000}
                                value={skilled}
                                onChange={(e) => setSkilled(e.target.value)}
                                className="tabular-nums"
                            />
                        </Field>
                        <MoneyInput
                            label="Skilled day rate"
                            name="skilled_rate"
                            optional
                            defaultValue={entry?.skilledRate ?? null}
                            error={errors.skilled_rate}
                            onValueChange={setSkilledRate}
                        />
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Unskilled hands"
                            htmlFor="l-unskilled"
                            error={errors.unskilled}
                            optional
                        >
                            <Input
                                id="l-unskilled"
                                name="unskilled"
                                type="number"
                                min={0}
                                max={5000}
                                value={unskilled}
                                onChange={(e) => setUnskilled(e.target.value)}
                                className="tabular-nums"
                            />
                        </Field>
                        <MoneyInput
                            label="Unskilled day rate"
                            name="unskilled_rate"
                            optional
                            defaultValue={entry?.unskilledRate ?? null}
                            error={errors.unskilled_rate}
                            onValueChange={setUnskilledRate}
                        />
                    </div>

                    <p className="rounded-md bg-surface-sunken px-3 py-2 text-sm text-ink">
                        The day comes to{' '}
                        <span className="font-semibold tabular-nums">
                            {formatINR(cost)}
                        </span>
                    </p>

                    <Field
                        label="Note"
                        htmlFor="l-notes"
                        error={errors.notes}
                        optional
                    >
                        <Input
                            id="l-notes"
                            name="notes"
                            maxLength={255}
                            defaultValue={entry?.notes ?? ''}
                            placeholder="Rain stopped work after lunch."
                        />
                    </Field>
                </>
            )}
        </FormSheet>
    );
}
