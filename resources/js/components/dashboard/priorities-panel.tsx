import { Link } from '@inertiajs/react';
import {
    BellRing,
    CalendarPlus,
    CircleCheckBig,
    MapPin,
    Phone,
    Tags,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { CallButton } from '@/components/calls/call-button';
import { CountPill, DashCard } from '@/components/dashboard/card';
import { StatusBadge } from '@/design-system';
import { show as showLead } from '@/routes/leads';
import type { LeadPriority } from '@/types/crm';

const icons: Record<LeadPriority['kind'], LucideIcon> = {
    call: Phone,
    visit: MapPin,
    price_list: Tags,
    follow_up: CalendarPlus,
};

/**
 * The signed-in person's leads that need them today, worked out from how
 * long each has waited, its rating and where it is in the pipeline, with the
 * next step for each. Leads already on today's follow-up list are left out.
 */
export function PrioritiesPanel({ items }: { items: LeadPriority[] }) {
    return (
        <DashCard
            icon={BellRing}
            accent="amber"
            title="Leads that need you"
            caption="Leads going quiet. Reach them before they cool off."
            action={
                items.length > 0 && (
                    <CountPill tone="today">{items.length} to reach</CountPill>
                )
            }
            bodyClassName="pb-2"
        >
            {items.length === 0 ? (
                <div className="flex items-center gap-3 border-t border-line/70 px-5 py-4 text-sm text-ink-muted">
                    <span className="flex size-8 shrink-0 items-center justify-center rounded-full bg-shoal-soft text-shoal-ink">
                        <CircleCheckBig className="size-4" aria-hidden="true" />
                    </span>
                    Every lead has been contacted recently or has a follow-up
                    planned.
                </div>
            ) : (
                <ul className="flex flex-col border-t border-line/70 px-2 pt-2">
                    {items.map((p) => {
                        const Icon = icons[p.kind];

                        return (
                            <li
                                key={p.id}
                                className="flex items-start gap-3 rounded-lg px-3 py-2.5 hover:bg-surface-sunken/60"
                            >
                                <span
                                    className="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-full bg-amber-soft text-amber-ink"
                                    aria-hidden="true"
                                >
                                    <Icon className="size-4" />
                                </span>
                                <div className="min-w-0 flex-1">
                                    <div className="flex flex-wrap items-center gap-x-2 gap-y-1">
                                        <Link
                                            href={showLead(p.id)}
                                            className="text-sm font-medium text-ink hover:underline"
                                        >
                                            {p.name}
                                        </Link>
                                        {p.rating && (
                                            <StatusBadge tone={p.rating.tone}>
                                                {p.rating.label}
                                            </StatusBadge>
                                        )}
                                        <span className="text-xs text-ink-muted">
                                            {p.status}
                                        </span>
                                    </div>
                                    <p className="mt-0.5 text-sm text-ink">
                                        {p.step}
                                    </p>
                                    <p className="text-[13px] text-ink-muted">
                                        {p.reason}
                                    </p>
                                </div>
                                <div className="shrink-0">
                                    <CallButton
                                        subject={{
                                            kind: 'lead',
                                            id: p.id,
                                            name: p.name,
                                        }}
                                        mobile={p.mobile}
                                        variant="icon"
                                    />
                                </div>
                            </li>
                        );
                    })}
                </ul>
            )}
        </DashCard>
    );
}
