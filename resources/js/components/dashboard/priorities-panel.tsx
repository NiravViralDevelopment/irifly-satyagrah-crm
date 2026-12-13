import { Link } from '@inertiajs/react';
import { CalendarPlus, MapPin, Phone, Sparkles, Tags } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { CallButton } from '@/components/calls/call-button';
import { Panel, StatusBadge } from '@/design-system';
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
        <Panel
            title="Leads that need you"
            actions={
                <span className="flex items-center gap-1 text-xs text-ink-muted">
                    <Sparkles className="size-3.5" aria-hidden="true" />
                    Smart reminders
                </span>
            }
            bodyClassName="p-0"
        >
            {items.length === 0 ? (
                <p className="flex items-center gap-2 px-4 py-4 text-sm text-ink-muted">
                    <Sparkles className="size-4" aria-hidden="true" />
                    Nothing waiting. Every lead has been contacted recently or
                    has a follow-up planned.
                </p>
            ) : (
                <ul className="divide-y divide-line">
                    {items.map((p) => {
                        const Icon = icons[p.kind];

                        return (
                            <li
                                key={p.id}
                                className="flex flex-wrap items-start gap-3 px-4 py-3 sm:flex-nowrap"
                            >
                                <span className="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-full bg-tide-soft text-tide-ink">
                                    <Icon
                                        className="size-4"
                                        aria-hidden="true"
                                    />
                                </span>
                                <div className="min-w-0 flex-1">
                                    <div className="flex flex-wrap items-center gap-x-2 gap-y-1">
                                        <Link
                                            href={showLead(p.id)}
                                            className="font-medium text-ink hover:underline"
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
                                    <p className="mt-0.5 text-[13px] text-ink-muted">
                                        {p.reason}
                                    </p>
                                    <p className="mt-0.5 text-sm text-ink">
                                        {p.step}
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
        </Panel>
    );
}
