import {
    ArrowUpRight,
    CalendarCheck,
    FileSignature,
    Megaphone,
    PhoneCall,
} from 'lucide-react';

/**
 * The drawn picture beside the sign-in form: the Irifly bird at the centre
 * of a small dashboard, with the things the CRM does every day (a lead from
 * an ad, a call summary, a signed booking) flying in along dotted paths.
 * Drawn in HTML and SVG so it stays sharp and loads with the page.
 */
export function BrandScene() {
    return (
        <div
            aria-hidden="true"
            className="relative mx-auto h-full max-h-[540px] min-h-[300px] w-full max-w-[600px]"
        >
            {/* Soft light behind the dashboard. */}
            <div className="absolute top-1/2 left-1/2 size-[420px] -translate-x-1/2 -translate-y-1/2 rounded-full bg-[radial-gradient(circle,rgba(46,196,182,0.28),transparent_65%)]" />

            {/* Flight paths from each card to the dashboard. */}
            <svg
                viewBox="0 0 600 540"
                preserveAspectRatio="none"
                className="absolute inset-0 size-full"
                fill="none"
            >
                <g
                    stroke="rgba(160,215,240,0.45)"
                    strokeWidth="1.5"
                    strokeDasharray="2 7"
                    strokeLinecap="round"
                >
                    <path d="M150 92 C 210 150, 240 170, 270 205" />
                    <path d="M560 300 C 575 250, 560 200, 480 175" />
                    <path d="M140 430 C 190 400, 220 380, 250 350" />
                    <path d="M480 480 C 520 460, 540 420, 540 380" />
                </g>
            </svg>

            {/* The dashboard, with the bird at its heart. */}
            <div className="absolute top-1/2 left-1/2 w-[58%] -translate-x-1/2 -translate-y-1/2 rounded-2xl bg-white/[0.07] p-3 shadow-[0_30px_80px_rgba(1,10,28,0.55)] ring-1 ring-white/15 backdrop-blur-md">
                <div className="flex items-center gap-2.5 border-b border-white/10 pb-2.5">
                    <span className="flex size-9 items-center justify-center rounded-xl bg-white shadow-[0_0_24px_rgba(46,196,182,0.55)]">
                        <img
                            src="/images/irifly-mark.png"
                            alt=""
                            width={147}
                            height={128}
                            className="h-5 w-auto"
                        />
                    </span>
                    <div className="min-w-0">
                        <p className="text-[13px] leading-4 font-semibold text-white">
                            Good morning, Priya
                        </p>
                        <p className="text-[11px] text-white/60">
                            Bhavya Heights · this month
                        </p>
                    </div>
                </div>
                <div className="mt-2.5 grid grid-cols-3 gap-1.5">
                    {[
                        ['Leads', '128', '+23'],
                        ['Visits', '41', '+9'],
                        ['Booked', '₹7.4 Cr', '+2'],
                    ].map(([label, value, change]) => (
                        <div
                            key={label}
                            className="rounded-lg bg-white/[0.06] px-2 py-1.5 ring-1 ring-white/10"
                        >
                            <p className="text-[10px] text-white/60">{label}</p>
                            <p className="text-[15px] leading-5 font-semibold text-white tabular-nums">
                                {value}
                            </p>
                            <p className="flex items-center text-[10px] text-[#5ae6c7]">
                                <ArrowUpRight className="size-2.5" />
                                {change}
                            </p>
                        </div>
                    ))}
                </div>
                <Funnel />
            </div>

            <FloatingCard
                className="top-[4%] left-0 motion-safe:animate-[ir-float_7s_ease-in-out_infinite]"
                icon={Megaphone}
                tone="tide"
                eyebrow="New lead · Google Ads"
                title="Rohan Mehta"
                detail="3 BHK · budget ₹1.2 Cr"
            />
            <FloatingCard
                className="top-[44%] -right-2 motion-safe:animate-[ir-float_8s_ease-in-out_1.2s_infinite]"
                icon={PhoneCall}
                tone="shoal"
                eyebrow="Call summary · Hot"
                title="Wants a site visit"
                detail={<Wave />}
            />
            <FloatingCard
                className="bottom-[8%] left-[2%] motion-safe:animate-[ir-float_7.5s_ease-in-out_2.4s_infinite]"
                icon={FileSignature}
                tone="amber"
                eyebrow="Booking form signed"
                title="Unit P1203"
                detail="Signed on phone · 2 min ago"
            />
            <FloatingCard
                className="right-[4%] bottom-0 motion-safe:animate-[ir-float_9s_ease-in-out_0.6s_infinite]"
                icon={CalendarCheck}
                tone="coral"
                eyebrow="Site visit"
                title="Sat, 11:00 am"
                detail="Kulkarni family"
            />
        </div>
    );
}

const TONES = {
    tide: 'bg-[#e2edf9] text-[#0a4f95]',
    shoal: 'bg-[#dcf6ef] text-[#05705d]',
    amber: 'bg-[#fff0d4] text-[#8a5200]',
    coral: 'bg-[#fde6e3] text-[#a52a24]',
};

function FloatingCard({
    className,
    icon: Icon,
    tone,
    eyebrow,
    title,
    detail,
}: {
    className: string;
    icon: typeof Megaphone;
    tone: keyof typeof TONES;
    eyebrow: string;
    title: string;
    detail: React.ReactNode;
}) {
    return (
        <div
            className={`absolute flex w-[44%] max-w-[230px] items-start gap-2.5 rounded-xl bg-white px-3 py-2.5 text-[#0d2240] shadow-[0_16px_40px_rgba(1,10,28,0.45)] ${className}`}
        >
            <span
                className={`flex size-8 shrink-0 items-center justify-center rounded-lg ${TONES[tone]}`}
            >
                <Icon className="size-4" />
            </span>
            <span className="min-w-0 text-xs leading-4">
                <span className="block text-[10.5px] font-medium text-[#55657d]">
                    {eyebrow}
                </span>
                <span className="block truncate text-[13px] leading-5 font-semibold">
                    {title}
                </span>
                <span className="block truncate text-[11px] text-[#55657d]">
                    {detail}
                </span>
            </span>
        </div>
    );
}

/** Leads narrowing to bookings, as bars. */
function Funnel() {
    const steps: [string, number, string][] = [
        ['Enquiries', 100, 'bg-[#4f9bff]'],
        ['Site visits', 62, 'bg-[#2ec4b6]'],
        ['Negotiation', 38, 'bg-[#f2b85a]'],
        ['Booked', 18, 'bg-[#ff8a7a]'],
    ];

    return (
        <div className="mt-2.5 space-y-1.5 rounded-lg bg-white/[0.06] px-2.5 py-2 ring-1 ring-white/10">
            {steps.map(([label, width, colour]) => (
                <div key={label} className="flex items-center gap-2">
                    <span className="w-16 shrink-0 text-[10px] text-white/60">
                        {label}
                    </span>
                    <span className="h-1.5 flex-1 rounded-full bg-white/10">
                        <span
                            className={`block h-full rounded-full ${colour}`}
                            style={{ width: `${width}%` }}
                        />
                    </span>
                </div>
            ))}
        </div>
    );
}

/** A little recording waveform for the call card. */
function Wave() {
    const bars = [3, 6, 9, 5, 10, 7, 4, 8, 11, 6, 3, 7, 9, 5, 3];

    return (
        <span className="flex h-3.5 items-center gap-[2px] pt-0.5">
            {bars.map((h, i) => (
                <span
                    key={i}
                    className="w-[2px] rounded-full bg-[#2ec4b6]"
                    style={{ height: h }}
                />
            ))}
            <span className="ml-1.5 text-[10px] text-[#55657d]">0:55</span>
        </span>
    );
}
