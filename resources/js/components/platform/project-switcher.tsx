import { Link, router, usePage } from '@inertiajs/react';
import { Check, ChevronsUpDown, FolderKanban, Settings2 } from 'lucide-react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { cn } from '@/lib/utils';
import {
    choose as chooseProject,
    index as projectsIndex,
} from '@/routes/projects';

/**
 * Group name and the project being worked on. Choosing a project limits lists,
 * the board and the dashboard to it; "All projects" shows the whole group.
 */
export function ProjectSwitcher() {
    const { auth, projectScope: projects } = usePage().props;
    const { state } = useSidebar();
    const group = auth.company;

    if (!group) {
        return null;
    }

    const choose = (id: number | null) => {
        if ((projects.current?.id ?? null) === id) {
            return;
        }

        router.post(
            chooseProject().url,
            { project_id: id },
            { preserveScroll: true },
        );
    };

    const label = projects.current?.name ?? 'All projects';

    return (
        <SidebarMenu>
            <SidebarMenuItem>
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <SidebarMenuButton
                            size="lg"
                            title={`${group.name}: ${label}`}
                            className="border border-line bg-surface data-[state=open]:bg-surface-sunken"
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
                            <span className="grid min-w-0 flex-1 text-left leading-tight">
                                <span className="truncate text-xs text-ink-muted">
                                    {group.name}
                                </span>
                                <span className="truncate text-sm font-medium text-ink">
                                    {label}
                                </span>
                            </span>
                            <ChevronsUpDown className="ml-auto size-4 text-ink-muted" />
                        </SidebarMenuButton>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent
                        align="start"
                        side={state === 'collapsed' ? 'right' : 'bottom'}
                        className="w-(--radix-dropdown-menu-trigger-width) min-w-60"
                    >
                        <DropdownMenuLabel className="text-xs font-medium text-ink-muted">
                            Show records from
                        </DropdownMenuLabel>
                        <DropdownMenuItem onSelect={() => choose(null)}>
                            <span className="flex-1">All projects</span>
                            {projects.current === null && (
                                <Check className="size-4 text-tide-ink" />
                            )}
                        </DropdownMenuItem>
                        {projects.list.map((p) => (
                            <DropdownMenuItem
                                key={p.id}
                                onSelect={() => choose(p.id)}
                            >
                                <span className="flex-1 truncate">
                                    {p.name}
                                </span>
                                {projects.current?.id === p.id && (
                                    <Check className="size-4 text-tide-ink" />
                                )}
                            </DropdownMenuItem>
                        ))}
                        {projects.list.length === 0 && (
                            <p className="px-2 py-1.5 text-xs text-ink-muted">
                                No projects yet.
                            </p>
                        )}
                        <DropdownMenuSeparator />
                        <DropdownMenuItem asChild>
                            <Link href={projectsIndex()}>
                                <Settings2 />
                                {group.canManage
                                    ? 'Manage projects'
                                    : 'View projects'}
                            </Link>
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </SidebarMenuItem>
        </SidebarMenu>
    );
}
