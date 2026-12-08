import { useState } from 'react';
import { FormSheet } from '@/components/platform/form-sheet';
import { Input } from '@/components/ui/input';
import { Field, MoneyInput, SelectInput } from '@/design-system';
import { formatINR } from '@/lib/format';
import { store } from '@/routes/bookings/payments';
import type { BookingOptions } from '@/types/crm';

/** Record money received against a sale. A cheque starts as awaiting clearance. */
export function PaymentSheet({
    open,
    onClose,
    bookingId,
    balance,
    suggested,
    options,
}: {
    open: boolean;
    onClose: () => void;
    bookingId: number;
    /** Paise still owed, shown as a hint. */
    balance: number;
    /** The next instalment's amount, to prefill. */
    suggested: number | null;
    options: BookingOptions;
}) {
    const [mode, setMode] = useState('bank_transfer');
    const today = new Date().toISOString().slice(0, 10);
    const cheque = mode === 'cheque' || mode === 'demand_draft';

    return (
        <FormSheet
            open={open}
            onOpenChange={(next) => !next && onClose()}
            title="Record a payment"
            description={`${formatINR(balance)} still to collect on this sale.`}
            form={store.form(bookingId)}
            submitLabel="Record payment"
            formKey={`payment-${bookingId}-${open ? 'open' : 'shut'}`}
        >
            {({ errors }) => (
                <>
                    <MoneyInput
                        label="Amount received"
                        name="amount"
                        defaultValue={suggested}
                        error={errors.amount}
                    />

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Paid on"
                            htmlFor="p-date"
                            error={errors.paid_on}
                        >
                            <Input
                                id="p-date"
                                name="paid_on"
                                type="date"
                                required
                                max={today}
                                defaultValue={today}
                                aria-invalid={errors.paid_on ? true : undefined}
                            />
                        </Field>
                        <Field
                            label="How it was paid"
                            htmlFor="p-mode"
                            error={errors.mode}
                        >
                            <SelectInput
                                id="p-mode"
                                name="mode"
                                options={options.modes}
                                value={mode}
                                onChange={(e) => setMode(e.target.value)}
                                invalid={Boolean(errors.mode)}
                            />
                        </Field>
                    </div>

                    {mode !== 'cash' && (
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                label={
                                    cheque
                                        ? 'Cheque or draft number'
                                        : 'UTR or transaction number'
                                }
                                htmlFor="p-instrument"
                                error={errors.instrument}
                                optional
                            >
                                <Input
                                    id="p-instrument"
                                    name="instrument"
                                    maxLength={80}
                                    aria-invalid={
                                        errors.instrument ? true : undefined
                                    }
                                />
                            </Field>
                            <Field
                                label="Bank"
                                htmlFor="p-bank"
                                error={errors.bank}
                                optional
                            >
                                <Input
                                    id="p-bank"
                                    name="bank"
                                    maxLength={80}
                                    placeholder="HDFC Bank"
                                />
                            </Field>
                        </div>
                    )}

                    {cheque && (
                        <Field
                            label="Has it cleared?"
                            htmlFor="p-status"
                            error={errors.status}
                            hint="Only cleared money counts as paid. Mark it cleared once the bank confirms."
                        >
                            <SelectInput
                                id="p-status"
                                name="status"
                                options={options.receiptStatuses.filter(
                                    (s) => s.value !== 'bounced',
                                )}
                                defaultValue="pending"
                            />
                        </Field>
                    )}

                    <Field
                        label="Note"
                        htmlFor="p-notes"
                        error={errors.notes}
                        optional
                    >
                        <Input
                            id="p-notes"
                            name="notes"
                            maxLength={255}
                            placeholder="Agreement instalment, part of second slab…"
                        />
                    </Field>
                </>
            )}
        </FormSheet>
    );
}
