import { FormSheet } from '@/components/platform/form-sheet';
import { Input } from '@/components/ui/input';
import { Field, MoneyInput, SelectInput, TextArea } from '@/design-system';
import { formatQuantity } from '@/lib/construction';
import { store, update } from '@/routes/construction/materials';
import type { Material, MaterialOptions } from '@/types/crm';

/** Add a material to the catalogue, or change one (module 93). */
export function MaterialSheet({
    open,
    onClose,
    material = null,
    options,
}: {
    open: boolean;
    onClose: () => void;
    material?: Material | null;
    options: MaterialOptions;
}) {
    const editing = material !== null;

    return (
        <FormSheet
            open={open}
            onOpenChange={(next) => !next && onClose()}
            title={editing ? material.name : 'Add a material'}
            description="The catalogue is shared across your projects. Stock is counted per project."
            form={editing ? update.form(material.id) : store.form()}
            submitLabel={editing ? 'Save' : 'Add material'}
            formKey={material?.id ?? 'new'}
        >
            {({ errors }) => (
                <>
                    <Field label="Name" htmlFor="m-name" error={errors.name}>
                        <Input
                            id="m-name"
                            name="name"
                            required
                            maxLength={160}
                            defaultValue={material?.name ?? ''}
                            placeholder="OPC 53 grade cement"
                            aria-invalid={errors.name ? true : undefined}
                        />
                    </Field>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Code"
                            htmlFor="m-code"
                            error={errors.code}
                            optional
                        >
                            <Input
                                id="m-code"
                                name="code"
                                maxLength={40}
                                defaultValue={material?.code ?? ''}
                                placeholder="CEM-53"
                            />
                        </Field>
                        <Field
                            label="HSN code"
                            htmlFor="m-hsn"
                            error={errors.hsn}
                            optional
                        >
                            <Input
                                id="m-hsn"
                                name="hsn"
                                maxLength={16}
                                defaultValue={material?.hsn ?? ''}
                                className="tabular-nums"
                            />
                        </Field>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Sold in"
                            htmlFor="m-unit"
                            error={errors.unit}
                        >
                            <SelectInput
                                id="m-unit"
                                name="unit"
                                required
                                options={options.units}
                                defaultValue={material?.unit.value ?? 'bag'}
                                invalid={Boolean(errors.unit)}
                            />
                        </Field>
                        <Field
                            label="Kind"
                            htmlFor="m-category"
                            error={errors.category}
                        >
                            <SelectInput
                                id="m-category"
                                name="category"
                                required
                                options={options.materialCategories}
                                defaultValue={material?.category.value ?? ''}
                                placeholder="Choose a kind…"
                                invalid={Boolean(errors.category)}
                            />
                        </Field>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <MoneyInput
                            label="Usual rate a unit"
                            name="rate"
                            optional
                            defaultValue={material?.rate ?? null}
                            error={errors.rate}
                        />
                        <Field
                            label="Reorder level"
                            htmlFor="m-reorder"
                            error={errors.reorder_level}
                            optional
                            hint="Falling to this flags the material as low."
                        >
                            <Input
                                id="m-reorder"
                                name="reorder_level"
                                inputMode="decimal"
                                defaultValue={
                                    material && material.reorderLevel > 0
                                        ? formatQuantity(material.reorderLevel)
                                        : ''
                                }
                                placeholder="50"
                                className="tabular-nums"
                                aria-invalid={
                                    errors.reorder_level ? true : undefined
                                }
                            />
                        </Field>
                    </div>

                    <Field
                        label="Notes"
                        htmlFor="m-notes"
                        error={errors.notes}
                        optional
                    >
                        <TextArea
                            id="m-notes"
                            name="notes"
                            rows={3}
                            maxLength={2000}
                            defaultValue={material?.notes ?? ''}
                            placeholder="Preferred brand, grade, who supplies it."
                        />
                    </Field>

                    <label className="flex items-center gap-2 text-sm text-ink">
                        <input type="hidden" name="is_active" value="0" />
                        <input
                            type="checkbox"
                            name="is_active"
                            value="1"
                            defaultChecked={material?.isActive ?? true}
                            className="size-4 rounded border-line accent-tide"
                        />
                        Still in use
                    </label>
                </>
            )}
        </FormSheet>
    );
}
