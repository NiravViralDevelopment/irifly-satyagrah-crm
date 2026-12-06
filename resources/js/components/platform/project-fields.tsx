import type { ReactNode } from 'react';
import { Input } from '@/components/ui/input';
import { Field, SelectInput, TextArea } from '@/design-system';
import type { PlatformOptions, Project } from '@/types/platform';

/** The fields of a project or site, shared by the group's Projects page and the platform console. */
export function ProjectFields({
    project,
    options,
    errors,
    afterName,
    hideUnitCount = false,
}: {
    project: Project | null;
    options: Pick<PlatformOptions, 'projectTypes' | 'projectStatuses'>;
    errors: Record<string, string | undefined>;
    /** Shown right under the name, such as the units to create. */
    afterName?: ReactNode;
    /** When units are created, their number is counted for you. */
    hideUnitCount?: boolean;
}) {
    return (
        <>
            <Field
                label="Project or site name"
                htmlFor="p-name"
                error={errors.name}
            >
                <Input
                    id="p-name"
                    name="name"
                    required
                    maxLength={150}
                    defaultValue={project?.name ?? ''}
                    placeholder="Bhavya Villa"
                    aria-invalid={errors.name ? true : undefined}
                />
            </Field>
            {afterName}
            <div className="grid gap-4 sm:grid-cols-2">
                <Field label="Type" htmlFor="p-type" error={errors.type}>
                    <SelectInput
                        id="p-type"
                        name="type"
                        defaultValue={project?.type.value ?? 'residential'}
                        options={options.projectTypes}
                    />
                </Field>
                <Field label="Stage" htmlFor="p-status" error={errors.status}>
                    <SelectInput
                        id="p-status"
                        name="status"
                        defaultValue={
                            project?.status.value ?? 'under_construction'
                        }
                        options={options.projectStatuses}
                    />
                </Field>
                <Field
                    label="Short code"
                    htmlFor="p-code"
                    error={errors.code}
                    optional
                    hint="For your own reference, such as BV."
                >
                    <Input
                        id="p-code"
                        name="code"
                        maxLength={20}
                        defaultValue={project?.code ?? ''}
                    />
                </Field>
                {!hideUnitCount && (
                    <Field
                        label="Total units"
                        htmlFor="p-units"
                        error={errors.total_units}
                        optional
                    >
                        <Input
                            id="p-units"
                            name="total_units"
                            type="number"
                            min={1}
                            max={100000}
                            defaultValue={project?.totalUnits ?? ''}
                        />
                    </Field>
                )}
                <Field
                    label="Locality"
                    htmlFor="p-locality"
                    error={errors.locality}
                    optional
                >
                    <Input
                        id="p-locality"
                        name="locality"
                        maxLength={150}
                        defaultValue={project?.locality ?? ''}
                    />
                </Field>
                <Field
                    label="City"
                    htmlFor="p-city"
                    error={errors.city}
                    optional
                >
                    <Input
                        id="p-city"
                        name="city"
                        maxLength={100}
                        defaultValue={project?.city ?? ''}
                    />
                </Field>
                <Field
                    label="RERA number"
                    htmlFor="p-rera"
                    error={errors.rera_number}
                    optional
                >
                    <Input
                        id="p-rera"
                        name="rera_number"
                        maxLength={60}
                        defaultValue={project?.reraNumber ?? ''}
                    />
                </Field>
                <Field
                    label="Possession date"
                    htmlFor="p-possession"
                    error={errors.possession_date}
                    optional
                >
                    <Input
                        id="p-possession"
                        name="possession_date"
                        type="date"
                        defaultValue={project?.possessionDate ?? ''}
                    />
                </Field>
            </div>
            <Field
                label="Site address"
                htmlFor="p-address"
                error={errors.address}
                optional
            >
                <Input
                    id="p-address"
                    name="address"
                    maxLength={255}
                    defaultValue={project?.address ?? ''}
                />
            </Field>
            <Field
                label="Description"
                htmlFor="p-description"
                error={errors.description}
                optional
            >
                <TextArea
                    id="p-description"
                    name="description"
                    rows={3}
                    maxLength={5000}
                    defaultValue={project?.description ?? ''}
                />
            </Field>
        </>
    );
}
