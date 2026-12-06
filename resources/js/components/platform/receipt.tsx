import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Printer } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';
import { formatDate, formatINR, rupeesInWords } from '@/lib/format';
import type { ReceiptProps } from '@/types/platform';

/**
 * Payment receipt for a verified payment, laid out for printing or saving as
 * PDF from the browser. Amounts come from the payment record, never recomputed.
 */
export function Receipt({
    payment,
    seller,
    buyer,
    backHref,
    backLabel,
}: ReceiptProps & { backHref: string; backLabel: string }) {
    const rows: [string, string][] = [
        ['Receipt number', payment.reference],
        [
            'Paid on',
            payment.paidAt ? formatDate(payment.paidAt) : 'Not recorded',
        ],
        ['Payment method', payment.method.label],
        ...(payment.transactionReference
            ? ([['Transaction reference', payment.transactionReference]] as [
                  string,
                  string,
              ][])
            : []),
    ];

    return (
        <>
            <Head title={`Receipt ${payment.reference}`} />
            <div className="min-h-screen bg-canvas px-4 py-8 print:bg-white print:p-0">
                <div className="mx-auto mb-4 flex max-w-3xl items-center justify-between print:hidden">
                    <Button variant="outline" size="sm" asChild>
                        <Link href={backHref}>
                            <ArrowLeft />
                            {backLabel}
                        </Link>
                    </Button>
                    <Button size="sm" onClick={() => window.print()}>
                        <Printer />
                        Print or save as PDF
                    </Button>
                </div>

                <article className="mx-auto max-w-3xl rounded-lg border border-line bg-surface p-8 text-ink print:max-w-none print:border-0 print:p-0">
                    <header className="flex flex-wrap items-start justify-between gap-6 border-b border-line pb-6">
                        <div className="flex items-start gap-3">
                            <span className="flex size-10 items-center justify-center rounded-md border border-line bg-white">
                                <AppLogoIcon className="size-8" />
                            </span>
                            <div>
                                <p className="text-lg font-semibold">
                                    {seller.name}
                                </p>
                                {seller.address && (
                                    <p className="max-w-xs text-sm whitespace-pre-line text-ink-muted">
                                        {seller.address}
                                    </p>
                                )}
                                {seller.gstin && (
                                    <p className="text-sm text-ink-muted">
                                        GSTIN {seller.gstin}
                                    </p>
                                )}
                            </div>
                        </div>
                        <div className="text-right">
                            <h1 className="text-2xl font-semibold">
                                Payment receipt
                            </h1>
                            <p className="text-sm text-ink-muted tabular-nums">
                                {payment.reference}
                            </p>
                        </div>
                    </header>

                    <section className="grid gap-6 border-b border-line py-6 sm:grid-cols-2">
                        <div>
                            <p className="text-xs font-medium text-ink-muted">
                                Received from
                            </p>
                            <p className="mt-1 font-medium">{buyer.name}</p>
                            {buyer.address && (
                                <p className="text-sm whitespace-pre-line text-ink-muted">
                                    {buyer.address}
                                </p>
                            )}
                            {buyer.gstin && (
                                <p className="text-sm text-ink-muted">
                                    GSTIN {buyer.gstin}
                                </p>
                            )}
                            {buyer.email && (
                                <p className="text-sm text-ink-muted">
                                    {buyer.email}
                                </p>
                            )}
                        </div>
                        <dl className="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-sm">
                            {rows.map(([label, value]) => (
                                <div key={label} className="contents">
                                    <dt className="text-ink-muted">{label}</dt>
                                    <dd className="text-right tabular-nums">
                                        {value}
                                    </dd>
                                </div>
                            ))}
                        </dl>
                    </section>

                    <table className="w-full border-b border-line text-sm">
                        <thead>
                            <tr className="text-left text-xs text-ink-muted">
                                <th className="py-3 font-medium">
                                    Description
                                </th>
                                <th className="py-3 text-right font-medium">
                                    Amount
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr className="border-t border-line">
                                <td className="py-3">
                                    <p className="font-medium">
                                        Irifly CRM, {payment.planName} plan
                                    </p>
                                    <p className="text-ink-muted">
                                        {payment.billingCycle.label},{' '}
                                        {payment.months}{' '}
                                        {payment.months === 1
                                            ? 'month'
                                            : 'months'}
                                        {payment.periodStart &&
                                            payment.periodEnd &&
                                            `: ${formatDate(payment.periodStart)} to ${formatDate(payment.periodEnd)}`}
                                    </p>
                                </td>
                                <td className="py-3 text-right tabular-nums">
                                    {formatINR(payment.amount)}
                                </td>
                            </tr>
                            <tr className="border-t border-line">
                                <td className="py-3 text-ink-muted">
                                    GST at {payment.gstPercent}%
                                </td>
                                <td className="py-3 text-right tabular-nums">
                                    {formatINR(payment.gstAmount)}
                                </td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr className="border-t border-line-strong">
                                <td className="py-3 font-semibold">
                                    Total received
                                </td>
                                <td className="py-3 text-right text-lg font-semibold tabular-nums">
                                    {formatINR(payment.total)}
                                </td>
                            </tr>
                        </tfoot>
                    </table>

                    <p className="pt-4 text-sm text-ink-muted">
                        {rupeesInWords(payment.total)}
                        {payment.total % 100 !== 0 &&
                            ` and ${payment.total % 100} paise`}{' '}
                        only
                    </p>
                    <p className="pt-6 text-xs text-ink-muted">
                        This receipt confirms a payment received
                        {payment.verifiedAt &&
                            ` and checked on ${formatDate(payment.verifiedAt)}`}
                        . Questions:{' '}
                        {seller.email || seller.phone || seller.name}.
                    </p>
                </article>
            </div>
        </>
    );
}
