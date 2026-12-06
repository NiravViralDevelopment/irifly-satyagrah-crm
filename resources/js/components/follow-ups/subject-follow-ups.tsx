import { router, usePage } from '@inertiajs/react';
import { CalendarPlus } from 'lucide-react';
import { useState } from 'react';
import { CompleteDialog } from '@/components/follow-ups/complete-dialog';
import { FollowUpRow } from '@/components/follow-ups/follow-up-row';
import { FollowUpSheet } from '@/components/follow-ups/follow-up-sheet';
import { Button } from '@/components/ui/button';
import { Panel } from '@/design-system';
import { destroy } from '@/routes/followups';
import type {
    Agent,
    FollowUp,
    FollowUpSubject,
    SubjectFollowUps,
} from '@/types/crm';

/** The planned follow-ups on a customer's or inquiry's page, with a button to plan one. */
export function SubjectFollowUpsPanel({
    subject,
    followUps,
    team,
    canAssign,
    canSchedule,
}: {
    subject: FollowUpSubject;
    followUps: SubjectFollowUps;
    team: Agent[];
    canAssign: boolean;
    canSchedule: boolean;
}) {
    const [adding, setAdding] = useState(false);
    const [editing, setEditing] = useState<FollowUp | null>(null);
    const [completing, setCompleting] = useState<FollowUp | null>(null);
    const role = usePage().props.auth.user?.role;

    if (!followUps.enabled) {
        return null;
    }

    return (
        <Panel
            title="Follow-ups"
            actions={
                canSchedule && (
                    <Button
                        size="sm"
                        variant="outline"
                        onClick={() => setAdding(true)}
                    >
                        <CalendarPlus />
                        Schedule
                    </Button>
                )
            }
        >
            {followUps.items.length === 0 ? (
                <p className="px-4 py-3 text-sm text-ink-muted">
                    Nothing planned.
                </p>
            ) : (
                <ul className="divide-y divide-line">
                    {followUps.items.map((f) => (
                        <FollowUpRow
                            key={f.id}
                            followUp={f}
                            showSubject={false}
                            onDone={
                                canSchedule ? () => setCompleting(f) : undefined
                            }
                            onEdit={
                                canSchedule ? () => setEditing(f) : undefined
                            }
                            onCancel={
                                canSchedule
                                    ? () =>
                                          router.delete(destroy(f.id).url, {
                                              preserveScroll: true,
                                          })
                                    : undefined
                            }
                        />
                    ))}
                </ul>
            )}

            <FollowUpSheet
                key={editing ? `edit-${editing.id}` : adding ? 'new' : 'closed'}
                open={adding || editing !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setAdding(false);
                        setEditing(null);
                    }
                }}
                followUp={editing}
                subject={subject}
                team={team}
                canAssign={canAssign && role !== 'agent'}
                options={followUps.options}
            />
            {completing && (
                <CompleteDialog
                    followUp={completing}
                    options={followUps.options}
                    onOpenChange={(open) => !open && setCompleting(null)}
                />
            )}
        </Panel>
    );
}
