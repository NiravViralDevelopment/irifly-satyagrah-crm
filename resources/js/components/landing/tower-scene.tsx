import { BellRing } from 'lucide-react';

/**
 * The hero picture: a residential tower at dusk whose windows are its units,
 * lit in the same colours Irifly uses on property cards. Sold units glow
 * green, booked units amber, available ones stay dark. Drawn, not a photo, so
 * it is sharp at every size and costs nothing to load.
 */

type Status = 'sold' | 'booked' | 'available';

const FLOORS = 14;
const TOP_FLOOR = 16;
const PER_FLOOR = 4;
/** The unit the floating card points at. */
const FEATURED = { floor: 12, unit: 3 };

/** Small seeded generator so the picture is the same on every visit. */
function seeded(seed: number) {
    let s = seed;

    return () => {
        s = (s * 1664525 + 1013904223) % 4294967296;

        return s / 4294967296;
    };
}

type Unit = {
    name: string;
    status: Status;
    x: number;
    y: number;
    delay: number;
};

function buildUnits(): Unit[] {
    const rand = seeded(23);
    const units: Unit[] = [];

    for (let row = 0; row < FLOORS; row++) {
        const floor = TOP_FLOOR - row;

        for (let u = 1; u <= PER_FLOOR; u++) {
            const r = rand();
            // Lower floors sell first, as they usually do.
            const soldChance = 0.32 + (row / FLOORS) * 0.45;
            let status: Status =
                r < soldChance
                    ? 'sold'
                    : r < soldChance + 0.18
                      ? 'booked'
                      : 'available';

            if (floor === FEATURED.floor && u === FEATURED.unit) {
                status = 'booked';
            }

            units.push({
                name: `P${floor}0${u}`,
                status,
                x: 194 + (u - 1) * 47,
                y: 80 + row * 30,
                delay: 200 + Math.round(rand() * 1800),
            });
        }
    }

    return units;
}

const UNITS = buildUnits();

export const towerCounts = {
    total: UNITS.length,
    sold: UNITS.filter((u) => u.status === 'sold').length,
    booked: UNITS.filter((u) => u.status === 'booked').length,
    available: UNITS.filter((u) => u.status === 'available').length,
};

const featured = UNITS.find(
    (u) => u.name === `P${FEATURED.floor}0${FEATURED.unit}`,
)!;

const fill: Record<Status, string> = {
    sold: 'url(#ir-sold)',
    booked: 'url(#ir-booked)',
    available: 'rgba(255,255,255,0.07)',
};

export function TowerScene({ showCards = true }: { showCards?: boolean }) {
    return (
        <figure className="relative mx-auto w-full max-w-[560px]">
            <div className="relative aspect-[560/600]">
                <svg
                    viewBox="0 0 560 600"
                    className="absolute inset-0 size-full"
                    role="img"
                    aria-labelledby="tower-title"
                >
                    <title id="tower-title">
                        {`A ${towerCounts.total}-unit tower: ${towerCounts.sold} units sold, ${towerCounts.booked} booked and ${towerCounts.available} available.`}
                    </title>
                    <defs>
                        <linearGradient
                            id="ir-sold"
                            x1="0"
                            y1="0"
                            x2="0"
                            y2="1"
                        >
                            <stop offset="0" stopColor="#5ee8cb" />
                            <stop offset="1" stopColor="#12c4a1" />
                        </linearGradient>
                        <linearGradient
                            id="ir-booked"
                            x1="0"
                            y1="0"
                            x2="0"
                            y2="1"
                        >
                            <stop offset="0" stopColor="#ffd27a" />
                            <stop offset="1" stopColor="#e09a1c" />
                        </linearGradient>
                        <linearGradient
                            id="ir-face"
                            x1="0"
                            y1="0"
                            x2="1"
                            y2="0"
                        >
                            <stop offset="0" stopColor="#173f7a" />
                            <stop offset="1" stopColor="#0c2a58" />
                        </linearGradient>
                        <linearGradient
                            id="ir-ground"
                            x1="0"
                            y1="0"
                            x2="0"
                            y2="1"
                        >
                            <stop
                                offset="0"
                                stopColor="#06204a"
                                stopOpacity="0.9"
                            />
                            <stop
                                offset="1"
                                stopColor="#06204a"
                                stopOpacity="0"
                            />
                        </linearGradient>
                        <linearGradient
                            id="ir-lobby"
                            x1="0"
                            y1="0"
                            x2="0"
                            y2="1"
                        >
                            <stop offset="0" stopColor="#7fd8ec" />
                            <stop offset="1" stopColor="#0a93b4" />
                        </linearGradient>
                        <pattern
                            id="ir-far-windows"
                            width="14"
                            height="16"
                            patternUnits="userSpaceOnUse"
                        >
                            <rect
                                x="4"
                                y="5"
                                width="6"
                                height="5"
                                fill="#8cc0ff"
                                opacity="0.16"
                            />
                        </pattern>
                        {/* Soften the city and the ground at the sides so the picture has no hard edges. */}
                        <linearGradient
                            id="ir-fade-x"
                            x1="0"
                            y1="0"
                            x2="1"
                            y2="0"
                        >
                            <stop offset="0" stopColor="#fff" stopOpacity="0" />
                            <stop
                                offset="0.16"
                                stopColor="#fff"
                                stopOpacity="1"
                            />
                            <stop
                                offset="0.84"
                                stopColor="#fff"
                                stopOpacity="1"
                            />
                            <stop offset="1" stopColor="#fff" stopOpacity="0" />
                        </linearGradient>
                        <mask id="ir-fade">
                            <rect
                                width="560"
                                height="600"
                                fill="url(#ir-fade-x)"
                            />
                        </mask>
                        <filter
                            id="ir-glow"
                            x="-40%"
                            y="-60%"
                            width="180%"
                            height="220%"
                        >
                            <feGaussianBlur stdDeviation="2.5" result="blur" />
                            <feMerge>
                                <feMergeNode in="blur" />
                                <feMergeNode in="SourceGraphic" />
                            </feMerge>
                        </filter>
                    </defs>

                    {/* The city behind */}
                    <g mask="url(#ir-fade)">
                        <g fill="#0b3772" opacity="0.75">
                            <rect x="0" y="300" width="70" height="250" />
                            <rect x="62" y="230" width="84" height="320" />
                            <rect x="430" y="250" width="70" height="300" />
                            <rect x="492" y="330" width="68" height="220" />
                            <rect x="140" y="370" width="40" height="180" />
                        </g>
                        <g fill="url(#ir-far-windows)">
                            <rect x="0" y="300" width="70" height="250" />
                            <rect x="62" y="230" width="84" height="320" />
                            <rect x="430" y="250" width="70" height="300" />
                            <rect x="492" y="330" width="68" height="220" />
                        </g>
                    </g>

                    {/* The tower */}
                    <polygon
                        points="380,66 404,80 404,540 380,540"
                        fill="#08214a"
                    />
                    <rect
                        x="180"
                        y="66"
                        width="200"
                        height="474"
                        fill="url(#ir-face)"
                    />
                    <rect
                        x="200"
                        y="46"
                        width="160"
                        height="20"
                        fill="#0f3366"
                    />
                    <rect
                        x="236"
                        y="34"
                        width="88"
                        height="12"
                        fill="#0f3366"
                    />
                    <line
                        x1="280"
                        y1="6"
                        x2="280"
                        y2="34"
                        stroke="#2a5c9a"
                        strokeWidth="2"
                    />
                    <circle cx="280" cy="6" r="2.5" fill="#ff6b5e" />
                    {Array.from({ length: FLOORS + 1 }, (_, i) => (
                        <line
                            key={i}
                            x1="180"
                            x2="380"
                            y1={74 + i * 30}
                            y2={74 + i * 30}
                            stroke="#ffffff"
                            strokeOpacity="0.06"
                        />
                    ))}

                    {/* Units, by status */}
                    {(['available', 'booked', 'sold'] as const).map(
                        (status) => (
                            <g
                                key={status}
                                filter={
                                    status === 'available'
                                        ? undefined
                                        : 'url(#ir-glow)'
                                }
                            >
                                {UNITS.filter((u) => u.status === status).map(
                                    (u) => (
                                        <rect
                                            key={u.name}
                                            className="ir-window"
                                            style={{
                                                animationDelay: `${u.delay}ms`,
                                            }}
                                            x={u.x}
                                            y={u.y}
                                            width="36"
                                            height="18"
                                            rx="2"
                                            fill={fill[status]}
                                            stroke={
                                                status === 'available'
                                                    ? 'rgba(255,255,255,0.22)'
                                                    : 'none'
                                            }
                                        />
                                    ),
                                )}
                            </g>
                        ),
                    )}

                    {/* The unit the card talks about */}
                    <rect
                        x={featured.x - 4}
                        y={featured.y - 4}
                        width="44"
                        height="26"
                        rx="4"
                        fill="none"
                        stroke="#ffffff"
                        strokeWidth="2"
                    />

                    {/* Podium and lobby */}
                    <rect
                        x="168"
                        y="494"
                        width="224"
                        height="46"
                        fill="#0a2753"
                    />
                    <rect
                        x="160"
                        y="488"
                        width="240"
                        height="7"
                        fill="#1d4c8a"
                    />
                    <rect
                        x="252"
                        y="506"
                        width="56"
                        height="34"
                        fill="url(#ir-lobby)"
                        opacity="0.85"
                    />
                    <line
                        x1="280"
                        y1="506"
                        x2="280"
                        y2="540"
                        stroke="#0a2753"
                        strokeWidth="2"
                    />

                    {/* Trees and ground */}
                    <g fill="#0b4552">
                        <circle cx="140" cy="526" r="16" />
                        <circle cx="116" cy="532" r="11" />
                        <circle cx="424" cy="524" r="17" />
                        <circle cx="450" cy="532" r="11" />
                    </g>
                    <g mask="url(#ir-fade)">
                        <rect
                            x="0"
                            y="540"
                            width="560"
                            height="60"
                            fill="url(#ir-ground)"
                        />
                        <rect
                            x="0"
                            y="540"
                            width="560"
                            height="2"
                            fill="#1d4c8a"
                            opacity="0.7"
                        />
                    </g>
                </svg>

                {showCards && (
                    <>
                        <div
                            aria-hidden="true"
                            className="absolute top-[21%] left-[62%] w-[13.5rem] rounded-lg bg-white p-3 text-ink shadow-overlay max-sm:top-[4%] max-sm:left-[50%] max-sm:w-44 max-sm:p-2.5"
                        >
                            <div className="flex items-center justify-between gap-2">
                                <span className="text-sm font-semibold tabular-nums">
                                    {featured.name}
                                </span>
                                <span className="inline-flex h-5 items-center gap-1 rounded-full bg-amber-soft px-2 text-[11px] font-medium text-amber-ink before:size-1.5 before:rounded-full before:bg-amber before:content-['']">
                                    Booked
                                </span>
                            </div>
                            <p className="mt-1 text-xs text-ink-muted">
                                3 BHK, 1,640 sq ft
                            </p>
                            <p className="mt-1.5 text-sm font-semibold tabular-nums">
                                ₹1.24 Cr
                            </p>
                        </div>
                        <div
                            aria-hidden="true"
                            className="absolute top-[63%] -left-[4%] w-[15rem] rounded-lg bg-white p-3 text-ink shadow-overlay max-sm:left-0 max-sm:w-48 max-sm:p-2.5"
                        >
                            <div className="flex items-center gap-2 text-xs font-medium text-coral-ink">
                                <BellRing
                                    className="size-3.5"
                                    aria-hidden="true"
                                />
                                Follow-up due at 11:30
                            </div>
                            <p className="mt-1 text-sm font-medium">
                                Call Neha Joshi
                            </p>
                            <p className="text-xs text-ink-muted">
                                Visited on Sunday, wants a 3 BHK on a high floor
                            </p>
                        </div>
                    </>
                )}
            </div>
        </figure>
    );
}
