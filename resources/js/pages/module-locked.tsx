import { Head, Link } from '@inertiajs/react';
import { Lock } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Panel } from '@/design-system';
import { formatINR } from '@/lib/format';
import { dashboard } from '@/routes';
import { index as subscriptionIndex } from '@/routes/subscription';

type Props = {
    module: { value: string; label: string; description: string };
    plans: { code: string; name: string; monthlyPrice: number }[];
    currentPlan: string | null;
    canUpgrade: boolean;
};

/** A module the group's plan does not include: what it does and which plans have it. */
export default function ModuleLocked({
    module,
    plans,
    currentPlan,
    canUpgrade,
}: Props) {
    const names = plans.map((p) => p.name);
    const which =
        names.length === 0
            ? 'Ask Irifly about adding it to your account.'
            : `It comes with the ${names.length === 1 ? names[0] : `${names.slice(0, -1).join(', ')} and ${names[names.length - 1]}`} ${names.length === 1 ? 'plan' : 'plans'}.`;

    return (
        <>
            <Head title={module.label} />
            <div className="mx-auto w-full max-w-content p-6">
                <Panel>
                    <div className="flex flex-col items-center gap-4 px-6 py-14 text-center">
                        <span className="flex size-12 items-center justify-center rounded-full bg-surface-sunken">
                            <Lock
                                className="size-5 text-ink-muted"
                                aria-hidden="true"
                            />
                        </span>
                        <div className="max-w-md space-y-2">
                            <h1 className="text-xl font-semibold text-ink">
                                {module.label} is not in your{' '}
                                {currentPlan ?? ''} plan
                            </h1>
                            <p className="text-sm text-ink-muted">
                                {module.description}
                            </p>
                            <p className="text-sm text-ink">{which}</p>
                        </div>
                        {plans.length > 0 && (
                            <ul className="flex flex-wrap justify-center gap-2">
                                {plans.map((p) => (
                                    <li
                                        key={p.code}
                                        className="rounded-md border border-line px-3 py-1.5 text-sm"
                                    >
                                        <span className="font-medium text-ink">
                                            {p.name}
                                        </span>{' '}
                                        <span className="text-ink-muted tabular-nums">
                                            from {formatINR(p.monthlyPrice)} a
                                            month
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        )}
                        <div className="flex flex-wrap justify-center gap-2">
                            {canUpgrade ? (
                                <Button asChild>
                                    <Link href={subscriptionIndex()}>
                                        See plans
                                    </Link>
                                </Button>
                            ) : (
                                <p className="text-sm text-ink-muted">
                                    Ask your group owner to change the plan.
                                </p>
                            )}
                            <Button variant="outline" asChild>
                                <Link href={dashboard()}>Go to dashboard</Link>
                            </Button>
                        </div>
                    </div>
                </Panel>
            </div>
        </>
    );
}
