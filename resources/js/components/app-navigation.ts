import type { LucideIcon } from 'lucide-react';
import {
    BarChart3,
    Building2,
    CalendarClock,
    Contact,
    FileText,
    Handshake,
    House,
    ListTodo,
    MapPin,
    MessageSquareText,
    Network,
    ShieldCheck,
    UserCheck,
    Users,
    Wallet,
} from 'lucide-react';
import { dashboard } from '@/routes';
import { index as customersIndex } from '@/routes/customers';
import { index as inquiriesIndex } from '@/routes/inquiries';
import { index as leadsIndex } from '@/routes/leads';
import { index as propertiesIndex } from '@/routes/properties';
import { index as usersIndex } from '@/routes/users';

export type AppNavItem = {
    title: string;
    href: string;
    icon: LucideIcon;
    /** Also active on child pages, e.g. Leads on /leads/231. */
    matchChildren?: boolean;
    /** Hidden from sales agents (owners, admins and managers only). */
    managersOnly?: boolean;
};

export type AppNavGroup = { label: string | null; items: AppNavItem[] };

/** The 15 modules of the Irifly product plan, grouped by the job they do. */
export const appNavigation: AppNavGroup[] = [
    {
        label: null,
        items: [{ title: 'Dashboard', href: dashboard().url, icon: House }],
    },
    {
        label: 'Sales',
        items: [
            {
                title: 'Leads',
                href: leadsIndex().url,
                icon: Users,
                matchChildren: true,
            },
            {
                title: 'Inquiries',
                href: inquiriesIndex().url,
                icon: MessageSquareText,
                matchChildren: true,
            },
            { title: 'Follow-ups', href: '/follow-ups', icon: CalendarClock },
            { title: 'Site visits', href: '/site-visits', icon: MapPin },
            { title: 'Deals', href: '/deals', icon: Handshake },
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
            },
            {
                title: 'Properties',
                href: propertiesIndex().url,
                icon: Building2,
                matchChildren: true,
            },
            { title: 'Documents', href: '/documents', icon: FileText },
        ],
    },
    {
        label: 'Team',
        items: [
            { title: 'Agents', href: '/agents', icon: UserCheck },
            { title: 'Tasks', href: '/tasks', icon: ListTodo },
        ],
    },
    {
        label: 'Business',
        items: [
            { title: 'Expenses', href: '/expenses', icon: Wallet },
            { title: 'Reports', href: '/reports', icon: BarChart3 },
        ],
    },
    {
        label: 'Admin',
        items: [
            {
                title: 'Users and roles',
                href: usersIndex().url,
                icon: ShieldCheck,
                managersOnly: true,
            },
            { title: 'Branches', href: '/branches', icon: Network },
        ],
    },
];

/** The navigation a person with this role should see. */
export function navigationFor(role: unknown): AppNavGroup[] {
    const isAgent = role === 'agent';

    return appNavigation
        .map((group) => ({
            ...group,
            items: group.items.filter(
                (item) => !(isAgent && item.managersOnly),
            ),
        }))
        .filter((group) => group.items.length > 0);
}
