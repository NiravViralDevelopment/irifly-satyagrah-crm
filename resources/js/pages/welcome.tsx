import { Head, Link, usePage } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import {
    Building2,
    FileSpreadsheet,
    IndianRupee,
    LockKeyhole,
    Mail,
    MessageCircle,
    Phone,
    Ruler,
    ScrollText,
    Smartphone,
} from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import { DayPlan } from '@/components/landing/day-plan';
import { DemoForm } from '@/components/landing/demo-form';
import { Pricing } from '@/components/landing/pricing';
import type { LandingPlan } from '@/components/landing/pricing';
import { TowerScene, towerCounts } from '@/components/landing/tower-scene';
import { UnitBoard } from '@/components/landing/unit-board';
import { Button } from '@/components/ui/button';
import { formatINR } from '@/lib/format';
import { cn } from '@/lib/utils';
import { dashboard, login } from '@/routes';
/* @chisel-registration */
import { register } from '@/routes';
/* @end-chisel-registration */

type Props = {
    plans: LandingPlan[];
    contact: { email: string | null; phone: string | null; business: string };
    /** A photo dropped in public/images/landing-hero.jpg, shown behind the hero. */
    heroPhoto: string | null;
    teamSizes: string[];
};

const pains: { pain: string; fix: string }[] = [
    {
        pain: 'Enquiries are spread across WhatsApp, calls, walk-ins and portal emails.',
        fix: 'Every enquiry lands in one list with its source, budget, the unit it is about and the agent who owns it.',
    },
    {
        pain: 'The family that visited on Sunday never got a call back.',
        fix: 'Closing a follow-up asks for the next one, and each agent gets their day by email at 8:30 every morning.',
    },
    {
        pain: 'Two agents promise the same flat because nobody knows what is left.',
        fix: 'Each project’s units carry your own numbers and show sold, booked or available on every card.',
    },
];

const stages = [
    'New',
    'Contacted',
    'Interested',
    'Site visit',
    'Negotiation',
    'Converted',
];

const local: { icon: LucideIcon; title: string; body: string }[] = [
    {
        icon: IndianRupee,
        title: 'Lakh and crore',
        body: 'Prices read the way your buyers say them: ₹96 L, ₹1.24 Cr.',
    },
    {
        icon: Ruler,
        title: 'BHK and your area units',
        body: 'Square feet, square yards, guntha or acre, with bedrooms counted in BHK.',
    },
    {
        icon: ScrollText,
        title: 'RERA and possession',
        body: 'RERA number and possession status on every listing you share.',
    },
    {
        icon: LockKeyhole,
        title: 'Project-wise access',
        body: 'Agents see only the projects you give them. Owners see everything.',
    },
    {
        icon: FileSpreadsheet,
        title: 'Bring your spreadsheet',
        body: 'Import leads, customers and listings from CSV on day one.',
    },
    {
        icon: Smartphone,
        title: 'Pay by UPI',
        body: 'Pay for Irifly from any UPI app. The price you see is the price you pay.',
    },
];

const whatsappLink = (phone: string) =>
    `https://wa.me/${phone.replace(/\D/g, '').replace(/^(?!91)(\d{10})$/, '91$1')}`;

export default function Welcome({
    plans,
    contact,
    heroPhoto,
    teamSizes,
}: Props) {
    const { auth, name, signupsOpen } = usePage().props;
    const cheapest = plans.length
        ? Math.min(...plans.map((p) => p.monthlyPrice))
        : null;

    const primary = auth.user
        ? { label: 'Open dashboard', href: dashboard().url }
        : signupsOpen
          ? { label: 'Create your account', href: register().url }
          : { label: 'Book a free demo', href: '#demo' };
    const planCta =
        signupsOpen && !auth.user
            ? { label: `Start with this plan`, href: register().url }
            : { label: 'Book a demo', href: '#demo' };

    return (
        <>
            <Head title="Real estate CRM for builders and brokers">
                <meta
                    name="description"
                    content="Irifly is the real estate CRM for Indian builders, developers and brokers: every enquiry, follow-up and unit of every project in one place."
                />
            </Head>
            <div className="ir-light min-h-svh bg-canvas text-ink">
                {/* Hero */}
                <section
                    className={cn(
                        'relative overflow-hidden text-white',
                        !heroPhoto && 'ir-dusk',
                    )}
                    style={
                        heroPhoto
                            ? {
                                  backgroundImage: `linear-gradient(100deg, rgba(3,22,52,0.94) 0%, rgba(6,42,94,0.82) 45%, rgba(6,42,94,0.45) 100%), url(${heroPhoto})`,
                                  backgroundSize: 'cover',
                                  backgroundPosition: 'center',
                              }
                            : undefined
                    }
                >
                    <header className="relative z-10 mx-auto flex h-20 w-full max-w-content items-center justify-between gap-4 px-6 lg:px-8">
                        <Link
                            href="/"
                            className="flex items-center gap-3"
                            aria-label={`${name}, home`}
                        >
                            <span className="flex size-10 items-center justify-center rounded-lg bg-white shadow-[0_0_0_3px_rgba(18,196,161,0.25)]">
                                <AppLogoIcon className="size-8" />
                            </span>
                            <span className="text-xl font-semibold tracking-[-0.02em]">
                                {name}
                            </span>
                        </Link>
                        <nav
                            aria-label="Main"
                            className="flex items-center gap-1 sm:gap-2"
                        >
                            <a
                                href="#features"
                                className="hidden rounded-md px-3 py-2 text-sm text-white/80 hover:text-white md:block"
                            >
                                Features
                            </a>
                            <a
                                href="#pricing"
                                className="hidden rounded-md px-3 py-2 text-sm text-white/80 hover:text-white md:block"
                            >
                                Pricing
                            </a>
                            {!auth.user && (
                                <Link
                                    href={login()}
                                    className="rounded-md px-3 py-2 text-sm text-white/80 hover:text-white"
                                >
                                    Log in
                                </Link>
                            )}
                            <Button
                                asChild
                                className="bg-white text-abyss hover:bg-white/90"
                            >
                                {primary.href.startsWith('#') ? (
                                    <a href={primary.href}>
                                        {auth.user
                                            ? primary.label
                                            : 'Book a demo'}
                                    </a>
                                ) : (
                                    <Link href={primary.href}>
                                        {primary.label}
                                    </Link>
                                )}
                            </Button>
                        </nav>
                    </header>

                    <div className="relative mx-auto grid w-full max-w-content items-center gap-10 px-6 pt-6 pb-16 lg:grid-cols-[minmax(0,1fr)_minmax(0,560px)] lg:gap-6 lg:px-8 lg:pt-10 lg:pb-20">
                        <div className="max-w-xl">
                            <div className="flex items-center gap-4 sm:gap-5">
                                <span className="flex size-16 shrink-0 items-center justify-center rounded-2xl bg-white shadow-[0_0_0_6px_rgba(18,196,161,0.2),0_16px_48px_rgba(18,196,161,0.28)] sm:size-[5.5rem]">
                                    <AppLogoIcon className="size-12 sm:size-[4.25rem]" />
                                </span>
                                <div>
                                    <p className="text-[2.75rem] leading-none font-semibold tracking-[-0.035em] sm:text-[3.75rem]">
                                        {name}
                                    </p>
                                    <p className="mt-2 flex items-center gap-1.5 text-sm text-white/80 sm:text-base">
                                        <Building2
                                            className="size-4 shrink-0 text-shoal"
                                            aria-hidden="true"
                                        />
                                        Real estate CRM for builders, developers
                                        and brokers
                                    </p>
                                </div>
                            </div>
                            <h1 className="mt-9 text-[2.25rem] leading-[1.05] font-semibold tracking-[-0.025em] text-white/95 sm:text-5xl lg:text-[3.25rem]">
                                Sell every unit.
                                <br />
                                Miss no buyer.
                            </h1>
                            <p className="mt-6 max-w-[34rem] text-lg leading-relaxed text-white/80">
                                Irifly keeps every enquiry, every follow-up and
                                every unit of every project in one place, so
                                your team always knows who to call next and what
                                is still left to sell.
                            </p>
                            <div className="mt-8 flex flex-wrap gap-3">
                                <Button
                                    asChild
                                    size="lg"
                                    className="h-12 bg-shoal px-6 text-base text-ink hover:bg-shoal/90"
                                >
                                    {primary.href.startsWith('#') ? (
                                        <a href={primary.href}>
                                            {primary.label}
                                        </a>
                                    ) : (
                                        <Link href={primary.href}>
                                            {primary.label}
                                        </Link>
                                    )}
                                </Button>
                                <Button
                                    asChild
                                    size="lg"
                                    variant="outline"
                                    className="h-12 border-white/35 bg-transparent px-6 text-base text-white hover:bg-white/10 hover:text-white"
                                >
                                    <a href="#pricing">See plans and prices</a>
                                </Button>
                            </div>
                            {cheapest !== null && (
                                <p className="mt-5 text-sm text-white/70">
                                    Plans from{' '}
                                    <span className="font-semibold text-white tabular-nums">
                                        {formatINR(cheapest)}
                                    </span>{' '}
                                    a month for your whole team. Pay by UPI.
                                </p>
                            )}
                        </div>

                        <div>
                            <TowerScene />
                            <ul
                                aria-label="Units in this tower"
                                className="mx-auto mt-2 flex max-w-[560px] flex-wrap justify-center gap-x-5 gap-y-1 text-sm text-white/80"
                            >
                                <li className="flex items-center gap-2">
                                    <span
                                        className="size-2.5 rounded-sm bg-shoal"
                                        aria-hidden="true"
                                    />
                                    {towerCounts.sold} sold
                                </li>
                                <li className="flex items-center gap-2">
                                    <span
                                        className="size-2.5 rounded-sm bg-amber"
                                        aria-hidden="true"
                                    />
                                    {towerCounts.booked} booked
                                </li>
                                <li className="flex items-center gap-2">
                                    <span
                                        className="size-2.5 rounded-sm border border-white/40"
                                        aria-hidden="true"
                                    />
                                    {towerCounts.available} available
                                </li>
                            </ul>
                        </div>
                    </div>
                </section>

                {/* Pains and fixes */}
                <section className="mx-auto w-full max-w-content px-6 py-20 lg:px-8 lg:py-28">
                    <div className="grid gap-10 lg:grid-cols-[minmax(0,22rem)_minmax(0,1fr)] lg:gap-16">
                        <div>
                            <h2 className="text-3xl leading-tight font-semibold tracking-tight sm:text-4xl">
                                Sales slip through the gaps between notebooks,
                                WhatsApp and Excel.
                            </h2>
                            <p className="mt-4 text-ink-muted">
                                Irifly closes those gaps without asking your
                                team to change how they sell.
                            </p>
                        </div>
                        <dl className="flex flex-col">
                            {pains.map((p) => (
                                <div
                                    key={p.pain}
                                    className="grid gap-2 border-t border-line py-6 first:border-t-0 first:pt-0 md:grid-cols-2 md:gap-8"
                                >
                                    <dt className="text-ink-muted">{p.pain}</dt>
                                    <dd className="font-medium text-ink">
                                        <span
                                            className="mr-2 inline-block h-2 w-2 rounded-full bg-shoal align-middle"
                                            aria-hidden="true"
                                        />
                                        {p.fix}
                                    </dd>
                                </div>
                            ))}
                        </dl>
                    </div>
                </section>

                {/* Features */}
                <section
                    id="features"
                    className="scroll-mt-4 border-y border-line bg-surface"
                >
                    <div className="mx-auto flex w-full max-w-content flex-col gap-24 px-6 py-20 lg:px-8 lg:py-28">
                        <div className="grid items-center gap-10 lg:grid-cols-2 lg:gap-16">
                            <div className="max-w-lg">
                                <h2 className="text-3xl leading-tight font-semibold tracking-tight sm:text-4xl">
                                    Your whole project on one screen
                                </h2>
                                <p className="mt-4 text-lg text-ink-muted">
                                    Add a project, say it has 56 flats, and
                                    Irifly creates a card for each one. Number
                                    them 1 to 56, B001 onwards or floor by floor
                                    like P1201, and rename any unit to match the
                                    builder’s plan.
                                </p>
                                <p className="mt-4 text-ink-muted">
                                    Each card shows its price, size and status
                                    in colour, so the sales office sees what is
                                    left before anyone makes a promise.
                                </p>
                            </div>
                            <UnitBoard />
                        </div>

                        <div className="grid items-center gap-10 lg:grid-cols-2 lg:gap-16">
                            <div className="max-w-lg lg:order-2">
                                <h2 className="text-3xl leading-tight font-semibold tracking-tight sm:text-4xl">
                                    Nobody forgets a buyer again
                                </h2>
                                <p className="mt-4 text-lg text-ink-muted">
                                    Calls, WhatsApp messages and meetings are
                                    planned against each lead and customer. When
                                    an agent marks one done, Irifly asks for the
                                    next, and overdue ones stay red until
                                    someone acts.
                                </p>
                                <p className="mt-4 text-ink-muted">
                                    Tasks with deadlines and priorities sit
                                    beside them, for the paperwork that closes a
                                    deal.
                                </p>
                            </div>
                            <div className="lg:order-1">
                                <DayPlan />
                            </div>
                        </div>

                        <div className="grid items-center gap-10 lg:grid-cols-2 lg:gap-16">
                            <div className="max-w-lg">
                                <h2 className="text-3xl leading-tight font-semibold tracking-tight sm:text-4xl">
                                    From first enquiry to booking
                                </h2>
                                <p className="mt-4 text-lg text-ink-muted">
                                    Every lead moves through the stages your
                                    team already uses. Irifly suggests listings
                                    that fit each buyer’s budget and turns a won
                                    lead into a customer in one step, with the
                                    full history kept.
                                </p>
                            </div>
                            <div
                                aria-hidden="true"
                                className="rounded-xl border border-line bg-canvas p-5 shadow-overlay"
                            >
                                <ol className="flex flex-wrap gap-2">
                                    {stages.map((s, i) => (
                                        <li
                                            key={s}
                                            className={cn(
                                                'rounded-full px-3 py-1 text-sm',
                                                i < 4
                                                    ? 'bg-tide-soft text-tide-ink'
                                                    : 'border border-line bg-surface text-ink-muted',
                                                i === 3 &&
                                                    'bg-tide font-medium text-white',
                                            )}
                                        >
                                            {s}
                                        </li>
                                    ))}
                                </ol>
                                <div className="mt-4 rounded-lg border border-line bg-surface p-4">
                                    <div className="flex items-start justify-between gap-3">
                                        <div>
                                            <p className="font-semibold text-ink">
                                                Neha Joshi
                                            </p>
                                            <p className="text-sm text-ink-muted">
                                                3 BHK, ₹1.1 Cr to ₹1.3 Cr, from
                                                a property portal
                                            </p>
                                        </div>
                                        <span className="rounded-full bg-tide-soft px-2 py-0.5 text-xs font-medium text-tide-ink">
                                            Site visit
                                        </span>
                                    </div>
                                    <p className="mt-4 text-xs font-medium text-ink-muted">
                                        Fits her budget
                                    </p>
                                    <ul className="mt-2 flex flex-wrap gap-2 text-sm">
                                        {[
                                            'P1203, ₹1.24 Cr',
                                            'P1404, ₹1.21 Cr',
                                            'P902, ₹1.12 Cr',
                                        ].map((u) => (
                                            <li
                                                key={u}
                                                className="rounded-md border border-line bg-canvas px-2.5 py-1 text-ink tabular-nums"
                                            >
                                                {u}
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                {/* Made for India */}
                <section className="mx-auto w-full max-w-content px-6 py-20 lg:px-8 lg:py-28">
                    <h2 className="max-w-2xl text-3xl leading-tight font-semibold tracking-tight sm:text-4xl">
                        Made for how property is sold in India
                    </h2>
                    <ul className="mt-12 grid gap-x-10 gap-y-10 sm:grid-cols-2 lg:grid-cols-3">
                        {local.map((item) => (
                            <li key={item.title} className="flex gap-4">
                                <span className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-tide-soft text-tide-ink">
                                    <item.icon
                                        className="size-5"
                                        aria-hidden="true"
                                    />
                                </span>
                                <div>
                                    <h3 className="font-semibold text-ink">
                                        {item.title}
                                    </h3>
                                    <p className="mt-1 text-sm text-ink-muted">
                                        {item.body}
                                    </p>
                                </div>
                            </li>
                        ))}
                    </ul>
                </section>

                {/* Pricing */}
                <section
                    id="pricing"
                    className="scroll-mt-4 border-t border-line bg-surface-sunken/60"
                >
                    <div className="mx-auto w-full max-w-content px-6 py-20 lg:px-8 lg:py-28">
                        <div className="max-w-2xl">
                            <h2 className="text-3xl leading-tight font-semibold tracking-tight sm:text-4xl">
                                One price for the whole team
                            </h2>
                            <p className="mt-4 text-lg text-ink-muted">
                                Pay monthly or yearly by UPI. Move to a bigger
                                plan when you add people or projects.
                            </p>
                        </div>
                        <div className="mt-12">
                            <Pricing plans={plans} cta={planCta} />
                        </div>
                    </div>
                </section>

                {/* Demo */}
                <section id="demo" className="ir-dusk scroll-mt-4 text-white">
                    <div className="mx-auto grid w-full max-w-content gap-12 px-6 py-20 lg:grid-cols-[minmax(0,1fr)_minmax(0,34rem)] lg:gap-16 lg:px-8 lg:py-28">
                        <div className="max-w-lg">
                            <h2 className="text-3xl leading-tight font-semibold tracking-tight sm:text-5xl">
                                See Irifly with your own project
                            </h2>
                            <p className="mt-4 text-lg text-white/80">
                                Tell us how to reach you. Here is what happens
                                next.
                            </p>
                            <ol className="mt-8 flex flex-col gap-5">
                                {[
                                    'We call you within a working day to understand your projects and team.',
                                    'We walk you through Irifly with your project, its units and your numbering.',
                                    'You choose a plan, pay by UPI, and your team starts the same day.',
                                ].map((step, i) => (
                                    <li key={step} className="flex gap-4">
                                        <span className="flex size-8 shrink-0 items-center justify-center rounded-full bg-white/10 text-sm font-semibold text-shoal tabular-nums">
                                            {i + 1}
                                        </span>
                                        <span className="pt-1 text-white/85">
                                            {step}
                                        </span>
                                    </li>
                                ))}
                            </ol>
                            {(contact.phone || contact.email) && (
                                <div className="mt-10 flex flex-col gap-3 border-t border-white/15 pt-6 text-sm">
                                    <p className="text-white/70">
                                        Prefer to talk now?
                                    </p>
                                    <div className="flex flex-wrap gap-3">
                                        {contact.phone && (
                                            <>
                                                <a
                                                    href={whatsappLink(
                                                        contact.phone,
                                                    )}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="inline-flex items-center gap-2 rounded-md bg-white/10 px-3 py-2 hover:bg-white/15"
                                                >
                                                    <MessageCircle
                                                        className="size-4"
                                                        aria-hidden="true"
                                                    />
                                                    WhatsApp us
                                                </a>
                                                <a
                                                    href={`tel:${contact.phone.replace(/\s/g, '')}`}
                                                    className="inline-flex items-center gap-2 rounded-md bg-white/10 px-3 py-2 hover:bg-white/15"
                                                >
                                                    <Phone
                                                        className="size-4"
                                                        aria-hidden="true"
                                                    />
                                                    {contact.phone}
                                                </a>
                                            </>
                                        )}
                                        {contact.email && (
                                            <a
                                                href={`mailto:${contact.email}`}
                                                className="inline-flex items-center gap-2 rounded-md bg-white/10 px-3 py-2 hover:bg-white/15"
                                            >
                                                <Mail
                                                    className="size-4"
                                                    aria-hidden="true"
                                                />
                                                {contact.email}
                                            </a>
                                        )}
                                    </div>
                                </div>
                            )}
                        </div>
                        <DemoForm teamSizes={teamSizes} />
                    </div>
                </section>

                <footer className="bg-[#031634] text-white/70">
                    <div className="mx-auto flex w-full max-w-content flex-col gap-4 px-6 py-8 text-sm sm:flex-row sm:items-center sm:justify-between lg:px-8">
                        <div className="flex items-center gap-2.5">
                            <span className="flex size-7 items-center justify-center rounded bg-white">
                                <AppLogoIcon className="size-5" />
                            </span>
                            <span>
                                © {new Date().getFullYear()} {contact.business}
                            </span>
                        </div>
                        <nav aria-label="Footer" className="flex gap-5">
                            <a href="#pricing" className="hover:text-white">
                                Pricing
                            </a>
                            <a href="#demo" className="hover:text-white">
                                Book a demo
                            </a>
                            {!auth.user && (
                                <Link
                                    href={login()}
                                    className="hover:text-white"
                                >
                                    Log in
                                </Link>
                            )}
                        </nav>
                    </div>
                </footer>

                {contact.phone && (
                    <a
                        href={`${whatsappLink(contact.phone)}?text=${encodeURIComponent('Hi, I would like to know more about Irifly.')}`}
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label="Chat with us on WhatsApp"
                        className="group fixed right-4 bottom-4 z-50 flex items-center gap-2 rounded-full bg-[#25D366] p-3.5 text-white shadow-lg shadow-black/25 transition-transform hover:scale-105 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#128C7E] sm:right-6 sm:bottom-6 sm:py-3 sm:pr-5 sm:pl-3.5"
                    >
                        <svg
                            viewBox="0 0 32 32"
                            className="size-7 shrink-0"
                            fill="currentColor"
                            aria-hidden="true"
                        >
                            <path d="M16.04 3C9.4 3 4 8.38 4 15.01c0 2.12.55 4.18 1.6 6L4 29l8.2-1.58a12 12 0 0 0 3.84.62C22.68 28.04 28 22.66 28 16.03 28 9.4 22.68 3 16.04 3Zm0 22.03c-1.2 0-2.38-.2-3.5-.6l-.5-.18-4.86.94.98-4.7-.2-.5a9.9 9.9 0 0 1-1.58-5.4c0-5.5 4.5-9.98 10.02-9.98 5.5 0 9.98 4.48 9.98 9.98 0 5.5-4.5 10.44-9.98 10.44Zm5.5-7.5c-.3-.16-1.78-.88-2.06-.98-.28-.1-.48-.16-.68.16-.2.3-.78.98-.96 1.18-.18.2-.36.22-.66.08-.3-.16-1.28-.48-2.44-1.5-.9-.8-1.5-1.8-1.68-2.1-.18-.3-.02-.46.14-.62.14-.14.3-.36.46-.54.16-.18.2-.3.3-.5.1-.2.06-.38-.02-.54-.08-.16-.68-1.64-.94-2.24-.24-.58-.5-.5-.68-.5h-.58c-.2 0-.54.08-.82.38-.28.3-1.06 1.04-1.06 2.54 0 1.5 1.1 2.96 1.24 3.16.16.2 2.16 3.3 5.24 4.62.74.32 1.3.5 1.76.64.74.24 1.4.2 1.94.12.6-.08 1.78-.72 2.04-1.42.24-.7.24-1.3.18-1.42-.08-.12-.28-.2-.58-.36Z" />
                        </svg>
                        <span className="hidden text-sm font-semibold sm:inline">
                            Chat on WhatsApp
                        </span>
                    </a>
                )}
            </div>
        </>
    );
}
