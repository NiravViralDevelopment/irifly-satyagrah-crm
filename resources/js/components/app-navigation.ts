import type { LucideIcon } from 'lucide-react';
import {
    BarChart3,
    Boxes,
    Building2,
    CreditCard,
    FolderKanban,
    KeyRound,
    LayoutGrid,
    CalendarClock,
    ClipboardList,
    Contact,
    FileText,
    Handshake,
    House,
    ListTodo,
    MapPin,
    MessageCircle,
    Megaphone,
    Tags,
    MessageSquareText,
    Network,
    HardHat,
    Milestone,
    PackageSearch,
    PhoneCall,
    ShieldCheck,
    ShoppingCart,
    TrendingUp,
    Trophy,
    Truck,
    Users,
    Wallet,
} from 'lucide-react';
import { dashboard, leaderboard } from '@/routes';
import { index as projectsIndex } from '@/routes/projects';
import { index as subscriptionIndex } from '@/routes/subscription';
import { index as bookingsIndex } from '@/routes/bookings';
import { index as callsIndex } from '@/routes/calls';
import { index as whatsappIndex } from '@/routes/whatsapp';
import { index as campaignsIndex } from '@/routes/campaigns';
import { index as constructionIndex } from '@/routes/construction';
import { index as siteLogIndex } from '@/routes/construction/log';
import { index as materialsIndex } from '@/routes/construction/materials';
import { index as milestonesIndex } from '@/routes/construction/milestones';
import { index as partiesIndex } from '@/routes/construction/parties';
import { index as purchasesIndex } from '@/routes/construction/purchases';
import { index as priceListsIndex } from '@/routes/price-lists';
import { index as reportsIndex } from '@/routes/reports';
import { index as stockIndex } from '@/routes/construction/stock';
import { index as salesIndex } from '@/routes/sales';
import { index as tasksIndex } from '@/routes/tasks';
import { index as customersIndex } from '@/routes/customers';
import { index as followUpsIndex } from '@/routes/followups';
import { index as inquiriesIndex } from '@/routes/inquiries';
import { index as leadsIndex } from '@/routes/leads';
import { index as propertiesIndex } from '@/routes/properties';
import { grid as unitGrid } from '@/routes/units';
import { index as usersIndex } from '@/routes/users';
import type { ModuleValue } from '@/types/platform';

export type AppNavItem = {
    title: string;
    href: string;
    icon: LucideIcon;
    /** Also active on child pages, e.g. Leads on /leads/231. */
    matchChildren?: boolean;
    /** Hidden from sales agents (owners, admins and managers only). */
    managersOnly?: boolean;
    /** Shown to owners and admins only. */
    ownersOnly?: boolean;
    /** The plan module this page belongs to; without it the item shows a lock. */
    module?: ModuleValue;
    /** Set by navigationFor when the group's plan does not include the module. */
    locked?: boolean;
    /** A shared count shown beside the item, such as follow-ups due today. */
    badge?: 'followUpsDue' | 'tasksDue';
};

export type AppNavGroup = { label: string | null; items: AppNavItem[] };

/** The 15 modules of the Irifly product plan, grouped by the job they do. */
export const appNavigation: AppNavGroup[] = [
    {
        label: null,
        items: [
            {
                title: 'Dashboard',
                href: dashboard().url,
                icon: House,
                module: 'dashboard',
            },
        ],
    },
    {
        label: 'Sales',
        items: [
            {
                title: 'Leads',
                href: leadsIndex().url,
                icon: Users,
                matchChildren: true,
                module: 'leads',
            },
            {
                title: 'Inquiries',
                href: inquiriesIndex().url,
                icon: MessageSquareText,
                matchChildren: true,
                module: 'inquiries',
            },
            {
                title: 'Campaigns',
                href: campaignsIndex().url,
                icon: Megaphone,
                module: 'leads',
                managersOnly: true,
            },
            {
                title: 'Follow-ups',
                href: followUpsIndex().url,
                icon: CalendarClock,
                module: 'follow_ups',
                badge: 'followUpsDue',
            },
            {
                title: 'Calls',
                href: callsIndex().url,
                icon: PhoneCall,
                module: 'telephony',
            },
            {
                title: 'WhatsApp',
                href: whatsappIndex().url,
                icon: MessageCircle,
                module: 'whatsapp',
            },
            {
                title: 'Site visits',
                href: '/site-visits',
                icon: MapPin,
                module: 'site_visits',
            },
            {
                title: 'Bookings',
                href: bookingsIndex().url,
                icon: Handshake,
                module: 'deals',
            },
            {
                title: 'Sales overview',
                href: salesIndex().url,
                icon: TrendingUp,
                module: 'deals',
            },
        ],
    },
    {
        label: 'Records',
        items: [
            {
                title: 'Customers',
                href: customersIndex().url,
                icon: Contact,
                matchChildren: true,
                module: 'customers',
            },
            {
                title: 'Properties',
                href: propertiesIndex().url,
                icon: Building2,
                matchChildren: true,
                module: 'properties',
            },
            {
                title: 'Unit grid',
                href: unitGrid().url,
                icon: LayoutGrid,
                module: 'properties',
            },
            {
                title: 'Price lists',
                href: priceListsIndex().url,
                icon: Tags,
                module: 'properties',
            },
            {
                title: 'Documents',
                href: '/documents',
                icon: FileText,
                module: 'documents',
            },
            {
                title: 'Projects',
                href: projectsIndex().url,
                icon: FolderKanban,
            },
        ],
    },
    {
        label: 'Team',
        items: [
            {
                title: 'Tasks',
                href: tasksIndex().url,
                icon: ListTodo,
                module: 'tasks',
                badge: 'tasksDue',
            },
            {
                title: 'Leaderboard',
                href: leaderboard().url,
                icon: Trophy,
                module: 'leads',
            },
        ],
    },
    {
        label: 'Construction',
        items: [
            {
                title: 'Site overview',
                href: constructionIndex().url,
                icon: HardHat,
                module: 'construction',
            },
            {
                title: 'Site progress',
                href: milestonesIndex().url,
                icon: Milestone,
                module: 'construction',
            },
            {
                title: 'Site log',
                href: siteLogIndex().url,
                icon: ClipboardList,
                module: 'construction',
            },
            {
                title: 'Materials',
                href: materialsIndex().url,
                icon: Boxes,
                module: 'construction',
            },
            {
                title: 'Stock on site',
                href: stockIndex().url,
                icon: PackageSearch,
                module: 'construction',
            },
            {
                title: 'Purchase orders',
                href: purchasesIndex().url,
                icon: ShoppingCart,
                module: 'construction',
            },
            {
                title: 'Contractors',
                href: partiesIndex().url,
                icon: Truck,
                module: 'construction',
            },
        ],
    },
    {
        label: 'Business',
        items: [
            {
                title: 'Expenses',
                href: '/expenses',
                icon: Wallet,
                module: 'expenses',
            },
            {
                title: 'Reports',
                href: reportsIndex().url,
                icon: BarChart3,
                module: 'reports',
            },
        ],
    },
    {
        label: 'Admin',
        items: [
            {
                title: 'Team',
                href: usersIndex().url,
                icon: ShieldCheck,
                managersOnly: true,
            },
            {
                title: 'Roles and permissions',
                href: '/roles',
                icon: KeyRound,
                managersOnly: true,
                module: 'users_roles',
            },
            {
                title: 'Branches',
                href: '/branches',
                icon: Network,
                module: 'branches',
            },
            {
                title: 'Subscription',
                href: subscriptionIndex().url,
                icon: CreditCard,
                ownersOnly: true,
            },
        ],
    },
];

/**
 * The navigation a person should see: agents miss manager pages, only owners
 * and admins see Subscription, and modules outside the group's plan carry a lock.
 * Pass `modules` as null to skip the plan check.
 */
export function navigationFor(
    role: unknown,
    modules: ModuleValue[] | null = null,
): AppNavGroup[] {
    const isAgent = role === 'agent';
    const isOwner = role === 'owner' || role === 'admin';

    return appNavigation
        .map((group) => ({
            ...group,
            items: group.items
                .filter((item) => !(isAgent && item.managersOnly))
                .filter((item) => !item.ownersOnly || isOwner)
                .map((item) => ({
                    ...item,
                    locked:
                        modules !== null &&
                        item.module !== undefined &&
                        !modules.includes(item.module),
                })),
        }))
        .filter((group) => group.items.length > 0);
}
