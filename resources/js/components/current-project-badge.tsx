import { Link, usePage } from '@inertiajs/react';
import { FolderKanban } from 'lucide-react';
import { cn } from '@/lib/utils';
import { index as projectsIndex } from '@/routes/projects';

/**
 * Top right of every page: the group's logo and the project being worked on.
 * Opens the Projects page, where people choose a project or go back to all.
 */
export function CurrentProjectBadge() {
    const { auth, projectScope } = usePage().props;
    const group = auth.company;

    if (!group) {
        return null;
    }

    const project = projectScope.current?.name ?? 'All projects';

    return (
        <Link
            href={projectsIndex()}
            prefetch
            title={`${group.name}: ${project}. Change it on the Projects page.`}
            className="ml-auto flex max-w-[60%] min-w-0 items-center gap-2.5 rounded-lg border border-line bg-surface py-1 pr-3 pl-1 transition-colors hover:bg-surface-sunken focus-visible:ring-2 focus-visible:ring-tide focus-visible:outline-none sm:max-w-xs"
        >
            <span
                aria-hidden="true"
                className={cn(
                    'inline-flex size-8 shrink-0 items-center justify-center overflow-hidden rounded-md',
                    group.logo
                        ? 'border border-line bg-white p-0.5'
                        : 'bg-tide-soft text-tide-ink',
                )}
            >
                {group.logo ? (
                    <img
                        src={group.logo}
                        alt=""
                        className="size-full object-contain"
                    />
                ) : (
                    <FolderKanban className="size-4" />
                )}
            </span>
            <span className="grid min-w-0 text-left leading-tight">
                <span className="truncate text-xs text-ink-muted">
                    {group.name}
                </span>
                <span className="truncate text-sm font-medium text-ink">
                    {project}
                </span>
            </span>
        </Link>
    );
}
