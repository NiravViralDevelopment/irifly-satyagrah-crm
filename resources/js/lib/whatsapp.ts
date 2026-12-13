/**
 * A WhatsApp click-to-chat link that opens a chat with the message typed in,
 * ready to send from the salesperson's own WhatsApp. Indian numbers without a
 * country code get +91.
 */
export function whatsappLink(mobile: string, message?: string): string {
    let digits = mobile.replace(/\D/g, '');

    if (digits.length === 10) {
        digits = `91${digits}`;
    }

    return message
        ? `https://wa.me/${digits}?text=${encodeURIComponent(message)}`
        : `https://wa.me/${digits}`;
}

/** The message sent after a site visit, asking for a rating. */
export function feedbackMessage(
    name: string | null,
    place: string | null,
    url: string,
): string {
    const hello = name ? `Hello ${name.split(' ')[0]}` : 'Hello';
    const where = place ? ` ${place}` : '';

    return `${hello}, thank you for visiting${where}. How was it? Please rate your visit here, it takes a minute: ${url}`;
}

/** The message that goes with a shared price list. */
export function priceListMessage(
    name: string | null,
    title: string,
    url: string,
): string {
    const hello = name ? `Hello ${name.split(' ')[0]}` : 'Hello';

    return `${hello}, here is the latest price list for ${title}, with the units available today and the brochure: ${url}`;
}

/** A WhatsApp link that lets the sender pick who to send the message to. */
export function whatsappShareLink(message: string): string {
    return `https://wa.me/?text=${encodeURIComponent(message)}`;
}
