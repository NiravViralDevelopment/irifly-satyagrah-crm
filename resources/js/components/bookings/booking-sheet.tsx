import { useState } from 'react';
import { FormSection, FormSheet } from '@/components/platform/form-sheet';
import { Input } from '@/components/ui/input';
import { Field, MoneyInput, SelectInput, TextArea } from '@/design-system';
import { formatINR } from '@/lib/format';
import { store, update } from '@/routes/bookings';
import type { Agent, BookingDetail, BookingOptions, Option } from '@/types/crm';

/** Record a sale, or change one: the unit, the customer, the money and the token. */
export function BookingSheet({
    open,
    onClose,
    booking = null,
    units,
    customers,
    team,
    options,
    defaultUnitId = '',
}: {
    open: boolean;
    onClose: () => void;
    booking?: BookingDetail | null;
    units: Option[];
    customers: Option[];
    team: Agent[];
    options: BookingOptions;
    /** Chosen in advance, as when coming from the unit grid. */
    defaultUnitId?: string;
}) {
    const editing = booking !== null;
    const [value, setValue] = useState<number | null>(
        booking?.agreementValue ?? null,
    );
    const [discount, setDiscount] = useState<number | null>(
        booking?.discount ?? null,
    );
    const [charges, setCharges] = useState<number | null>(
        booking?.otherCharges ?? null,
    );
    const [mode, setMode] = useState(booking?.tokenMode?.value ?? '');

    const net = Math.max(0, (value ?? 0) - (discount ?? 0)) + (charges ?? 0);
    const today = new Date().toISOString().slice(0, 10);

    return (
        <FormSheet
            open={open}
            onOpenChange={(next) => !next && onClose()}
            wide
            title={editing ? `Edit sale ${booking.reference}` : 'Record a sale'}
            description={
                editing
                    ? undefined
                    : 'The unit is marked booked for this customer once you save.'
            }
            form={editing ? update.form(booking.id) : store.form()}
            submitLabel={editing ? 'Save sale' : 'Record sale'}
            formKey={booking?.id ?? 'new'}
        >
            {({ errors }) => (
                <>
                    <FormSection title="What was sold">
                        <Field
                            label="Unit"
                            htmlFor="b-property"
                            error={errors.property_id}
                            hint={
                                editing
                                    ? undefined
                                    : 'Only units without a live sale are listed.'
                            }
                        >
                            <SelectInput
                                id="b-property"
                                name="property_id"
                                required
                                options={units}
                                placeholder="Choose a unit…"
                                defaultValue={
                                    booking?.unit
                                        ? String(booking.unit.id)
                                        : defaultUnitId
                                }
                                invalid={Boolean(errors.property_id)}
                            />
                        </Field>

                        <Field
                            label="Customer"
                            htmlFor="b-customer"
                            error={errors.customer_id}
                        >
                            <SelectInput
                                id="b-customer"
                                name="customer_id"
                                required
                                options={customers}
                                placeholder="Choose a customer…"
                                defaultValue={
                                    booking?.customer
                                        ? String(booking.customer.id)
                                        : ''
                                }
                                invalid={Boolean(errors.customer_id)}
                            />
                        </Field>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                label="Booked on"
                                htmlFor="b-booked"
                                error={errors.booked_on}
                            >
                                <Input
                                    id="b-booked"
                                    name="booked_on"
                                    type="date"
                                    required
                                    max={today}
                                    defaultValue={booking?.bookedOn ?? today}
                                    aria-invalid={
                                        errors.booked_on ? true : undefined
                                    }
                                />
                            </Field>

                            <Field
                                label="Stage"
                                htmlFor="b-status"
                                error={errors.status}
                            >
                                <SelectInput
                                    id="b-status"
                                    name="status"
                                    options={options.statuses.filter(
                                        (s) =>
                                            editing || s.value !== 'cancelled',
                                    )}
                                    defaultValue={
                                        booking?.status.value ?? 'booked'
                                    }
                                    invalid={Boolean(errors.status)}
                                />
                            </Field>
                        </div>
                    </FormSection>

                    <FormSection title="The money">
                        <MoneyInput
                            label="Agreement value"
                            name="agreement_value"
                            defaultValue={booking?.agreementValue ?? null}
                            error={errors.agreement_value}
                            onValueChange={setValue}
                        />

                        <div className="grid gap-4 sm:grid-cols-2">
                            <MoneyInput
                                label="Discount"
                                name="discount"
                                optional
                                defaultValue={booking?.discount ?? null}
                                error={errors.discount}
                                onValueChange={setDiscount}
                            />
                            <MoneyInput
                                label="Other charges"
                                name="other_charges"
                                optional
                                defaultValue={booking?.otherCharges ?? null}
                                error={errors.other_charges}
                                onValueChange={setCharges}
                            />
                        </div>

                        <Field
                            label="Why the discount"
                            htmlFor="b-discount-reason"
                            error={errors.discount_reason}
                            optional
                        >
                            <Input
                                id="b-discount-reason"
                                name="discount_reason"
                                maxLength={160}
                                defaultValue={booking?.discountReason ?? ''}
                                placeholder="Launch offer, corner unit adjustment…"
                            />
                        </Field>

                        <p className="rounded-md bg-surface-sunken px-3 py-2 text-sm text-ink">
                            Net value{' '}
                            <span className="font-semibold tabular-nums">
                                {formatINR(net)}
                            </span>
                        </p>
                    </FormSection>

                    <FormSection title="Token payment">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <MoneyInput
                                label="Token amount"
                                name="token_amount"
                                optional
                                defaultValue={booking?.tokenAmount ?? null}
                                error={errors.token_amount}
                            />
                            <Field
                                label="Paid on"
                                htmlFor="b-token-date"
                                error={errors.token_paid_on}
                                optional
                            >
                                <Input
                                    id="b-token-date"
                                    name="token_paid_on"
                                    type="date"
                                    max={today}
                                    defaultValue={booking?.tokenPaidOn ?? ''}
                                    aria-invalid={
                                        errors.token_paid_on ? true : undefined
                                    }
                                />
                            </Field>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                label="How it was paid"
                                htmlFor="b-token-mode"
                                error={errors.token_mode}
                                optional
                            >
                                <SelectInput
                                    id="b-token-mode"
                                    name="token_mode"
                                    options={options.modes}
                                    placeholder="Choose…"
                                    value={mode}
                                    onChange={(e) => setMode(e.target.value)}
                                    invalid={Boolean(errors.token_mode)}
                                />
                            </Field>

                            {mode !== '' && mode !== 'cash' && (
                                <Field
                                    label="Cheque or transaction number"
                                    htmlFor="b-token-ref"
                                    error={errors.token_reference}
                                    optional
                                >
                                    <Input
                                        id="b-token-ref"
                                        name="token_reference"
                                        maxLength={80}
                                        defaultValue={
                                            booking?.tokenReference ?? ''
                                        }
                                    />
                                </Field>
                            )}
                        </div>
                    </FormSection>

                    <FormSection title="Agreement and registry">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                label="Agreement signed on"
                                htmlFor="b-agreement-date"
                                error={errors.agreement_on}
                                optional
                            >
                                <Input
                                    id="b-agreement-date"
                                    name="agreement_on"
                                    type="date"
                                    defaultValue={booking?.agreementOn ?? ''}
                                    aria-invalid={
                                        errors.agreement_on ? true : undefined
                                    }
                                />
                            </Field>
                            <Field
                                label="Agreement number"
                                htmlFor="b-agreement-number"
                                error={errors.agreement_number}
                                optional
                            >
                                <Input
                                    id="b-agreement-number"
                                    name="agreement_number"
                                    maxLength={80}
                                    defaultValue={
                                        booking?.agreementNumber ?? ''
                                    }
                                />
                            </Field>
                        </div>

                        <Field
                            label="Registered on"
                            htmlFor="b-registered"
                            error={errors.registered_on}
                            optional
                        >
                            <Input
                                id="b-registered"
                                name="registered_on"
                                type="date"
                                defaultValue={booking?.registeredOn ?? ''}
                                aria-invalid={
                                    errors.registered_on ? true : undefined
                                }
                            />
                        </Field>
                    </FormSection>

                    <FormSection title="Who and notes">
                        <Field
                            label="Sales person"
                            htmlFor="b-assignee"
                            error={errors.assigned_to}
                            optional
                        >
                            <SelectInput
                                id="b-assignee"
                                name="assigned_to"
                                options={team.map((a) => ({
                                    value: String(a.id),
                                    label: a.name,
                                }))}
                                placeholder="Nobody yet"
                                defaultValue={
                                    booking?.assignee
                                        ? String(booking.assignee.id)
                                        : ''
                                }
                                invalid={Boolean(errors.assigned_to)}
                            />
                        </Field>

                        <Field
                            label="Notes"
                            htmlFor="b-notes"
                            error={errors.notes}
                            optional
                        >
                            <TextArea
                                id="b-notes"
                                name="notes"
                                rows={3}
                                maxLength={2000}
                                defaultValue={booking?.notes ?? ''}
                                placeholder="Anything agreed that is not in the figures above."
                            />
                        </Field>
                    </FormSection>
                </>
            )}
        </FormSheet>
    );
}
