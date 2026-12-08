import { useState } from 'react';
import { FormSheet } from '@/components/platform/form-sheet';
import { Input } from '@/components/ui/input';
import { Field, TextArea } from '@/design-system';
import { formatQuantity, parseQuantity, withUnit } from '@/lib/construction';
import { receive } from '@/routes/construction/purchases';
import type { PurchaseOrder } from '@/types/crm';

/**
 * Take a delivery in against an order (module 96). What arrives goes straight
 * onto the site's stock at the order's rate.
 */
export function ReceiveSheet({
    open,
    onClose,
    order,
    today,
}: {
    open: boolean;
    onClose: () => void;
    order: PurchaseOrder | null;
    today: string;
}) {
    const [typed, setTyped] = useState<Record<number, string>>({});

    if (!order) {
        return null;
    }

    const pending = order.items.filter((item) => item.pending > 0);

    return (
        <FormSheet
            open={open}
            onOpenChange={(next) => !next && onClose()}
            title={`Delivery against ${order.reference}`}
            description="Enter what actually arrived. Leave a material blank if none of it came."
            form={receive.form(order.id)}
            submitLabel="Take delivery in"
            formKey={order.id}
            wide
        >
            {({ errors }) => (
                <>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Arrived on"
                            htmlFor="rc-date"
                            error={errors.happened_on}
                        >
                            <Input
                                id="rc-date"
                                name="happened_on"
                                type="date"
                                required
                                max={today}
                                defaultValue={today}
                                aria-invalid={
                                    errors.happened_on ? true : undefined
                                }
                            />
                        </Field>
                        <Field
                            label="Challan number"
                            htmlFor="rc-challan"
                            error={errors.challan}
                            optional
                        >
                            <Input
                                id="rc-challan"
                                name="challan"
                                maxLength={80}
                                className="tabular-nums"
                            />
                        </Field>
                    </div>

                    {errors.lines && (
                        <p className="text-[13px] text-coral-ink">
                            {errors.lines}
                        </p>
                    )}

                    {pending.length === 0 ? (
                        <p className="rounded-md bg-surface-sunken px-3 py-2 text-sm text-ink-muted">
                            Everything on this order has already been delivered.
                        </p>
                    ) : (
                        <ul className="flex flex-col gap-2">
                            {pending.map((item, index) => {
                                const entered = typed[item.id] ?? '';
                                const quantity = parseQuantity(entered);
                                const over =
                                    quantity !== null &&
                                    quantity > item.pending;

                                return (
                                    <li
                                        key={item.id}
                                        className="grid items-end gap-3 rounded-md border border-line p-3 sm:grid-cols-[1fr_8rem]"
                                    >
                                        <input
                                            type="hidden"
                                            name={`lines[${index}][item_id]`}
                                            value={item.id}
                                        />
                                        <div className="min-w-0">
                                            <p className="truncate text-sm font-medium text-ink">
                                                {item.name}
                                            </p>
                                            <p className="text-[13px] text-ink-muted">
                                                {withUnit(
                                                    item.pending,
                                                    item.unit,
                                                )}{' '}
                                                still to come
                                                {item.received > 0
                                                    ? ` · ${formatQuantity(item.received)} of ${formatQuantity(item.quantity)} delivered`
                                                    : ''}
                                            </p>
                                        </div>
                                        <Field
                                            label="Arrived"
                                            htmlFor={`rc-q-${item.id}`}
                                            error={
                                                errors[
                                                    `lines.${index}.quantity`
                                                ] ??
                                                (over
                                                    ? 'More than the order has left.'
                                                    : undefined)
                                            }
                                        >
                                            <Input
                                                id={`rc-q-${item.id}`}
                                                name={`lines[${index}][quantity]`}
                                                inputMode="decimal"
                                                value={entered}
                                                onChange={(e) =>
                                                    setTyped((current) => ({
                                                        ...current,
                                                        [item.id]:
                                                            e.target.value,
                                                    }))
                                                }
                                                placeholder="0"
                                                className="tabular-nums"
                                                aria-invalid={
                                                    over ? true : undefined
                                                }
                                            />
                                        </Field>
                                    </li>
                                );
                            })}
                        </ul>
                    )}

                    <Field
                        label="Notes"
                        htmlFor="rc-notes"
                        error={errors.notes}
                        optional
                    >
                        <TextArea
                            id="rc-notes"
                            name="notes"
                            rows={2}
                            maxLength={2000}
                            placeholder="Two bags torn, noted on the challan."
                        />
                    </Field>
                </>
            )}
        </FormSheet>
    );
}
