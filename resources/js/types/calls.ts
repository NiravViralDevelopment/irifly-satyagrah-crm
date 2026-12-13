import type {
    Agent,
    FollowUpSubject,
    Option,
    Paginated,
    Tone,
} from '@/types/crm';

export type CallStepValue =
    | 'pending'
    | 'processing'
    | 'done'
    | 'failed'
    | 'skipped';

/** A phone call made or received through the group's telephony account. */
export type Call = {
    id: number;
    direction: { value: 'outbound' | 'inbound'; label: string };
    status: { value: string; label: string; tone: Tone };
    startedAt: string;
    talkSeconds: number | null;
    number: string;
    subject: FollowUpSubject | null;
    agent: Agent | null;
    project: { id: number; name: string } | null;
    /** The campaign whose own number the customer rang. */
    campaign: { id: number; name: string } | null;
    /** A sample call in a demo group, not a real one. */
    demo: boolean;
    recording: { status: CallStepValue | null; url: string | null };
    transcript: {
        status: CallStepValue | null;
        text: string | null;
        language: string | null;
    };
    summary: string | null;
    keyPoints: string[];
    interest: { value: string; label: string; tone: Tone } | null;
    nextStep: string | null;
    notes: string | null;
    /** Why a recording, transcript or summary stopped; managers only. */
    problem: string | null;
    canRetry: boolean;
    canEdit: boolean;
};

/** Calls on a lead's or customer's page. */
export type SubjectCalls = { enabled: boolean; items: Call[] };

/** Shared on every page: whether Call buttons dial through the CRM. */
export type SharedTelephony = { ready: boolean; hasPhone: boolean } | null;

export type CallTeamRow = {
    agent: Agent;
    calls: number;
    answered: number;
    outgoing: number;
    talkSeconds: number;
};

export type CallsPageProps = {
    calls: Paginated<Call>;
    counts: Record<'all' | 'missed' | 'inbound' | 'outbound', number>;
    stats: {
        calls: number;
        answered: number;
        talkSeconds: number;
        missedWaiting: number;
    };
    team: CallTeamRow[];
    filters: { tab: string; period: string; q: string; agent: string };
    people: Agent[];
    setup: { ready: boolean; hasPhone: boolean; canConfigure: boolean };
    can: { manage: boolean };
};

export type TelephonySettingsProps = {
    settings: {
        provider: string;
        enabled: boolean;
        accountSid: string | null;
        subdomain: string;
        callerId: string | null;
        hasCredentials: boolean;
        recordCalls: boolean;
        transcribeCalls: boolean;
        missedCallFollowUps: boolean;
        leadsFromUnknownCallers: boolean;
        ready: boolean;
    };
    webhooks: { status: string; incoming: string; route: string } | null;
    regions: Option[];
    ai: { transcripts: boolean; summaries: boolean };
};
