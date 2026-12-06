import { useState } from 'react';
import { Input } from '@/components/ui/input';
import { Field, MoneyInput, SelectInput } from '@/design-system';
import { MAX_UNITS, previewUnits, unitCount } from '@/lib/units';
import type { UnitSpec } from '@/lib/units';
import { cn } from '@/lib/utils';
import type { PlatformOptions, Project } from '@/types/platform';

type Errors = Record<string, string | undefined>;

const num = (v: string, fallback = 0) =>
    v === '' || Number.isNaN(Number(v)) ? fallback : Number(v);

/**
 * What a project sells and how its units are numbered. Each unit becomes a
 * listing card in Properties, ready to mark booked or sold.
 */
export function UnitFields({
    options,
    errors,
    project = null,
    nextStart = 1,
}: {
    options: Pick<PlatformOptions, 'unitTypes'>;
    errors: Errors;
    /** When adding more units: start from the project's own numbering. */
    project?: Project | null;
    nextStart?: number;
}) {
    const [type, setType] = useState(project?.units.type ?? 'flat');
    const [scheme, setScheme] = useState<'sequence' | 'floor'>(
        project?.units.scheme ?? 'sequence',
    );
    const [prefix, setPrefix] = useState(project?.units.prefix ?? '');
    const [start, setStart] = useState(String(nextStart));
    const [count, setCount] = useState('');
    const [digits, setDigits] = useState(String(project?.units.digits ?? 3));
    const [floorFrom, setFloorFrom] = useState('1');
    const [floorTo, setFloorTo] = useState('');
    const [perFloor, setPerFloor] = useState('4');

    const spec: UnitSpec =
        scheme === 'floor'
            ? {
                  scheme,
                  prefix,
                  floorFrom: num(floorFrom, 1),
                  floorTo: num(floorTo, -1),
                  perFloor: num(perFloor),
              }
            : {
                  scheme,
                  prefix,
                  start: num(start, 1),
                  count: num(count),
                  digits: num(digits, 1),
              };
    const total = unitCount(spec);
    const hasBedrooms =
        options.unitTypes.find((t) => t.value === type)?.hasBedrooms ?? false;

    return (
        <div className="flex flex-col gap-4">
            <input type="hidden" name="listing_type" value="sell" />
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

            <fieldset className="flex flex-col gap-2">
                <legend className="mb-1.5 text-xs font-medium text-ink-muted">
                    How are the units numbered?
                </legend>
                <input type="hidden" name="unit_scheme" value={scheme} />
                <div className="grid gap-2 sm:grid-cols-2" role="radiogroup">
                    {[
                        {
                            value: 'sequence' as const,
                            title: 'One after another',
                            example: 'B001, B002, B003',
                        },
                        {
                            value: 'floor' as const,
                            title: 'By floor',
                            example: '101, 102 … 3104',
                        },
                    ].map((o) => (
                        <button
                            key={o.value}
                            type="button"
                            role="radio"
                            aria-checked={scheme === o.value}
                            onClick={() => setScheme(o.value)}
                            className={cn(
                                'rounded-md border px-3 py-2 text-left',
                                scheme === o.value
                                    ? 'border-tide bg-tide-soft'
                                    : 'border-line-strong hover:bg-surface-sunken',
                            )}
                        >
                            <span className="block text-sm font-medium text-ink">
                                {o.title}
                            </span>
                            <span className="block text-xs text-ink-muted tabular-nums">
                                {o.example}
                            </span>
                        </button>
                    ))}
                </div>
            </fieldset>

            <div className="grid gap-4 sm:grid-cols-4">
                <Field
                    label="Prefix"
                    htmlFor="u-prefix"
                    error={errors.unit_prefix}
                    optional
                >
                    <Input
                        id="u-prefix"
                        name="unit_prefix"
                        maxLength={10}
                        value={prefix}
                        onChange={(e) => setPrefix(e.target.value)}
                        placeholder={scheme === 'floor' ? 'P' : 'B'}
                    />
                </Field>
                {scheme === 'sequence' ? (
                    <>
                        <Field
                            label="Start at"
                            htmlFor="u-start"
                            error={errors.unit_start}
                        >
                            <Input
                                id="u-start"
                                name="unit_start"
                                type="number"
                                min={0}
                                value={start}
                                onChange={(e) => setStart(e.target.value)}
                            />
                        </Field>
                        <Field
                            label="How many"
                            htmlFor="u-count"
                            error={errors.unit_count}
                        >
                            <Input
                                id="u-count"
                                name="unit_count"
                                type="number"
                                min={1}
                                max={MAX_UNITS}
                                required
                                value={count}
                                onChange={(e) => setCount(e.target.value)}
                                placeholder="48"
                            />
                        </Field>
                        <Field
                            label="Digits"
                            htmlFor="u-digits"
                            error={errors.unit_digits}
                        >
                            <SelectInput
                                id="u-digits"
                                name="unit_digits"
                                value={digits}
                                onChange={(e) => setDigits(e.target.value)}
                                options={[
                                    { value: '1', label: '1, 2, 3' },
                                    { value: '2', label: '01, 02' },
                                    { value: '3', label: '001, 002' },
                                    { value: '4', label: '0001' },
                                ]}
                            />
                        </Field>
                    </>
                ) : (
                    <>
                        <Field
                            label="From floor"
                            htmlFor="u-from"
                            error={errors.floor_from}
                        >
                            <Input
                                id="u-from"
                                name="floor_from"
                                type="number"
                                min={0}
                                max={200}
                                required
                                value={floorFrom}
                                onChange={(e) => setFloorFrom(e.target.value)}
                            />
                        </Field>
                        <Field
                            label="To floor"
                            htmlFor="u-to"
                            error={errors.floor_to}
                        >
                            <Input
                                id="u-to"
                                name="floor_to"
                                type="number"
                                min={0}
                                max={200}
                                required
                                value={floorTo}
                                onChange={(e) => setFloorTo(e.target.value)}
                                placeholder="31"
                            />
                        </Field>
                        <Field
                            label="On each floor"
                            htmlFor="u-per"
                            error={errors.per_floor}
                        >
                            <Input
                                id="u-per"
                                name="per_floor"
                                type="number"
                                min={1}
                                max={99}
                                required
                                value={perFloor}
                                onChange={(e) => setPerFloor(e.target.value)}
                            />
                        </Field>
                    </>
                )}
            </div>

            <p
                className={cn(
                    'rounded-md px-3 py-2 text-sm',
                    total > MAX_UNITS
                        ? 'bg-coral-soft text-coral-ink'
                        : 'bg-surface-sunken text-ink',
                )}
                aria-live="polite"
            >
                {total === 0
                    ? 'Enter how many units to see their numbers.'
                    : total > MAX_UNITS
                      ? `That is ${total} units. Add up to ${MAX_UNITS} at a time.`
                      : `${total} unit ${total === 1 ? 'card' : 'cards'}: ${previewUnits(spec)}`}
            </p>

            <div className="grid gap-4 sm:grid-cols-3">
                <MoneyInput
                    label="Price of each unit"
                    name="unit_price"
                    optional
                    error={errors.unit_price}
                />
                <Field
                    label="Area, sq ft"
                    htmlFor="u-area"
                    error={errors.unit_area}
                    optional
                >
                    <Input
                        id="u-area"
                        name="unit_area"
                        type="number"
                        min={0}
                        step="any"
                    />
                </Field>
                {hasBedrooms && (
                    <Field
                        label="BHK"
                        htmlFor="u-bhk"
                        error={errors.unit_bedrooms}
                        optional
                    >
                        <Input
                            id="u-bhk"
                            name="unit_bedrooms"
                            type="number"
                            min={0}
                            max={20}
                        />
                    </Field>
                )}
            </div>
            <p className="-mt-2 text-xs text-ink-muted">
                Price, area and BHK can be left empty and set on each unit
                later. Rename any unit from its listing.
            </p>
        </div>
    );
}
