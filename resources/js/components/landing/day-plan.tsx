import { Mail, MessageCircle, Phone, Users } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { cn } from '@/lib/utils';

/** A static copy of an agent's follow-up list, for the landing page. */
const items: {
    when: string;
    late?: boolean;
    icon: LucideIcon;
    who: string;
    what: string;
}[] = [
    {
        when: 'Yesterday',
        late: true,
        icon: Phone,
        who: 'Amit Verma',
        what: 'Send the payment plan for P1102',
    },
    {
        when: '11:30',
        icon: Phone,
        who: 'Neha Joshi',
        what: 'Visited on Sunday, wants a high floor',
    },
    {
        when: '14:00',
        icon: MessageCircle,
        who: 'Farhan Shaikh',
        what: 'WhatsApp the floor plan of the 2 BHK',
    },
    {
        when: '17:15',
        icon: Users,
        who: 'Kulkarni family',
        what: 'Meeting at the sales office',
    },
];

export function DayPlan() {
    return (
        <div
            aria-hidden="true"
            className="rounded-xl border border-line bg-surface shadow-overlay"
        >
            <div className="flex items-center justify-between border-b border-line px-4 py-3">
                <p className="text-sm font-semibold text-ink">
                    Your follow-ups today
                </p>
                <span className="rounded-full bg-coral-soft px-2 py-0.5 text-xs font-medium text-coral-ink">
                    1 overdue
                </span>
            </div>
            <ul className="divide-y divide-line">
                {items.map((item) => (
                    <li
                        key={item.who}
                        className="flex items-start gap-3 px-4 py-3"
                    >
                        <span
                            className={cn(
                                'w-16 shrink-0 pt-0.5 text-xs font-medium tabular-nums',
                                item.late ? 'text-coral-ink' : 'text-ink-muted',
                            )}
                        >
                            {item.when}
                        </span>
                        <item.icon
                            className="mt-0.5 size-4 shrink-0 text-tide-ink"
                            aria-hidden="true"
                        />
                        <span className="min-w-0">
                            <span className="block text-sm font-medium text-ink">
                                {item.who}
                            </span>
                            <span className="block text-xs text-ink-muted">
                                {item.what}
                            </span>
                        </span>
                    </li>
                ))}
            </ul>
            <div className="flex items-center gap-2 border-t border-line bg-canvas px-4 py-2.5 text-xs text-ink-muted">
                <Mail className="size-3.5" aria-hidden="true" />
                Sent to each agent at 8:30 every morning
            </div>
        </div>
    );
}
