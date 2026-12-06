import type { Auth } from '@/types/auth';
import type { SharedGroup, SharedProjects } from '@/types/platform';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth & {
                company: SharedGroup | null;
            };
            projectScope: SharedProjects;
            admin: { pendingPayments: number; newDemos: number } | null;
            signupsOpen: boolean;
            followUpsDue: number;
            tasksDue: number;
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
