import { FormSection, FormSheet } from '@/components/platform/form-sheet';
import { Input } from '@/components/ui/input';
import { Field, SelectInput, TextArea } from '@/design-system';
import { store, update } from '@/routes/construction/milestones';
import type { ConstructionOptions, Milestone, Option } from '@/types/crm';

/** Add or edit a stage of work. */
export function MilestoneSheet({
    open,
    onClose,
    milestone = null,
    projects,
    contractors,
    options,
    defaultProjectId,
}: {
    open: boolean;
    onClose: () => void;
    milestone?: Milestone | null;
    projects: Option[];
    contractors: Option[];
    options: ConstructionOptions;
    defaultProjectId: number | null;
}) {
    const editing = milestone !== null;

    return (
        <FormSheet
            open={open}
            onOpenChange={(next) => !next && onClose()}
            title={editing ? `Edit ${milestone.name}` : 'Add a stage'}
            description={
                editing
                    ? undefined
                    : 'Stages are the steps a project is built in, such as excavation, plinth or finishing.'
            }
            form={editing ? update.form(milestone.id) : store.form()}
            submitLabel={editing ? 'Save stage' : 'Add stage'}
            formKey={milestone?.id ?? 'new'}
        >
            {({ errors }) => (
                <>
                    <FormSection title="The stage">
                        {!editing && (
                            <Field
                                label="Project"
                                htmlFor="m-project"
                                error={errors.project_id}
                            >
                                <SelectInput
                                    id="m-project"
                                    name="project_id"
                                    required
                                    options={projects}
                                    placeholder="Choose a project…"
                                    defaultValue={
                                        defaultProjectId
                                            ? String(defaultProjectId)
                                            : ''
                                    }
                                    invalid={Boolean(errors.project_id)}
                                />
                            </Field>
                        )}

                        <Field
                            label="Name"
                            htmlFor="m-name"
                            error={errors.name}
                        >
                            <Input
                                id="m-name"
                                name="name"
                                required
                                maxLength={120}
                                defaultValue={milestone?.name ?? ''}
                                placeholder="Plinth beam"
                                aria-invalid={errors.name ? true : undefined}
                            />
                        </Field>

                        <Field
                            label="What it covers"
                            htmlFor="m-description"
                            error={errors.description}
                            optional
                        >
                            <TextArea
                                id="m-description"
                                name="description"
                                rows={2}
                                maxLength={2000}
                                defaultValue={milestone?.description ?? ''}
                            />
                        </Field>
                    </FormSection>

                    <FormSection title="Where it stands">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                label="Status"
                                htmlFor="m-status"
                                error={errors.status}
                            >
                                <SelectInput
                                    id="m-status"
                                    name="status"
                                    options={options.milestoneStatuses}
                                    defaultValue={
                                        milestone?.status.value ?? 'not_started'
                                    }
                                    invalid={Boolean(errors.status)}
                                />
                            </Field>
                            <Field
                                label="Progress"
                                htmlFor="m-progress"
                                error={errors.progress}
                                hint="A whole percentage."
                            >
                                <Input
                                    id="m-progress"
                                    name="progress"
                                    type="number"
                                    min={0}
                                    max={100}
                                    required
                                    defaultValue={milestone?.progress ?? 0}
                                    className="tabular-nums"
                                    aria-invalid={
                                        errors.progress ? true : undefined
                                    }
                                />
                            </Field>
                        </div>

                        <Field
                            label="Weight"
                            htmlFor="m-weight"
                            error={errors.weight}
                            hint="How much of the project this stage is worth, against the others. A long slab might be 10, a survey 1."
                        >
                            <Input
                                id="m-weight"
                                name="weight"
                                type="number"
                                min={1}
                                max={100}
                                required
                                defaultValue={milestone?.weight ?? 1}
                                className="tabular-nums"
                                aria-invalid={errors.weight ? true : undefined}
                            />
                        </Field>

                        <Field
                            label="Contractor"
                            htmlFor="m-contractor"
                            error={errors.contractor_id}
                            optional
                        >
                            <SelectInput
                                id="m-contractor"
                                name="contractor_id"
                                options={contractors}
                                placeholder="Nobody yet"
                                defaultValue={
                                    milestone?.contractor
                                        ? String(milestone.contractor.id)
                                        : ''
                                }
                                invalid={Boolean(errors.contractor_id)}
                            />
                        </Field>
                    </FormSection>

                    <FormSection title="Dates">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                label="Planned start"
                                htmlFor="m-ps"
                                error={errors.planned_start}
                                optional
                            >
                                <Input
                                    id="m-ps"
                                    name="planned_start"
                                    type="date"
                                    defaultValue={milestone?.plannedStart ?? ''}
                                />
                            </Field>
                            <Field
                                label="Planned end"
                                htmlFor="m-pe"
                                error={errors.planned_end}
                                optional
                            >
                                <Input
                                    id="m-pe"
                                    name="planned_end"
                                    type="date"
                                    defaultValue={milestone?.plannedEnd ?? ''}
                                    aria-invalid={
                                        errors.planned_end ? true : undefined
                                    }
                                />
                            </Field>
                        </div>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                label="Actual start"
                                htmlFor="m-as"
                                error={errors.actual_start}
                                optional
                            >
                                <Input
                                    id="m-as"
                                    name="actual_start"
                                    type="date"
                                    defaultValue={milestone?.actualStart ?? ''}
                                />
                            </Field>
                            <Field
                                label="Actual end"
                                htmlFor="m-ae"
                                error={errors.actual_end}
                                optional
                            >
                                <Input
                                    id="m-ae"
                                    name="actual_end"
                                    type="date"
                                    defaultValue={milestone?.actualEnd ?? ''}
                                    aria-invalid={
                                        errors.actual_end ? true : undefined
                                    }
                                />
                            </Field>
                        </div>
                    </FormSection>
                </>
            )}
        </FormSheet>
    );
}
