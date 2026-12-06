import { router, usePage } from '@inertiajs/react';
import { Link } from '@inertiajs/react';
import { useState } from 'react';
import { QuickAddTask } from '@/components/tasks/quick-add';
import { TaskRow } from '@/components/tasks/task-row';
import { TaskSheet } from '@/components/tasks/task-sheet';
import { Panel } from '@/design-system';
import {
    destroy,
    index as tasksIndex,
    status as taskStatus,
} from '@/routes/tasks';
import type { Agent, FollowUpSubject, RecordTasks, Task } from '@/types/crm';

/** Open tasks about a lead, customer or listing, with a one-line way to add one. */
export function RecordTasksPanel({
    related,
    tasks,
    team,
    canAssign,
    canAdd,
}: {
    related: FollowUpSubject;
    tasks: RecordTasks;
    team: Agent[];
    canAssign: boolean;
    canAdd: boolean;
}) {
    const [editing, setEditing] = useState<Task | null>(null);
    const { auth } = usePage().props;
    const me = auth.user?.id;
    const isAgent = auth.user?.role === 'agent';

    if (!tasks.enabled) {
        return null;
    }

    return (
        <Panel
            title="Tasks"
            actions={
                <Link
                    href={tasksIndex()}
                    className="text-xs font-medium text-tide-ink hover:underline"
                >
                    All tasks
                </Link>
            }
        >
            {canAdd && <QuickAddTask related={related} compact />}
            {tasks.items.length === 0 ? (
                <p className="border-t border-line px-4 py-3 text-sm text-ink-muted">
                    No open tasks.
                </p>
            ) : (
                <ul className="divide-y divide-line border-t border-line">
                    {tasks.items.map((t) => (
                        <TaskRow
                            key={t.id}
                            task={t}
                            showRelated={false}
                            onStatus={(status) =>
                                router.patch(
                                    taskStatus(t.id).url,
                                    { status },
                                    { preserveScroll: true },
                                )
                            }
                            onEdit={() => setEditing(t)}
                            onDelete={
                                !isAgent || t.creatorId === me
                                    ? () =>
                                          router.delete(destroy(t.id).url, {
                                              preserveScroll: true,
                                          })
                                    : undefined
                            }
                        />
                    ))}
                </ul>
            )}
            <TaskSheet
                key={editing ? `edit-${editing.id}` : 'closed'}
                open={editing !== null}
                onOpenChange={(open) => !open && setEditing(null)}
                task={editing}
                team={team}
                canAssign={canAssign && !isAgent}
                options={tasks.options}
            />
        </Panel>
    );
}
