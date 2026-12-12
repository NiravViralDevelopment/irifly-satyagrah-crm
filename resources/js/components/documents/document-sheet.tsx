import { useState } from 'react';
import { SubjectPicker } from '@/components/follow-ups/subject-picker';
import { FormSheet } from '@/components/platform/form-sheet';
import { Input } from '@/components/ui/input';
import { Field, SelectInput, TextArea } from '@/design-system';
import { nameFromFile } from '@/lib/documents';
import { lookup, store, update } from '@/routes/documents';
import type {
    DocumentFile,
    DocumentOptions,
    FollowUpSubject,
    RecordRef,
} from '@/types/crm';

/**
 * Add a file, or change a file's details. From a record's page the record is
 * fixed; from the Documents page you search for it, or leave it empty for a
 * group document (managers only).
 */
export function DocumentSheet({
    open,
    onOpenChange,
    document = null,
    record = null,
    options,
    allowGroup = false,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    document?: DocumentFile | null;
    record?: RecordRef | null;
    options: DocumentOptions;
    allowGroup?: boolean;
}) {
    const editing = document !== null;
    const [chosen, setChosen] = useState<FollowUpSubject | null>(null);
    const [name, setName] = useState(document?.name ?? '');

    return (
        <FormSheet
            open={open}
            onOpenChange={onOpenChange}
            title={editing ? 'Edit document details' : 'Add a document'}
            description={
                editing
                    ? document.originalName
                    : record
                      ? `For ${record.name}, ${record.label.toLowerCase()}.`
                      : `PDF, photo, Word or Excel, up to ${options.maxMb} MB. Files are private to your group.`
            }
            form={editing ? update.form(document.id) : store.form()}
            submitLabel={editing ? 'Save details' : 'Upload'}
            formKey={
                document?.id ?? `new-${record?.kind ?? ''}-${record?.id ?? ''}`
            }
        >
            {({ errors }) => (
                <>
                    {!editing && (
                        <Field
                            label="File"
                            htmlFor="doc-file"
                            error={errors.file}
                            hint={`Up to ${options.maxMb} MB.`}
                        >
                            <Input
                                id="doc-file"
                                name="file"
                                type="file"
                                required
                                accept={options.accept}
                                onChange={(e) => {
                                    const picked = e.target.files?.[0];

                                    if (picked && name.trim() === '') {
                                        setName(nameFromFile(picked.name));
                                    }
                                }}
                                aria-invalid={errors.file ? true : undefined}
                            />
                        </Field>
                    )}
                    {!editing &&
                        (record ? (
                            <>
                                <input
                                    type="hidden"
                                    name="record_type"
                                    value={record.kind}
                                />
                                <input
                                    type="hidden"
                                    name="record_id"
                                    value={record.id}
                                />
                            </>
                        ) : (
                            <SubjectPicker
                                value={chosen}
                                onChange={setChosen}
                                lookupUrl={lookup().url}
                                label="Belongs to"
                                placeholder="Lead, customer or listing"
                                emptyHint={
                                    allowGroup
                                        ? 'Nothing matches. Leave it empty to keep the file for the whole group.'
                                        : 'Nothing matches. Open the sale or record and add the file there.'
                                }
                                typeName="record_type"
                                idName="record_id"
                                error={errors.record_id ?? errors.record_type}
                                inputId="doc-record"
                                optional={allowGroup}
                            />
                        ))}
                    <Field label="Name" htmlFor="doc-name" error={errors.name}>
                        <Input
                            id="doc-name"
                            name="name"
                            maxLength={160}
                            required={editing}
                            value={name}
                            onChange={(e) => setName(e.target.value)}
                            placeholder="Sale agreement, Flat 1204"
                            aria-invalid={errors.name ? true : undefined}
                        />
                    </Field>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Kind"
                            htmlFor="doc-category"
                            error={errors.category}
                        >
                            <SelectInput
                                id="doc-category"
                                name="category"
                                options={options.categories}
                                defaultValue={
                                    document?.category.value ?? 'agreement'
                                }
                                invalid={Boolean(errors.category)}
                            />
                        </Field>
                        <Field
                            label="Valid till"
                            htmlFor="doc-expires"
                            error={errors.expires_on}
                            optional
                        >
                            <Input
                                id="doc-expires"
                                name="expires_on"
                                type="date"
                                defaultValue={document?.expiresOn ?? ''}
                            />
                        </Field>
                    </div>
                    <Field
                        label="Notes"
                        htmlFor="doc-notes"
                        error={errors.notes}
                        optional
                    >
                        <TextArea
                            id="doc-notes"
                            name="notes"
                            rows={2}
                            maxLength={1000}
                            defaultValue={document?.notes ?? ''}
                        />
                    </Field>
                </>
            )}
        </FormSheet>
    );
}
