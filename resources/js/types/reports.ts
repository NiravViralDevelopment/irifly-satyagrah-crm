import type { Option } from '@/types/crm';

/** Money is in paise throughout, as everywhere in Irifly. */

export type LeadsData = {
    summary: {
        newLeads: number;
        previousNewLeads: number;
        converted: number;
        lost: number;
        winRate: number;
        daysToConvert: number | null;
    };
    sources: {
        value: string;
        label: string;
        leads: number;
        open: number;
        converted: number;
        lost: number;
        conversion: number;
    }[];
    pipeline: { value: string; label: string; count: number }[];
    lostReasons: { label: string; count: number }[];
};

export type Share = {
    name: string;
    count: number;
    value: number;
    share: number;
};

export type SaleRow = {
    id: number;
    reference: string;
    bookedOn: string;
    status: string;
    customer: string;
    unit: string;
    project: string;
    person: string;
    agreementValue: number;
    discount: number;
    otherCharges: number;
    netValue: number;
};

export type SalesData = {
    summary: {
        count: number;
        previousCount: number;
        value: number;
        previousValue: number;
        average: number;
        discount: number;
        cancelled: number;
        cancelledValue: number;
        refunded: number;
    };
    byProject: Share[];
    byPerson: Share[];
    bookings: SaleRow[];
    more: number;
};

export type DueRow = {
    id: number;
    reference: string;
    bookedOn: string;
    customer: string;
    unit: string;
    project: string;
    person: string;
    netValue: number;
    paid: number;
    balance: number;
    overdue: number;
    dueSoon: number;
    unscheduled: number;
    buckets: Record<string, number>;
    oldestDueOn: string | null;
    days: number;
};

export type CollectionsData = {
    summary: {
        cleared: number;
        previousCleared: number;
        clearedCount: number;
        pending: number;
        pendingCount: number;
        bounced: number;
        bouncedCount: number;
        outstanding: number;
        overdue: number;
        dueSoon: number;
        unscheduled: number;
        liveSales: number;
    };
    modes: { label: string; count: number; amount: number; share: number }[];
    ageing: { key: string; label: string; amount: number }[];
    overdue: DueRow[];
    moreOverdue: number;
};

export type InventoryRow = {
    name: string;
    total: number;
    availableValue: number;
    soldValue: number;
} & Record<string, number | string>;

export type InventoryData = {
    statuses: Option[];
    projects: InventoryRow[];
    totals: InventoryRow;
};

export type TeamRow = {
    id: number;
    name: string;
    role: string | null;
    isYou: boolean;
    newLeads: number;
    converted: number;
    openLeads: number;
    followUpsDone: number;
    followUpsLate: number;
    tasksDone: number;
    sales: number;
    salesValue: number;
};

export type TeamData = {
    has: { followUps: boolean; tasks: boolean; sales: boolean };
    people: TeamRow[];
};

export type ConstructionData = {
    projects: {
        name: string;
        progress: number | null;
        labour: number;
        expenses: number;
        materials: number;
        cost: number;
        ordered: number;
    }[];
    totals: {
        labour: number;
        expenses: number;
        materials: number;
        cost: number;
        ordered: number;
    };
    categories: {
        label: string;
        amount: number;
        count: number;
        share: number;
    }[];
};

export type ReportKey =
    | 'leads'
    | 'sales'
    | 'collections'
    | 'inventory'
    | 'team'
    | 'construction';

export type ReportPeriod = {
    value: string;
    label: string;
    description: string;
    previousLabel: string;
};

export type ReportsProps = {
    scope: string | null;
    report: ReportKey;
    reports: { value: ReportKey; label: string }[];
    period: ReportPeriod;
    periods: Option[];
    today: string;
    data:
        | LeadsData
        | SalesData
        | CollectionsData
        | InventoryData
        | TeamData
        | ConstructionData;
};
