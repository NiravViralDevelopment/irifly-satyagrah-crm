import { useState } from 'react';
import { SubjectPicker } from '@/components/follow-ups/subject-picker';
import { FormSheet } from '@/components/platform/form-sheet';
import { ProjectSelect } from '@/components/platform/project-select';
import { Input } from '@/components/ui/input';
import { Field, SelectInput, TextArea } from '@/design-system';
import { dueParts, quickDates } from '@/lib/tasks';
import { cn } from '@/lib/utils';
import { lookup, store, update } from '@/routes/tasks';
import type { Agent, FollowUpSubject, Task, TaskOptions } from '@/types/crm';

/** Add a task, or change one: what, when, how urgent, who and what it is about. */
export function TaskSheet({
    open,
    onOpenChange,
    task = null,
    related = null,
    team,
    canAssign,
    options,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    task?: Task | null;
    /** Fixed when adding from a lead, customer or listing page. */
    related?: FollowUpSubject | null;
    team: Agent[];
    canAssign: boolean;
    options: TaskOptions;
}) {
    const editing = task !== null;
    const initial = dueParts(task);
    const [date, setDate] = useState(initial.date);
    const [time, setTime] = useState(initial.time);
    const [about, setAbout] = useState<FollowUpSubject | null>(
        task?.related ?? related,
    );
    const quick = quickDates();

    return (
        <FormSheet
            open={open}
            onOpenChange={onOpenChange}
            title={editing ? 'Edit task' : 'Add task'}
            description={
                related && !editing ? `About ${related.name}.` : undefined
            }
            form={editing ? update.form(task.id) : store.form()}
            submitLabel={editing ? 'Save task' : 'Add task'}
            formKey={
                task?.id ?? `new-${related?.kind ?? ''}-${related?.id ?? ''}`
            }
        >
            {({ errors }) => (
                <>
                    <Field label="Task" htmlFor="t-title" error={errors.title}>
                        <Input
                            id="t-title"
                            name="title"
                            required
                            maxLength={200}
                            defaultValue={task?.title ?? ''}
                            placeholder="Send the agreement draft for review"
                            aria-invalid={errors.title ? true : undefined}
                        />
                    </Field>
                    <Field
                        label="Details"
                        htmlFor="t-description"
                        error={errors.description}
                        optional
                    >
                        <TextArea
                            id="t-description"
                            name="description"
                            rows={3}
                            maxLength={5000}
                            defaultValue={task?.description ?? ''}
                        />
                    </Field>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field
                            label="Priority"
                            htmlFor="t-priority"
                            error={errors.priority}
                        >
                            <SelectInput
                                id="t-priority"
                                name="priority"
                                defaultValue={task?.priority.value ?? 'medium'}
                                options={options.priorities}
                            />
                        </Field>
                        {editing && (
                            <Field
                                label="Status"
                                htmlFor="t-status"
                                error={errors.status}
                            >
                                <SelectInput
                                    id="t-status"
                                    name="status"
                                    defaultValue={task.status.value}
                                    options={options.statuses}
                                />
                            </Field>
                        )}
                    </div>
                    <Field
                        label="Due"
                        htmlFor="t-date"
                        error={errors.due_date ?? errors.due_time}
                        optional
                        hint="Without a time it is due by the end of the day."
                    >
                        <div
                            className="flex flex-wrap gap-1.5"
                            role="group"
                            aria-label="Quick dates"
                        >
                            {[...quick, { label: 'No date', value: '' }].map(
                                (q) => (
                                    <button
                                        key={q.label}
                                        type="button"
                                        aria-pressed={date === q.value}
                                        onClick={() => {
                                            setDate(q.value);
                                            if (!q.value) {
                                                setTime('');
                                            }
                                        }}
                                        className={cn(
                                            'rounded-full border px-2.5 py-1 text-xs font-medium',
                                            date === q.value
                                                ? 'border-tide bg-tide-soft text-tide-ink'
                                                : 'border-line-strong text-ink hover:bg-surface-sunken',
                                        )}
                                    >
                                        {q.label}
                                    </button>
                                ),
                            )}
                        </div>
                        <div className="grid grid-cols-[1fr_8rem] gap-2">
                            <Input
                                id="t-date"
                                name="due_date"
                                type="date"
                                value={date}
                                onChange={(e) => setDate(e.target.value)}
                                aria-label="Due date"
                            />
                            <Input
                                name="due_time"
                                type="time"
                                value={time}
                                onChange={(e) => setTime(e.target.value)}
                                aria-label="Due time (optional)"
                                disabled={!date}
                            />
                        </div>
                    </Field>
                    {canAssign && (
                        <Field
                            label="Who does it"
                            htmlFor="t-assignee"
                            error={errors.assigned_to}
                            hint={
                                editing
                                    ? undefined
                                    : 'Leave empty to keep it yourself.'
                            }
                        >
                            <SelectInput
                                id="t-assignee"
                                name="assigned_to"
                                placeholder="Me"
                                defaultValue={
                                    task?.assignee
                                        ? String(task.assignee.id)
                                        : ''
                                }
                                options={team.map((t) => ({
                                    value: String(t.id),
                                    label: t.name,
                                }))}
                            />
                        </Field>
                    )}
                    {related && !editing ? (
                        <>
                            <input
                                type="hidden"
                                name="related_type"
                                value={related.kind}
                            />
                            <input
                                type="hidden"
                                name="related_id"
                                value={related.id}
                            />
                        </>
                    ) : (
                        <SubjectPicker
                            value={about}
                            onChange={setAbout}
                            error={errors.related_id ?? errors.related_type}
                            lookupUrl={lookup().url}
                            label="About"
                            placeholder="A lead, customer or listing"
                            emptyHint="Nothing matches. Search by name, mobile or listing reference."
                            typeName="related_type"
                            idName="related_id"
                            optional
                        />
                    )}
                    {!related && (
                        <ProjectSelect
                            value={task?.project}
                            editing={editing}
                            error={errors.project_id}
                        />
                    )}
                </>
            )}
        </FormSheet>
    );
}
