import { useState } from 'react';
import { Input } from '@/components/ui/input';
import { Field, MoneyInput, SelectInput, TextArea } from '@/design-system';
import type { CustomerOptions, IntentValue, Requirement } from '@/types/crm';

const capitalise = (text: string) =>
    text.charAt(0).toUpperCase() + text.slice(1);

/**
 * The fields of a requirement. Used on its own (add or edit a requirement) and
 * inside the customer form with prefix "requirement", which posts requirement[intent] and so on.
 * Labels follow the intent: a seller has an expected price, a buyer a budget.
 */
export function RequirementFields({
    options,
    requirement = null,
    defaultIntent = 'buy',
    prefix = '',
    errors,
    showStatus = false,
}: {
    options: CustomerOptions;
    requirement?: Requirement | null;
    defaultIntent?: IntentValue;
    prefix?: string;
    errors: Record<string, string | undefined>;
    showStatus?: boolean;
}) {
    const [intent, setIntent] = useState<IntentValue>(
        requirement?.intent.value ?? defaultIntent,
    );
    const [type, setType] = useState(requirement?.propertyType?.value ?? '');

    const name = (field: string) => (prefix ? `${prefix}[${field}]` : field);
    const error = (field: string) =>
        errors[prefix ? `${prefix}.${field}` : field];
    const id = (field: string) => `req-${prefix || 'own'}-${field}`;

    const priceLabel =
        options.intents.find((i) => i.value === intent)?.priceLabel ?? 'Budget';
    const offering = intent === 'sell' || intent === 'rent_out';
    const typeOption = options.propertyTypes.find((t) => t.value === type);
    const showBedrooms = !type || Boolean(typeOption?.hasBedrooms);

    return (
        <div className="grid gap-x-4 gap-y-4 sm:grid-cols-2">
            <Field
                label="Customer wants to"
                htmlFor={id('intent')}
                error={error('intent')}
            >
                <SelectInput
                    id={id('intent')}
                    name={name('intent')}
                    options={options.intents.map((i) => ({
                        value: i.value,
                        label: capitalise(i.label.replace(/^Wants to /, '')),
                    }))}
                    value={intent}
                    onChange={(e) => setIntent(e.target.value as IntentValue)}
                />
            </Field>
            <Field
                label="Property type"
                htmlFor={id('property_type')}
                error={error('property_type')}
                optional
            >
                <SelectInput
                    id={id('property_type')}
                    name={name('property_type')}
                    options={options.propertyTypes}
                    placeholder="Any type"
                    value={type}
                    onChange={(e) => setType(e.target.value)}
                />
            </Field>
            <Field
                label="Category"
                htmlFor={id('property_category')}
                error={error('property_category')}
                optional
            >
                <SelectInput
                    id={id('property_category')}
                    name={name('property_category')}
                    options={options.categories}
                    placeholder="Any category"
                    defaultValue={requirement?.category?.value ?? ''}
                />
            </Field>
            {showBedrooms ? (
                <Field
                    label="Bedrooms (BHK)"
                    htmlFor={id('bedrooms')}
                    error={error('bedrooms')}
                    optional
                >
                    <SelectInput
                        id={id('bedrooms')}
                        name={name('bedrooms')}
                        options={[1, 2, 3, 4, 5, 6].map((n) => ({
                            value: String(n),
                            label: n === 6 ? '6 or more' : `${n} BHK`,
                        }))}
                        placeholder="Any"
                        defaultValue={
                            requirement?.bedrooms
                                ? String(Math.min(requirement.bedrooms, 6))
                                : ''
                        }
                    />
                </Field>
            ) : (
                <div aria-hidden="true" className="hidden sm:block" />
            )}

            <MoneyInput
                label={offering ? priceLabel : `${priceLabel} from`}
                name={name('budget_from')}
                defaultValue={requirement?.budgetFrom ?? null}
                error={error('budget_from')}
                optional
            />
            {offering ? (
                <div aria-hidden="true" className="hidden sm:block" />
            ) : (
                <MoneyInput
                    label={`${priceLabel} up to`}
                    name={name('budget_to')}
                    defaultValue={requirement?.budgetTo ?? null}
                    error={error('budget_to')}
                    optional
                />
            )}

            <Field
                label={offering ? 'Area (sq ft)' : 'Area from (sq ft)'}
                htmlFor={id('area_from')}
                error={error('area_from')}
                optional
            >
                <Input
                    id={id('area_from')}
                    name={name('area_from')}
                    inputMode="numeric"
                    defaultValue={requirement?.areaFrom ?? ''}
                />
            </Field>
            {offering ? (
                <div aria-hidden="true" className="hidden sm:block" />
            ) : (
                <Field
                    label="Area up to (sq ft)"
                    htmlFor={id('area_to')}
                    error={error('area_to')}
                    optional
                >
                    <Input
                        id={id('area_to')}
                        name={name('area_to')}
                        inputMode="numeric"
                        defaultValue={requirement?.areaTo ?? ''}
                    />
                </Field>
            )}

            <Field
                label={offering ? 'Property location' : 'Preferred locations'}
                htmlFor={id('locations')}
                error={error('locations')}
                hint={offering ? undefined : 'Separate areas with commas.'}
                className="sm:col-span-2"
                optional
            >
                <Input
                    id={id('locations')}
                    name={name('locations')}
                    maxLength={255}
                    defaultValue={requirement?.locations ?? ''}
                    placeholder={
                        offering ? 'Baner, Pune' : 'Andheri West, Powai'
                    }
                />
            </Field>

            <Field
                label={offering ? 'Wants to close' : 'Wants to move'}
                htmlFor={id('timeline')}
                error={error('timeline')}
                optional
            >
                <SelectInput
                    id={id('timeline')}
                    name={name('timeline')}
                    options={options.timelines}
                    placeholder="Not known"
                    defaultValue={requirement?.timeline?.value ?? ''}
                />
            </Field>
            {intent === 'buy' ? (
                <Field
                    label="Home loan"
                    htmlFor={id('loan_required')}
                    error={error('loan_required')}
                    optional
                >
                    <SelectInput
                        id={id('loan_required')}
                        name={name('loan_required')}
                        options={[
                            { value: '1', label: 'Needs a loan' },
                            { value: '0', label: 'Paying in full' },
                        ]}
                        placeholder="Not known"
                        defaultValue={
                            requirement?.loanRequired === null ||
                            requirement?.loanRequired === undefined
                                ? ''
                                : requirement.loanRequired
                                  ? '1'
                                  : '0'
                        }
                    />
                </Field>
            ) : (
                <div aria-hidden="true" className="hidden sm:block" />
            )}

            {showStatus && (
                <Field
                    label="Status"
                    htmlFor={id('status')}
                    error={error('status')}
                >
                    <SelectInput
                        id={id('status')}
                        name={name('status')}
                        options={options.requirementStatuses}
                        defaultValue={requirement?.status.value ?? 'active'}
                    />
                </Field>
            )}

            <Field
                label="Notes"
                htmlFor={id('notes')}
                error={error('notes')}
                className="sm:col-span-2"
                optional
            >
                <TextArea
                    id={id('notes')}
                    name={name('notes')}
                    maxLength={2000}
                    rows={2}
                    defaultValue={requirement?.notes ?? ''}
                    placeholder="East-facing, near a metro station, gated society"
                />
            </Field>
        </div>
    );
}
