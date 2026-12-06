import { usePage } from '@inertiajs/react';
import { Field, SelectInput } from '@/design-system';

/**
 * Which of the group's projects a record belongs to. New records start in the
 * project chosen in the switcher; the field is hidden while a group has none.
 */
export function ProjectSelect({
    value,
    editing,
    error,
    className,
}: {
    /** The record's project when editing. */
    value: { id: number } | null | undefined;
    editing: boolean;
    error?: string;
    className?: string;
}) {
    const { projectScope: projects } = usePage().props;

    if (projects.list.length === 0) {
        return null;
    }

    const initial = editing ? (value?.id ?? '') : (projects.current?.id ?? '');

    return (
        <Field
            label="Project"
            htmlFor="record-project"
            error={error}
            optional
            hint="Leave empty for records that belong to the whole group."
            className={className}
        >
            <SelectInput
                id="record-project"
                name="project_id"
                placeholder="Whole group"
                defaultValue={String(initial)}
                options={projects.list.map((p) => ({
                    value: String(p.id),
                    label: p.name,
                }))}
                invalid={Boolean(error)}
            />
        </Field>
    );
}
