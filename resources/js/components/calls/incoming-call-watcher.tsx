import { router, usePage } from '@inertiajs/react';
import { useEffect, useRef } from 'react';
import { toast } from 'sonner';
import { formatPhoneIN } from '@/lib/format';
import { live } from '@/routes/calls';
import { show as customerShow } from '@/routes/customers';
import { show as leadShow } from '@/routes/leads';
import type { FollowUpSubject } from '@/types/crm';

type LiveCall = {
    id: number;
    number: string;
    startedAt: string;
    subject: FollowUpSubject | null;
};

const POLL_MS = 6_000;

function subjectUrl(subject: FollowUpSubject | null): string | null {
    if (subject?.kind === 'lead') {
        return leadShow(subject.id).url;
    }

    if (subject?.kind === 'customer') {
        return customerShow(subject.id).url;
    }

    return null;
}

/**
 * While a company number is ringing, show who is calling, with a link to their
 * lead or customer page. Looks every few seconds while the tab is open.
 */
export function IncomingCallWatcher() {
    const ready = Boolean(usePage().props.telephony?.ready);
    const seen = useRef(new Set<number>());

    useEffect(() => {
        if (!ready) {
            return;
        }

        let stopped = false;
        let failures = 0;

        const check = async () => {
            if (document.visibilityState !== 'visible') {
                return;
            }

            try {
                const response = await fetch(live().url, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });

                if (!response.ok) {
                    failures++;

                    return;
                }

                failures = 0;
                const { calls } = (await response.json()) as {
                    calls: LiveCall[];
                };

                for (const call of calls) {
                    if (stopped || seen.current.has(call.id)) {
                        continue;
                    }

                    seen.current.add(call.id);
                    const url = subjectUrl(call.subject);
                    const who =
                        call.subject?.name ?? formatPhoneIN(call.number);

                    toast(`Incoming call from ${who}`, {
                        id: `call-${call.id}`,
                        description: call.subject
                            ? `${call.subject.label}, ${formatPhoneIN(call.number)}`
                            : 'Not in the CRM yet',
                        duration: 30_000,
                        action: url
                            ? {
                                  label: 'Open',
                                  onClick: () => router.visit(url),
                              }
                            : undefined,
                    });
                }
            } catch {
                failures++;
            }
        };

        // Back off after repeated failures (offline, signed out) instead of hammering.
        const timer = window.setInterval(() => {
            if (failures < 5 || Math.random() < 0.1) {
                void check();
            }
        }, POLL_MS);
        void check();

        return () => {
            stopped = true;
            window.clearInterval(timer);
        };
    }, [ready]);

    return null;
}
