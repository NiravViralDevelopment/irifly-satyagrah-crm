import { describe, expect, it } from 'vitest';
import {
    describeFacts,
    describeFloor,
    describeListingArea,
    describeListingPrice,
    shareText,
} from './property';

const sale = { value: 'sell' as const, label: 'For sale', monthly: false };
const rent = { value: 'rent' as const, label: 'For rent', monthly: true };
const sqft = { value: 'sq_ft', label: 'sq ft' };

describe('property descriptions', () => {
    it('shows sale prices short and rent per month', () => {
        expect(
            describeListingPrice({ price: 1_45_00_000_00, listingType: sale }),
        ).toBe('₹1.45 Cr');
        expect(
            describeListingPrice({ price: 62_000_00, listingType: rent }),
        ).toBe('₹62,000 a month');
    });

    it('formats area in Indian grouping with its unit', () => {
        expect(describeListingArea({ area: '1250.00', areaUnit: sqft })).toBe(
            '1,250 sq ft',
        );
        expect(
            describeListingArea({
                area: '0.50',
                areaUnit: { value: 'acre', label: 'acre' },
            }),
        ).toBe('0.5 acre');
        expect(describeListingArea({ area: null, areaUnit: sqft })).toBeNull();
    });

    it('builds the facts line', () => {
        expect(
            describeFacts({
                bedrooms: 3,
                propertyType: { value: 'flat', label: 'Flat / apartment' },
                area: '1250.00',
                areaUnit: sqft,
                furnishing: {
                    value: 'semi_furnished',
                    label: 'Semi-furnished',
                },
            }),
        ).toBe('3 BHK flat / apartment, 1,250 sq ft, semi-furnished');
        expect(
            describeFacts({
                bedrooms: null,
                propertyType: { value: 'shop', label: 'Shop / showroom' },
                area: null,
                areaUnit: sqft,
                furnishing: null,
            }),
        ).toBe('Shop / showroom');
    });

    it('describes floors', () => {
        expect(describeFloor(12, 22)).toBe('Floor 12 of 22');
        expect(describeFloor(0, 4)).toBe('Ground floor of 4');
        expect(describeFloor(-1, null)).toBe('Basement 1');
        expect(describeFloor(null, null)).toBeNull();
    });
});

describe('shareText', () => {
    it('summarises a listing for WhatsApp', () => {
        expect(
            shareText(
                {
                    name: '3 BHK, Skyline Heights',
                    reference: 'P-0002',
                    price: 1_48_00_000_00,
                    priceNegotiable: true,
                    listingType: sale,
                    bedrooms: 3,
                    propertyType: { value: 'flat', label: 'Flat / apartment' },
                    area: '1180.00',
                    areaUnit: sqft,
                    furnishing: null,
                    locality: 'Andheri West',
                    city: 'Mumbai',
                },
                'Hi Rohan, this one fits what you are looking for:',
            ),
        ).toBe(
            [
                'Hi Rohan, this one fits what you are looking for:',
                '3 BHK, Skyline Heights (P-0002)',
                '3 BHK flat / apartment, 1,180 sq ft',
                'Andheri West, Mumbai',
                'Price: ₹1.48 Cr, negotiable',
            ].join('\n'),
        );
    });
});
