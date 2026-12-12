import { Link, usePage } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import {
    Building,
    CreditCard,
    Gauge,
    Layers,
    PhoneCall,
    ScrollText,
    Settings,
    ShieldCheck,
} from 'lucide-react';
import type { ReactNode } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';
import AppWordmark from '@/components/app-wordmark';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarHeader,
    SidebarInset,
    SidebarMenu,
    SidebarMenuBadge,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarProvider,
    SidebarTrigger,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { audit, dashboard as adminDashboard } from '@/routes/admin';
import { index as adminsIndex } from '@/routes/admin/admins';
import { index as demosIndex } from '@/routes/admin/demos';
import { index as groupsIndex } from '@/routes/admin/groups';
import { index as paymentsIndex } from '@/routes/admin/payments';
import { index as plansIndex } from '@/routes/admin/plans';
import { edit as settingsEdit } from '@/routes/admin/settings';

type Item = {
    title: string;
    href: string;
    icon: LucideIcon;
    exact?: boolean;
    badge?: number;
};

/** The Irifly platform console: groups, plans, payments and settings. */
export default function AdminLayout({ children }: { children: ReactNode }) {
    const { sidebarOpen, admin } = usePage().props;
    const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();
    const pending = admin?.pendingPayments ?? 0;
    const newDemos = admin?.newDemos ?? 0;

    const items: Item[] = [
        {
            title: 'Overview',
            href: adminDashboard().url,
            icon: Gauge,
            exact: true,
        },
        { title: 'Groups', href: groupsIndex().url, icon: Building },
        {
            title: 'Payments',
            href: paymentsIndex().url,
            icon: CreditCard,
            badge: pending,
        },
        {
            title: 'Demo requests',
            href: demosIndex().url,
            icon: PhoneCall,
            badge: newDemos,
        },
        { title: 'Plans', href: plansIndex().url, icon: Layers },
        { title: 'Settings', href: settingsEdit().url, icon: Settings },
        {
            title: 'Platform admins',
            href: adminsIndex().url,
            icon: ShieldCheck,
        },
        { title: 'Audit log', href: audit().url, icon: ScrollText },
    ];

    return (
        <SidebarProvider defaultOpen={sidebarOpen} data-admin-shell="">
            <Sidebar collapsible="icon" variant="sidebar">
                <SidebarHeader>
                    <SidebarMenu>
                        <SidebarMenuItem>
                            <SidebarMenuButton
                                size="lg"
                                asChild
                                className="hover:bg-transparent"
                            >
                                <Link href={adminDashboard()} prefetch>
                                    <span className="flex items-center rounded-md bg-white px-2 py-1 group-data-[collapsible=icon]:hidden">
                                        <AppWordmark className="h-7" />
                                    </span>
                                    <span className="hidden aspect-square size-8 items-center justify-center rounded-md bg-white group-data-[collapsible=icon]:flex">
                                        <AppLogoIcon className="size-7" />
                                    </span>
                                    <span className="ml-1 truncate text-xs text-white/70 group-data-[collapsible=icon]:hidden">
                                        Platform console
                                    </span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    </SidebarMenu>
                </SidebarHeader>

                <SidebarContent>
                    <SidebarGroup>
                        <SidebarMenu>
                            {items.map((item) => {
                                const active = item.exact
                                    ? isCurrentUrl(item.href)
                                    : isCurrentOrParentUrl(item.href);

                                return (
                                    <SidebarMenuItem key={item.title}>
                                        <SidebarMenuButton
                                            asChild
                                            isActive={active}
                                            tooltip={{ children: item.title }}
                                            className="text-white/85 hover:text-white data-[active=true]:font-medium [&>svg]:size-[18px]"
                                        >
                                            <Link href={item.href} prefetch>
                                                <item.icon strokeWidth={1.75} />
                                                <span>{item.title}</span>
                                            </Link>
                                        </SidebarMenuButton>
                                        {item.badge ? (
                                            <SidebarMenuBadge className="rounded-full bg-amber text-[11px] text-[#062a5e] peer-data-[active=true]/menu-button:text-[#062a5e]">
                                                <span className="sr-only">
                                                    Payments to verify:{' '}
                                                </span>
                                                {item.badge}
                                            </SidebarMenuBadge>
                                        ) : null}
                                    </SidebarMenuItem>
                                );
                            })}
                        </SidebarMenu>
                    </SidebarGroup>
                </SidebarContent>

                <SidebarFooter className="[&_[data-sidebar=menu-button]]:text-white">
                    <NavUser />
                </SidebarFooter>
            </Sidebar>

            <SidebarInset className="min-w-0 overflow-x-clip">
                <header className="sticky top-0 z-10 flex h-topbar shrink-0 items-center gap-3 border-b border-line bg-canvas px-4">
                    <SidebarTrigger className="-ml-1" />
                    <span className="text-sm text-ink-muted">
                        Irifly platform console
                    </span>
                </header>
                {children}
            </SidebarInset>
        </SidebarProvider>
    );
}
