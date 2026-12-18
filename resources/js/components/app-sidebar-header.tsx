import { Breadcrumbs } from '@/components/breadcrumbs';
import { CurrentProjectBadge } from '@/components/current-project-badge';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';

export function AppSidebarHeader({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    return (
        <header className="sticky top-0 z-10 flex h-topbar shrink-0 items-center gap-3 border-b border-line bg-canvas px-4">
            <div className="flex min-w-0 items-center gap-2">
                <SidebarTrigger className="-ml-1" />
                <Breadcrumbs breadcrumbs={breadcrumbs} />
            </div>
            <CurrentProjectBadge />
        </header>
    );
}
