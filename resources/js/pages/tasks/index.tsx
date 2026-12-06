import { Head, router } from '@inertiajs/react';
import { ListTodo, Plus, Search } from 'lucide-react';
import { useEffect, useState } from 'react';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { TabBar } from '@/components/platform/tab-bar';
import { QuickAddTask } from '@/components/tasks/quick-add';
import { TaskRow } from '@/components/tasks/task-row';
import { TaskSheet } from '@/components/tasks/task-sheet';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    EmptyState,
    PageHeader,
    Pagination,
    Panel,
    SelectInput,
} from '@/design-system';
import { sectionTasks } from '@/lib/tasks';
import { cn } from '@/lib/utils';
import {
    destroy,
    index as tasksIndex,
    status as taskStatus,
} from '@/routes/tasks';
import type { Agent, Paginated, Task, TaskOptions } from '@/types/crm';

type Props = {
    tasks: Paginated<Task>;
    counts: { open: number; overdue: number; today: number; done: number };
    filters: {
        view: 'open' | 'done';
        q: string;
        assignee: string;
        priority: string;
    };
    team: Agent[];
    options: TaskOptions;
    can: { assign: boolean };
    me: number;
};

export default function TasksIndex({
    tasks,
    counts,
    filters,
    team,
    options,
    can,
    me,
}: Props) {
    const [q, setQ] = useState(filters.q);
    const [adding, setAdding] = useState(false);
    const [editing, setEditing] = useState<Task | null>(null);
    const [deleting, setDeleting] = useState<Task | null>(null);
    const [busy, setBusy] = useState(false);

    useEffect(() => {
        if (new URLSearchParams(window.location.search).get('new') === '1') {
            setAdding(true);
        }
    }, []);

    const apply = (next: Partial<Props['filters']>) =>
        router.get(
            tasksIndex().url,
            Object.fromEntries(
                Object.entries({ ...filters, ...next }).filter(
                    ([, v]) => v && v !== 'open',
                ),
            ),
            { preserveState: true, preserveScroll: true, replace: true },
        );

    const setStatus = (task: Task, status: string) =>
        router.patch(
            taskStatus(task.id).url,
            { status },
            { preserveScroll: true },
        );
    const canDelete = (task: Task) => can.assign || task.creatorId === me;
    const filtered = Boolean(filters.q || filters.assignee || filters.priority);
    const sections =
        filters.view === 'open'
            ? sectionTasks(tasks.data)
            : [{ key: 'done', title: '', tasks: tasks.data }];

    const row = (task: Task) => (
        <TaskRow
            key={task.id}
            task={task}
            onStatus={(status) => setStatus(task, status)}
            onEdit={() => setEditing(task)}
            onDelete={canDelete(task) ? () => setDeleting(task) : undefined}
        />
    );

    return (
        <>
            <Head title="Tasks" />
            <div className="mx-auto flex w-full max-w-content flex-col gap-6 p-6">
                <PageHeader
                    title="Tasks"
                    description={
                        counts.open === 0
                            ? 'Nothing open. Add what needs doing below.'
                            : `${counts.open} open${counts.overdue ? `, ${counts.overdue} overdue` : ''}${counts.today ? `, ${counts.today} due today` : ''}.`
                    }
                    actions={
                        <Button onClick={() => setAdding(true)}>
                            <Plus />
                            Add task
                        </Button>
                    }
                />

                <Panel>
                    <TabBar
                        label="Open or done"
                        tabs={[
                            {
                                value: 'open',
                                label: 'Open',
                                count: counts.open,
                            },
                            {
                                value: 'done',
                                label: 'Done',
                                count: counts.done,
                            },
                        ]}
                        value={filters.view}
                        onChange={(view) =>
                            apply({ view: view as Props['filters']['view'] })
                        }
                    />
                    <div className="flex flex-wrap items-center gap-2 border-b border-line px-4 py-3">
                        <form
                            className="relative min-w-56 flex-1"
                            onSubmit={(e) => {
                                e.preventDefault();
                                apply({ q });
                            }}
                        >
                            <Search
                                className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-ink-muted"
                                aria-hidden="true"
                            />
                            <Input
                                type="search"
                                value={q}
                                onChange={(e) => setQ(e.target.value)}
                                placeholder="Search tasks, or the lead, customer or listing they are about"
                                aria-label="Search tasks"
                                className="pl-8"
                            />
                        </form>
                        <SelectInput
                            aria-label="Priority"
                            wrapperClassName="w-36"
                            value={filters.priority}
                            onChange={(e) =>
                                apply({ priority: e.target.value })
                            }
                            placeholder="Any priority"
                            options={options.priorities}
                        />
                        <SelectInput
                            aria-label="Whose tasks"
                            wrapperClassName="w-48"
                            value={filters.assignee}
                            onChange={(e) =>
                                apply({ assignee: e.target.value })
                            }
                            placeholder={can.assign ? 'Everyone' : 'All mine'}
                            options={[
                                { value: 'me', label: 'Given to me' },
                                ...(can.assign
                                    ? [
                                          {
                                              value: 'by_me',
                                              label: 'Given by me to others',
                                          },
                                      ]
                                    : []),
                                ...(can.assign
                                    ? team
                                          .filter((t) => t.id !== me)
                                          .map((t) => ({
                                              value: String(t.id),
                                              label: t.name,
                                          }))
                                    : []),
                            ]}
                        />
                        {filtered && (
                            <Button
                                variant="ghost"
                                onClick={() => {
                                    setQ('');
                                    router.get(
                                        tasksIndex().url,
                                        filters.view === 'done'
                                            ? { view: 'done' }
                                            : {},
                                        { replace: true },
                                    );
                                }}
                            >
                                Clear
                            </Button>
                        )}
                    </div>

                    {filters.view === 'open' && <QuickAddTask />}

                    {tasks.data.length === 0 ? (
                        <EmptyState
                            icon={ListTodo}
                            title={
                                filtered
                                    ? 'No tasks match'
                                    : filters.view === 'done'
                                      ? 'Nothing done yet'
                                      : 'No open tasks'
                            }
                            description={
                                filtered
                                    ? 'Try another word or clear the filters.'
                                    : filters.view === 'done'
                                      ? 'Tasks you tick off show here.'
                                      : 'Add one above, or from a lead, customer or listing page.'
                            }
                        />
                    ) : (
                        sections.map((section) => (
                            <section
                                key={section.key}
                                aria-label={section.title || 'Done'}
                            >
                                {section.title && (
                                    <h2
                                        className={cn(
                                            'flex items-center justify-between border-b border-line bg-surface-sunken px-4 py-1.5 text-xs font-medium',
                                            section.key === 'overdue'
                                                ? 'text-coral-ink'
                                                : 'text-ink-muted',
                                        )}
                                    >
                                        {section.title}
                                        <span className="tabular-nums">
                                            {section.tasks.length}
                                        </span>
                                    </h2>
                                )}
                                <ul className="divide-y divide-line">
                                    {section.tasks.map(row)}
                                </ul>
                            </section>
                        ))
                    )}
                    <Pagination page={tasks} noun="tasks" />
                </Panel>
            </div>

            <TaskSheet
                key={editing ? `edit-${editing.id}` : adding ? 'new' : 'closed'}
                open={adding || editing !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setAdding(false);
                        setEditing(null);
                    }
                }}
                task={editing}
                team={team}
                canAssign={can.assign}
                options={options}
            />
            <ConfirmDialog
                open={deleting !== null}
                onOpenChange={(open) => !open && setDeleting(null)}
                title="Delete this task?"
                description={`“${deleting?.title ?? ''}” is removed for everyone.`}
                confirmLabel="Delete task"
                processing={busy}
                onConfirm={() => {
                    if (!deleting) {
                        return;
                    }

                    setBusy(true);
                    router.delete(destroy(deleting.id).url, {
                        preserveScroll: true,
                        onSuccess: () => setDeleting(null),
                        onFinish: () => setBusy(false),
                    });
                }}
            />
        </>
    );
}
