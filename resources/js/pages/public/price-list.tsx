import { Head } from '@inertiajs/react';
import { Download, FileText, MessageCircle, Phone } from 'lucide-react';
import { useMemo, useState } from 'react';
import { PublicShell } from '@/components/public/public-shell';
import { Button } from '@/components/ui/button';
import { formatINR, formatINRShort } from '@/lib/format';
import { cn } from '@/lib/utils';
import { whatsappLink } from '@/lib/whatsapp';
import { show as enquiry } from '@/routes/enquiry';
import { brochure } from '@/routes/price-list';

type Unit = {
    id: number;
    name: string;
    unitNumber: string | null;
    project: string | null;
    type: string;
    bedrooms: number | null;
    area: string | null;
    floor: number | null;
    facing: string | null;
    possession: string | null;
    price: number;
    negotiable: boolean;
    monthly: boolean;
    available: boolean;
    status: string;
    photo: string | null;
};

type Props = {
    token: string;
    company: {
        name: string | null;
        logo: string | null;
        phone: string | null;
        slug: string;
    };
    list: {
        title: string;
        notes: string | null;
        project: {
            name: string;
            place: string | null;
            rera: string | null;
        } | null;
        updatedAt: string;
    };
    units: Unit[];
    brochures: { id: number; name: string; size: number; pdf: boolean }[];
};

const floorLabel = (f: number | null) =>
    f === null
        ? null
        : f === 0
          ? 'Ground floor'
          : f < 0
            ? `Basement ${-f}`
            : `Floor ${f}`;

const size = (bytes: number) =>
    bytes >= 1_048_576
        ? `${(bytes / 1_048_576).toFixed(1)} MB`
        : `${Math.max(1, Math.round(bytes / 1024))} KB`;

/** A shared price list: the units on sale today, at today's prices. */
export default function PublicPriceList({
    token,
    company,
    list,
    units,
    brochures,
}: Props) {
    const types = useMemo(
        () => Array.from(new Set(units.map((u) => u.type))),
        [units],
    );
    const [type, setType] = useState('');
    const shown = type ? units.filter((u) => u.type === type) : units;
    const available = units.filter((u) => u.available);
    // "From" quotes sale prices; rents only when nothing is for sale.
    const forSale = available.filter((u) => !u.monthly && u.price > 0);
    const priced =
        forSale.length > 0 ? forSale : available.filter((u) => u.price > 0);
    const prices = priced.map((u) => u.price);
    const fromMonthly = forSale.length === 0 && priced.length > 0;
    const ask = (u: Unit) =>
        company.phone
            ? whatsappLink(
                  company.phone,
                  `Hello, I'm interested in ${u.name}${u.unitNumber ? ` (unit ${u.unitNumber})` : ''}${u.price > 0 ? ` at ${formatINRShort(u.price)}` : ''}. Please call me back.`,
              )
            : enquiry(company.slug, {
                  query: { utm_source: 'price-list', utm_content: u.name },
              }).url;

    return (
        <PublicShell company={company} wide>
            <Head title={list.title} />
            <div className="flex flex-col gap-5">
                <section className="rounded-lg border border-line bg-surface p-5">
                    <h1 className="text-xl font-semibold">{list.title}</h1>
                    {list.project && (
                        <p className="mt-1 text-sm text-ink-muted">
                            {[
                                list.project.place,
                                list.project.rera
                                    ? `RERA ${list.project.rera}`
                                    : null,
                            ]
                                .filter(Boolean)
                                .join(', ')}
                        </p>
                    )}
                    <p className="mt-1 text-[13px] text-ink-muted">
                        {available.length === 1
                            ? '1 unit available'
                            : `${available.length} units available`}
                        {prices.length > 0 &&
                            `, from ${formatINRShort(Math.min(...prices))}${fromMonthly ? ' a month' : ''}`}
                        . Prices as of today.
                    </p>
                    {list.notes && (
                        <p className="mt-3 rounded-md bg-amber-soft px-3 py-2 text-sm text-amber-ink">
                            {list.notes}
                        </p>
                    )}
                    <div className="mt-4 flex flex-wrap gap-2">
                        {company.phone && (
                            <Button asChild>
                                <a href={`tel:${company.phone}`}>
                                    <Phone />
                                    Call {company.phone}
                                </a>
                            </Button>
                        )}
                        <Button variant="outline" asChild>
                            <a
                                href={
                                    enquiry(company.slug, {
                                        query: { utm_source: 'price-list' },
                                    }).url
                                }
                            >
                                Request a call back
                            </a>
                        </Button>
                    </div>
                </section>

                {brochures.length > 0 && (
                    <section className="rounded-lg border border-line bg-surface p-5">
                        <h2 className="text-sm font-semibold">Brochures</h2>
                        <ul className="mt-2 flex flex-col gap-2">
                            {brochures.map((b) => (
                                <li key={b.id}>
                                    <a
                                        href={
                                            brochure({ token, document: b.id })
                                                .url
                                        }
                                        className="flex items-center gap-2 text-sm text-tide-ink hover:underline"
                                    >
                                        <FileText
                                            className="size-4"
                                            aria-hidden="true"
                                        />
                                        {b.name}
                                        <span className="text-ink-muted">
                                            ({b.pdf ? 'PDF, ' : ''}
                                            {size(b.size)})
                                        </span>
                                        <Download
                                            className="size-3.5"
                                            aria-hidden="true"
                                        />
                                    </a>
                                </li>
                            ))}
                        </ul>
                    </section>
                )}

                {types.length > 1 && (
                    <div
                        className="flex flex-wrap gap-2"
                        role="group"
                        aria-label="Show"
                    >
                        {['', ...types].map((t) => (
                            <button
                                key={t || 'all'}
                                type="button"
                                onClick={() => setType(t)}
                                aria-pressed={type === t}
                                className={cn(
                                    'rounded-full border px-3 py-1 text-sm',
                                    type === t
                                        ? 'border-tide bg-tide-soft text-tide-ink'
                                        : 'border-line bg-surface text-ink-muted hover:text-ink',
                                )}
                            >
                                {t || 'All'}
                            </button>
                        ))}
                    </div>
                )}

                {shown.length === 0 ? (
                    <p className="rounded-lg border border-line bg-surface p-6 text-center text-sm text-ink-muted">
                        Everything here has been booked. Call us to hear about
                        new releases.
                    </p>
                ) : (
                    <ul className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        {shown.map((u) => (
                            <li
                                key={u.id}
                                className={cn(
                                    'flex flex-col overflow-hidden rounded-lg border border-line bg-surface',
                                    !u.available && 'opacity-60',
                                )}
                            >
                                {u.photo && (
                                    <img
                                        src={u.photo}
                                        alt=""
                                        loading="lazy"
                                        className="aspect-[16/9] w-full object-cover"
                                    />
                                )}
                                <div className="flex flex-1 flex-col gap-1 p-4">
                                    <p className="font-medium">
                                        {u.name}
                                        {u.unitNumber && (
                                            <span className="font-normal text-ink-muted">
                                                , unit {u.unitNumber}
                                            </span>
                                        )}
                                    </p>
                                    <p className="text-[13px] text-ink-muted">
                                        {[
                                            u.bedrooms
                                                ? `${u.bedrooms} BHK`
                                                : null,
                                            u.type,
                                            u.area,
                                            floorLabel(u.floor),
                                            u.facing
                                                ? `${u.facing} facing`
                                                : null,
                                        ]
                                            .filter(Boolean)
                                            .join(', ')}
                                    </p>
                                    {u.possession && (
                                        <p className="text-[13px] text-ink-muted">
                                            {u.possession}
                                        </p>
                                    )}
                                    <div className="mt-auto flex items-end justify-between gap-2 pt-3">
                                        {u.available ? (
                                            <p>
                                                <span className="text-lg font-semibold tabular-nums">
                                                    {u.price > 0
                                                        ? formatINR(u.price)
                                                        : 'Price on request'}
                                                </span>
                                                {u.monthly && (
                                                    <span className="text-[13px] text-ink-muted">
                                                        {' '}
                                                        a month
                                                    </span>
                                                )}
                                                {u.negotiable && (
                                                    <span className="block text-[13px] text-ink-muted">
                                                        Negotiable
                                                    </span>
                                                )}
                                            </p>
                                        ) : (
                                            <p className="text-sm font-medium text-ink-muted">
                                                {u.status}
                                            </p>
                                        )}
                                        {u.available && (
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                asChild
                                            >
                                                <a
                                                    href={ask(u)}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                >
                                                    <MessageCircle />
                                                    Ask
                                                </a>
                                            </Button>
                                        )}
                                    </div>
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </PublicShell>
    );
}
