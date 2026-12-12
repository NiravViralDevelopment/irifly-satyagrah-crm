import { FormSheet } from '@/components/platform/form-sheet';
import { Input } from '@/components/ui/input';
import { Field, MoneyInput, SelectInput, TextArea } from '@/design-system';
import { store, update } from '@/routes/expenses';
import type { Expense, ExpenseOptions, Option } from '@/types/crm';

/** Record money the business spent, with the bill if there is one. */
export function ExpenseSheet({
    open,
    onClose,
    expense = null,
    projects,
    options,
    defaultProjectId,
    needsApproval,
}: {
    open: boolean;
    onClose: () => void;
    expense?: Expense | null;
    projects: Option[];
    options: ExpenseOptions;
    defaultProjectId: number | null;
    /** A sales agent's expense waits for a manager. */
    needsApproval: boolean;
}) {
    const editing = expense !== null;
    const today = new Date().toISOString().slice(0, 10);

    return (
        <FormSheet
            open={open}
            onOpenChange={(next) => !next && onClose()}
            title={editing ? `Edit ${expense.reference}` : 'Record an expense'}
            description={
                needsApproval
                    ? 'A manager approves it before it counts in the totals.'
                    : undefined
            }
            form={editing ? update.form(expense.id) : store.form()}
            submitLabel={
                editing
                    ? 'Save expense'
                    : needsApproval
                      ? 'Send for approval'
                      : 'Record expense'
            }
            formKey={expense?.id ?? 'new'}
        >
            {({ errors }) => (
                <>
                    {expense?.status.value === 'rejected' &&
                        expense.reviewNote && (
                            <p className="rounded-md bg-coral-soft px-3 py-2 text-sm text-coral-ink">
                                Rejected by {expense.reviewedBy ?? 'a manager'}:{' '}
                                {expense.reviewNote}. Saving sends it back for
                                approval.
                            </p>
                        )}
                    <Field
                        label="What for"
                        htmlFor="x-title"
                        error={errors.title}
                    >
                        <Input
                            id="x-title"
                            name="title"
                            required
                            maxLength={160}
                            defaultValue={expense?.title ?? ''}
                            placeholder="Facebook ads for Palm Grove, December"
                            aria-invalid={errors.title ? true : undefined}
                        />
                    </Field>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <MoneyInput
                            label="Amount"
                            name="amount"
                            defaultValue={expense?.amount ?? null}
                            error={errors.amount}
                        />
                        <Field
                            label="Spent on"
                            htmlFor="x-date"
                            error={errors.spent_on}
                        >
                            <Input
                                id="x-date"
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

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Category"
                            htmlFor="x-category"
                            error={errors.category}
                        >
                            <SelectInput
                                id="x-category"
                                name="category"
                                options={options.categories}
                                defaultValue={
                                    expense?.category.value ?? 'marketing'
                                }
                                invalid={Boolean(errors.category)}
                            />
                        </Field>
                        <Field
                            label="Project"
                            htmlFor="x-project"
                            error={errors.project_id}
                            optional
                        >
                            <SelectInput
                                id="x-project"
                                name="project_id"
                                options={projects}
                                placeholder="Whole business"
                                defaultValue={
                                    expense?.project
                                        ? String(expense.project.id)
                                        : !editing && defaultProjectId
                                          ? String(defaultProjectId)
                                          : ''
                                }
                                invalid={Boolean(errors.project_id)}
                            />
                        </Field>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Paid to"
                            htmlFor="x-paid-to"
                            error={errors.paid_to}
                            optional
                        >
                            <Input
                                id="x-paid-to"
                                name="paid_to"
                                maxLength={160}
                                defaultValue={expense?.paidTo ?? ''}
                                placeholder="Meta Platforms"
                            />
                        </Field>
                        <Field
                            label="How it was paid"
                            htmlFor="x-mode"
                            error={errors.paid_mode}
                            optional
                        >
                            <SelectInput
                                id="x-mode"
                                name="paid_mode"
                                options={options.modes}
                                placeholder="Not recorded"
                                defaultValue={expense?.paidMode?.value ?? ''}
                                invalid={Boolean(errors.paid_mode)}
                            />
                        </Field>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Bill number"
                            htmlFor="x-bill"
                            error={errors.bill_number}
                            optional
                        >
                            <Input
                                id="x-bill"
                                name="bill_number"
                                maxLength={80}
                                defaultValue={expense?.billNumber ?? ''}
                            />
                        </Field>
                        <Field
                            label={
                                expense?.receipt
                                    ? 'Replace bill'
                                    : 'Bill or receipt'
                            }
                            htmlFor="x-receipt"
                            error={errors.receipt}
                            optional
                            hint="PDF or photo, up to 5 MB."
                        >
                            <Input
                                id="x-receipt"
                                name="receipt"
                                type="file"
                                accept=".pdf,.jpg,.jpeg,.png,.webp"
                            />
                        </Field>
                    </div>
                    {expense?.receipt && (
                        <label className="flex items-center gap-2 text-sm text-ink">
                            <input
                                type="checkbox"
                                name="remove_receipt"
                                value="1"
                                className="size-4 accent-tide"
                            />
                            Remove the attached bill
                            {expense.receipt.name
                                ? ` (${expense.receipt.name})`
                                : ''}
                        </label>
                    )}

                    <Field
                        label="Notes"
                        htmlFor="x-notes"
                        error={errors.notes}
                        optional
                    >
                        <TextArea
                            id="x-notes"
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
