import { FormDialog } from '@/components/platform/form-sheet';
import { Field } from '@/design-system';
import { Input } from '@/components/ui/input';
import { rename } from '@/routes/properties';
import type { Property } from '@/types/crm';

/**
 * Change a unit's number or a listing's name, e.g. the default 12 to the
 * builder's own P2324. Two units in one project cannot share a number.
 */
export function RenameDialog({
    property,
    onOpenChange,
}: {
    property: Pick<Property, 'id' | 'name' | 'project'>;
    onOpenChange: (open: boolean) => void;
}) {
    const inProject = Boolean(property.project);

    return (
        <FormDialog
            open
            onOpenChange={onOpenChange}
            title={inProject ? 'Change unit number' : 'Rename listing'}
            description={
                inProject
                    ? `Use the number the builder uses, such as P2324. It must be unique in ${property.project?.name}.`
                    : 'The name shown on the card and in matches.'
            }
            form={rename.form(property.id)}
            submitLabel="Save"
            formKey={property.id}
        >
            {({ errors }) => (
                <Field
                    label={inProject ? 'Unit number' : 'Listing name'}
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
