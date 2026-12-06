import { Link, usePage } from '@inertiajs/react';
import { Lock } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { navigationFor } from '@/components/app-navigation';
import { NavUser } from '@/components/nav-user';
import { ProjectSwitcher } from '@/components/platform/project-switcher';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuBadge,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { dashboard } from '@/routes';

export function AppSidebar() {
    const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();
    const { auth, followUpsDue, tasksDue } = usePage().props;
    const badges = { followUpsDue, tasksDue };
    const navigation = navigationFor(
        auth.user?.role,
        auth.company?.modules ?? null,
    );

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
                <ProjectSwitcher />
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
                                            tooltip={{
                                                children: item.locked
                                                    ? `${item.title} (not in your plan)`
                                                    : item.title,
                                            }}
                                            className="text-ink data-[active=true]:font-medium [&>svg]:size-[18px] [&>svg]:text-ink-muted data-[active=true]:[&>svg]:text-tide-ink"
                                        >
                                            <Link href={item.href} prefetch>
                                                <item.icon strokeWidth={1.75} />
                                                <span
                                                    className={
                                                        item.locked
                                                            ? 'text-ink-muted'
                                                            : undefined
                                                    }
                                                >
                                                    {item.title}
                                                </span>
                                                {item.locked && (
                                                    <Lock
                                                        aria-label="Not in your plan"
                                                        className="ml-auto !size-3.5"
                                                    />
                                                )}
                                            </Link>
                                        </SidebarMenuButton>
                                        {item.badge &&
                                            !item.locked &&
                                            badges[item.badge] > 0 && (
                                                <SidebarMenuBadge className="rounded-full bg-coral-soft text-[11px] text-coral-ink">
                                                    <span className="sr-only">
                                                        Due today or
                                                        overdue:{' '}
                                                    </span>
                                                    {badges[item.badge]}
                                                </SidebarMenuBadge>
                                            )}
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
