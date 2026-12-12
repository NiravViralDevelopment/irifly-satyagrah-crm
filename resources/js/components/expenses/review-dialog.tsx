import { FormDialog } from '@/components/platform/form-sheet';
import { Field, TextArea } from '@/design-system';
import { formatINR } from '@/lib/format';
import { review } from '@/routes/expenses';
import type { Expense } from '@/types/crm';

/** Approve or reject a sales agent's expense. A rejection says why. */
export function ReviewDialog({
    expense,
    decision,
    onOpenChange,
}: {
    expense: Expense;
    decision: 'approved' | 'rejected';
    onOpenChange: (open: boolean) => void;
}) {
    const approving = decision === 'approved';

    return (
        <FormDialog
            open
            onOpenChange={onOpenChange}
            title={
                approving
                    ? `Approve ${formatINR(expense.amount)}?`
                    : `Reject ${expense.reference}?`
            }
            description={`${expense.title}, from ${expense.createdBy?.name ?? 'a teammate'}.`}
            form={review.form(expense.id)}
            submitLabel={approving ? 'Approve' : 'Reject'}
            destructive={!approving}
            formKey={`${expense.id}-${decision}`}
        >
            {({ errors }) => (
                <>
                    <input type="hidden" name="decision" value={decision} />
                    <Field
                        label={approving ? 'Note' : 'Why it is rejected'}
                        htmlFor="x-review-note"
                        error={errors.note ?? errors.decision}
                        optional={approving}
                    >
                        <TextArea
                            id="x-review-note"
                            name="note"
                            rows={2}
                            maxLength={200}
                            required={!approving}
                            placeholder={
                                approving
                                    ? ''
                                    : 'Attach the fuel bill and resend'
                            }
                        />
                    </Field>
                </>
            )}
        </FormDialog>
    );
}
