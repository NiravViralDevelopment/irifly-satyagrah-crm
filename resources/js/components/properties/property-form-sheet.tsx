import { Form } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { Spinner } from '@/components/ui/spinner';
import { Field, MoneyInput, SelectInput, TextArea } from '@/design-system';
import { store, update } from '@/routes/properties';
import type {
    Agent,
    Option,
    PropertyDetail,
    PropertyOptions,
} from '@/types/crm';
import { ProjectSelect } from '@/components/platform/project-select';

/** Which category a property type usually belongs to, so the form can suggest it. */
const categoryFor: Record<string, string> = {
    flat: 'residential',
    villa: 'residential',
    bungalow: 'residential',
    penthouse: 'luxury',
    office_space: 'commercial',
    shop: 'commercial',
    house: 'residential',
    warehouse: 'industrial',
    factory: 'industrial',
    residential_plot: 'plot_land',
    commercial_plot: 'plot_land',
    farmhouse: 'agricultural_land',
};

const numberOptions = (
    from: number,
    to: number,
    label = (n: number) => String(n),
) =>
    Array.from({ length: to - from + 1 }, (_, i) => from + i).map((n) => ({
        value: String(n),
        label: label(n),
    }));

function Section({ title, children }: { title: string; children: ReactNode }) {
    return (
        <fieldset className="grid gap-x-4 gap-y-4 border-t border-line px-6 py-5 first:border-t-0 sm:grid-cols-2">
            <legend className="sr-only">{title}</legend>
            <p
                aria-hidden="true"
                className="text-sm font-semibold text-ink sm:col-span-2"
            >
                {title}
            </p>
            {children}
        </fieldset>
    );
}

/** Add or edit a listing in a side panel. Photos are added on the listing's page. */
export function PropertyFormSheet({
    open,
    onOpenChange,
    property = null,
    team,
    owners,
    options,
    canAssign,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    property?: PropertyDetail | null;
    team: Agent[];
    owners: Option[];
    options: PropertyOptions;
    canAssign: boolean;
}) {
    const editing = property !== null;
    const [listing, setListing] = useState(
        property?.listingType.value ?? 'sell',
    );
    const [type, setType] = useState(property?.propertyType.value ?? 'flat');
    const [category, setCategory] = useState(
        property?.category.value ?? 'residential',
    );

    const listingOption = options.listingTypes.find((l) => l.value === listing);
    const hasBedrooms =
        options.propertyTypes.find((t) => t.value === type)?.hasBedrooms ??
        true;
    const isPlot = type === 'residential_plot' || type === 'commercial_plot';

    return (
        <Sheet open={open} onOpenChange={onOpenChange}>
            <SheetContent
                side="right"
                className="w-full gap-0 overflow-y-auto bg-surface p-0 sm:max-w-2xl"
            >
                <SheetHeader className="border-b border-line px-6 py-4">
                    <SheetTitle className="text-base font-semibold text-ink">
                        {editing ? `Edit ${property.reference}` : 'Add listing'}
                    </SheetTitle>
                    <SheetDescription className="text-sm text-ink-muted">
                        {editing
                            ? 'Price changes are noted in the listing’s activity.'
                            : 'Name, type, price and locality are required. Add photos after saving.'}
                    </SheetDescription>
                </SheetHeader>

                <Form
                    key={`${property?.id ?? 'new'}-${open ? 'open' : 'closed'}`}
                    {...(editing ? update.form(property.id) : store.form())}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                    className="flex flex-col"
                >
                    {({ processing, errors }) => (
                        <>
                            <Section title="The listing">
                                <Field
                                    label="Listing name"
                                    htmlFor="property-name"
                                    error={errors.name}
                                    hint="What your team calls it, such as “3 BHK, Skyline Heights 1204”."
                                    className="sm:col-span-2"
                                >
                                    <Input
                                        id="property-name"
                                        name="name"
                                        required
                                        maxLength={150}
                                        defaultValue={property?.name ?? ''}
                                        aria-invalid={
                                            errors.name ? true : undefined
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Unit number"
                                    htmlFor="property-unit-number"
                                    error={errors.unit_number}
                                    hint="Its number in the project, such as 12 or P2324."
                                    optional
                                >
                                    <Input
                                        id="property-unit-number"
                                        name="unit_number"
                                        maxLength={30}
                                        autoComplete="off"
                                        defaultValue={
                                            property?.unitNumber ?? ''
                                        }
                                        aria-invalid={
                                            errors.unit_number
                                                ? true
                                                : undefined
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Offered"
                                    htmlFor="property-listing"
                                    error={errors.listing_type}
                                >
                                    <SelectInput
                                        id="property-listing"
                                        name="listing_type"
                                        options={options.listingTypes}
                                        value={listing}
                                        onChange={(e) =>
                                            setListing(
                                                e.target
                                                    .value as typeof listing,
                                            )
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Property type"
                                    htmlFor="property-type"
                                    error={errors.property_type}
                                >
                                    <SelectInput
                                        id="property-type"
                                        name="property_type"
                                        options={options.propertyTypes}
                                        value={type}
                                        onChange={(e) => {
                                            setType(e.target.value);

                                            if (!editing) {
                                                setCategory(
                                                    listing !== 'sell' &&
                                                        [
                                                            'flat',
                                                            'villa',
                                                            'bungalow',
                                                            'penthouse',
                                                        ].includes(
                                                            e.target.value,
                                                        )
                                                        ? 'rental'
                                                        : (categoryFor[
                                                              e.target.value
                                                          ] ?? category),
                                                );
                                            }
                                        }}
                                    />
                                </Field>
                                <Field
                                    label="Category"
                                    htmlFor="property-category"
                                    error={errors.property_category}
                                >
                                    <SelectInput
                                        id="property-category"
                                        name="property_category"
                                        options={options.categories}
                                        value={category}
                                        onChange={(e) =>
                                            setCategory(e.target.value)
                                        }
                                    />
                                </Field>
                                {!editing && (
                                    <Field
                                        label="Status"
                                        htmlFor="property-status"
                                        error={errors.status}
                                    >
                                        <SelectInput
                                            id="property-status"
                                            name="status"
                                            options={options.statuses.filter(
                                                (s) =>
                                                    s.value === 'available' ||
                                                    s.value === 'withdrawn',
                                            )}
                                            defaultValue="available"
                                        />
                                    </Field>
                                )}
                            </Section>

                            <Section title="Price">
                                <MoneyInput
                                    label={listingOption?.priceLabel ?? 'Price'}
                                    name="price"
                                    defaultValue={property?.price ?? null}
                                    error={errors.price}
                                />
                                {listing !== 'sell' ? (
                                    <MoneyInput
                                        label="Security deposit"
                                        name="deposit"
                                        defaultValue={property?.deposit ?? null}
                                        error={errors.deposit}
                                        optional
                                    />
                                ) : (
                                    <div
                                        aria-hidden="true"
                                        className="hidden sm:block"
                                    />
                                )}
                                <label className="flex items-center gap-2.5 text-sm text-ink sm:col-span-2">
                                    <input
                                        type="checkbox"
                                        name="price_negotiable"
                                        value="1"
                                        defaultChecked={
                                            property?.priceNegotiable ?? false
                                        }
                                        className="size-4 accent-tide"
                                    />
                                    Price is negotiable
                                </label>
                            </Section>

                            <Section title="Size and layout">
                                <div className="grid grid-cols-[1fr_auto] gap-2">
                                    <Field
                                        label="Area"
                                        htmlFor="property-area"
                                        error={errors.area}
                                        optional
                                    >
                                        <Input
                                            id="property-area"
                                            name="area"
                                            inputMode="decimal"
                                            defaultValue={
                                                property?.area
                                                    ? String(
                                                          Number(property.area),
                                                      )
                                                    : ''
                                            }
                                        />
                                    </Field>
                                    <Field
                                        label="Unit"
                                        htmlFor="property-area-unit"
                                        error={errors.area_unit}
                                    >
                                        <SelectInput
                                            id="property-area-unit"
                                            name="area_unit"
                                            options={options.areaUnits}
                                            defaultValue={
                                                property?.areaUnit.value ??
                                                'sq_ft'
                                            }
                                            className="w-28"
                                        />
                                    </Field>
                                </div>
                                {hasBedrooms ? (
                                    <Field
                                        label="Bedrooms (BHK)"
                                        htmlFor="property-bedrooms"
                                        error={errors.bedrooms}
                                        optional
                                    >
                                        <SelectInput
                                            id="property-bedrooms"
                                            name="bedrooms"
                                            options={numberOptions(
                                                1,
                                                10,
                                                (n) => `${n} BHK`,
                                            )}
                                            placeholder="Not set"
                                            defaultValue={
                                                property?.bedrooms
                                                    ? String(property.bedrooms)
                                                    : ''
                                            }
                                        />
                                    </Field>
                                ) : (
                                    <div
                                        aria-hidden="true"
                                        className="hidden sm:block"
                                    />
                                )}
                                {!isPlot && (
                                    <>
                                        <Field
                                            label="Bathrooms"
                                            htmlFor="property-bathrooms"
                                            error={errors.bathrooms}
                                            optional
                                        >
                                            <SelectInput
                                                id="property-bathrooms"
                                                name="bathrooms"
                                                options={numberOptions(0, 10)}
                                                placeholder="Not set"
                                                defaultValue={
                                                    property?.bathrooms !==
                                                        null &&
                                                    property?.bathrooms !==
                                                        undefined
                                                        ? String(
                                                              property.bathrooms,
                                                          )
                                                        : ''
                                                }
                                            />
                                        </Field>
                                        <Field
                                            label="Furnishing"
                                            htmlFor="property-furnishing"
                                            error={errors.furnishing}
                                            optional
                                        >
                                            <SelectInput
                                                id="property-furnishing"
                                                name="furnishing"
                                                options={options.furnishings}
                                                placeholder="Not set"
                                                defaultValue={
                                                    property?.furnishing
                                                        ?.value ?? ''
                                                }
                                            />
                                        </Field>
                                        <Field
                                            label="Floor"
                                            htmlFor="property-floor"
                                            error={errors.floor}
                                            hint="0 for ground floor."
                                            optional
                                        >
                                            <Input
                                                id="property-floor"
                                                name="floor"
                                                inputMode="numeric"
                                                defaultValue={
                                                    property?.floor ?? ''
                                                }
                                            />
                                        </Field>
                                        <Field
                                            label="Total floors in the building"
                                            htmlFor="property-total-floors"
                                            error={errors.total_floors}
                                            optional
                                        >
                                            <Input
                                                id="property-total-floors"
                                                name="total_floors"
                                                inputMode="numeric"
                                                defaultValue={
                                                    property?.totalFloors ?? ''
                                                }
                                            />
                                        </Field>
                                        <Field
                                            label="Parking spaces"
                                            htmlFor="property-parking"
                                            error={errors.parking}
                                            optional
                                        >
                                            <SelectInput
                                                id="property-parking"
                                                name="parking"
                                                options={numberOptions(0, 10)}
                                                placeholder="Not set"
                                                defaultValue={
                                                    property?.parking !==
                                                        null &&
                                                    property?.parking !==
                                                        undefined
                                                        ? String(
                                                              property.parking,
                                                          )
                                                        : ''
                                                }
                                            />
                                        </Field>
                                    </>
                                )}
                                <Field
                                    label="Facing"
                                    htmlFor="property-facing"
                                    error={errors.facing}
                                    optional
                                >
                                    <SelectInput
                                        id="property-facing"
                                        name="facing"
                                        options={options.facings}
                                        placeholder="Not set"
                                        defaultValue={
                                            property?.facing?.value ?? ''
                                        }
                                    />
                                </Field>
                            </Section>

                            <Section title="Location">
                                <Field
                                    label="Locality"
                                    htmlFor="property-locality"
                                    error={errors.locality}
                                >
                                    <Input
                                        id="property-locality"
                                        name="locality"
                                        required
                                        maxLength={150}
                                        placeholder="For example, Andheri West"
                                        defaultValue={property?.locality ?? ''}
                                        aria-invalid={
                                            errors.locality ? true : undefined
                                        }
                                    />
                                </Field>
                                <Field
                                    label="City"
                                    htmlFor="property-city"
                                    error={errors.city}
                                    optional
                                >
                                    <Input
                                        id="property-city"
                                        name="city"
                                        maxLength={100}
                                        defaultValue={property?.city ?? ''}
                                    />
                                </Field>
                                <ProjectSelect
                                    value={property?.project}
                                    editing={editing}
                                    error={errors.project_id}
                                />
                                <Field
                                    label="Project or building"
                                    htmlFor="property-project"
                                    error={errors.project_name}
                                    optional
                                >
                                    <Input
                                        id="property-project"
                                        name="project_name"
                                        maxLength={150}
                                        defaultValue={
                                            property?.projectName ?? ''
                                        }
                                    />
                                </Field>
                                <Field
                                    label="PIN code"
                                    htmlFor="property-pincode"
                                    error={errors.pincode}
                                    optional
                                >
                                    <Input
                                        id="property-pincode"
                                        name="pincode"
                                        inputMode="numeric"
                                        maxLength={7}
                                        defaultValue={property?.pincode ?? ''}
                                    />
                                </Field>
                                <Field
                                    label="Address"
                                    htmlFor="property-address"
                                    error={errors.address}
                                    className="sm:col-span-2"
                                    optional
                                >
                                    <Input
                                        id="property-address"
                                        name="address"
                                        maxLength={255}
                                        defaultValue={property?.address ?? ''}
                                    />
                                </Field>
                            </Section>

                            <Section title="Availability and paperwork">
                                <Field
                                    label="Possession"
                                    htmlFor="property-possession"
                                    error={errors.possession}
                                    optional
                                >
                                    <SelectInput
                                        id="property-possession"
                                        name="possession"
                                        options={options.possessions}
                                        placeholder="Not set"
                                        defaultValue={
                                            property?.possession?.value ?? ''
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Available from"
                                    htmlFor="property-available"
                                    error={errors.available_from}
                                    optional
                                >
                                    <Input
                                        id="property-available"
                                        name="available_from"
                                        type="date"
                                        defaultValue={
                                            property?.availableFrom ?? ''
                                        }
                                    />
                                </Field>
                                <Field
                                    label="RERA registration number"
                                    htmlFor="property-rera"
                                    error={errors.rera_number}
                                    optional
                                >
                                    <Input
                                        id="property-rera"
                                        name="rera_number"
                                        maxLength={60}
                                        defaultValue={
                                            property?.reraNumber ?? ''
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Owner"
                                    htmlFor="property-owner"
                                    error={errors.owner_customer_id}
                                    hint="A seller or landlord from Customers."
                                    optional
                                >
                                    <SelectInput
                                        id="property-owner"
                                        name="owner_customer_id"
                                        options={owners}
                                        placeholder="Not linked"
                                        defaultValue={
                                            property?.owner
                                                ? String(property.owner.id)
                                                : ''
                                        }
                                    />
                                </Field>
                                {canAssign && (
                                    <Field
                                        label="Listing agent"
                                        htmlFor="property-agent"
                                        error={errors.assigned_to}
                                        optional
                                    >
                                        <SelectInput
                                            id="property-agent"
                                            name="assigned_to"
                                            options={team.map((a) => ({
                                                value: String(a.id),
                                                label: a.role
                                                    ? `${a.name} (${a.role})`
                                                    : a.name,
                                            }))}
                                            placeholder="Unassigned"
                                            defaultValue={
                                                property?.assignee
                                                    ? String(
                                                          property.assignee.id,
                                                      )
                                                    : ''
                                            }
                                        />
                                    </Field>
                                )}
                                <Field
                                    label="Description"
                                    htmlFor="property-description"
                                    error={errors.description}
                                    className="sm:col-span-2"
                                    optional
                                >
                                    <TextArea
                                        id="property-description"
                                        name="description"
                                        rows={4}
                                        maxLength={10000}
                                        defaultValue={
                                            property?.description ?? ''
                                        }
                                    />
                                </Field>
                            </Section>

                            <div className="sticky bottom-0 flex justify-end gap-2 border-t border-line bg-surface px-6 py-3">
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => onOpenChange(false)}
                                >
                                    Cancel
                                </Button>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    {editing ? 'Save changes' : 'Add listing'}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </SheetContent>
        </Sheet>
    );
}
