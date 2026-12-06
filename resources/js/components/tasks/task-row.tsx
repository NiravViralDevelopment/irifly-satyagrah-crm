import { Link } from '@inertiajs/react';
import {
    Check,
    MoreHorizontal,
    Pause,
    Pencil,
    Play,
    Trash2,
} from 'lucide-react';
import { subjectHref } from '@/components/follow-ups/follow-up-row';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { OwnerAvatar, StatusBadge } from '@/design-system';
import { formatDate } from '@/lib/format';
import { describeDue } from '@/lib/tasks';
import { cn } from '@/lib/utils';
import type { Task, TaskStatusValue } from '@/types/crm';

/** One task: a box to tick it done, what it is, when it is due and who has it. */
export function TaskRow({
    task,
    showRelated = true,
    onStatus,
    onEdit,
    onDelete,
}: {
    task: Task;
    showRelated?: boolean;
    onStatus: (status: TaskStatusValue) => void;
    onEdit?: () => void;
    onDelete?: () => void;
}) {
    const done = task.status.value === 'done';
    const due = describeDue(task);
    const urgent =
        task.priority.value === 'high' || task.priority.value === 'urgent';

    return (
        <li className="flex items-start gap-3 px-4 py-2.5">
            <button
                type="button"
                role="checkbox"
                aria-checked={done}
                aria-label={
                    done ? `Reopen ${task.title}` : `Mark ${task.title} done`
                }
                onClick={() => onStatus(done ? 'todo' : 'done')}
                className={cn(
                    'mt-0.5 inline-flex size-5 shrink-0 items-center justify-center rounded-full border-2',
                    done
                        ? 'border-shoal bg-shoal text-on-shoal'
                        : 'border-line-strong hover:border-tide hover:bg-tide-soft',
                )}
            >
                {done && <Check className="size-3" strokeWidth={3} />}
            </button>

            <div className="min-w-0 flex-1">
                <p
                    className={cn(
                        'text-sm',
                        done ? 'text-ink-muted line-through' : 'text-ink',
                    )}
                >
                    {task.title}
                </p>
                <p className="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-ink-muted">
                    {!done && due && (
                        <span
                            className={
                                task.overdue
                                    ? 'font-medium text-coral-ink'
                                    : undefined
                            }
                        >
                            {due}
                        </span>
                    )}
                    {done && task.completedAt && (
                        <span>
                            Done {formatDate(task.completedAt)}
                            {task.completedBy ? ` by ${task.completedBy}` : ''}
                        </span>
                    )}
                    {urgent && !done && (
                        <StatusBadge tone={task.priority.tone}>
                            {task.priority.label}
                        </StatusBadge>
                    )}
                    {task.status.value === 'in_progress' && (
                        <StatusBadge tone="tide">In progress</StatusBadge>
                    )}
                    {showRelated && task.related && (
                        <Link
                            href={subjectHref(task.related)}
                            className="text-tide-ink hover:underline"
                        >
                            {task.related.name}
                        </Link>
                    )}
                    {task.project && <span>{task.project.name}</span>}
                </p>
                {task.description && !done && (
                    <p className="mt-0.5 line-clamp-2 text-xs text-ink-muted">
                        {task.description}
                    </p>
                )}
            </div>

            <div className="flex shrink-0 items-center gap-1">
                {task.assignee && (
                    <OwnerAvatar
                        initials={task.assignee.initials}
                        name={task.assignee.name}
                        avatar={task.assignee.avatar}
                    />
                )}
                {(onEdit || onDelete || !done) && (
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <Button
                                variant="ghost"
                                size="icon"
                                className="size-8 text-ink-muted"
                                aria-label={`Actions for ${task.title}`}
                            >
                                <MoreHorizontal />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" className="min-w-40">
                            {!done &&
                                (task.status.value === 'in_progress' ? (
                                    <DropdownMenuItem
                                        onSelect={() => onStatus('todo')}
                                    >
                                        <Pause />
                                        Back to to do
                                    </DropdownMenuItem>
                                ) : (
                                    <DropdownMenuItem
                                        onSelect={() => onStatus('in_progress')}
                                    >
                                        <Play />
                                        Start
                                    </DropdownMenuItem>
                                ))}
                            {onEdit && (
                                <DropdownMenuItem onSelect={onEdit}>
                                    <Pencil />
                                    Edit
                                </DropdownMenuItem>
                            )}
                            {onDelete && (
                                <DropdownMenuItem
                                    className="text-coral-ink"
                                    onSelect={onDelete}
                                >
                                    <Trash2 />
                                    Delete
                                </DropdownMenuItem>
                            )}
                        </DropdownMenuContent>
                    </DropdownMenu>
                )}
            </div>
        </li>
    );
}
