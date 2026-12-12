import { Link, usePage } from '@inertiajs/react';
import { MapPin } from 'lucide-react';
import { useState } from 'react';
import {
    CloseVisitDialog,
    VisitedDialog,
} from '@/components/site-visits/record-dialogs';
import { VisitRow } from '@/components/site-visits/visit-row';
import { VisitSheet } from '@/components/site-visits/visit-sheet';
import { Button } from '@/components/ui/button';
import { Panel } from '@/design-system';
import { index as visitsIndex } from '@/routes/sitevisits';
import type {
    Agent,
    FollowUpSubject,
    SiteVisit,
    SubjectSiteVisits,
} from '@/types/crm';

/** Site visits on a lead's or customer's page, with a button to plan one. */
export function SubjectVisitsPanel({
    subject,
    visits,
    team,
    canSchedule,
}: {
    subject: FollowUpSubject;
    visits: SubjectSiteVisits;
    team: Agent[];
    canSchedule: boolean;
}) {
    const [adding, setAdding] = useState(false);
    const [editing, setEditing] = useState<SiteVisit | null>(null);
    const [recording, setRecording] = useState<SiteVisit | null>(null);
    const [closing, setClosing] = useState<{
        visit: SiteVisit;
        status: 'no_show' | 'cancelled';
    } | null>(null);
    const role = usePage().props.auth.user?.role;

    if (!visits.enabled) {
        return null;
    }

    return (
        <Panel
            title="Site visits"
            actions={
                <>
                    <Link
                        href={visitsIndex()}
                        className="text-xs font-medium text-tide-ink hover:underline"
                    >
                        All visits
                    </Link>
                    {canSchedule && (
                        <Button
                            size="sm"
                            variant="outline"
                            onClick={() => setAdding(true)}
                        >
                            <MapPin />
                            Schedule
                        </Button>
                    )}
                </>
            }
        >
            {visits.items.length === 0 ? (
                <p className="px-4 py-3 text-sm text-ink-muted">
                    No site visit yet.
                </p>
            ) : (
                <ul className="divide-y divide-line">
                    {visits.items.map((v) => (
                        <VisitRow
                            key={v.id}
                            visit={v}
                            showSubject={false}
                            onDone={
                                canSchedule ? () => setRecording(v) : undefined
                            }
                            onEdit={
                                canSchedule ? () => setEditing(v) : undefined
                            }
                            onNoShow={
                                canSchedule
                                    ? () =>
                                          setClosing({
                                              visit: v,
                                              status: 'no_show',
                                          })
                                    : undefined
                            }
                            onCancel={
                                canSchedule
                                    ? () =>
                                          setClosing({
                                              visit: v,
                                              status: 'cancelled',
                                          })
                                    : undefined
                            }
                        />
                    ))}
                </ul>
            )}

            <VisitSheet
                key={editing ? `edit-${editing.id}` : adding ? 'new' : 'closed'}
                open={adding || editing !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setAdding(false);
                        setEditing(null);
                    }
                }}
                visit={editing}
                subject={subject}
                team={team}
                canAssign={role !== 'agent'}
            />
            {recording && (
                <VisitedDialog
                    visit={recording}
                    options={visits.options}
                    onOpenChange={(open) => !open && setRecording(null)}
                />
            )}
            {closing && (
                <CloseVisitDialog
                    visit={closing.visit}
                    status={closing.status}
                    onOpenChange={(open) => !open && setClosing(null)}
                />
            )}
        </Panel>
    );
}
