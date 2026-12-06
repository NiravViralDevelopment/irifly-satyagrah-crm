import { useState } from 'react';
import { Input } from '@/components/ui/input';
import { Field, SelectInput } from '@/design-system';
import { MAX_UNITS, previewNumbers } from '@/lib/units';
import type { PlatformOptions, Project } from '@/types/platform';

type Errors = Record<string, string | undefined>;

/**
 * What a project sells and how many. Each unit becomes a card in Properties,
 * numbered 1, 2, 3 ...; open a card to give it the builder's own number.
 */
export function UnitFields({
    options,
    errors,
    project = null,
}: {
    options: Pick<PlatformOptions, 'unitTypes'>;
    errors: Errors;
    /** When adding more units to a project: carry on from its numbers. */
    project?: Project | null;
}) {
    const [type, setType] = useState(project?.units.type ?? 'house');
    const [count, setCount] = useState('');
    const start = Number(project?.units.next ?? 1) || 1;
    const total = Number(count) || 0;
    const typeLabel =
        options.unitTypes.find((t) => t.value === type)?.label ?? 'Unit';

    return (
        <div className="grid gap-4 sm:grid-cols-2">
            <Field
                label="What does it sell?"
                htmlFor="u-type"
                error={errors.unit_type}
            >
                <SelectInput
                    id="u-type"
                    name="unit_type"
                    value={type}
                    onChange={(e) => setType(e.target.value)}
                    options={options.unitTypes}
                />
            </Field>
            <Field
                label={project ? 'How many more?' : 'How many?'}
                htmlFor="u-count"
                error={errors.unit_count}
            >
                <Input
                    id="u-count"
                    name="unit_count"
                    type="number"
                    inputMode="numeric"
                    min={1}
                    max={MAX_UNITS}
                    required
                    value={count}
                    onChange={(e) => setCount(e.target.value)}
                    placeholder="50"
                    aria-invalid={errors.unit_count ? true : undefined}
                />
            </Field>
            <p
                className="text-sm text-ink-muted sm:col-span-2"
                aria-live="polite"
            >
                {total > 0 && total <= MAX_UNITS
                    ? `${total} ${total === 1 ? 'card' : 'cards'} in Properties: ${typeLabel} ${previewNumbers(start, total)}. Open any card to change its number, price and size.`
                    : 'Each unit gets a card in Properties, numbered 1, 2, 3 and so on. Open a card to change its number to your own, such as P2324.'}
            </p>
        </div>
    );
}
