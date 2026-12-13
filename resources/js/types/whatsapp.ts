/**
 * WhatsApp Business messages, settings and templates
 * (app/Http/Presenters/WhatsAppPresenter.php). Dates are ISO 8601 strings.
 */
import type { Paginated } from '@/types/crm';

export type WhatsAppStatusValue = 'sent' | 'delivered' | 'read' | 'failed';

export type WhatsAppTriggerValue =
    | 'manual'
    | 'visit_confirmation'
    | 'visit_reminder'
    | 'booking_confirmation'
    | 'payment_receipt'
    | 'daily_report';

/** Shared with every page: whether WhatsApp buttons send through the CRM. */
export type SharedWhatsApp = { ready: boolean; demo: boolean } | null;

export type WhatsAppMessage = {
    id: number;
    to: string;
    recipientName: string | null;
    subject: { kind: 'lead' | 'customer'; id: number; name: string } | null;
    /** The evening report to a team member. */
    toTeam: boolean;
    body: string;
    trigger: { value: WhatsAppTriggerValue; label: string };
    status: { value: WhatsAppStatusValue; label: string };
    /** Recorded only, never sent. */
    demo: boolean;
    error: string | null;
    sentBy: string | null;
    createdAt: string;
    deliveredAt: string | null;
    readAt: string | null;
};

export type WhatsAppPageProps = {
    messages: Paginated<WhatsAppMessage>;
    stats: {
        sent: number;
        delivered: number;
        read: number;
        failed: number;
        automatic: number;
    };
    filters: {
        period: string;
        trigger: string | null;
        status: string | null;
        q: string | null;
    };
    triggers: { value: WhatsAppTriggerValue; label: string }[];
    account: { ready: boolean; demo: boolean; canManage: boolean };
};

export type WhatsAppTemplate = {
    id: number;
    key: string;
    name: string;
    body: string;
    category: string;
    /** Salespeople can pick it when sending by hand. */
    manual: boolean;
    /** Added by the group; can be deleted. */
    custom: boolean;
    /** The automatic message that uses it. */
    trigger: WhatsAppTriggerValue | null;
    /** Reworded from the original. */
    changed: boolean;
};

export type WhatsAppSettingsProps = {
    settings: {
        provider: string;
        enabled: boolean;
        senderNumber: string | null;
        accountId: string | null;
        hasApiKey: boolean;
        ready: boolean;
        automatic: { key: string; label: string; when: string; on: boolean }[];
    };
    isDemoGroup: boolean;
    providers: { value: string; label: string; available: boolean }[];
    templates: WhatsAppTemplate[];
    placeholders: { key: string; label: string }[];
    hasPhone: boolean;
};

/** A template filled in for one lead or customer, from whatsapp/compose. */
export type ComposeTemplate = { key: string; name: string; body: string };
