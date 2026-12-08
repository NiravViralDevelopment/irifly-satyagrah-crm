import { Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { FormSheet } from '@/components/platform/form-sheet';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Field, MoneyInput, SelectInput, TextArea } from '@/design-system';
import { formatQuantity, linesTotal, parseQuantity } from '@/lib/construction';
import { formatINR } from '@/lib/format';
import { store, update } from '@/routes/construction/purchases';
import type { MaterialChoice, Option, PurchaseOrder } from '@/types/crm';

type Line = { key: string; materialId: string; quantity: string; rate: string };

const blank = (): Line => ({
    key: Math.random().toString(36).slice(2),
    materialId: '',
    quantity: '',
    rate: '',
});

const rupees = (text: string) => Number(text.replace(/[^\d]/g, '') || 0) * 100;

/** Place an order with a vendor, or change one (modules 95 and 96). */
export function OrderSheet({
    open,
    onClose,
    order = null,
    projects,
    vendors,
    materials,
    defaultProjectId,
    today,
}: {
    open: boolean;
    onClose: () => void;
    order?: PurchaseOrder | null;
    projects: Option[];
    vendors: Option[];
    materials: MaterialChoice[];
    defaultProjectId: number | null;
    today: string;
}) {
    const editing = order !== null;
    const [lines, setLines] = useState<Line[]>(
        order && order.items.length > 0
            ? order.items.map((item) => ({
                  key: String(item.id),
                  materialId: String(item.materialId),
                  quantity: formatQuantity(item.quantity),
                  rate: String(Math.round(item.rate / 100)),
              }))
            : [blank()],
    );
    const [tax, setTax] = useState<number | null>(order?.tax ?? null);
    const [other, setOther] = useState<number | null>(
        order?.otherCharges ?? null,
    );

    const set = (key: string, patch: Partial<Line>) =>
        setLines((current) =>
            current.map((line) =>
                line.key === key ? { ...line, ...patch } : line,
            ),
        );

    const priced = lines.flatMap((line) => {
        const quantity = parseQuantity(line.quantity);

        return quantity === null || quantity <= 0
            ? []
            : [{ quantity, rate: rupees(line.rate) }];
    });

    const subtotal = linesTotal(priced);
    const total = subtotal + (tax ?? 0) + (other ?? 0);

    return (
        <FormSheet
            open={open}
            onOpenChange={(next) => !next && onClose()}
            title={editing ? `Order ${order.reference}` : 'Place an order'}
            description="What you are buying, from whom, and when it should reach the site."
            form={editing ? update.form(order.id) : store.form()}
            submitLabel={editing ? 'Save order' : 'Create order'}
            formKey={order?.id ?? 'new'}
            wide
        >
            {({ errors }) => (
                <>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Project"
                            htmlFor="po-project"
                            error={errors.project_id}
                        >
                            <SelectInput
                                id="po-project"
                                name="project_id"
                                required
                                options={projects}
                                placeholder="Choose a project…"
                                defaultValue={
                                    order?.project
                                        ? String(order.project.id)
                                        : defaultProjectId
                                          ? String(defaultProjectId)
                                          : ''
                                }
                                invalid={Boolean(errors.project_id)}
                            />
                        </Field>
                        <Field
                            label="Vendor"
                            htmlFor="po-vendor"
                            error={errors.vendor_id}
                            optional
                            hint="Vendors come from your contractors and vendors list."
                        >
                            <SelectInput
                                id="po-vendor"
                                name="vendor_id"
                                options={vendors}
                                placeholder="Not decided yet"
                                defaultValue={
                                    order?.vendor ? String(order.vendor.id) : ''
                                }
                                invalid={Boolean(errors.vendor_id)}
                            />
                        </Field>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Ordered on"
                            htmlFor="po-ordered"
                            error={errors.ordered_on}
                        >
                            <Input
                                id="po-ordered"
                                name="ordered_on"
                                type="date"
                                required
                                defaultValue={order?.orderedOn ?? today}
                                aria-invalid={
                                    errors.ordered_on ? true : undefined
                                }
                            />
                        </Field>
                        <Field
                            label="Wanted by"
                            htmlFor="po-expected"
                            error={errors.expected_on}
                            optional
                        >
                            <Input
                                id="po-expected"
                                name="expected_on"
                                type="date"
                                defaultValue={order?.expectedOn ?? ''}
                                aria-invalid={
                                    errors.expected_on ? true : undefined
                                }
                            />
                        </Field>
                    </div>

                    <fieldset className="flex flex-col gap-3">
                        <legend className="text-xs font-medium text-ink-muted">
                            Materials
                        </legend>

                        {errors.items && (
                            <p className="text-[13px] text-coral-ink">
                                {errors.items}
                            </p>
                        )}

                        {lines.map((line, index) => {
                            const chosen = materials.find(
                                (m) => m.value === line.materialId,
                            );

                            return (
                                <div
                                    key={line.key}
                                    className="grid items-end gap-2 rounded-md border border-line p-3 sm:grid-cols-[1fr_6rem_7rem_2.5rem]"
                                >
                                    <input
                                        type="hidden"
                                        name={`items[${index}][material_id]`}
                                        value={line.materialId}
                                    />
                                    <Field
                                        label="Material"
                                        htmlFor={`po-m-${line.key}`}
                                        error={
                                            errors[`items.${index}.material_id`]
                                        }
                                    >
                                        <SelectInput
                                            id={`po-m-${line.key}`}
                                            options={materials}
                                            placeholder="Choose a material…"
                                            value={line.materialId}
                                            onChange={(e) => {
                                                const next = materials.find(
                                                    (m) =>
                                                        m.value ===
                                                        e.target.value,
                                                );
                                                set(line.key, {
                                                    materialId: e.target.value,
                                                    rate:
                                                        line.rate ||
                                                        (next && next.rate > 0
                                                            ? String(
                                                                  Math.round(
                                                                      next.rate /
                                                                          100,
                                                                  ),
                                                              )
                                                            : ''),
                                                });
                                            }}
                                        />
                                    </Field>
                                    <Field
                                        label={
                                            chosen
                                                ? `Qty (${chosen.unit})`
                                                : 'Quantity'
                                        }
                                        htmlFor={`po-q-${line.key}`}
                                        error={
                                            errors[`items.${index}.quantity`]
                                        }
                                    >
                                        <Input
                                            id={`po-q-${line.key}`}
                                            name={`items[${index}][quantity]`}
                                            inputMode="decimal"
                                            value={line.quantity}
                                            onChange={(e) =>
                                                set(line.key, {
                                                    quantity: e.target.value,
                                                })
                                            }
                                            className="tabular-nums"
                                        />
                                    </Field>
                                    <Field
                                        label="Rate a unit"
                                        htmlFor={`po-r-${line.key}`}
                                        error={errors[`items.${index}.rate`]}
                                    >
                                        <Input
                                            id={`po-r-${line.key}`}
                                            name={`items[${index}][rate]`}
                                            inputMode="numeric"
                                            value={line.rate}
                                            onChange={(e) =>
                                                set(line.key, {
                                                    rate: e.target.value,
                                                })
                                            }
                                            className="tabular-nums"
                                        />
                                    </Field>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        aria-label={`Remove material ${index + 1}`}
                                        disabled={lines.length === 1}
                                        onClick={() =>
                                            setLines((current) =>
                                                current.filter(
                                                    (l) => l.key !== line.key,
                                                ),
                                            )
                                        }
                                    >
                                        <Trash2 />
                                    </Button>
                                </div>
                            );
                        })}

                        <Button
                            type="button"
                            variant="outline"
                            className="self-start"
                            onClick={() =>
                                setLines((current) => [...current, blank()])
                            }
                        >
                            <Plus />
                            Add a material
                        </Button>
                    </fieldset>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <MoneyInput
                            label="Tax"
                            name="tax"
                            optional
                            defaultValue={order?.tax ?? null}
                            error={errors.tax}
                            onValueChange={setTax}
                        />
                        <MoneyInput
                            label="Freight and other charges"
                            name="other_charges"
                            optional
                            defaultValue={order?.otherCharges ?? null}
                            error={errors.other_charges}
                            onValueChange={setOther}
                        />
                    </div>

                    <dl className="rounded-md bg-surface-sunken px-3 py-2 text-sm">
                        <div className="flex justify-between">
                            <dt className="text-ink-muted">Materials</dt>
                            <dd className="text-ink tabular-nums">
                                {formatINR(subtotal)}
                            </dd>
                        </div>
                        <div className="mt-1 flex justify-between border-t border-line pt-1">
                            <dt className="font-medium text-ink">
                                Order total
                            </dt>
                            <dd className="font-semibold text-ink tabular-nums">
                                {formatINR(total)}
                            </dd>
                        </div>
                    </dl>

                    <Field
                        label="Deliver to"
                        htmlFor="po-delivery"
                        error={errors.delivery_to}
                        optional
                    >
                        <Input
                            id="po-delivery"
                            name="delivery_to"
                            maxLength={160}
                            defaultValue={order?.deliveryTo ?? ''}
                            placeholder="Site store, gate 2"
                        />
                    </Field>

                    <Field
                        label="Terms"
                        htmlFor="po-terms"
                        error={errors.terms}
                        optional
                    >
                        <TextArea
                            id="po-terms"
                            name="terms"
                            rows={2}
                            maxLength={2000}
                            defaultValue={order?.terms ?? ''}
                            placeholder="Payment 30 days from delivery. Rates inclusive of unloading."
                        />
                    </Field>

                    <Field
                        label="Notes"
                        htmlFor="po-notes"
                        error={errors.notes}
                        optional
                    >
                        <TextArea
                            id="po-notes"
                            name="notes"
                            rows={2}
                            maxLength={2000}
                            defaultValue={order?.notes ?? ''}
                        />
                    </Field>
                </>
            )}
        </FormSheet>
    );
}
