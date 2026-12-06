import { Form, Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, Copy, Smartphone } from 'lucide-react';
import { UpiQr } from '@/components/platform/upi-qr';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { Field, Panel, StatusBadge } from '@/design-system';
import { useClipboard } from '@/hooks/use-clipboard';
import { formatINR } from '@/lib/format';
import {
    cancel,
    index as subscriptionIndex,
    submit,
} from '@/routes/subscription';
import type { Payment, UpiDetails } from '@/types/platform';

type Props = {
    payment: Payment;
    upi: UpiDetails;
    support: { email: string; phone: string };
};

export default function SubscriptionPay({ payment, upi, support }: Props) {
    const [copied, copy] = useClipboard();
    const waiting =
        payment.status.value === 'awaiting' ||
        payment.status.value === 'rejected';

    return (
        <>
            <Head title={`Pay ${formatINR(payment.total)}`} />
            <div className="mx-auto flex w-full max-w-4xl flex-col gap-6 p-6">
                <Link
                    href={subscriptionIndex()}
                    className="inline-flex items-center gap-1 text-sm text-ink-muted hover:text-ink"
                >
                    <ArrowLeft className="size-4" />
                    Subscription
                </Link>

                <div className="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h1 className="text-[28px] leading-[34px] font-semibold tracking-[-0.01em] text-ink">
                            Pay {formatINR(payment.total)}
                        </h1>
                        <p className="mt-1 text-sm text-ink-muted">
                            {payment.planName},{' '}
                            {payment.billingCycle.label.toLowerCase()},{' '}
                            {payment.months}{' '}
                            {payment.months === 1 ? 'month' : 'months'}. Payment{' '}
                            {payment.reference}.
                        </p>
                    </div>
                    <StatusBadge tone={payment.status.tone}>
                        {payment.status.label}
                    </StatusBadge>
                </div>

                {!waiting ? (
                    <Panel>
                        <div className="flex flex-col items-start gap-3 px-5 py-5 text-sm text-ink">
                            <p>
                                {payment.status.value === 'submitted'
                                    ? `Thank you. Irifly is checking the payment with UPI reference ${payment.transactionReference}. You will get an email once it is confirmed.`
                                    : payment.status.value === 'verified'
                                      ? 'This payment is confirmed and your plan is extended.'
                                      : 'This payment was cancelled. Choose a plan again to pay.'}
                            </p>
                            <Button variant="outline" asChild>
                                <Link href={subscriptionIndex()}>
                                    Back to subscription
                                </Link>
                            </Button>
                        </div>
                    </Panel>
                ) : (
                    <div className="grid gap-6 md:grid-cols-[auto_1fr]">
                        <Panel title="1. Scan and pay">
                            <div className="flex flex-col items-center gap-4 px-5 py-5">
                                {upi.link ? (
                                    <>
                                        <UpiQr link={upi.link} />
                                        <p className="max-w-64 text-center text-sm text-ink-muted">
                                            Scan with any UPI app: Google Pay,
                                            PhonePe, Paytm or your bank&rsquo;s
                                            app. The amount is filled in for
                                            you.
                                        </p>
                                        <Button
                                            variant="outline"
                                            className="md:hidden"
                                            asChild
                                        >
                                            <a href={upi.link}>
                                                <Smartphone />
                                                Open in a UPI app
                                            </a>
                                        </Button>
                                        <dl className="w-full text-sm">
                                            <div className="flex items-center justify-between gap-3 border-t border-line py-2">
                                                <dt className="text-ink-muted">
                                                    Paying
                                                </dt>
                                                <dd className="text-right text-ink">
                                                    {upi.payee}
                                                </dd>
                                            </div>
                                            <div className="flex items-center justify-between gap-3 border-t border-line py-2">
                                                <dt className="text-ink-muted">
                                                    UPI ID
                                                </dt>
                                                <dd className="flex items-center gap-1 text-ink">
                                                    {upi.vpa}
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="icon"
                                                        className="size-7"
                                                        aria-label="Copy UPI ID"
                                                        onClick={() =>
                                                            copy(upi.vpa)
                                                        }
                                                    >
                                                        <Copy className="size-3.5" />
                                                    </Button>
                                                </dd>
                                            </div>
                                            {copied === upi.vpa && (
                                                <p className="text-right text-xs text-tide-ink">
                                                    Copied
                                                </p>
                                            )}
                                        </dl>
                                    </>
                                ) : (
                                    <p className="max-w-64 text-sm text-ink-muted">
                                        Online payment is not set up. Contact
                                        Irifly
                                        {support.phone
                                            ? ` on ${support.phone}`
                                            : ''}{' '}
                                        to pay.
                                    </p>
                                )}
                            </div>
                        </Panel>

                        <div className="flex flex-col gap-6">
                            <Panel title="Amount">
                                <dl className="grid grid-cols-[1fr_auto] gap-y-2 px-5 py-4 text-sm">
                                    <dt className="text-ink-muted">
                                        {payment.planName} plan
                                    </dt>
                                    <dd className="text-right tabular-nums">
                                        {formatINR(payment.amount)}
                                    </dd>
                                    <dt className="text-ink-muted">
                                        GST at {payment.gstPercent}%
                                    </dt>
                                    <dd className="text-right tabular-nums">
                                        {formatINR(payment.gstAmount)}
                                    </dd>
                                    <dt className="border-t border-line pt-2 font-semibold text-ink">
                                        Total to pay
                                    </dt>
                                    <dd className="border-t border-line pt-2 text-right text-lg font-semibold tabular-nums">
                                        {formatINR(payment.total)}
                                    </dd>
                                </dl>
                            </Panel>

                            <Panel title="2. Tell us you have paid">
                                <Form
                                    {...submit.form(payment.id)}
                                    className="flex flex-col gap-4 px-5 py-5"
                                >
                                    {({ errors, processing, progress }) => (
                                        <>
                                            {payment.status.value ===
                                                'rejected' &&
                                                payment.rejectionReason && (
                                                    <p
                                                        role="alert"
                                                        className="rounded-md bg-coral-soft px-3 py-2 text-sm text-coral-ink"
                                                    >
                                                        Last time:{' '}
                                                        {
                                                            payment.rejectionReason
                                                        }
                                                    </p>
                                                )}
                                            <Field
                                                label="UPI reference number (UTR)"
                                                htmlFor="utr"
                                                error={
                                                    errors.transaction_reference
                                                }
                                                hint="The 12-digit number in your UPI app's payment details."
                                            >
                                                <Input
                                                    id="utr"
                                                    name="transaction_reference"
                                                    required
                                                    inputMode="numeric"
                                                    autoComplete="off"
                                                    maxLength={30}
                                                    defaultValue={
                                                        payment.transactionReference ??
                                                        ''
                                                    }
                                                    aria-invalid={
                                                        errors.transaction_reference
                                                            ? true
                                                            : undefined
                                                    }
                                                />
                                            </Field>
                                            <Field
                                                label="Payment screenshot"
                                                htmlFor="proof"
                                                error={errors.proof}
                                                optional
                                                hint="JPG, PNG or WebP up to 5 MB. Helps us confirm faster."
                                            >
                                                <Input
                                                    id="proof"
                                                    name="proof"
                                                    type="file"
                                                    accept="image/jpeg,image/png,image/webp"
                                                />
                                            </Field>
                                            {progress && (
                                                <progress
                                                    value={progress.percentage}
                                                    max={100}
                                                    className="h-1 w-full accent-tide"
                                                />
                                            )}
                                            <div className="flex flex-wrap justify-between gap-2">
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    onClick={() =>
                                                        router.delete(
                                                            cancel(payment.id)
                                                                .url,
                                                        )
                                                    }
                                                    disabled={
                                                        processing ||
                                                        payment.status.value !==
                                                            'awaiting'
                                                    }
                                                >
                                                    Cancel this payment
                                                </Button>
                                                <Button
                                                    type="submit"
                                                    disabled={processing}
                                                >
                                                    {processing && <Spinner />}
                                                    I have paid
                                                </Button>
                                            </div>
                                        </>
                                    )}
                                </Form>
                            </Panel>
                        </div>
                    </div>
                )}
            </div>
        </>
    );
}
