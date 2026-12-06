import { Link, usePage } from '@inertiajs/react';
import { Plus, Search } from 'lucide-react';
import { useState } from 'react';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { CommandPalette } from '@/components/command-palette';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { index as customersIndex } from '@/routes/customers';
import { index as followUpsIndex } from '@/routes/followups';
import { index as tasksIndex } from '@/routes/tasks';
import { index as inquiriesIndex } from '@/routes/inquiries';
import { index as leadsIndex } from '@/routes/leads';
import { index as propertiesIndex } from '@/routes/properties';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';
import type { ModuleValue } from '@/types/platform';

export function AppSidebarHeader({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    const [searchOpen, setSearchOpen] = useState(false);
    const modules = usePage().props.auth.company?.modules ?? [];
    const newItems: { label: string; href: string; module: ModuleValue }[] = [
        { label: 'Lead', href: leadsIndex().url, module: 'leads' },
        { label: 'Inquiry', href: inquiriesIndex().url, module: 'inquiries' },
        { label: 'Customer', href: customersIndex().url, module: 'customers' },
        { label: 'Listing', href: propertiesIndex().url, module: 'properties' },
        {
            label: 'Follow-up',
            href: followUpsIndex().url,
            module: 'follow_ups',
        },
        { label: 'Task', href: tasksIndex().url, module: 'tasks' },
    ];

    return (
        <header className="sticky top-0 z-10 flex h-topbar shrink-0 items-center gap-3 border-b border-line bg-canvas px-4">
            <div className="flex min-w-0 items-center gap-2">
                <SidebarTrigger className="-ml-1" />
                <Breadcrumbs breadcrumbs={breadcrumbs} />
            </div>

            <div className="ml-auto flex items-center gap-2">
                <button
                    type="button"
                    onClick={() => setSearchOpen(true)}
                    className="hidden h-control-sm w-64 items-center gap-2 rounded-md border border-line bg-surface px-2.5 text-sm text-ink-muted hover:border-line-strong md:flex"
                >
                    <Search className="size-4" aria-hidden="true" />
                    Search or jump to
                    <kbd className="ml-auto rounded-sm border border-line px-1.5 font-sans text-xs leading-[18px]">
                        Ctrl K
                    </kbd>
                </button>
                <Button
                    variant="outline"
                    size="icon"
                    className="size-control-sm md:hidden"
                    aria-label="Search"
                    onClick={() => setSearchOpen(true)}
                >
                    <Search />
                </Button>

                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <Button size="sm" className="h-control-sm">
                            <Plus />
                            New
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" className="w-48">
                        {newItems
                            .filter((item) => modules.includes(item.module))
                            .map((item) => (
                                <DropdownMenuItem key={item.label} asChild>
                                    <Link href={`${item.href}?new=1`}>
                                        {item.label}
                                    </Link>
                                </DropdownMenuItem>
                            ))}
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>

            <CommandPalette open={searchOpen} onOpenChange={setSearchOpen} />
        </header>
    );
}
