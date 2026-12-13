import { Link, router } from '@inertiajs/react';
import { useEffect } from 'react';
import { CallRow } from '@/components/calls/call-row';
import { Panel } from '@/design-system';
import { isProcessing } from '@/lib/calls';
import { index as callsIndex } from '@/routes/calls';
import type { SubjectCalls } from '@/types/calls';

/** How often to look again while a recording, transcript or summary is on its way. */
const REFRESH_MS = 15_000;

/** Calls with a lead or customer, newest first, on their page. */
export function SubjectCallsPanel({ calls }: { calls: SubjectCalls }) {
    const busy = calls.enabled && calls.items.some(isProcessing);

    useEffect(() => {
        if (!busy) {
            return;
        }

        const timer = window.setInterval(() => {
            if (document.visibilityState === 'visible') {
                router.reload({ only: ['calls', 'activities'] });
            }
        }, REFRESH_MS);

        return () => window.clearInterval(timer);
    }, [busy]);

    if (!calls.enabled) {
        return null;
    }

    return (
        <Panel
            title="Calls"
            actions={
                <Link
                    href={callsIndex()}
                    className="text-xs font-medium text-tide-ink hover:underline"
                >
                    All calls
                </Link>
            }
        >
            {calls.items.length === 0 ? (
                <p className="px-4 py-4 text-sm text-ink-muted">
                    No calls yet. Calls made with the Call button, and calls
                    from this number, show here with their recording and a
                    summary.
                </p>
            ) : (
                <ul className="divide-y divide-line">
                    {calls.items.map((call) => (
                        <CallRow
                            key={call.id}
                            call={call}
                            showSubject={false}
                        />
                    ))}
                </ul>
            )}
        </Panel>
    );
}
