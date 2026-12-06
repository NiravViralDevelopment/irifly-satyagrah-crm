/**
 * Indian formatting for money, dates and phone numbers, as the Irifly design
 * system specifies. Money always arrives from the API as integer paise.
 */

const PAISE_PER_RUPEE = 100;
const LAKH = 1_00_000;
const CRORE = 1_00_00_000;

const MONTHS = [
    'Jan',
    'Feb',
    'Mar',
    'Apr',
    'May',
    'Jun',
    'Jul',
    'Aug',
    'Sep',
    'Oct',
    'Nov',
    'Dec',
] as const;

/** Group digits the Indian way: 1234567 -> "12,34,567". */
function groupIndian(digits: string): string {
    if (digits.length <= 3) {
        return digits;
    }

    const lastThree = digits.slice(-3);
    const rest = digits.slice(0, -3).replace(/\B(?=(\d{2})+(?!\d))/g, ',');

    return `${rest},${lastThree}`;
}

/** ₹12,34,567 (whole rupees) or ₹12,34,567.50 (when there are paise). */
export function formatINR(paise: number): string {
    const sign = paise < 0 ? '-' : '';
    const abs = Math.abs(Math.round(paise));
    const rupees = Math.floor(abs / PAISE_PER_RUPEE);
    const rest = abs % PAISE_PER_RUPEE;
    const fraction = rest === 0 ? '' : `.${String(rest).padStart(2, '0')}`;

    return `${sign}₹${groupIndian(String(rupees))}${fraction}`;
}

/**
 * Short form for dense views: ₹92,000 below a lakh, ₹18.4 L in lakhs,
 * ₹1.35 Cr in crores. Never K or M for rupees.
 */
export function formatINRShort(paise: number): string {
    const sign = paise < 0 ? '-' : '';
    const rupees = Math.abs(paise) / PAISE_PER_RUPEE;

    if (rupees >= CRORE) {
        return `${sign}₹${(rupees / CRORE).toFixed(2)} Cr`;
    }

    if (rupees >= LAKH) {
        return `${sign}₹${(rupees / LAKH).toFixed(1)} L`;
    }

    return `${sign}${formatINR(Math.round(rupees) * PAISE_PER_RUPEE)}`;
}

const ONES = [
    '',
    'one',
    'two',
    'three',
    'four',
    'five',
    'six',
    'seven',
    'eight',
    'nine',
    'ten',
    'eleven',
    'twelve',
    'thirteen',
    'fourteen',
    'fifteen',
    'sixteen',
    'seventeen',
    'eighteen',
    'nineteen',
];
const TENS = [
    '',
    '',
    'twenty',
    'thirty',
    'forty',
    'fifty',
    'sixty',
    'seventy',
    'eighty',
    'ninety',
];

function belowHundred(n: number): string {
    if (n < 20) {
        return ONES[n];
    }

    const tens = TENS[Math.floor(n / 10)];
    const ones = ONES[n % 10];

    return ones ? `${tens}-${ones}` : tens;
}

function belowThousand(n: number): string {
    const hundreds = Math.floor(n / 100);
    const rest = n % 100;
    const parts: string[] = [];

    if (hundreds) {
        parts.push(`${ONES[hundreds]} hundred`);
    }

    if (rest) {
        parts.push(belowHundred(rest));
    }

    return parts.join(' ');
}

/**
 * Whole rupees in words, Indian system, for the helper line under amount
 * fields: 250000 rupees -> "Two lakh fifty thousand rupees".
 */
export function rupeesInWords(paise: number): string {
    let rupees = Math.floor(Math.abs(paise) / PAISE_PER_RUPEE);

    if (rupees === 0) {
        return 'Zero rupees';
    }

    const parts: string[] = [];
    const crores = Math.floor(rupees / CRORE);
    rupees %= CRORE;
    const lakhs = Math.floor(rupees / LAKH);
    rupees %= LAKH;
    const thousands = Math.floor(rupees / 1000);
    rupees %= 1000;

    if (crores) {
        parts.push(
            `${crores >= 1000 ? groupIndian(String(crores)) : belowThousand(crores)} crore`,
        );
    }

    if (lakhs) {
        parts.push(`${belowHundred(lakhs)} lakh`);
    }

    if (thousands) {
        parts.push(`${belowHundred(thousands)} thousand`);
    }

    if (rupees) {
        parts.push(belowThousand(rupees));
    }

    const words = `${parts.join(' ')} ${parts.length === 1 && rupees === 1 ? 'rupee' : 'rupees'}`;

    return words.charAt(0).toUpperCase() + words.slice(1);
}

function toDate(value: Date | string): Date {
    return typeof value === 'string' ? new Date(value) : value;
}

/** 05 Dec 2026, in the given time zone (the tenant's, default India). */
export function formatDate(
    value: Date | string,
    timeZone = 'Asia/Kolkata',
): string {
    const parts = new Intl.DateTimeFormat('en-GB', {
        timeZone,
        day: '2-digit',
        month: 'numeric',
        year: 'numeric',
    }).formatToParts(toDate(value));
    const get = (type: string) =>
        parts.find((p) => p.type === type)?.value ?? '';

    return `${get('day')} ${MONTHS[Number(get('month')) - 1]} ${get('year')}`;
}

/** 05/12/2026, for inputs and exports. */
export function formatDateNumeric(
    value: Date | string,
    timeZone = 'Asia/Kolkata',
): string {
    return new Intl.DateTimeFormat('en-GB', {
        timeZone,
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
    }).format(toDate(value));
}

/** 11:30 am (12-hour, lower-case). */
export function formatTime(
    value: Date | string,
    timeZone = 'Asia/Kolkata',
): string {
    const parts = new Intl.DateTimeFormat('en-GB', {
        timeZone,
        hour: 'numeric',
        minute: '2-digit',
        hour12: true,
    }).formatToParts(toDate(value));
    const get = (type: string) =>
        parts.find((p) => p.type === type)?.value ?? '';

    return `${get('hour')}:${get('minute')} ${get('dayPeriod').toLowerCase()}`;
}

/** Indian financial year label: dates from April 2026 to March 2027 -> "FY 2026–27". */
export function financialYear(
    value: Date | string,
    timeZone = 'Asia/Kolkata',
): string {
    const [year, month] = formatDateNumeric(value, timeZone)
        .split('/')
        .slice(1)
        .map(Number)
        .reverse();
    const start = month >= 4 ? year : year - 1;

    return `FY ${start}–${String(start + 1).slice(-2)}`;
}

/** +91 98200 41123. Returns the input unchanged if it is not a 10-digit Indian mobile number. */
export function formatPhoneIN(phone: string): string {
    const digits = phone.replace(/\D/g, '');
    const national =
        digits.length === 12 && digits.startsWith('91')
            ? digits.slice(2)
            : digits;

    if (national.length !== 10) {
        return phone;
    }

    return `+91 ${national.slice(0, 5)} ${national.slice(5)}`;
}

/**
 * Follow-up wording for tables: "Today, 4:00 pm", "Tomorrow, 11:00 am",
 * "2 days overdue", "12 Dec, 11:00 am". `overdue` lets the cell turn coral.
 */
export function describeFollowUp(
    iso: string,
    now: Date = new Date(),
    timeZone = 'Asia/Kolkata',
): { text: string; overdue: boolean } {
    const when = new Date(iso);
    const dayKey = (d: Date) => formatDateNumeric(d, timeZone);
    const dayMs = 86_400_000;

    if (when.getTime() < now.getTime() && dayKey(when) !== dayKey(now)) {
        const days = Math.max(
            1,
            Math.round((now.getTime() - when.getTime()) / dayMs),
        );

        return {
            text: `${days} day${days === 1 ? '' : 's'} overdue`,
            overdue: true,
        };
    }

    const time = formatTime(when, timeZone);

    if (dayKey(when) === dayKey(now)) {
        return {
            text: `Today, ${time}`,
            overdue: when.getTime() < now.getTime(),
        };
    }

    if (dayKey(when) === dayKey(new Date(now.getTime() + dayMs))) {
        return { text: `Tomorrow, ${time}`, overdue: false };
    }

    return {
        text: `${formatDate(when, timeZone).slice(0, 6)}, ${time}`,
        overdue: false,
    };
}

/** "₹1.20 Cr – ₹1.50 Cr", "Up to ₹90.0 L", "From ₹45,000", or null when neither is set. */
export function formatBudget(
    from: number | null,
    to: number | null,
): string | null {
    if (from && to) {
        return from === to
            ? formatINRShort(from)
            : `${formatINRShort(from)} – ${formatINRShort(to)}`;
    }

    if (to) {
        return `Up to ${formatINRShort(to)}`;
    }

    if (from) {
        return `From ${formatINRShort(from)}`;
    }

    return null;
}

/** ISO time -> "2026-12-06T11:00" in the given time zone, for <input type="datetime-local">. */
export function toDateTimeLocal(
    iso: string | null,
    timeZone = 'Asia/Kolkata',
): string {
    if (!iso) {
        return '';
    }

    const parts = new Intl.DateTimeFormat('en-GB', {
        timeZone,
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        hourCycle: 'h23',
    }).formatToParts(new Date(iso));
    const get = (type: string) =>
        parts.find((p) => p.type === type)?.value ?? '';

    return `${get('year')}-${get('month')}-${get('day')}T${get('hour')}:${get('minute')}`;
}
