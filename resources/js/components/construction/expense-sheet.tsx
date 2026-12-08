import { FormSheet } from '@/components/platform/form-sheet';
import { Input } from '@/components/ui/input';
import { Field, MoneyInput, SelectInput, TextArea } from '@/design-system';
import { store, update } from '@/routes/construction/expenses';
import type { ConstructionOptions, Option, SiteExpense } from '@/types/crm';

/** Record money spent on site. */
export function ExpenseSheet({
    open,
    onClose,
    expense = null,
    projects,
    parties,
    milestones,
    options,
    defaultProjectId,
}: {
    open: boolean;
    onClose: () => void;
    expense?: SiteExpense | null;
    projects: Option[];
    parties: Option[];
    milestones: Option[];
    options: ConstructionOptions;
    defaultProjectId: number | null;
}) {
    const editing = expense !== null;
    const today = new Date().toISOString().slice(0, 10);

    return (
        <FormSheet
            open={open}
            onOpenChange={(next) => !next && onClose()}
            title={editing ? `Edit ${expense.reference}` : 'Record an expense'}
            form={editing ? update.form(expense.id) : store.form()}
            submitLabel={editing ? 'Save expense' : 'Record expense'}
            formKey={expense?.id ?? 'new'}
        >
            {({ errors }) => (
                <>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Project"
                            htmlFor="e-project"
                            error={errors.project_id}
                        >
                            <SelectInput
                                id="e-project"
                                name="project_id"
                                required
                                options={projects}
                                placeholder="Choose a project…"
                                defaultValue={
                                    expense?.project
                                        ? String(expense.project.id)
                                        : defaultProjectId
                                          ? String(defaultProjectId)
                                          : ''
                                }
                                invalid={Boolean(errors.project_id)}
                            />
                        </Field>
                        <Field
                            label="Spent on"
                            htmlFor="e-date"
                            error={errors.spent_on}
                        >
                            <Input
                                id="e-date"
                                name="spent_on"
                                type="date"
                                required
                                max={today}
                                defaultValue={expense?.spentOn ?? today}
                                aria-invalid={
                                    errors.spent_on ? true : undefined
                                }
                            />
                        </Field>
                    </div>

                    <Field
                        label="What for"
                        htmlFor="e-title"
                        error={errors.title}
                    >
                        <Input
                            id="e-title"
                            name="title"
                            required
                            maxLength={160}
                            defaultValue={expense?.title ?? ''}
                            placeholder="JCB hire for three days"
                            aria-invalid={errors.title ? true : undefined}
                        />
                    </Field>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Category"
                            htmlFor="e-category"
                            error={errors.category}
                        >
                            <SelectInput
                                id="e-category"
                                name="category"
                                options={options.categories}
                                defaultValue={
                                    expense?.category.value ?? 'material'
                                }
                                invalid={Boolean(errors.category)}
                            />
                        </Field>
                        <MoneyInput
                            label="Amount"
                            name="amount"
                            defaultValue={expense?.amount ?? null}
                            error={errors.amount}
                        />
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Paid to"
                            htmlFor="e-party"
                            error={errors.party_id}
                            optional
                        >
                            <SelectInput
                                id="e-party"
                                name="party_id"
                                options={parties}
                                placeholder="Nobody on record"
                                defaultValue={
                                    expense?.party
                                        ? String(expense.party.id)
                                        : ''
                                }
                                invalid={Boolean(errors.party_id)}
                            />
                        </Field>
                        <Field
                            label="Stage"
                            htmlFor="e-milestone"
                            error={errors.milestone_id}
                            optional
                        >
                            <SelectInput
                                id="e-milestone"
                                name="milestone_id"
                                options={milestones}
                                placeholder="Not tied to a stage"
                                defaultValue={
                                    expense?.milestone
                                        ? String(expense.milestone.id)
                                        : ''
                                }
                                invalid={Boolean(errors.milestone_id)}
                            />
                        </Field>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="How it was paid"
                            htmlFor="e-mode"
                            error={errors.paid_mode}
                            optional
                        >
                            <SelectInput
                                id="e-mode"
                                name="paid_mode"
                                options={options.modes}
                                placeholder="Not recorded"
                                defaultValue={expense?.paidMode?.value ?? ''}
                                invalid={Boolean(errors.paid_mode)}
                            />
                        </Field>
                        <Field
                            label="Bill number"
                            htmlFor="e-bill"
                            error={errors.bill_number}
                            optional
                        >
                            <Input
                                id="e-bill"
                                name="bill_number"
                                maxLength={80}
                                defaultValue={expense?.billNumber ?? ''}
                            />
                        </Field>
                    </div>

                    <Field
                        label="Notes"
                        htmlFor="e-notes"
                        error={errors.notes}
                        optional
                    >
                        <TextArea
                            id="e-notes"
                            name="notes"
                            rows={2}
                            maxLength={2000}
                            defaultValue={expense?.notes ?? ''}
                        />
                    </Field>
                </>
            )}
        </FormSheet>
    );
}
