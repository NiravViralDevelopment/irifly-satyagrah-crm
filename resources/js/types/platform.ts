/**
 * Shapes for the platform side of Irifly: groups (tenants), plans, payments,
 * projects and the super admin area (app/Http/Presenters/PlatformPresenter.php).
 * Money is integer paise; dates are ISO 8601 strings.
 */
import type { Option, Paginated, Tone } from '@/types/crm';

export type ModuleValue =
    | 'dashboard'
    | 'leads'
    | 'customers'
    | 'properties'
    | 'inquiries'
    | 'follow_ups'
    | 'site_visits'
    | 'deals'
    | 'tasks'
    | 'documents'
    | 'expenses'
    | 'reports'
    | 'users_roles'
    | 'branches'
    | 'construction'
    | 'telephony'
    | 'whatsapp';

export type ModuleOption = {
    value: ModuleValue;
    label: string;
    description: string;
};

export type PhaseValue =
    | 'unpaid'
    | 'active'
    | 'grace'
    | 'expired'
    | 'suspended'
    | 'cancelled';

export type SubscriptionState = {
    phase: PhaseValue;
    label: string;
    tone: Tone;
    endsAt: string | null;
    graceEndsAt: string | null;
    daysLeft: number | null;
    allowsAccess: boolean;
};

export type Plan = {
    id: number;
    code: string;
    name: string;
    description: string | null;
    monthlyPrice: number;
    yearlyPrice: number | null;
    userLimit: number;
    projectLimit: number | null;
    modules: ModuleValue[];
    isActive: boolean;
    isPublic: boolean;
    sortOrder: number;
    groups: number | null;
};

export type GroupSummary = {
    id: number;
    name: string;
    city: string | null;
    email: string | null;
    phone: string | null;
    plan: { id: number; name: string; code: string } | null;
    billingCycle: Option;
    status: Option;
    subscription: SubscriptionState;
    users: number;
    userLimit: number;
    projects: number;
    projectLimit: number | null;
    lastActiveAt: string | null;
    createdAt: string;
};

export type GroupDetail = GroupSummary & {
    contactName: string | null;
    address: string | null;
    timezone: string;
    currentPeriodEndsAt: string | null;
    extraUsers: number;
    statusReason: string | null;
    adminNotes: string | null;
    /** A sample-data group, allowed demo integrations. */
    isDemo: boolean;
    moduleOverrides: Partial<Record<ModuleValue, boolean>>;
    modules: ModuleValue[];
};

export type PaymentStatusValue =
    | 'awaiting'
    | 'submitted'
    | 'verified'
    | 'rejected'
    | 'cancelled';

export type Payment = {
    id: number;
    reference: string;
    planName: string;
    billingCycle: Option;
    months: number;
    amount: number;
    total: number;
    method: Option;
    status: { value: PaymentStatusValue; label: string; tone: Tone };
    transactionReference: string | null;
    hasProof: boolean;
    periodStart: string | null;
    periodEnd: string | null;
    paidAt: string | null;
    submittedAt: string | null;
    verifiedAt: string | null;
    verifiedBy: string | null;
    requestedBy: string | null;
    rejectionReason: string | null;
    notes: string | null;
    createdAt: string;
    group: { id: number; name: string } | null;
};

export type UpiDetails = {
    link: string | null;
    vpa: string;
    payee: string;
};

export type Project = {
    id: number;
    name: string;
    code: string | null;
    type: Option;
    units: {
        type: string | null;
        typeLabel: string | null;
        /** The number the next new unit card gets. */
        next: string;
    };
    status: Option & { tone: Tone };
    locality: string | null;
    city: string | null;
    address: string | null;
    reraNumber: string | null;
    totalUnits: number | null;
    possessionDate: string | null;
    description: string | null;
    counts: {
        listings: number;
        available: number;
        leads: number;
        inquiries: number;
    };
    members: {
        id: number;
        name: string;
        initials: string;
        avatar?: string | null;
    }[];
};

export type AuditEntry = {
    id: number;
    action: string;
    summary: string;
    by: string;
    group: { id: number; name: string } | null;
    ip: string | null;
    at: string;
};

export type PlatformOptions = {
    modules: ModuleOption[];
    billingCycles: Option[];
    paymentMethods: Option[];
    projectTypes: Option[];
    projectStatuses: Option[];
    unitTypes: (Option & { hasBedrooms: boolean })[];
};

export type ReceiptProps = {
    payment: Payment;
    seller: {
        name: string;
        address: string;
        email: string;
        phone: string;
    };
    buyer: {
        name: string;
        address: string | null;
        email: string | null;
    };
};

/** The signed-in person's group, shared with every page. */
export type SharedGroup = {
    id: number;
    name: string;
    /** The group's logo URL, or null. */
    logo: string | null;
    plan: { code: string; name: string } | null;
    modules: ModuleValue[];
    subscription: SubscriptionState;
    canManage: boolean;
};

export type SharedProjects = {
    list: { id: number; name: string }[];
    current: { id: number; name: string } | null;
};

export type ProjectRef = { id: number; name: string } | null;

export type { Paginated };
