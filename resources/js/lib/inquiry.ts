import { describePrice, describeProperty, lowerFirst } from '@/lib/customer';
import type { Inquiry } from '@/types/crm';

/** "45 min", "2 h 10 min", "3 days" for reply times and waiting times. */
export function formatDuration(seconds: number): string {
    const minutes = Math.round(seconds / 60);

    if (minutes < 1) {
        return 'under a minute';
    }

    if (minutes < 60) {
        return `${minutes} min`;
    }

    const hours = Math.floor(minutes / 60);

    if (hours < 24) {
        const rest = minutes % 60;

        return rest ? `${hours} h ${rest} min` : `${hours} h`;
    }

    const days = Math.round(hours / 24);

    return days === 1 ? '1 day' : `${days} days`;
}

/** How long an inquiry has waited for a reply, from when it was received. */
export function waitingFor(receivedAt: string, now: Date = new Date()): string {
    return formatDuration(
        Math.max(0, (now.getTime() - new Date(receivedAt).getTime()) / 1000),
    );
}

/** New inquiries waiting longer than this are shown as late. */
export const REPLY_TARGET_SECONDS = 2 * 60 * 60;

export function isLate(receivedAt: string, now: Date = new Date()): boolean {
    return (
        now.getTime() - new Date(receivedAt).getTime() >
        REPLY_TARGET_SECONDS * 1000
    );
}

/** One line for what an inquiry is about: the listing, or what they want. */
export function inquiryAbout(
    i: Pick<
        Inquiry,
        | 'property'
        | 'intent'
        | 'propertyType'
        | 'category'
        | 'bedrooms'
        | 'budgetFrom'
        | 'budgetTo'
        | 'locations'
        | 'message'
    >,
): string {
    if (i.property) {
        return i.property.name;
    }

    if (i.intent) {
        const price = describePrice({
            intent: i.intent,
            budgetFrom: i.budgetFrom,
            budgetTo: i.budgetTo,
        });

        return [
            `${i.intent.label}: ${lowerFirst(describeProperty(i))}`,
            price && lowerFirst(price),
            i.locations,
        ]
            .filter(Boolean)
            .join(', ');
    }

    return i.message ?? 'No details';
}
