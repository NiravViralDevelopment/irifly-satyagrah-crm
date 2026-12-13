import { describe, expect, it } from 'vitest';
import {
    feedbackMessage,
    priceListMessage,
    whatsappLink,
    whatsappShareLink,
} from '@/lib/whatsapp';

describe('whatsappLink', () => {
    it('keeps the country code of a stored number', () => {
        expect(whatsappLink('+919820041123')).toBe(
            'https://wa.me/919820041123',
        );
    });

    it('adds +91 to a 10-digit number', () => {
        expect(whatsappLink('98200 41123')).toBe('https://wa.me/919820041123');
    });

    it('types the message in', () => {
        expect(whatsappLink('+919820041123', 'Hi & bye')).toBe(
            'https://wa.me/919820041123?text=Hi%20%26%20bye',
        );
    });
});

describe('feedbackMessage', () => {
    it('greets by first name and names the place', () => {
        expect(
            feedbackMessage(
                'Aditya Joshi',
                'Skyline Towers',
                'https://x.test/f',
            ),
        ).toBe(
            'Hello Aditya, thank you for visiting Skyline Towers. How was it? Please rate your visit here, it takes a minute: https://x.test/f',
        );
    });

    it('works without a name or place', () => {
        expect(feedbackMessage(null, null, 'u')).toMatch(
            /^Hello, thank you for visiting\. How was it\?/,
        );
    });
});

describe('priceListMessage', () => {
    it('greets by first name and ends with the link', () => {
        const text = priceListMessage(
            'Meera Iyer',
            'Palm Grove',
            'https://x.test/prices/abc',
        );

        expect(
            text.startsWith(
                'Hello Meera, here is the latest price list for Palm Grove',
            ),
        ).toBe(true);
        expect(text.endsWith('https://x.test/prices/abc')).toBe(true);
    });

    it('shares without a number for the sender to choose', () => {
        expect(whatsappShareLink('a b')).toBe('https://wa.me/?text=a%20b');
    });
});
