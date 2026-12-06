import { FormDialog } from '@/components/platform/form-sheet';
import { Input } from '@/components/ui/input';
import { Field } from '@/design-system';
import { number as changeNumber, rename } from '@/routes/properties';
import type { Property } from '@/types/crm';

/**
 * A unit in a project: change its number, from the default 12 to the
 * builder's own P2324 (two units in a project cannot share one). Any other
 * listing: change its name.
 */
export function RenameDialog({
    property,
    onOpenChange,
}: {
    property: Pick<Property, 'id' | 'name' | 'project' | 'unitNumber'>;
    onOpenChange: (open: boolean) => void;
}) {
    const unit = Boolean(property.project || property.unitNumber);

    if (unit) {
        return (
            <FormDialog
                open
                onOpenChange={onOpenChange}
                title={
                    property.unitNumber
                        ? `Change the number of unit ${property.unitNumber}`
                        : 'Give this unit a number'
                }
                description={`Use the number the builder uses, such as P2324. No other unit${property.project ? ` in ${property.project.name}` : ''} can have it.`}
                form={changeNumber.form(property.id)}
                submitLabel="Save number"
                formKey={property.id}
            >
                {({ errors }) => (
                    <Field
                        label="Unit number"
                        htmlFor="unit-number"
                        error={errors.unit_number}
                    >
                        <Input
                            id="unit-number"
                            name="unit_number"
                            required
                            maxLength={30}
                            defaultValue={property.unitNumber ?? ''}
                            autoFocus
                            onFocus={(e) => e.currentTarget.select()}
                            autoComplete="off"
                            className="text-base font-medium tabular-nums"
                        />
                    </Field>
                )}
            </FormDialog>
        );
    }

    return (
        <FormDialog
            open
            onOpenChange={onOpenChange}
            title="Rename listing"
            description="The name shown on the card and in matches."
            form={rename.form(property.id)}
            submitLabel="Save"
            formKey={property.id}
        >
            {({ errors }) => (
                <Field
                    label="Listing name"
                    htmlFor="rename-name"
                    error={errors.name}
                >
                    <Input
                        id="rename-name"
                        name="name"
                        required
                        maxLength={150}
                        defaultValue={property.name}
                        autoFocus
                        onFocus={(e) => e.currentTarget.select()}
                        autoComplete="off"
                    />
                </Field>
            )}
        </FormDialog>
    );
}
