import { useState } from 'react';
import { FormSection, FormSheet } from '@/components/platform/form-sheet';
import { Input } from '@/components/ui/input';
import { Checkbox } from '@/components/ui/checkbox';
import { Field, SelectInput, TextArea } from '@/design-system';
import { store, update } from '@/routes/construction/parties';
import type { ConstructionOptions, ConstructionParty } from '@/types/crm';

/** Add or edit a contractor or vendor. */
export function PartySheet({
    open,
    onClose,
    party = null,
    options,
}: {
    open: boolean;
    onClose: () => void;
    party?: ConstructionParty | null;
    options: ConstructionOptions;
}) {
    const editing = party !== null;
    const [kind, setKind] = useState(party?.kind.value ?? 'contractor');

    return (
        <FormSheet
            open={open}
            onOpenChange={(next) => !next && onClose()}
            title={
                editing ? `Edit ${party.name}` : 'Add a contractor or vendor'
            }
            form={editing ? update.form(party.id) : store.form()}
            submitLabel={editing ? 'Save' : 'Add'}
            formKey={party?.id ?? 'new'}
        >
            {({ errors }) => (
                <>
                    <FormSection title="Who they are">
                        <Field
                            label="They"
                            htmlFor="pt-kind"
                            error={errors.kind}
                        >
                            <SelectInput
                                id="pt-kind"
                                name="kind"
                                options={options.partyKinds}
                                value={kind}
                                onChange={(e) => setKind(e.target.value)}
                                invalid={Boolean(errors.kind)}
                            />
                        </Field>

                        <Field
                            label="Name"
                            htmlFor="pt-name"
                            error={errors.name}
                        >
                            <Input
                                id="pt-name"
                                name="name"
                                required
                                maxLength={160}
                                defaultValue={party?.name ?? ''}
                                placeholder={
                                    kind === 'vendor'
                                        ? 'Shree Cement Traders'
                                        : 'Patil Civil Works'
                                }
                                aria-invalid={errors.name ? true : undefined}
                            />
                        </Field>

                        <Field
                            label={
                                kind === 'vendor' ? 'What they supply' : 'Trade'
                            }
                            htmlFor="pt-trade"
                            error={errors.trade}
                            optional
                        >
                            <Input
                                id="pt-trade"
                                name="trade"
                                maxLength={80}
                                defaultValue={party?.trade ?? ''}
                                placeholder={
                                    kind === 'vendor'
                                        ? 'Cement and steel'
                                        : 'Civil'
                                }
                            />
                        </Field>
                    </FormSection>

                    <FormSection title="How to reach them">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                label="Contact person"
                                htmlFor="pt-person"
                                error={errors.contact_person}
                                optional
                            >
                                <Input
                                    id="pt-person"
                                    name="contact_person"
                                    maxLength={120}
                                    defaultValue={party?.contactPerson ?? ''}
                                />
                            </Field>
                            <Field
                                label="Mobile"
                                htmlFor="pt-mobile"
                                error={errors.mobile}
                                optional
                            >
                                <Input
                                    id="pt-mobile"
                                    name="mobile"
                                    inputMode="tel"
                                    maxLength={20}
                                    defaultValue={party?.mobile ?? ''}
                                />
                            </Field>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                label="Email"
                                htmlFor="pt-email"
                                error={errors.email}
                                optional
                            >
                                <Input
                                    id="pt-email"
                                    name="email"
                                    type="email"
                                    maxLength={160}
                                    defaultValue={party?.email ?? ''}
                                    aria-invalid={
                                        errors.email ? true : undefined
                                    }
                                />
                            </Field>
                            <Field
                                label="City"
                                htmlFor="pt-city"
                                error={errors.city}
                                optional
                            >
                                <Input
                                    id="pt-city"
                                    name="city"
                                    maxLength={80}
                                    defaultValue={party?.city ?? ''}
                                />
                            </Field>
                        </div>

                        <Field
                            label="GSTIN"
                            htmlFor="pt-gstin"
                            error={errors.gstin}
                            optional
                        >
                            <Input
                                id="pt-gstin"
                                name="gstin"
                                maxLength={20}
                                defaultValue={party?.gstin ?? ''}
                                className="uppercase"
                            />
                        </Field>

                        <Field
                            label="Address"
                            htmlFor="pt-address"
                            error={errors.address}
                            optional
                        >
                            <TextArea
                                id="pt-address"
                                name="address"
                                rows={2}
                                maxLength={500}
                                defaultValue={party?.address ?? ''}
                            />
                        </Field>
                    </FormSection>

                    <FormSection title="Notes">
                        <Field
                            label="Anything worth remembering"
                            htmlFor="pt-notes"
                            error={errors.notes}
                            optional
                        >
                            <TextArea
                                id="pt-notes"
                                name="notes"
                                rows={3}
                                maxLength={2000}
                                defaultValue={party?.notes ?? ''}
                                placeholder="Rates agreed, payment terms, how they have worked out."
                            />
                        </Field>

                        <label className="flex items-center gap-2.5 text-sm text-ink">
                            <Checkbox
                                name="is_active"
                                value="1"
                                defaultChecked={party?.isActive ?? true}
                            />
                            Still working with them
                        </label>
                    </FormSection>
                </>
            )}
        </FormSheet>
    );
}
