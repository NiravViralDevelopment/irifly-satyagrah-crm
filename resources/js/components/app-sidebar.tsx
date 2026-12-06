import { Link, usePage } from '@inertiajs/react';
import AppLogo from '@/components/app-logo';
import { navigationFor } from '@/components/app-navigation';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { dashboard } from '@/routes';

export function AppSidebar() {
    const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();
    const { auth } = usePage().props;
    const navigation = navigationFor(auth.user?.role);

    return (
        <Sidebar collapsible="icon" variant="sidebar">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent className="gap-0">
                {navigation.map((group, i) => (
                    <SidebarGroup key={group.label ?? i} className="py-1">
                        {group.label && (
                            <SidebarGroupLabel className="text-xs font-medium text-ink-muted">
                                {group.label}
                            </SidebarGroupLabel>
                        )}
                        <SidebarMenu>
                            {group.items.map((item) => {
                                const active = item.matchChildren
                                    ? isCurrentOrParentUrl(item.href)
                                    : isCurrentUrl(item.href);

                                return (
                                    <SidebarMenuItem key={item.title}>
                                        <SidebarMenuButton
                                            asChild
                                            isActive={active}
                                            tooltip={{ children: item.title }}
                                            className="text-ink data-[active=true]:font-medium [&>svg]:size-[18px] [&>svg]:text-ink-muted data-[active=true]:[&>svg]:text-tide-ink"
                                        >
                                            <Link href={item.href} prefetch>
                                                <item.icon strokeWidth={1.75} />
                                                <span>{item.title}</span>
                                            </Link>
                                        </SidebarMenuButton>
                                    </SidebarMenuItem>
                                );
                            })}
                        </SidebarMenu>
                    </SidebarGroup>
                ))}
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
