import type { Auth } from '@/types/auth';
import type { SharedTelephony } from '@/types/calls';
import type { SharedWhatsApp } from '@/types/whatsapp';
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
            /** A photo for the sign-in pages, when one is in public/images. */
            loginImage: string | null;
            followUpsDue: number;
            tasksDue: number;
            /** Cloud telephony: whether Call buttons dial through the CRM. */
            telephony: SharedTelephony;
            /** WhatsApp Business: whether WhatsApp buttons send through the CRM. */
            whatsapp: SharedWhatsApp;
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
