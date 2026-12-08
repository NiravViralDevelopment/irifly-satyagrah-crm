import { FormSheet } from '@/components/platform/form-sheet';
import { Input } from '@/components/ui/input';
import { Field, SelectInput, TextArea } from '@/design-system';
import { store, update } from '@/routes/construction/inspections';
import type {
    ConstructionOptions,
    Option,
    QualityInspection,
} from '@/types/crm';

/** Record a quality check on finished work. */
export function InspectionSheet({
    open,
    onClose,
    inspection = null,
    projects,
    milestones,
    options,
    defaultProjectId,
}: {
    open: boolean;
    onClose: () => void;
    inspection?: QualityInspection | null;
    projects: Option[];
    milestones: Option[];
    options: ConstructionOptions;
    defaultProjectId: number | null;
}) {
    const editing = inspection !== null;
    const today = new Date().toISOString().slice(0, 10);

    return (
        <FormSheet
            open={open}
            onOpenChange={(next) => !next && onClose()}
            title={editing ? 'Edit the check' : 'Record a quality check'}
            form={editing ? update.form(inspection.id) : store.form()}
            submitLabel={editing ? 'Save check' : 'Record check'}
            formKey={inspection?.id ?? 'new'}
        >
            {({ errors }) => (
                <>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Project"
                            htmlFor="q-project"
                            error={errors.project_id}
                        >
                            <SelectInput
                                id="q-project"
                                name="project_id"
                                required
                                options={projects}
                                placeholder="Choose a project…"
                                defaultValue={
                                    inspection?.project
                                        ? String(inspection.project.id)
                                        : defaultProjectId
                                          ? String(defaultProjectId)
                                          : ''
                                }
                                invalid={Boolean(errors.project_id)}
                            />
                        </Field>
                        <Field
                            label="Stage"
                            htmlFor="q-milestone"
                            error={errors.milestone_id}
                            optional
                        >
                            <SelectInput
                                id="q-milestone"
                                name="milestone_id"
                                options={milestones}
                                placeholder="Not tied to a stage"
                                defaultValue={
                                    inspection?.milestone
                                        ? String(inspection.milestone.id)
                                        : ''
                                }
                                invalid={Boolean(errors.milestone_id)}
                            />
                        </Field>
                    </div>

                    <Field
                        label="What was checked"
                        htmlFor="q-title"
                        error={errors.title}
                    >
                        <Input
                            id="q-title"
                            name="title"
                            required
                            maxLength={160}
                            defaultValue={inspection?.title ?? ''}
                            placeholder="Slab reinforcement before pour"
                            aria-invalid={errors.title ? true : undefined}
                        />
                    </Field>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Checked on"
                            htmlFor="q-date"
                            error={errors.inspected_on}
                        >
                            <Input
                                id="q-date"
                                name="inspected_on"
                                type="date"
                                required
                                max={today}
                                defaultValue={inspection?.inspectedOn ?? today}
                                aria-invalid={
                                    errors.inspected_on ? true : undefined
                                }
                            />
                        </Field>
                        <Field
                            label="Result"
                            htmlFor="q-result"
                            error={errors.result}
                        >
                            <SelectInput
                                id="q-result"
                                name="result"
                                options={options.results}
                                defaultValue={
                                    inspection?.result.value ?? 'passed'
                                }
                                invalid={Boolean(errors.result)}
                            />
                        </Field>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Who checked"
                            htmlFor="q-inspector"
                            error={errors.inspector}
                            optional
                        >
                            <Input
                                id="q-inspector"
                                name="inspector"
                                maxLength={120}
                                defaultValue={inspection?.inspector ?? ''}
                                placeholder="Site engineer's name"
                            />
                        </Field>
                        <Field
                            label="Recheck on"
                            htmlFor="q-recheck"
                            error={errors.recheck_on}
                            optional
                        >
                            <Input
                                id="q-recheck"
                                name="recheck_on"
                                type="date"
                                defaultValue={inspection?.recheckOn ?? ''}
                                aria-invalid={
                                    errors.recheck_on ? true : undefined
                                }
                            />
                        </Field>
                    </div>

                    <Field
                        label="What was found"
                        htmlFor="q-findings"
                        error={errors.findings}
                        optional
                    >
                        <TextArea
                            id="q-findings"
                            name="findings"
                            rows={3}
                            maxLength={2000}
                            defaultValue={inspection?.findings ?? ''}
                            placeholder="Cover blocks missing in two bays; corrected before pour."
                        />
                    </Field>
                </>
            )}
        </FormSheet>
    );
}
