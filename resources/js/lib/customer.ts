import { formatBudget, formatINRShort } from '@/lib/format';
import type { Requirement } from '@/types/crm';

/** "Office space" -> "office space" for use mid-sentence; "3 BHK ..." is unchanged. */
export const lowerFirst = (text: string) =>
    text.charAt(0).toLowerCase() + text.slice(1);

/** "3 BHK flat / apartment" or "Office space" or "Any property". */
export function describeProperty(
    r: Pick<Requirement, 'propertyType' | 'category' | 'bedrooms'>,
): string {
    const what = r.propertyType?.label ?? r.category?.label ?? null;
    const bhk = r.bedrooms ? `${r.bedrooms >= 6 ? '6+' : r.bedrooms} BHK` : '';

    if (what === null) {
        return bhk ? `${bhk}, any type` : 'Any property';
    }

    return bhk ? `${bhk} ${what.toLowerCase()}` : what;
}

/**
 * The money line of a requirement. Sellers and landlords have one expected
 * figure; buyers and tenants a range. Rent is per month.
 */
export function describePrice(
    r: Pick<Requirement, 'intent' | 'budgetFrom' | 'budgetTo'>,
): string | null {
    const monthly = r.intent.value === 'rent' || r.intent.value === 'rent_out';
    const offering = r.intent.value === 'sell' || r.intent.value === 'rent_out';
    const amount = offering
        ? r.budgetFrom
            ? formatINRShort(r.budgetFrom)
            : null
        : formatBudget(r.budgetFrom, r.budgetTo);

    return amount ? `${amount}${monthly ? ' a month' : ''}` : null;
}

/** "1,200 – 1,800 sq ft", "From 900 sq ft", or null. */
export function describeArea(r: Requirement): string | null {
    const n = (v: number) => v.toLocaleString('en-IN');

    if (r.areaFrom && r.areaTo && r.areaFrom !== r.areaTo) {
        return `${n(r.areaFrom)} – ${n(r.areaTo)} sq ft`;
    }

    if (r.areaFrom || r.areaTo) {
        const v = (r.areaFrom ?? r.areaTo)!;

        return r.areaFrom &&
            !r.areaTo &&
            r.intent.value !== 'sell' &&
            r.intent.value !== 'rent_out'
            ? `From ${n(v)} sq ft`
            : `${n(v)} sq ft`;
    }

    return null;
}
