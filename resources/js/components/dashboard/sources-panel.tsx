import {
    Building2,
    CircleDot,
    Facebook,
    Footprints,
    Globe,
    Handshake,
    Instagram,
    Mail,
    Megaphone,
    MessageCircle,
    Phone,
    Search,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { chip, DashCard } from '@/components/dashboard/card';
import type { Accent } from '@/components/dashboard/card';
import { cn } from '@/lib/utils';
import type { DashboardProps } from '@/types/crm';

/** Each source's icon and colour; the name beside it carries the meaning. */
const look: Record<string, { icon: LucideIcon; accent: Accent }> = {
    facebook: { icon: Facebook, accent: 'tide' },
    instagram: { icon: Instagram, accent: 'rose' },
    google_ads: { icon: Search, accent: 'amber' },
    website: { icon: Globe, accent: 'lagoon' },
    referral: { icon: Handshake, accent: 'iris' },
    property_portal: { icon: Building2, accent: 'shoal' },
    walk_in: { icon: Footprints, accent: 'amber' },
    phone_call: { icon: Phone, accent: 'tide' },
    whatsapp: { icon: MessageCircle, accent: 'shoal' },
    email: { icon: Mail, accent: 'iris' },
};

/**
 * Where the period's new leads came from: one bar per source, the part that
 * converted in green at its start, the rest in the blue used for leads everywhere.
 */
function SourceIcon({ value }: { value: string }) {
    const Icon = look[value]?.icon ?? CircleDot;

    return <Icon className="size-4" strokeWidth={1.8} />;
}

export function SourcesPanel({
    sources,
    periodLabel,
}: {
    sources: DashboardProps['sources'];
    periodLabel: string;
}) {
    const max = Math.max(1, ...sources.map((s) => s.leads));
    const total = sources.reduce((n, s) => n + s.leads, 0);

    return (
        <DashCard
            icon={Megaphone}
            accent="lagoon"
            title="Lead sources"
            caption={`Where new leads came from, ${periodLabel.toLowerCase()}.`}
        >
            {sources.length === 0 ? (
                <p className="rounded-lg bg-surface-sunken/60 px-4 py-6 text-center text-sm text-ink-muted">
                    No new leads {periodLabel.toLowerCase()} yet. Sources appear
                    here as leads come in.
                </p>
            ) : (
                <>
                    <ul
                        className="mb-3 flex gap-4 text-xs text-ink-muted"
                        aria-hidden="true"
                    >
                        <li className="flex items-center gap-1.5">
                            <span className="size-2.5 rounded-[3px] bg-tide" />
                            Leads
                        </li>
                        <li className="flex items-center gap-1.5">
                            <span className="size-2.5 rounded-[3px] bg-shoal" />
                            Converted
                        </li>
                    </ul>
                    <ul className="flex flex-col gap-3">
                        {sources.map((s) => {
                            const share = Math.round((s.leads / total) * 100);

                            return (
                                <li
                                    key={s.value}
                                    className="flex items-center gap-3 text-sm"
                                >
                                    <span
                                        className={cn(
                                            'flex size-8 shrink-0 items-center justify-center rounded-lg',
                                            chip[
                                                look[s.value]?.accent ??
                                                    'lagoon'
                                            ],
                                        )}
                                        aria-hidden="true"
                                    >
                                        <SourceIcon value={s.value} />
                                    </span>
                                    <div className="min-w-0 flex-1">
                                        <div className="flex items-baseline justify-between gap-3">
                                            <span className="truncate text-ink">
                                                {s.label}
                                            </span>
                                            <span className="shrink-0 text-xs text-ink-muted tabular-nums">
                                                <span className="font-semibold text-ink">
                                                    {s.leads}
                                                </span>{' '}
                                                {s.leads === 1
                                                    ? 'lead'
                                                    : 'leads'}
                                                {s.converted > 0 && (
                                                    <>
                                                        ,{' '}
                                                        <span className="font-semibold text-shoal-ink">
                                                            {s.converted}
                                                        </span>{' '}
                                                        converted
                                                    </>
                                                )}
                                                <span className="ml-2 inline-block w-8 text-right">
                                                    {share}%
                                                </span>
                                            </span>
                                        </div>
                                        <span
                                            className="mt-1.5 flex h-2 gap-0.5 overflow-hidden rounded-full bg-surface-sunken"
                                            aria-hidden="true"
                                        >
                                            <span
                                                className="flex h-full gap-0.5"
                                                style={{
                                                    width: `${(s.leads / max) * 100}%`,
                                                }}
                                            >
                                                {s.converted > 0 && (
                                                    <span
                                                        className="h-full rounded-l-full bg-shoal"
                                                        style={{
                                                            width: `${(s.converted / s.leads) * 100}%`,
                                                        }}
                                                    />
                                                )}
                                                {s.leads > s.converted && (
                                                    <span
                                                        className={
                                                            s.converted > 0
                                                                ? 'h-full flex-1 rounded-r-full bg-tide'
                                                                : 'h-full flex-1 rounded-full bg-tide'
                                                        }
                                                    />
                                                )}
                                            </span>
                                        </span>
                                    </div>
                                </li>
                            );
                        })}
                    </ul>
                </>
            )}
        </DashCard>
    );
}
