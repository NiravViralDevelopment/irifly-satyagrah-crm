import { BrandScene } from '@/components/auth/brand-scene';

/**
 * The right half of the sign-in pages: the photo saved at
 * public/images/login-hero.jpg with a few live-looking CRM cards over it, or
 * a drawn scene when there is no photo. No logo here: the form side already
 * carries it.
 */
export function WelcomePanel({ image }: { image: string | null }) {
    if (!image) {
        return (
            <div className="ir-light relative flex h-full flex-col overflow-hidden text-white">
                <div className="ir-dusk absolute inset-0" aria-hidden="true" />
                <div className="relative min-h-0 flex-1 px-8 pt-10 pb-6 xl:px-12">
                    <BrandScene />
                </div>
                <div className="relative px-8 pt-4 pb-9 xl:px-10">
                    <WelcomeLine />
                </div>
            </div>
        );
    }

    return (
        <div className="ir-light relative flex h-full flex-col overflow-hidden bg-[#031634] text-white">
            {/* The photo drifts in very slowly, so the page feels alive. */}
            <img
                src={image}
                alt=""
                className="absolute inset-0 size-full object-cover motion-safe:animate-[ir-kenburns_26s_ease-in-out_infinite_alternate]"
            />
            <div
                aria-hidden="true"
                className="absolute inset-0 bg-[linear-gradient(180deg,rgba(3,22,52,0.15)_0%,rgba(3,22,52,0)_28%,rgba(3,22,52,0.05)_55%,rgba(3,22,52,0.86)_82%,rgba(3,22,52,0.95)_100%)]"
            />
            <Ribbons />

            <UnitStatusCard />
            <VelocityCard />
            <Sparkle />

            <div className="relative mt-auto px-8 pt-10 pb-9 xl:px-10">
                <WelcomeLine />
            </div>
        </div>
    );
}

function WelcomeLine() {
    return (
        <div className="max-w-lg">
            <p className="text-[1.75rem] leading-[1.15] font-semibold tracking-[-0.02em] text-balance xl:text-[2.125rem]">
                Welcome to your sales office.
            </p>
            <p className="mt-2.5 max-w-md text-base leading-relaxed text-white/85">
                Today’s follow-ups, every unit’s status and your team’s numbers
                are ready the moment you sign in.
            </p>
        </div>
    );
}

/** Glass card style shared by the cards over the photo. */
const GLASS =
    'absolute rounded-xl bg-white/75 text-[#0d2240] shadow-[0_18px_40px_-12px_rgba(1,10,28,0.55)] ring-1 ring-white/70 backdrop-blur-md';

function UnitStatusCard() {
    const parts: [string, number, string][] = [
        ['Available', 142, 'bg-white ring-1 ring-[#c9d5e3]'],
        ['Booked', 89, 'bg-[#e9a23b]'],
        ['Sold', 320, 'bg-[#14a38b]'],
    ];
    const total = parts.reduce((sum, [, n]) => sum + n, 0);

    return (
        <div
            aria-hidden="true"
            className={`${GLASS} top-[40%] right-[5%] w-[min(17rem,40%)] px-3.5 py-3 motion-safe:animate-[ir-float_8s_ease-in-out_infinite]`}
        >
            <p className="text-[12px] font-semibold">Unit status</p>
            <div className="mt-2 flex h-1.5 overflow-hidden rounded-full bg-white">
                {parts.map(([label, n, colour]) => (
                    <span
                        key={label}
                        className={colour}
                        style={{ width: `${(n / total) * 100}%` }}
                    />
                ))}
            </div>
            <div className="mt-2 flex justify-between gap-2 text-[11px] text-[#55657d]">
                {parts.map(([label, n, colour]) => (
                    <span key={label} className="flex items-center gap-1">
                        <span className={`size-1.5 rounded-full ${colour}`} />
                        {label}
                        <b className="font-semibold text-[#0d2240] tabular-nums">
                            {n}
                        </b>
                    </span>
                ))}
            </div>
        </div>
    );
}

function VelocityCard() {
    return (
        <div
            aria-hidden="true"
            className={`${GLASS} top-[58%] right-[14%] w-[min(11.5rem,30%)] px-3.5 py-3 motion-safe:animate-[ir-float_9s_ease-in-out_1.5s_infinite]`}
        >
            <p className="text-[12px] font-semibold">Sales velocity</p>
            <p className="text-[11px] text-[#05705d]">+18% this month</p>
            <svg
                viewBox="0 0 160 48"
                className="mt-1.5 h-10 w-full"
                fill="none"
            >
                <defs>
                    <linearGradient
                        id="ir-velocity"
                        x1="0"
                        x2="0"
                        y1="0"
                        y2="1"
                    >
                        <stop
                            offset="0"
                            stopColor="#14a38b"
                            stopOpacity="0.35"
                        />
                        <stop offset="1" stopColor="#14a38b" stopOpacity="0" />
                    </linearGradient>
                </defs>
                <path
                    d="M2 40 C 20 38, 28 28, 44 30 S 70 40, 84 26 S 112 22, 122 16 S 146 6, 158 4 L 158 48 L 2 48 Z"
                    fill="url(#ir-velocity)"
                />
                <path
                    d="M2 40 C 20 38, 28 28, 44 30 S 70 40, 84 26 S 112 22, 122 16 S 146 6, 158 4"
                    stroke="#0e8f9a"
                    strokeWidth="2.25"
                    strokeLinecap="round"
                    pathLength={1}
                    strokeDasharray="1"
                    className="motion-safe:animate-[ir-draw_2.2s_ease-out_0.6s_both]"
                />
                <circle cx="158" cy="4" r="3" fill="#0e8f9a" />
            </svg>
        </div>
    );
}

/** Soft teal ribbons, a nod to the wings in the Irifly mark. */
function Ribbons() {
    return (
        <svg
            aria-hidden="true"
            viewBox="0 0 800 900"
            preserveAspectRatio="none"
            className="absolute inset-0 size-full motion-safe:animate-[ir-drift_18s_ease-in-out_infinite_alternate]"
            fill="none"
        >
            <defs>
                <linearGradient id="ir-ribbon-a" x1="0" x2="1">
                    <stop offset="0" stopColor="#2ec4b6" stopOpacity="0" />
                    <stop
                        offset="0.45"
                        stopColor="#2ec4b6"
                        stopOpacity="0.24"
                    />
                    <stop offset="1" stopColor="#4f9bff" stopOpacity="0.08" />
                </linearGradient>
                <linearGradient id="ir-ribbon-b" x1="0" x2="1">
                    <stop offset="0" stopColor="#7fd3e6" stopOpacity="0.28" />
                    <stop offset="1" stopColor="#7fd3e6" stopOpacity="0" />
                </linearGradient>
            </defs>
            <path
                d="M-20 610 C 140 540, 260 600, 380 560 S 620 430, 820 470 L 820 500 C 640 470, 520 560, 380 600 S 120 590, -20 650 Z"
                fill="url(#ir-ribbon-a)"
            />
            <path
                d="M-20 700 C 180 640, 300 720, 470 690 S 700 600, 820 640 L 820 655 C 700 625, 560 720, 470 715 S 160 680, -20 720 Z"
                fill="url(#ir-ribbon-b)"
            />
        </svg>
    );
}

function Sparkle() {
    return (
        <svg
            aria-hidden="true"
            viewBox="0 0 24 24"
            className="absolute right-7 bottom-7 size-6 text-white/70 motion-safe:animate-[ir-twinkle_4s_ease-in-out_infinite]"
        >
            <path
                fill="currentColor"
                d="M12 0c.6 5.4 3.6 9.6 12 12-8.4 2.4-11.4 6.6-12 12-.6-5.4-3.6-9.6-12-12C8.4 9.6 11.4 5.4 12 0Z"
            />
        </svg>
    );
}
