import { Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { FormSheet } from '@/components/platform/form-sheet';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { SelectInput } from '@/design-system';
import { SCHEDULE_PRESETS, splitByPercent } from '@/lib/bookings';
import { formatINR } from '@/lib/format';
import { cn } from '@/lib/utils';
import { update } from '@/routes/bookings/schedule';
import type { BookingLedger } from '@/types/crm';

type Row = { label: string; rupees: string; due: string };

const toRupees = (paise: number) => String(Math.round(paise / 100));
const digits = (value: string) => Number(value.replace(/[^\d]/g, '') || 0);

/**
 * The instalments a sale is paid in. Start from a preset split of the net value
 * or type them in; the total is checked against the net value as you go.
 */
export function ScheduleSheet({
    open,
    onClose,
    bookingId,
    netValue,
    current,
}: {
    open: boolean;
    onClose: () => void;
    bookingId: number;
    /** Paise. */
    netValue: number;
    current: BookingLedger['installments'];
}) {
    const fromCurrent = (): Row[] =>
        current.length > 0
            ? current.map((i) => ({
                  label: i.label,
                  rupees: toRupees(i.amount),
                  due: i.due_on ?? '',
              }))
            : [{ label: 'On booking', rupees: '', due: '' }];

    const [rows, setRows] = useState<Row[]>(fromCurrent);
    const total = rows.reduce((n, r) => n + digits(r.rupees), 0) * 100;
    const gap = netValue - total;

    const set = (i: number, patch: Partial<Row>) =>
        setRows((prev) =>
            prev.map((r, j) => (j === i ? { ...r, ...patch } : r)),
        );

    return (
        <FormSheet
            open={open}
            onOpenChange={(next) => {
                if (!next) {
                    onClose();
                    setRows(fromCurrent());
                }
            }}
            wide
            title="Payment schedule"
            description={`Instalments for the net value of ${formatINR(netValue)}. Payments are applied to them in order.`}
            form={update.form(bookingId)}
            submitLabel="Save schedule"
            formKey={`schedule-${bookingId}`}
        >
            {({ errors }) => (
                <>
                    <SelectInput
                        aria-label="Start from a preset"
                        options={SCHEDULE_PRESETS.map((p, i) => ({
                            value: String(i),
                            label: p.name,
                        }))}
                        placeholder="Start from a preset split…"
                        value=""
                        onChange={(e) => {
                            const preset =
                                SCHEDULE_PRESETS[Number(e.target.value)];

                            if (preset) {
                                setRows(
                                    splitByPercent(netValue, preset.steps).map(
                                        (s) => ({
                                            label: s.label,
                                            rupees: toRupees(s.amount),
                                            due: '',
                                        }),
                                    ),
                                );
                            }
                        }}
                    />

                    {errors.installments && (
                        <p role="alert" className="text-sm text-coral-ink">
                            {errors.installments}
                        </p>
                    )}

                    <div className="grid grid-cols-[1fr_8.5rem_9rem_2.25rem] items-center gap-x-2 gap-y-2">
                        <span className="text-xs font-medium text-ink-muted">
                            Instalment
                        </span>
                        <span className="text-xs font-medium text-ink-muted">
                            Amount (₹)
                        </span>
                        <span className="text-xs font-medium text-ink-muted">
                            Due on
                        </span>
                        <span />

                        {rows.map((r, i) => {
                            const rowError =
                                errors[`installments.${i}.label`] ??
                                errors[`installments.${i}.amount`] ??
                                errors[`installments.${i}.due_on`];
                            const pct =
                                netValue > 0
                                    ? Math.round(
                                          (digits(r.rupees) * 10000) / netValue,
                                      )
                                    : 0;

                            return (
                                <div key={i} className="contents">
                                    <Input
                                        name={`installments[${i}][label]`}
                                        value={r.label}
                                        maxLength={80}
                                        onChange={(e) =>
                                            set(i, { label: e.target.value })
                                        }
                                        placeholder="On agreement"
                                        aria-label={`Instalment ${i + 1} name`}
                                    />
                                    <div className="relative">
                                        <Input
                                            name={`installments[${i}][amount]`}
                                            value={
                                                r.rupees
                                                    ? Number(
                                                          r.rupees,
                                                      ).toLocaleString('en-IN')
                                                    : ''
                                            }
                                            inputMode="numeric"
                                            onChange={(e) =>
                                                set(i, {
                                                    rupees: e.target.value.replace(
                                                        /[^\d]/g,
                                                        '',
                                                    ),
                                                })
                                            }
                                            aria-label={`Instalment ${i + 1} amount in rupees`}
                                            className="pr-10 tabular-nums"
                                        />
                                        <span className="pointer-events-none absolute top-1/2 right-2 -translate-y-1/2 text-[11px] text-ink-muted tabular-nums">
                                            {pct}%
                                        </span>
                                    </div>
                                    <Input
                                        name={`installments[${i}][due_on]`}
                                        type="date"
                                        value={r.due}
                                        onChange={(e) =>
                                            set(i, { due: e.target.value })
                                        }
                                        aria-label={`Instalment ${i + 1} due date`}
                                    />
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        aria-label={`Remove instalment ${i + 1}`}
                                        onClick={() =>
                                            setRows((prev) =>
                                                prev.filter((_, j) => j !== i),
                                            )
                                        }
                                    >
                                        <Trash2 />
                                    </Button>
                                    {rowError && (
                                        <p
                                            role="alert"
                                            className="col-span-4 text-[13px] text-coral-ink"
                                        >
                                            {rowError}
                                        </p>
                                    )}
                                </div>
                            );
                        })}
                    </div>

                    <Button
                        type="button"
                        variant="outline"
                        className="self-start"
                        onClick={() =>
                            setRows((prev) => [
                                ...prev,
                                { label: '', rupees: '', due: '' },
                            ])
                        }
                    >
                        <Plus />
                        Add instalment
                    </Button>

                    <p
                        className={cn(
                            'rounded-md px-3 py-2 text-sm',
                            gap < 0
                                ? 'bg-coral-soft text-coral-ink'
                                : 'bg-surface-sunken text-ink',
                        )}
                    >
                        Scheduled{' '}
                        <span className="font-semibold tabular-nums">
                            {formatINR(total)}
                        </span>{' '}
                        of{' '}
                        <span className="tabular-nums">
                            {formatINR(netValue)}
                        </span>
                        {gap > 0 && <>, {formatINR(gap)} not yet scheduled.</>}
                        {gap < 0 && (
                            <>
                                . That is {formatINR(-gap)} more than the sale
                                is worth.
                            </>
                        )}
                        {gap === 0 && '. Every rupee is scheduled.'}
                    </p>
                </>
            )}
        </FormSheet>
    );
}
