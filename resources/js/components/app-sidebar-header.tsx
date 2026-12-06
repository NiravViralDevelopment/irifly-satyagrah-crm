import { Link, usePage } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { Breadcrumbs } from '@/components/breadcrumbs';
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
        </header>
    );
}
