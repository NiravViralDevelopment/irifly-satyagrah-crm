import { Check } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { formatINR } from '@/lib/format';
import { cn } from '@/lib/utils';

export type LandingPlan = {
    code: string;
    name: string;
    description: string | null;
    /** Paise. */
    monthlyPrice: number;
    yearlyPrice: number | null;
    userLimit: number;
    projectLimit: number | null;
    /** Names of the modules ready today. */
    modules: string[];
    /** Names of modules in the plan that are still being built. */
    upcoming: string[];
};

/** "a, b and c" */
const listOf = (items: string[]) =>
    items.length <= 1
        ? (items[0] ?? '')
        : `${items.slice(0, -1).join(', ')} and ${items[items.length - 1]}`;

const upperFirst = (s: string) => s.charAt(0).toUpperCase() + s.slice(1);

/** The live plans from the console, side by side. The middle one is recommended. */
export function Pricing({
    plans,
    cta,
}: {
    plans: LandingPlan[];
    cta: { label: string; href: string };
}) {
    if (plans.length === 0) {
        return (
            <p className="rounded-lg border border-line bg-surface p-6 text-ink-muted">
                Plans are being updated. Book a demo and we will share prices
                for your team.
            </p>
        );
    }

    const recommended =
        plans.find((p) => p.code === 'business')?.code ??
        plans[Math.floor(plans.length / 2)].code;

    return (
        <ul
            className={cn(
                'grid items-stretch gap-4',
                plans.length >= 3 ? 'lg:grid-cols-3' : 'md:grid-cols-2',
            )}
        >
            {plans.map((plan, index) => {
                const featured = plan.code === recommended;
                const previous = index > 0 ? plans[index - 1] : null;
                const had = new Set([
                    ...(previous?.modules ?? []),
                    ...(previous?.upcoming ?? []),
                ]);
                const ready = plan.modules.filter((m) => !had.has(m));
                const upcoming = plan.upcoming.filter((m) => !had.has(m));
                const yearlySaving =
                    plan.yearlyPrice !== null
                        ? plan.monthlyPrice * 12 - plan.yearlyPrice
                        : 0;

                return (
                    <li
                        key={plan.code}
                        className={cn(
                            'relative flex flex-col rounded-xl p-6',
                            featured
                                ? 'bg-abyss text-white shadow-overlay lg:-my-3 lg:py-9'
                                : 'border border-line bg-surface text-ink',
                        )}
                    >
                        {featured && (
                            <p className="absolute -top-3 left-6 rounded-full bg-shoal px-2.5 py-0.5 text-xs font-semibold text-ink">
                                Recommended for growing teams
                            </p>
                        )}
                        <h3 className="text-lg font-semibold">{plan.name}</h3>
                        {plan.description && (
                            <p
                                className={cn(
                                    'mt-1 text-sm',
                                    featured
                                        ? 'text-white/75'
                                        : 'text-ink-muted',
                                )}
                            >
                                {plan.description}
                            </p>
                        )}
                        <p className="mt-5 flex items-baseline gap-1.5">
                            <span className="text-4xl font-semibold tracking-tight tabular-nums">
                                {formatINR(plan.monthlyPrice)}
                            </span>
                            <span
                                className={cn(
                                    'text-sm',
                                    featured
                                        ? 'text-white/75'
                                        : 'text-ink-muted',
                                )}
                            >
                                a month
                            </span>
                        </p>
                        <p
                            className={cn(
                                'mt-1 text-sm',
                                featured ? 'text-white/75' : 'text-ink-muted',
                            )}
                        >
                            {plan.yearlyPrice !== null && yearlySaving > 0
                                ? `Or ${formatINR(plan.yearlyPrice)} a year, saving ${formatINR(yearlySaving)}`
                                : 'For your whole team, not per user'}
                        </p>

                        <ul className="mt-6 flex flex-col gap-2.5 text-sm">
                            <li className="flex gap-2 font-medium">
                                <Check
                                    className={cn(
                                        'mt-0.5 size-4 shrink-0',
                                        featured
                                            ? 'text-shoal'
                                            : 'text-shoal-ink',
                                    )}
                                    aria-hidden="true"
                                />
                                {plan.userLimit} users
                            </li>
                            <li className="flex gap-2 font-medium">
                                <Check
                                    className={cn(
                                        'mt-0.5 size-4 shrink-0',
                                        featured
                                            ? 'text-shoal'
                                            : 'text-shoal-ink',
                                    )}
                                    aria-hidden="true"
                                />
                                {plan.projectLimit === null
                                    ? 'Unlimited projects'
                                    : plan.projectLimit === 1
                                      ? '1 project'
                                      : `${plan.projectLimit} projects`}
                            </li>
                            {previous && (
                                <li className="flex gap-2">
                                    <Check
                                        className={cn(
                                            'mt-0.5 size-4 shrink-0',
                                            featured
                                                ? 'text-shoal'
                                                : 'text-shoal-ink',
                                        )}
                                        aria-hidden="true"
                                    />
                                    Everything in {previous.name}
                                </li>
                            )}
                            {ready.map((m) => (
                                <li key={m} className="flex gap-2">
                                    <Check
                                        className={cn(
                                            'mt-0.5 size-4 shrink-0',
                                            featured
                                                ? 'text-shoal'
                                                : 'text-shoal-ink',
                                        )}
                                        aria-hidden="true"
                                    />
                                    {m}
                                </li>
                            ))}
                            {upcoming.length > 0 && (
                                <li
                                    className={cn(
                                        'mt-1 rounded-md px-3 py-2 text-[13px]',
                                        featured
                                            ? 'bg-white/10 text-white/85'
                                            : 'bg-canvas text-ink-muted',
                                    )}
                                >
                                    {previous ? 'Plus ' : ''}
                                    {previous
                                        ? listOf(upcoming)
                                        : upperFirst(listOf(upcoming))}
                                    , included as each one launches
                                </li>
                            )}
                        </ul>

                        <div className="mt-auto pt-8">
                            <Button
                                asChild
                                size="lg"
                                variant={featured ? 'default' : 'outline'}
                                className={cn(
                                    'w-full',
                                    featured &&
                                        'bg-shoal text-ink hover:bg-shoal/90',
                                )}
                            >
                                <a href={cta.href}>{cta.label}</a>
                            </Button>
                        </div>
                    </li>
                );
            })}
        </ul>
    );
}
