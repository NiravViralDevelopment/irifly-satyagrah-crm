import { Link, usePage } from '@inertiajs/react';
import AppWordmark from '@/components/app-wordmark';
import { BackLink } from '@/components/auth/back-link';
import { WelcomePanel } from '@/components/auth/welcome-panel';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

/**
 * Sign-in, sign-up and password pages. Large screens: the form on the left,
 * Irifly's welcome panel on the right. Phones: a short Irifly header in the
 * brand's night-blue, with the form on a card below it.
 */
export default function AuthIriflyLayout({
    children,
    title,
    description,
    back,
}: AuthLayoutProps) {
    const { name, loginImage } = usePage().props;
    const year = new Date().getFullYear();

    return (
        <div className="grid min-h-dvh bg-canvas lg:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)]">
            <main className="relative isolate flex flex-col lg:px-10 lg:py-8">
                {/* Large screens: soft brand light and a faint Irifly bird
                    behind the form. */}
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute inset-0 -z-10 hidden overflow-hidden lg:block"
                >
                    <div className="absolute inset-0 bg-[radial-gradient(55%_45%_at_95%_8%,rgba(46,196,182,0.16),transparent_70%),radial-gradient(50%_40%_at_0%_100%,rgba(11,99,206,0.09),transparent_70%)]" />
                    <img
                        src="/images/irifly-mark.png"
                        alt=""
                        className="absolute top-1/2 -right-[12%] w-[78%] max-w-[620px] -translate-y-1/2 opacity-[0.06] motion-safe:animate-[ir-drift_14s_ease-in-out_infinite_alternate]"
                    />
                </div>

                {/* Phones: the brand header the card sits on. */}
                <header className="ir-dusk relative overflow-hidden px-6 pt-7 pb-20 text-white lg:hidden">
                    <Link
                        href={home()}
                        className="inline-flex"
                        aria-label={`${name}, home`}
                    >
                        <AppWordmark className="h-10" alt={name} onDark />
                    </Link>
                    <p className="mt-7 max-w-xs text-[1.375rem] leading-snug font-semibold tracking-[-0.015em]">
                        Your sales office, ready when you are.
                    </p>
                    <p className="mt-1.5 text-sm text-white/75">
                        Leads, calls, site visits and bookings in one place.
                    </p>
                </header>

                {/* Large screens: the logo once, above the form. */}
                <div className="hidden items-center gap-3 lg:flex">
                    <Link
                        href={home()}
                        className="inline-flex"
                        aria-label={`${name}, home`}
                    >
                        <AppWordmark className="h-11" alt={name} />
                    </Link>
                    <span className="rounded-full bg-shoal-soft px-3 py-1 text-xs font-medium text-shoal-ink ring-1 ring-shoal/25">
                        Real estate CRM
                    </span>
                </div>

                <div className="relative z-10 -mt-12 flex flex-1 flex-col px-4 sm:px-6 lg:mt-0 lg:px-0">
                    <div className="mx-auto flex w-full max-w-md flex-1 flex-col lg:max-w-[400px] lg:justify-center lg:py-12">
                        <div className="flex flex-col gap-7 rounded-2xl bg-surface p-6 shadow-[0_18px_48px_-12px_rgba(3,22,52,0.28)] ring-1 ring-line/70 motion-safe:animate-[ir-rise_0.5s_ease-out_both] sm:p-8 lg:rounded-none lg:bg-transparent lg:p-0 lg:shadow-none lg:ring-0">
                            <div className="flex flex-col gap-2">
                                {back && (
                                    <BackLink href={back.href}>
                                        {back.label}
                                    </BackLink>
                                )}
                                <h1 className="text-2xl font-semibold tracking-[-0.02em] text-ink lg:text-[2.25rem] lg:leading-tight">
                                    {title}
                                </h1>
                                {description && (
                                    <p className="text-sm leading-relaxed text-ink-muted lg:text-[15px]">
                                        {description}
                                    </p>
                                )}
                            </div>
                            {children}
                        </div>
                    </div>
                </div>

                <p className="px-6 py-6 text-center text-xs text-ink-muted lg:px-0 lg:py-0 lg:text-left">
                    © {year} Irifly Technologies
                </p>
            </main>

            <aside className="sticky top-0 hidden h-dvh p-3 lg:block">
                <div className="h-full overflow-hidden rounded-2xl">
                    <WelcomePanel image={loginImage} />
                </div>
            </aside>
        </div>
    );
}
