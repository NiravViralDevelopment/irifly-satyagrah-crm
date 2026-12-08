import { useState } from 'react';
import { FormSheet } from '@/components/platform/form-sheet';
import { Input } from '@/components/ui/input';
import { Field, MoneyInput, SelectInput, TextArea } from '@/design-system';
import { parseQuantity, withUnit } from '@/lib/construction';
import { formatINR } from '@/lib/format';
import { store } from '@/routes/construction/stock';
import type { MaterialChoice, Option } from '@/types/crm';

const WORDING: Record<
    string,
    { title: string; description: string; submit: string }
> = {
    receipt: {
        title: 'Take in a delivery',
        description: 'Material arriving on site, outside a purchase order.',
        submit: 'Take it in',
    },
    issue: {
        title: 'Issue to the work',
        description: 'Material leaving the store for the work on site.',
        submit: 'Issue material',
    },
    return: {
        title: 'Return to store',
        description: 'Material coming back unused from the work.',
        submit: 'Return material',
    },
    adjustment: {
        title: 'Adjust the stock',
        description:
            'Put the books right after a count. A minus figure takes stock off.',
        submit: 'Adjust stock',
    },
};

/** Record material moving on or off site (modules 94 and 98). */
export function MovementSheet({
    open,
    onClose,
    kind,
    projects,
    materials,
    milestones,
    parties,
    defaultProjectId,
    defaultMaterialId = null,
    today,
}: {
    open: boolean;
    onClose: () => void;
    kind: string;
    projects: Option[];
    materials: MaterialChoice[];
    milestones: Option[];
    parties: Option[];
    defaultProjectId: number | null;
    defaultMaterialId?: number | null;
    today: string;
}) {
    const [materialId, setMaterialId] = useState(
        defaultMaterialId ? String(defaultMaterialId) : '',
    );
    const [quantity, setQuantity] = useState('');
    const [rate, setRate] = useState<number | null>(null);

    const chosen = materials.find((m) => m.value === materialId) ?? null;
    const wording = WORDING[kind] ?? WORDING.receipt;
    const takesStock = kind === 'issue';
    const pricedHere = kind === 'receipt' || kind === 'adjustment';
    const thousandths = parseQuantity(quantity);
    const value =
        thousandths !== null && rate !== null
            ? Math.trunc((rate * Math.abs(thousandths)) / 1000)
            : null;
    const tooMuch =
        takesStock &&
        chosen !== null &&
        thousandths !== null &&
        thousandths > chosen.inHand;

    return (
        <FormSheet
            open={open}
            onOpenChange={(next) => !next && onClose()}
            title={wording.title}
            description={wording.description}
            form={store.form()}
            submitLabel={wording.submit}
            formKey={kind}
        >
            {({ errors }) => (
                <>
                    <input type="hidden" name="kind" value={kind} />

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Project"
                            htmlFor="sm-project"
                            error={errors.project_id}
                        >
                            <SelectInput
                                id="sm-project"
                                name="project_id"
                                required
                                options={projects}
                                placeholder="Choose a project…"
                                defaultValue={
                                    defaultProjectId
                                        ? String(defaultProjectId)
                                        : ''
                                }
                                invalid={Boolean(errors.project_id)}
                            />
                        </Field>
                        <Field
                            label="Day"
                            htmlFor="sm-date"
                            error={errors.happened_on}
                        >
                            <Input
                                id="sm-date"
                                name="happened_on"
                                type="date"
                                required
                                max={today}
                                defaultValue={today}
                                aria-invalid={
                                    errors.happened_on ? true : undefined
                                }
                            />
                        </Field>
                    </div>

                    <Field
                        label="Material"
                        htmlFor="sm-material"
                        error={errors.material_id}
                        hint={
                            chosen
                                ? `${withUnit(chosen.inHand, chosen.unit)} on site now`
                                : undefined
                        }
                    >
                        <SelectInput
                            id="sm-material"
                            name="material_id"
                            required
                            options={materials}
                            placeholder="Choose a material…"
                            value={materialId}
                            onChange={(e) => {
                                setMaterialId(e.target.value);
                                const next = materials.find(
                                    (m) => m.value === e.target.value,
                                );
                                if (next && pricedHere) {
                                    setRate(next.rate);
                                }
                            }}
                            invalid={Boolean(errors.material_id)}
                        />
                    </Field>

                    <div
                        className={
                            pricedHere
                                ? 'grid gap-4 sm:grid-cols-2'
                                : 'grid gap-4'
                        }
                    >
                        <Field
                            label={
                                chosen
                                    ? `How much (${chosen.unit})`
                                    : 'How much'
                            }
                            htmlFor="sm-quantity"
                            error={
                                errors.quantity ??
                                (tooMuch && chosen
                                    ? `Only ${withUnit(chosen.inHand, chosen.unit)} is on site.`
                                    : undefined)
                            }
                            hint={
                                kind === 'adjustment'
                                    ? 'A minus figure takes stock off, such as -5.'
                                    : undefined
                            }
                        >
                            <Input
                                id="sm-quantity"
                                name="quantity"
                                required
                                inputMode="decimal"
                                value={quantity}
                                onChange={(e) => setQuantity(e.target.value)}
                                placeholder="250"
                                className="tabular-nums"
                                aria-invalid={
                                    errors.quantity || tooMuch
                                        ? true
                                        : undefined
                                }
                            />
                        </Field>
                        {pricedHere ? (
                            <MoneyInput
                                label="Rate a unit"
                                name="rate"
                                optional
                                defaultValue={rate}
                                error={errors.rate}
                                onValueChange={setRate}
                            />
                        ) : null}
                    </div>

                    {!pricedHere && (
                        <p className="-mt-2 text-[13px] text-ink-muted">
                            Costed at the average of what is on site, so the
                            books stay in step with the stock.
                        </p>
                    )}

                    {pricedHere && value !== null && value > 0 && (
                        <p className="rounded-md bg-surface-sunken px-3 py-2 text-sm text-ink">
                            That comes to{' '}
                            <span className="font-semibold tabular-nums">
                                {formatINR(value)}
                            </span>
                            {thousandths !== null && chosen
                                ? ` for ${withUnit(Math.abs(thousandths), chosen.unit)}`
                                : ''}
                        </p>
                    )}

                    {kind === 'issue' && (
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                label="Stage"
                                htmlFor="sm-milestone"
                                error={errors.milestone_id}
                                optional
                            >
                                <SelectInput
                                    id="sm-milestone"
                                    name="milestone_id"
                                    options={milestones}
                                    placeholder="Not tied to a stage"
                                    invalid={Boolean(errors.milestone_id)}
                                />
                            </Field>
                            <Field
                                label="Issued to"
                                htmlFor="sm-issued"
                                error={errors.issued_to}
                                optional
                            >
                                <Input
                                    id="sm-issued"
                                    name="issued_to"
                                    maxLength={120}
                                    placeholder="Mason, gang or contractor"
                                />
                            </Field>
                        </div>
                    )}

                    {kind !== 'issue' && (
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                label={
                                    kind === 'receipt'
                                        ? 'Vendor'
                                        : 'Contractor or vendor'
                                }
                                htmlFor="sm-party"
                                error={errors.party_id}
                                optional
                            >
                                <SelectInput
                                    id="sm-party"
                                    name="party_id"
                                    options={parties}
                                    placeholder="Not recorded"
                                    invalid={Boolean(errors.party_id)}
                                />
                            </Field>
                            <Field
                                label="Challan number"
                                htmlFor="sm-challan"
                                error={errors.challan}
                                optional
                            >
                                <Input
                                    id="sm-challan"
                                    name="challan"
                                    maxLength={80}
                                    className="tabular-nums"
                                />
                            </Field>
                        </div>
                    )}

                    <Field
                        label="Notes"
                        htmlFor="sm-notes"
                        error={errors.notes}
                        optional
                    >
                        <TextArea
                            id="sm-notes"
                            name="notes"
                            rows={2}
                            maxLength={2000}
                            placeholder={
                                kind === 'adjustment'
                                    ? 'Counted on site, two bags damaged by rain.'
                                    : ''
                            }
                        />
                    </Field>
                </>
            )}
        </FormSheet>
    );
}
