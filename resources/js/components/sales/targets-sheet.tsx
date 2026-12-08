import { FormSheet } from '@/components/platform/form-sheet';
import { Input } from '@/components/ui/input';
import { formatINR } from '@/lib/format';
import { monthLong } from '@/lib/sales';
import { update } from '@/routes/sales/targets';

export type TargetRow = {
    userId: number;
    name: string;
    value: number;
    units: number;
};

/** This month's target for each sales person, set in one go. */
export function TargetsSheet({
    open,
    onClose,
    month,
    rows,
}: {
    open: boolean;
    onClose: () => void;
    month: string;
    rows: TargetRow[];
}) {
    return (
        <FormSheet
            open={open}
            onOpenChange={(next) => !next && onClose()}
            wide
            title={`Targets for ${monthLong(month)}`}
            description="Value in rupees and number of units. Leave both blank to remove someone's target."
            form={update.form()}
            submitLabel="Save targets"
            formKey={`targets-${month}`}
        >
            {({ errors }) => (
                <>
                    <input type="hidden" name="month" value={month} />
                    {errors.month && (
                        <p role="alert" className="text-sm text-coral-ink">
                            {errors.month}
                        </p>
                    )}

                    <div className="grid grid-cols-[1fr_9rem_5rem] items-center gap-x-3 gap-y-2 text-sm">
                        <span className="text-xs font-medium text-ink-muted">
                            Person
                        </span>
                        <span className="text-xs font-medium text-ink-muted">
                            Value (₹)
                        </span>
                        <span className="text-xs font-medium text-ink-muted">
                            Units
                        </span>

                        {rows.map((r, i) => {
                            const valueError = errors[`targets.${i}.value`];
                            const unitsError = errors[`targets.${i}.units`];

                            return (
                                <div key={r.userId} className="contents">
                                    <label
                                        htmlFor={`target-value-${r.userId}`}
                                        className="truncate text-ink"
                                    >
                                        {r.name}
                                        <input
                                            type="hidden"
                                            name={`targets[${i}][user_id]`}
                                            value={r.userId}
                                        />
                                    </label>
                                    <Input
                                        id={`target-value-${r.userId}`}
                                        name={`targets[${i}][value]`}
                                        inputMode="numeric"
                                        placeholder="25,00,000"
                                        defaultValue={
                                            r.value
                                                ? formatINR(r.value).replace(
                                                      '₹',
                                                      '',
                                                  )
                                                : ''
                                        }
                                        aria-invalid={
                                            valueError ? true : undefined
                                        }
                                        aria-label={`${r.name}'s target value`}
                                        className="tabular-nums"
                                    />
                                    <Input
                                        name={`targets[${i}][units]`}
                                        type="number"
                                        min={0}
                                        max={10000}
                                        placeholder="0"
                                        defaultValue={r.units || ''}
                                        aria-invalid={
                                            unitsError ? true : undefined
                                        }
                                        aria-label={`${r.name}'s target units`}
                                        className="tabular-nums"
                                    />
                                    {(valueError || unitsError) && (
                                        <p
                                            role="alert"
                                            className="col-span-3 text-[13px] text-coral-ink"
                                        >
                                            {valueError ?? unitsError}
                                        </p>
                                    )}
                                </div>
                            );
                        })}
                    </div>
                </>
            )}
        </FormSheet>
    );
}
