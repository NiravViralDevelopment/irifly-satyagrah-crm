import { useMemo, useState } from 'react';
import PasswordInput from '@/components/password-input';
import { FormSection, FormSheet } from '@/components/platform/form-sheet';
import { Input } from '@/components/ui/input';
import {
    Field,
    MoneyInput,
    PhoneInput,
    SelectInput,
    TextArea,
} from '@/design-system';
import { formatDate, formatINR } from '@/lib/format';
import { planPrice, quote } from '@/lib/platform';
import { store } from '@/routes/admin/groups';
import type { Plan, PlatformOptions } from '@/types/platform';

const today = () => new Date().toISOString().slice(0, 10);

function addMonths(isoDate: string, months: number): Date {
    const [y, m, d] = isoDate.split('-').map(Number);
    const end = new Date(Date.UTC(y, m - 1 + months, 1));
    const lastDay = new Date(
        Date.UTC(end.getUTCFullYear(), end.getUTCMonth() + 1, 0),
    ).getUTCDate();
    end.setUTCDate(Math.min(d, lastDay));

    return end;
}

function addDays(isoDate: string, days: number): Date {
    const date = new Date(`${isoDate}T00:00:00Z`);
    date.setUTCDate(date.getUTCDate() + days);

    return date;
}

/**
 * Open an account for a new group: its details, the plan it bought, the owner's
 * sign-in and the first payment taken directly. The owner can sign in at once.
 */
export function GroupCreateSheet({
    open,
    onOpenChange,
    plans,
    options,
    defaults,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    plans: Plan[];
    options: PlatformOptions;
    defaults: { trialDays: number; gstPercent: number };
}) {
    const sellable = plans.filter((p) => p.isActive);
    const [planId, setPlanId] = useState(String(sellable[0]?.id ?? ''));
    const [cycle, setCycle] = useState('monthly');
    const [startAs, setStartAs] = useState<'paid' | 'trial'>('paid');
    const [startsOn, setStartsOn] = useState(today());
    const [periods, setPeriods] = useState(1);
    const [trialDays, setTrialDays] = useState(defaults.trialDays);
    const [recordPayment, setRecordPayment] = useState(true);

    const plan = sellable.find((p) => String(p.id) === planId) ?? null;
    const price = plan ? planPrice(plan, cycle) : null;
    const expected = price === null ? null : price * Math.max(1, periods);
    const [amount, setAmount] = useState<number | null>(null);
    const charged = amount ?? expected;
    const totals =
        charged === null ? null : quote(charged, defaults.gstPercent);

    const endsOn = useMemo(() => {
        if (!startsOn) {
            return null;
        }

        return startAs === 'trial'
            ? addDays(startsOn, trialDays || 0)
            : addMonths(
                  startsOn,
                  (cycle === 'yearly' ? 12 : 1) * Math.max(1, periods),
              );
    }, [startAs, startsOn, trialDays, cycle, periods]);

    return (
        <FormSheet
            open={open}
            onOpenChange={onOpenChange}
            wide
            title="Add group"
            description="Creates the group, its owner's sign-in and, for a paid start, the first payment. Share the password with the owner; they can change it in Settings."
            form={store.form()}
            submitLabel="Create group"
        >
            {({ errors }) => (
                <>
                    <FormSection title="Group">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                label="Group or company name"
                                htmlFor="g-name"
                                error={errors.name}
                                className="sm:col-span-2"
                            >
                                <Input
                                    id="g-name"
                                    name="name"
                                    required
                                    maxLength={150}
                                    placeholder="Bhavya Group"
                                    aria-invalid={
                                        errors.name ? true : undefined
                                    }
                                />
                            </Field>
                            <Field
                                label="Contact person"
                                htmlFor="g-contact"
                                error={errors.contact_name}
                                optional
                            >
                                <Input
                                    id="g-contact"
                                    name="contact_name"
                                    maxLength={120}
                                />
                            </Field>
                            <Field
                                label="City"
                                htmlFor="g-city"
                                error={errors.city}
                                optional
                            >
                                <Input
                                    id="g-city"
                                    name="city"
                                    maxLength={100}
                                />
                            </Field>
                            <Field
                                label="Billing email"
                                htmlFor="g-email"
                                error={errors.email}
                                optional
                                hint="Receipts and renewal reminders also go to the owner."
                            >
                                <Input id="g-email" name="email" type="email" />
                            </Field>
                            <Field
                                label="Office phone"
                                htmlFor="g-phone"
                                error={errors.phone}
                                optional
                            >
                                <Input
                                    id="g-phone"
                                    name="phone"
                                    inputMode="tel"
                                    maxLength={20}
                                />
                            </Field>
                            <Field
                                label="GSTIN"
                                htmlFor="g-gstin"
                                error={errors.gstin}
                                optional
                                hint="Printed on their receipts."
                            >
                                <Input
                                    id="g-gstin"
                                    name="gstin"
                                    maxLength={15}
                                    className="uppercase"
                                />
                            </Field>
                            <Field
                                label="Billing address"
                                htmlFor="g-address"
                                error={errors.address}
                                optional
                            >
                                <Input
                                    id="g-address"
                                    name="address"
                                    maxLength={255}
                                />
                            </Field>
                        </div>
                    </FormSection>

                    <FormSection title="Plan">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                label="Plan"
                                htmlFor="g-plan"
                                error={errors.plan_id}
                            >
                                <SelectInput
                                    id="g-plan"
                                    name="plan_id"
                                    value={planId}
                                    onChange={(e) => {
                                        setPlanId(e.target.value);
                                        setAmount(null);
                                    }}
                                    options={sellable.map((p) => ({
                                        value: String(p.id),
                                        label: `${p.name}, ${formatINR(p.monthlyPrice)} a month, ${p.userLimit} users`,
                                    }))}
                                />
                            </Field>
                            <Field
                                label="Billing"
                                htmlFor="g-cycle"
                                error={errors.billing_cycle}
                            >
                                <SelectInput
                                    id="g-cycle"
                                    name="billing_cycle"
                                    value={cycle}
                                    onChange={(e) => {
                                        setCycle(e.target.value);
                                        setAmount(null);
                                    }}
                                    options={options.billingCycles}
                                />
                            </Field>
                            <Field
                                label="Start as"
                                htmlFor="g-start-as"
                                error={errors.start_as}
                            >
                                <SelectInput
                                    id="g-start-as"
                                    name="start_as"
                                    value={startAs}
                                    onChange={(e) =>
                                        setStartAs(
                                            e.target.value as 'paid' | 'trial',
                                        )
                                    }
                                    options={[
                                        { value: 'paid', label: 'Paid' },
                                        { value: 'trial', label: 'Free trial' },
                                    ]}
                                />
                            </Field>
                            <Field
                                label="Starts on"
                                htmlFor="g-starts"
                                error={errors.starts_on}
                            >
                                <Input
                                    id="g-starts"
                                    name="starts_on"
                                    type="date"
                                    value={startsOn}
                                    onChange={(e) =>
                                        setStartsOn(e.target.value)
                                    }
                                    required
                                />
                            </Field>
                            {startAs === 'paid' ? (
                                <Field
                                    label={
                                        cycle === 'yearly'
                                            ? 'Years paid'
                                            : 'Months paid'
                                    }
                                    htmlFor="g-periods"
                                    error={errors.periods}
                                >
                                    <Input
                                        id="g-periods"
                                        name="periods"
                                        type="number"
                                        min={1}
                                        max={36}
                                        value={periods}
                                        onChange={(e) => {
                                            setPeriods(
                                                Number(e.target.value) || 1,
                                            );
                                            setAmount(null);
                                        }}
                                    />
                                </Field>
                            ) : (
                                <Field
                                    label="Trial days"
                                    htmlFor="g-trial"
                                    error={errors.trial_days}
                                >
                                    <Input
                                        id="g-trial"
                                        name="trial_days"
                                        type="number"
                                        min={1}
                                        max={90}
                                        value={trialDays}
                                        onChange={(e) =>
                                            setTrialDays(
                                                Number(e.target.value) || 1,
                                            )
                                        }
                                    />
                                </Field>
                            )}
                            <Field
                                label="Extra users"
                                htmlFor="g-extra"
                                error={errors.extra_users}
                                hint={
                                    plan
                                        ? `On top of the ${plan.userLimit} in ${plan.name}.`
                                        : undefined
                                }
                            >
                                <Input
                                    id="g-extra"
                                    name="extra_users"
                                    type="number"
                                    min={0}
                                    max={500}
                                    defaultValue={0}
                                />
                            </Field>
                        </div>
                        {endsOn && (
                            <p className="rounded-md bg-surface-sunken px-3 py-2 text-sm text-ink">
                                {startAs === 'trial'
                                    ? 'Trial runs until '
                                    : 'Paid until '}
                                <strong className="font-semibold">
                                    {formatDate(endsOn)}
                                </strong>
                                .
                            </p>
                        )}
                    </FormSection>

                    <FormSection title="Owner">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field
                                label="Full name"
                                htmlFor="g-owner-name"
                                error={errors.owner_name}
                            >
                                <Input
                                    id="g-owner-name"
                                    name="owner_name"
                                    required
                                    maxLength={120}
                                    autoComplete="off"
                                />
                            </Field>
                            <Field
                                label="Email"
                                htmlFor="g-owner-email"
                                error={errors.owner_email}
                                hint="They sign in with this."
                            >
                                <Input
                                    id="g-owner-email"
                                    name="owner_email"
                                    type="email"
                                    required
                                    autoComplete="off"
                                />
                            </Field>
                            <PhoneInput
                                label="Mobile number (optional)"
                                name="owner_phone"
                                error={errors.owner_phone}
                            />
                            <Field
                                label="First password"
                                htmlFor="g-owner-password"
                                error={errors.owner_password}
                                hint="At least 8 characters with letters and numbers."
                            >
                                <PasswordInput
                                    id="g-owner-password"
                                    name="owner_password"
                                    required
                                    autoComplete="new-password"
                                />
                            </Field>
                        </div>
                    </FormSection>

                    {startAs === 'paid' && (
                        <FormSection title="First payment">
                            <label className="flex items-center gap-2 text-sm text-ink">
                                <input
                                    type="checkbox"
                                    name="record_payment"
                                    value="1"
                                    checked={recordPayment}
                                    onChange={(e) =>
                                        setRecordPayment(e.target.checked)
                                    }
                                    className="size-4 accent-tide"
                                />
                                Record the payment taken for this period
                            </label>
                            {recordPayment && (
                                <>
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <MoneyInput
                                            key={`${planId}-${cycle}-${periods}`}
                                            label="Amount received, before GST"
                                            name="payment_amount"
                                            defaultValue={expected}
                                            error={errors.payment_amount}
                                            onValueChange={setAmount}
                                        />
                                        <Field
                                            label="Paid by"
                                            htmlFor="g-method"
                                            error={errors.payment_method}
                                        >
                                            <SelectInput
                                                id="g-method"
                                                name="payment_method"
                                                defaultValue="upi"
                                                options={options.paymentMethods}
                                            />
                                        </Field>
                                        <Field
                                            label="Transaction reference"
                                            htmlFor="g-ref"
                                            error={errors.payment_reference}
                                            optional
                                            hint="UTR, cheque or receipt number."
                                        >
                                            <Input
                                                id="g-ref"
                                                name="payment_reference"
                                                maxLength={60}
                                            />
                                        </Field>
                                        <Field
                                            label="Paid on"
                                            htmlFor="g-paid-on"
                                            error={errors.paid_on}
                                        >
                                            <Input
                                                id="g-paid-on"
                                                name="paid_on"
                                                type="date"
                                                defaultValue={today()}
                                                max={today()}
                                            />
                                        </Field>
                                    </div>
                                    {totals && (
                                        <dl className="grid grid-cols-[1fr_auto] gap-y-1 rounded-md bg-surface-sunken px-3 py-2 text-sm">
                                            <dt className="text-ink-muted">
                                                Amount
                                            </dt>
                                            <dd className="text-right tabular-nums">
                                                {formatINR(totals.amount)}
                                            </dd>
                                            <dt className="text-ink-muted">
                                                GST at {defaults.gstPercent}%
                                            </dt>
                                            <dd className="text-right tabular-nums">
                                                {formatINR(totals.gstAmount)}
                                            </dd>
                                            <dt className="font-medium text-ink">
                                                Total received
                                            </dt>
                                            <dd className="text-right font-medium tabular-nums">
                                                {formatINR(totals.total)}
                                            </dd>
                                        </dl>
                                    )}
                                </>
                            )}
                        </FormSection>
                    )}

                    <FormSection title="Notes for Irifly">
                        <Field
                            label="Private notes"
                            htmlFor="g-notes"
                            error={errors.admin_notes}
                            optional
                            hint="Only platform admins see these."
                        >
                            <TextArea
                                id="g-notes"
                                name="admin_notes"
                                rows={3}
                                maxLength={5000}
                            />
                        </Field>
                    </FormSection>
                </>
            )}
        </FormSheet>
    );
}
