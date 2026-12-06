import { formatINR, formatINRShort } from '@/lib/format';
import type { Property } from '@/types/crm';

/** "₹1.45 Cr", "₹62,000 a month". */
export function describeListingPrice(
    p: Pick<Property, 'price' | 'listingType'>,
): string {
    return `${formatINRShort(p.price)}${p.listingType.monthly ? ' a month' : ''}`;
}

/** Full amount for titles and details: "₹1,45,00,000". */
export function fullPrice(p: Pick<Property, 'price' | 'listingType'>): string {
    return `${formatINR(p.price)}${p.listingType.monthly ? ' a month' : ''}`;
}

/** "1,250 sq ft", "0.5 acre", or null. */
export function describeListingArea(
    p: Pick<Property, 'area' | 'areaUnit'>,
): string | null {
    if (p.area === null) {
        return null;
    }

    const value = Number(p.area);
    const shown = Number.isInteger(value)
        ? value.toLocaleString('en-IN')
        : value.toLocaleString('en-IN', { maximumFractionDigits: 2 });

    return `${shown} ${p.areaUnit.label}`;
}

/** "3 BHK flat / apartment, 1,250 sq ft, semi-furnished". */
export function describeFacts(
    p: Pick<
        Property,
        'bedrooms' | 'propertyType' | 'area' | 'areaUnit' | 'furnishing'
    >,
): string {
    const type = p.propertyType.label.toLowerCase();
    const head = p.bedrooms
        ? `${p.bedrooms} BHK ${type}`
        : p.propertyType.label;

    return [head, describeListingArea(p), p.furnishing?.label.toLowerCase()]
        .filter(Boolean)
        .join(', ');
}

/** "Floor 12 of 22", "Ground floor of 4", "Basement 1". */
export function describeFloor(
    floor: number | null,
    total: number | null,
): string | null {
    if (floor === null) {
        return total ? `${total} floors` : null;
    }

    const where =
        floor === 0
            ? 'Ground floor'
            : floor < 0
              ? `Basement ${-floor}`
              : `Floor ${floor}`;

    return total ? `${where} of ${total}` : where;
}

/**
 * A plain-text summary to paste into WhatsApp or email:
 * "3 BHK, Skyline Heights (P-0002)\n3 BHK flat / apartment, 1,180 sq ft, semi-furnished\nAndheri West, Mumbai\nPrice: ₹1.48 Cr, negotiable".
 */
export function shareText(
    p: Pick<
        Property,
        | 'name'
        | 'reference'
        | 'price'
        | 'priceNegotiable'
        | 'listingType'
        | 'bedrooms'
        | 'propertyType'
        | 'area'
        | 'areaUnit'
        | 'furnishing'
        | 'locality'
        | 'city'
    >,
    greeting?: string,
): string {
    return [
        greeting,
        `${p.name} (${p.reference})`,
        describeFacts(p),
        [p.locality, p.city].filter(Boolean).join(', '),
        `${p.listingType.monthly ? 'Rent' : 'Price'}: ${describeListingPrice(p)}${p.priceNegotiable ? ', negotiable' : ''}`,
    ]
        .filter(Boolean)
        .join('\n');
}
