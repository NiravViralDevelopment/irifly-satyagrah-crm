/**
 * Small rules the platform pages share: prices with GST, renewal wording and
 * which modules a group can open. They mirror app/Actions/Platform/PaymentQuote.php
 * and Company::modules() so the screen shows what the server will charge.
 */
import type { ModuleValue, Plan, SubscriptionState } from '@/types/platform';

export type Quote = { amount: number; gstAmount: number; total: number };

/** Amount before GST (paise) to amount, GST and total, rounded to the paisa. */
export function quote(amount: number, gstPercent: number): Quote {
    const gstAmount = Math.round((amount * gstPercent) / 100);

    return { amount, gstAmount, total: amount + gstAmount };
}

/** The plan's price for a cycle, or null when it is not sold that way. */
export function planPrice(plan: Plan, cycle: string): number | null {
    return cycle === 'yearly' ? plan.yearlyPrice : plan.monthlyPrice;
}

/** How much a yearly price saves against twelve monthly payments, in whole percent. */
export function yearlySaving(plan: Plan): number | null {
    if (plan.yearlyPrice === null || plan.monthlyPrice === 0) {
        return null;
    }

    const saving = 1 - plan.yearlyPrice / (plan.monthlyPrice * 12);

    return saving > 0 ? Math.round(saving * 100) : null;
}

/** "Ends today", "Ends in 3 days", "Ended 2 days ago", or null with no end date. */
export function describeEnd(subscription: SubscriptionState): string | null {
    const days = subscription.daysLeft;

    if (days === null) {
        return null;
    }

    if (days === 0) {
        return 'Ends today';
    }

    if (days > 0) {
        return `Ends in ${days} ${days === 1 ? 'day' : 'days'}`;
    }

    const ago = Math.abs(days);

    return `Ended ${ago} ${ago === 1 ? 'day' : 'days'} ago`;
}

export type ModuleSetting = 'plan' | 'on' | 'off';

/** Whether a group can open a module: the plan's modules, then the per-group switch. */
export function moduleOpen(
    module: ModuleValue,
    planModules: ModuleValue[],
    overrides: Partial<Record<ModuleValue, boolean>>,
): boolean {
    const override = overrides[module];

    return override === undefined ? planModules.includes(module) : override;
}

/** The switch shown for a module: following the plan, or forced on or off. */
export function moduleSetting(
    module: ModuleValue,
    overrides: Partial<Record<ModuleValue, boolean>>,
): ModuleSetting {
    const override = overrides[module];

    return override === undefined ? 'plan' : override ? 'on' : 'off';
}

/** "3 of 5" or "3, no limit". */
export function usage(used: number, limit: number | null): string {
    return limit === null ? `${used}, no limit` : `${used} of ${limit}`;
}
