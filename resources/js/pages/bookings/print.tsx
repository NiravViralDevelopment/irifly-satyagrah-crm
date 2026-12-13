import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Printer } from 'lucide-react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { formatDate, formatINR, rupeesInWords } from '@/lib/format';
import { show as bookingShow } from '@/routes/bookings';

type Props = {
    company: {
        name: string | null;
        logo: string | null;
        address: string | null;
        phone: string | null;
        email: string | null;
    };
    project: {
        name: string;
        address: string | null;
        rera: string | null;
    } | null;
    booking: {
        id: number;
        reference: string;
        status: string;
        cancelled: boolean;
        bookedOn: string;
        agreementValue: number;
        discount: number;
        discountReason: string | null;
        otherCharges: number;
        netValue: number;
        token: {
            amount: number;
            paidOn: string | null;
            mode: string | null;
            reference: string | null;
        } | null;
        agreementNumber: string | null;
        notes: string | null;
        salesperson: string | null;
    };
    unit: {
        name: string;
        reference: string;
        unitNumber: string | null;
        type: string;
        bedrooms: number | null;
        area: string | null;
        floor: number | null;
        facing: string | null;
        parking: number | null;
        rera: string | null;
        address: string | null;
    } | null;
    buyer: {
        name: string;
        mobile: string;
        alternateMobile: string | null;
        email: string | null;
        address: string | null;
        occupation: string | null;
        dateOfBirth: string | null;
    } | null;
    schedule: { label: string; amount: number; dueOn: string | null }[];
    payments: {
        reference: string;
        paidOn: string;
        amount: number;
        mode: string;
        instrument: string | null;
        cleared: boolean;
    }[];
};

/** A label and value, with a ruled line to write on when the value is blank. */
function Line({ label, value }: { label: string; value?: ReactNode }) {
    return (
        <div className="grid grid-cols-[9.5rem_1fr] gap-3 border-b border-line py-1.5 text-sm">
            <dt className="text-ink-muted">{label}</dt>
            <dd className="min-h-5 text-ink">{value || ' '}</dd>
        </div>
    );
}

function Section({ title, children }: { title: string; children: ReactNode }) {
    return (
        <section className="break-inside-avoid border-t border-line-strong pt-4">
            <h2 className="mb-2 text-sm font-semibold tracking-wide text-ink uppercase">
                {title}
            </h2>
            {children}
        </section>
    );
}

/** The booking form for a sale, filled in from the record, ready to print and sign. */
export default function BookingPrint({
    company,
    project,
    booking,
    unit,
    buyer,
    schedule,
    payments,
}: Props) {
    const received = payments
        .filter((p) => p.cleared)
        .reduce((t, p) => t + p.amount, 0);
    const floor =
        unit?.floor === null || unit?.floor === undefined
            ? null
            : unit.floor === 0
              ? 'Ground'
              : String(unit.floor);

    return (
        <>
            <Head title={`Booking form ${booking.reference}`} />
            <div className="min-h-screen bg-canvas px-4 py-8 print:bg-white print:p-0">
                <div className="mx-auto mb-4 flex max-w-3xl items-center justify-between print:hidden">
                    <Button variant="outline" size="sm" asChild>
                        <Link href={bookingShow(booking.id)}>
                            <ArrowLeft />
                            Back to the sale
                        </Link>
                    </Button>
                    <Button size="sm" onClick={() => window.print()}>
                        <Printer />
                        Print or save as PDF
                    </Button>
                </div>

                <article className="mx-auto flex max-w-3xl flex-col gap-5 rounded-lg border border-line bg-surface p-8 text-ink print:max-w-none print:border-0 print:p-0">
                    <header className="flex flex-wrap items-start justify-between gap-6">
                        <div className="flex items-start gap-3">
                            {company.logo && (
                                <img
                                    src={company.logo}
                                    alt=""
                                    className="size-12 object-contain"
                                />
                            )}
                            <div>
                                <p className="text-lg font-semibold">
                                    {company.name}
                                </p>
                                {company.address && (
                                    <p className="max-w-xs text-sm whitespace-pre-line text-ink-muted">
                                        {company.address}
                                    </p>
                                )}
                                <p className="text-sm text-ink-muted">
                                    {[company.phone, company.email]
                                        .filter(Boolean)
                                        .join(', ')}
                                </p>
                            </div>
                        </div>
                        <div className="text-right">
                            <h1 className="text-2xl font-semibold">
                                Booking form
                            </h1>
                            <p className="text-sm text-ink-muted tabular-nums">
                                {booking.reference},{' '}
                                {formatDate(booking.bookedOn)}
                            </p>
                            {booking.cancelled && (
                                <p className="mt-1 text-sm font-semibold text-coral-ink">
                                    Cancelled
                                </p>
                            )}
                        </div>
                    </header>

                    <Section title="Buyer">
                        <dl>
                            <Line label="Name" value={buyer?.name} />
                            <Line
                                label="Mobile"
                                value={[buyer?.mobile, buyer?.alternateMobile]
                                    .filter(Boolean)
                                    .join(', ')}
                            />
                            <Line label="Email" value={buyer?.email} />
                            <Line label="Address" value={buyer?.address} />
                            <Line
                                label="Occupation"
                                value={buyer?.occupation}
                            />
                            <Line
                                label="Date of birth"
                                value={
                                    buyer?.dateOfBirth
                                        ? formatDate(buyer.dateOfBirth)
                                        : null
                                }
                            />
                            <Line label="PAN" />
                            <Line label="Aadhaar" />
                            <Line label="Co-applicant" />
                        </dl>
                    </Section>

                    <Section title="Unit">
                        <dl>
                            {project && (
                                <Line label="Project" value={project.name} />
                            )}
                            <Line
                                label="Unit"
                                value={`${unit?.name ?? ''}${unit?.unitNumber ? `, unit ${unit.unitNumber}` : ''}`}
                            />
                            <Line
                                label="Type"
                                value={[
                                    unit?.bedrooms
                                        ? `${unit.bedrooms} BHK`
                                        : null,
                                    unit?.type,
                                ]
                                    .filter(Boolean)
                                    .join(', ')}
                            />
                            <Line label="Area" value={unit?.area} />
                            <Line label="Floor" value={floor} />
                            <Line label="Facing" value={unit?.facing} />
                            <Line
                                label="Parking"
                                value={
                                    unit?.parking
                                        ? `${unit.parking} ${unit.parking === 1 ? 'space' : 'spaces'}`
                                        : null
                                }
                            />
                            <Line
                                label="Address"
                                value={project?.address ?? unit?.address}
                            />
                            <Line
                                label="RERA number"
                                value={unit?.rera ?? project?.rera}
                            />
                        </dl>
                    </Section>

                    <Section title="Price">
                        <table className="w-full text-sm">
                            <tbody>
                                <tr className="border-b border-line">
                                    <td className="py-1.5">Agreement value</td>
                                    <td className="py-1.5 text-right tabular-nums">
                                        {formatINR(booking.agreementValue)}
                                    </td>
                                </tr>
                                {booking.discount > 0 && (
                                    <tr className="border-b border-line">
                                        <td className="py-1.5">
                                            Less discount
                                            {booking.discountReason && (
                                                <span className="text-ink-muted">
                                                    {' '}
                                                    ({booking.discountReason})
                                                </span>
                                            )}
                                        </td>
                                        <td className="py-1.5 text-right tabular-nums">
                                            -{formatINR(booking.discount)}
                                        </td>
                                    </tr>
                                )}
                                {booking.otherCharges > 0 && (
                                    <tr className="border-b border-line">
                                        <td className="py-1.5">
                                            Other charges (parking, maintenance
                                            and so on)
                                        </td>
                                        <td className="py-1.5 text-right tabular-nums">
                                            {formatINR(booking.otherCharges)}
                                        </td>
                                    </tr>
                                )}
                                <tr className="border-b border-line-strong font-semibold">
                                    <td className="py-2">Total price</td>
                                    <td className="py-2 text-right tabular-nums">
                                        {formatINR(booking.netValue)}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                        <p className="mt-1 text-[13px] text-ink-muted">
                            {rupeesInWords(booking.netValue)} only.
                        </p>
                    </Section>

                    <Section title="Booking amount">
                        <dl>
                            <Line
                                label="Token paid"
                                value={
                                    booking.token
                                        ? formatINR(booking.token.amount)
                                        : null
                                }
                            />
                            <Line
                                label="Paid on"
                                value={
                                    booking.token?.paidOn
                                        ? formatDate(booking.token.paidOn)
                                        : null
                                }
                            />
                            <Line
                                label="Paid by"
                                value={[
                                    booking.token?.mode,
                                    booking.token?.reference,
                                ]
                                    .filter(Boolean)
                                    .join(', ')}
                            />
                            <Line
                                label="Received so far"
                                value={
                                    received > 0 ? formatINR(received) : null
                                }
                            />
                        </dl>
                    </Section>

                    {schedule.length > 0 && (
                        <Section title="Payment schedule">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b border-line text-left text-xs text-ink-muted">
                                        <th className="py-1.5 font-medium">
                                            Instalment
                                        </th>
                                        <th className="py-1.5 font-medium">
                                            Due
                                        </th>
                                        <th className="py-1.5 text-right font-medium">
                                            Amount
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {schedule.map((s, i) => (
                                        <tr
                                            key={i}
                                            className="border-b border-line"
                                        >
                                            <td className="py-1.5">
                                                {s.label}
                                            </td>
                                            <td className="py-1.5">
                                                {s.dueOn
                                                    ? formatDate(s.dueOn)
                                                    : 'On demand'}
                                            </td>
                                            <td className="py-1.5 text-right tabular-nums">
                                                {formatINR(s.amount)}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </Section>
                    )}

                    {booking.notes && (
                        <Section title="Notes">
                            <p className="text-sm whitespace-pre-line">
                                {booking.notes}
                            </p>
                        </Section>
                    )}

                    <Section title="Declaration">
                        <p className="text-sm text-ink">
                            I confirm the details above are correct and wish to
                            book the unit described, on the price and payment
                            schedule shown. The booking is confirmed when the
                            agreement for sale is signed. Taxes, stamp duty and
                            registration charges are extra unless stated.
                        </p>
                        <div className="mt-12 grid grid-cols-3 gap-6 text-sm">
                            {[
                                'Buyer',
                                'Co-applicant',
                                `For ${company.name ?? 'the developer'}`,
                            ].map((who) => (
                                <div
                                    key={who}
                                    className="border-t border-ink pt-1.5 text-ink-muted"
                                >
                                    {who}
                                </div>
                            ))}
                        </div>
                        <p className="mt-6 text-[13px] text-ink-muted">
                            Place: ____________________ Date:
                            ____________________
                            {booking.salesperson && (
                                <> Sales executive: {booking.salesperson}</>
                            )}
                        </p>
                    </Section>
                </article>
            </div>
        </>
    );
}
