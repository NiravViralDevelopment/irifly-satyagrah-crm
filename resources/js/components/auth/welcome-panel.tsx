import { ArrowUpRight, BellRing, Phone } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';

/**
 * The right half of the sign-in pages: the Irifly brand, a welcome line and
 * a preview of the dashboard waiting behind the form. A photo saved at
 * public/images/login-hero.jpg takes the preview's place.
 */
export function WelcomePanel({
    name,
    image,
}: {
    name: string;
    image: string | null;
}) {
    return (
        <div
            className="ir-light relative flex h-full flex-col overflow-hidden text-white"
            style={
                image
                    ? {
                          backgroundImage: `linear-gradient(180deg, rgba(3,22,52,0.55) 0%, rgba(3,22,52,0.05) 30%, rgba(3,22,52,0.05) 68%, rgba(3,22,52,0.9) 88%, rgba(3,22,52,0.95) 100%), url(${image})`,
                          backgroundSize: 'cover',
                          backgroundPosition: 'center',
                      }
                    : undefined
            }
        >
            {!image && (
                <div className="ir-dusk absolute inset-0" aria-hidden="true" />
            )}

            <div className="relative flex items-center gap-3.5 p-10">
                <span className="flex size-12 items-center justify-center rounded-xl bg-white shadow-[0_0_0_4px_rgba(18,196,161,0.22)]">
                    <AppLogoIcon className="size-9" />
                </span>
                <span>
                    <span className="block text-2xl leading-none font-semibold tracking-[-0.025em]">
                        {name}
                    </span>
                    <span className="mt-1 block text-sm text-white/75">
                        Real estate CRM
                    </span>
                </span>
            </div>

            {image ? (
                <div className="relative mt-auto px-10 pt-10 pb-9">
                    <WelcomeLine compact />
                </div>
            ) : (
                <div className="relative flex flex-1 flex-col justify-center gap-10 px-10 pb-10 xl:px-14">
                    <WelcomeLine />
                    <DashboardPreview />
                </div>
            )}
        </div>
    );
}

/** Smaller over a photo, so the picture's subject stays in view. */
function WelcomeLine({ compact = false }: { compact?: boolean }) {
    return (
        <div className="max-w-md">
            <p
                className={
                    compact
                        ? 'text-[1.75rem] leading-[1.15] font-semibold tracking-[-0.02em] xl:text-[2rem]'
                        : 'text-[2.5rem] leading-[1.08] font-semibold tracking-[-0.025em] xl:text-5xl'
                }
            >
                Welcome to your sales office.
            </p>
            <p
                className={
                    compact
                        ? 'mt-2 text-base leading-relaxed text-white/85'
                        : 'mt-4 text-lg leading-relaxed text-white/80'
                }
            >
                Today’s follow-ups, every unit’s status and your team’s numbers
                are ready the moment you sign in.
            </p>
        </div>
    );
}

/** A static picture of the dashboard, drawn in HTML so it stays sharp and light. */
function DashboardPreview() {
    type Unit = 'sold' | 'booked' | 'available';
    const units: Unit[] = [
        ...Array<Unit>(13).fill('sold'),
        ...Array<Unit>(4).fill('booked'),
        ...Array<Unit>(7).fill('available'),
    ];
    const fill: Record<Unit, string> = {
        sold: 'bg-shoal',
        booked: 'bg-amber',
        available: 'bg-white/90 ring-1 ring-line ring-inset',
    };

    return (
        <div aria-hidden="true" className="relative max-w-xl">
            <div className="rounded-xl bg-canvas p-4 text-ink shadow-[0_24px_64px_rgba(3,22,52,0.45)]">
                <div className="flex items-baseline justify-between">
                    <p className="text-sm font-semibold">Good morning, Priya</p>
                    <p className="text-xs text-ink-muted">This month</p>
                </div>
                <div className="mt-3 grid grid-cols-3 gap-2">
                    {[
                        ['New leads', '23', '8 more than last month'],
                        ['Units sold', '6', '2 booked this week'],
                        ['Follow-ups done', '38', 'None overdue'],
                    ].map(([label, value, note]) => (
                        <div
                            key={label}
                            className="rounded-lg border border-line bg-surface px-3 py-2.5"
                        >
                            <p className="text-[11px] text-ink-muted">
                                {label}
                            </p>
                            <p className="text-xl leading-7 font-medium tabular-nums">
                                {value}
                            </p>
                            <p className="flex items-center gap-0.5 text-[10px] text-shoal-ink">
                                <ArrowUpRight className="size-3" />
                                {note}
                            </p>
                        </div>
                    ))}
                </div>
                <div className="mt-2 grid grid-cols-5 gap-2">
                    <div className="col-span-3 rounded-lg border border-line bg-surface px-3 py-2.5">
                        <p className="text-[11px] font-medium">Your day</p>
                        {[
                            ['10:30', 'Call Neha Joshi', true],
                            ['12:00', 'WhatsApp Farhan Shaikh', false],
                            ['16:15', 'Meet the Kulkarni family', false],
                        ].map(([time, what, first]) => (
                            <p
                                key={String(what)}
                                className="mt-1.5 flex items-center gap-2 text-[11px]"
                            >
                                <span className="w-9 text-ink-muted tabular-nums">
                                    {time}
                                </span>
                                <Phone className="size-3 text-tide-ink" />
                                <span
                                    className={
                                        first ? 'font-medium' : undefined
                                    }
                                >
                                    {what}
                                </span>
                            </p>
                        ))}
                    </div>
                    <div className="col-span-2 rounded-lg border border-line bg-surface px-3 py-2.5">
                        <p className="text-[11px] font-medium">
                            Bhavya Heights
                        </p>
                        <div className="mt-2 grid grid-cols-6 gap-1">
                            {units.map((u, i) => (
                                <span
                                    key={i}
                                    className={`h-2.5 rounded-[2px] ${fill[u]}`}
                                />
                            ))}
                        </div>
                        <p className="mt-2 text-[10px] text-ink-muted">
                            7 of 24 available
                        </p>
                    </div>
                </div>
            </div>
            <div className="absolute -right-4 -bottom-5 flex items-center gap-2.5 rounded-lg bg-surface px-3 py-2.5 text-ink shadow-[0_12px_32px_rgba(3,22,52,0.35)] xl:-right-8">
                <span className="flex size-7 items-center justify-center rounded-full bg-amber-soft text-amber-ink">
                    <BellRing className="size-3.5" />
                </span>
                <span className="text-xs">
                    <span className="block font-semibold">
                        Unit P1203 booked
                    </span>
                    <span className="text-ink-muted">by Arjun, just now</span>
                </span>
            </div>
        </div>
    );
}
