/**
 * Shapes the Laravel side sends to CRM pages (app/Http/Presenters/LeadPresenter.php).
 * Money is integer paise; dates are ISO 8601 strings in UTC.
 */

export type Tone = 'neutral' | 'tide' | 'shoal' | 'amber' | 'coral';

export type Option = { value: string; label: string };

export type LeadStatusValue =
    | 'new'
    | 'contacted'
    | 'interested'
    | 'site_visit'
    | 'negotiation'
    | 'converted'
    | 'lost';

export type StatusOption = {
    value: LeadStatusValue;
    label: string;
    tone: Tone;
};

export type Agent = {
    id: number;
    name: string;
    initials: string;
    role: string | null;
    /** Profile photo URL, or null. */
    avatar?: string | null;
};

export type Lead = {
    id: number;
    name: string;
    mobile: string;
    email: string | null;
    interestedProperty: string | null;
    budgetFrom: number | null;
    budgetTo: number | null;
    preferredLocation: string | null;
    project: { id: number; name: string } | null;
    category: Option | null;
    source: Option;
    status: StatusOption;
    /** Hot, warm or cold; null until someone rates the lead. */
    rating: ToneOption | null;
    /** The marketing campaign the lead came from. */
    campaign: { id: number; name: string } | null;
    assignee: Agent | null;
    nextFollowUpAt: string | null;
    createdAt: string;
};

export type LeadDetail = Lead & {
    notes: string | null;
    lostReason: string | null;
    convertedAt: string | null;
    lastContactedAt: string | null;
    creator: Agent | null;
    updatedAt: string;
    customer: { id: number; name: string } | null;
    property: { id: number; reference: string; name: string } | null;
    /** Who set the rating last: manual, visit, call or feedback. */
    ratingSource: string | null;
    ratingSetAt: string | null;
    /** A cooler rating when nobody has spoken to them in three weeks. */
    ratingSuggestion: ToneOption | null;
    /** UTM tags of the link a web enquiry came from. */
    utm: Partial<
        Record<
            | 'utm_source'
            | 'utm_medium'
            | 'utm_campaign'
            | 'utm_term'
            | 'utm_content',
            string
        >
    > | null;
};

/** Other leads and customers who may be this person (app/Actions/Leads/FindDuplicates.php). */
export type LeadDuplicates = {
    leads: {
        id: number;
        name: string;
        mobile: string;
        email: string | null;
        status: StatusOption;
        assignee: string | null;
        createdAt: string;
        canOpen: boolean;
        canMerge: boolean;
    }[];
    customers: {
        id: number;
        name: string;
        mobile: string;
        sameMobile: boolean;
        canOpen: boolean;
    }[];
};

export type ActivityType =
    | 'created'
    | 'imported'
    | 'updated'
    | 'note'
    | 'call'
    | 'status_changed'
    | 'assigned'
    | 'follow_up_scheduled'
    | 'follow_up_done'
    | 'customer_linked'
    | 'inquiry_received'
    | 'added_from_customer'
    | 'site_visit_scheduled'
    | 'site_visit_done'
    | 'call_summary'
    | 'rating_changed'
    | 'visit_feedback'
    | 'merged'
    | 'web_enquiry'
    | 'ad_lead'
    | 'shared'
    | 'whatsapp';

export type Activity = {
    id: number;
    type: ActivityType;
    title: string;
    body: string | null;
    at: string;
    by: string;
};

export type LeadOptions = {
    statuses: StatusOption[];
    ratings: ToneOption[];
    sources: Option[];
    categories: Option[];
    /** Every campaign, active ones first, with the source each runs on. */
    campaigns: (Option & { source: string; active: boolean })[];
};

/** A shareable price list (app/Http/Controllers/PriceLists/PriceListController.php). */
export type PriceListRef = {
    id: number;
    title: string;
    project: { id: number; name: string } | null;
    url: string;
    isActive: boolean;
};

/** A row on the Campaigns page (app/Http/Controllers/Campaigns/CampaignController.php). Money in paise. */
export type Campaign = {
    id: number;
    name: string;
    code: string;
    source: Option;
    project: { id: number; name: string } | null;
    startsOn: string | null;
    endsOn: string | null;
    spend: number;
    isActive: boolean;
    notes: string | null;
    /** The campaign's own ExoPhone, +91 form, for call tracking. */
    phoneNumber: string | null;
    /** The ad platform that runs it, whose lead forms come in on their own. */
    adPlatform: Option | null;
    /** The campaign's ID in the ad platform. */
    adCampaignId: string | null;
    /** Spend arrives day by day from the ad platform, so it is not typed in. */
    spendSynced: boolean;
    link: string;
    leads: number;
    hot: number;
    visits: number;
    converted: number;
    bookings: number;
    bookedValue: number;
    /** Incoming calls to the campaign's own number. */
    calls: number;
    costPerLead: number | null;
    costPerBooking: number | null;
    /** Booked value less spend, as a percentage of spend. */
    roi: number | null;
};

export type LeadFilterKey =
    | 'q'
    | 'status'
    | 'source'
    | 'category'
    | 'rating'
    | 'dup'
    | 'campaign'
    | 'agent'
    | 'followup'
    | 'sort';

export type LeadFilters = Partial<Record<LeadFilterKey, string>>;

export type Paginated<T> = {
    data: T[];
    meta: {
        currentPage: number;
        lastPage: number;
        perPage: number;
        total: number;
        from: number | null;
        to: number | null;
    };
    links: { prev: string | null; next: string | null };
};

export type ImportResult = {
    imported: number;
    skipped: number;
    errors: string[];
};

export type DashboardKpi = {
    key: string;
    label: string;
    value: number;
    previous: number;
    hint: string;
    goodWhenUp: boolean;
    /** Money is in paise; anything else is a plain count. */
    format?: 'number' | 'money';
};

export type DashboardInventory = {
    statuses: Option[];
    /** Count by status value: available, booked, sold, rented. */
    totals: Record<string, number>;
    total: number;
    /** Paise, listings for sale only. */
    values: { available: number; booked: number; sold: number };
    projects: {
        id: number | null;
        name: string;
        counts: Record<string, number>;
        total: number;
    }[];
    moreProjects: number;
};

export type DashboardActivity = {
    id: string;
    kind: 'lead' | 'property';
    subjectId: number;
    subject: string;
    title: string;
    by: string | null;
    at: string;
};

export type DashboardTeamRow = Agent & {
    isYou: boolean;
    openLeads: number;
    newLeads: number;
    converted: number;
    followUpsDone: number;
    overdue: number;
};

/** A lead that needs its salesperson today, and what to do (app/Actions/Leads/LeadPriorities.php). */
export type LeadPriority = {
    id: number;
    name: string;
    mobile: string;
    status: string;
    rating: { value: string; label: string; tone: Tone } | null;
    kind: 'call' | 'visit' | 'price_list' | 'follow_up';
    reason: string;
    step: string;
};

export type DashboardProps = {
    greeting: string;
    period: {
        value: string;
        label: string;
        description: string;
        previousLabel: string;
    };
    periods: Option[];
    /** The project chosen in the switcher, or null for all projects. */
    scope: string | null;
    kpis: DashboardKpi[];
    today: {
        followUps: { items: FollowUp[]; overdue: number; today: number } | null;
        tasks: { items: Task[]; overdue: number; today: number } | null;
    };
    /** Null when the plan has no leads module. */
    priorities: LeadPriority[] | null;
    inventory: DashboardInventory | null;
    trend: { week: string; leads: number; converted: number }[];
    pipeline: (StatusOption & { count: number })[];
    sources: {
        value: string;
        label: string;
        leads: number;
        converted: number;
    }[];
    team: DashboardTeamRow[] | null;
    activity: DashboardActivity[];
};

export type BoardColumn = {
    status: StatusOption;
    count: number;
    /** Sum of the top of each lead's budget, in paise. */
    budget: number;
    leads: Lead[];
};

export type TeamMember = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    initials: string;
    avatar?: string | null;
    role: Option | null;
    isActive: boolean;
    isYou: boolean;
    openLeads: number;
    createdAt: string | null;
    canUpdate: boolean;
};

export type Seats = { used: number; limit: number; plan: string };

/* Customer management (module 3). Shapes from app/Http/Presenters/CustomerPresenter.php. */

export type CustomerTypeValue =
    | 'buyer'
    | 'seller'
    | 'investor'
    | 'tenant'
    | 'landlord';

export type IntentValue = 'buy' | 'rent' | 'sell' | 'rent_out';

export type Requirement = {
    id: number;
    intent: { value: IntentValue; label: string };
    priceLabel: string;
    category: Option | null;
    propertyType: Option | null;
    bedrooms: number | null;
    budgetFrom: number | null;
    budgetTo: number | null;
    areaFrom: number | null;
    areaTo: number | null;
    locations: string | null;
    timeline: Option | null;
    loanRequired: boolean | null;
    notes: string | null;
    status: {
        value: 'active' | 'fulfilled' | 'dropped';
        label: string;
        tone: Tone;
    };
    createdAt: string;
};

export type Customer = {
    id: number;
    type: { value: CustomerTypeValue; label: string };
    name: string;
    mobile: string;
    email: string | null;
    city: string | null;
    organisation: string | null;
    source: Option;
    assignee: Agent | null;
    activeRequirements: number;
    headline: Requirement | null;
    lastContactedAt: string | null;
    createdAt: string;
};

export type CustomerDetail = Customer & {
    alternateMobile: string | null;
    preferredContact: Option;
    address: string | null;
    pincode: string | null;
    occupation: string | null;
    dateOfBirth: string | null;
    notes: string | null;
    creator: Agent | null;
    updatedAt: string;
};

export type CustomerActivityType =
    | 'created'
    | 'imported'
    | 'converted_from_lead'
    | 'updated'
    | 'note'
    | 'call'
    | 'assigned'
    | 'requirement_added'
    | 'requirement_updated'
    | 'requirement_closed'
    | 'requirement_removed'
    | 'follow_up_scheduled'
    | 'follow_up_done'
    | 'lead_linked'
    | 'inquiry_received'
    | 'property_deal'
    | 'site_visit_scheduled'
    | 'site_visit_done'
    | 'call_summary'
    | 'visit_feedback'
    | 'whatsapp';

export type CustomerActivity = Omit<Activity, 'type'> & {
    type: CustomerActivityType;
};

export type LinkedLead = {
    id: number;
    name: string;
    status: StatusOption;
    interestedProperty: string | null;
    createdAt: string;
};

export type CustomerOptions = {
    types: Option[];
    sources: Option[];
    contactMethods: Option[];
    intents: (Option & { priceLabel: string })[];
    categories: Option[];
    propertyTypes: (Option & { hasBedrooms: boolean })[];
    timelines: Option[];
    requirementStatuses: (Option & { tone: Tone })[];
    defaultIntents: Record<CustomerTypeValue, IntentValue>;
};

export type CustomerFilterKey =
    | 'q'
    | 'type'
    | 'source'
    | 'city'
    | 'agent'
    | 'requirement'
    | 'sort';

export type CustomerFilters = Partial<Record<CustomerFilterKey, string>>;

/* Property management (module 4). Shapes from app/Http/Presenters/PropertyPresenter.php. */

export type PropertyImage = {
    id: number;
    url: string;
    thumbUrl: string;
    width: number | null;
    height: number | null;
};

export type PropertyStatusValue =
    | 'available'
    | 'booked'
    | 'sold'
    | 'rented'
    | 'withdrawn';

export type Property = {
    id: number;
    reference: string;
    name: string;
    /** The unit's number in its project, e.g. "12" or "P2324". */
    unitNumber: string | null;
    project: { id: number; name: string } | null;
    /** Who booked, bought or rented it, once it is booked, sold or rented. */
    dealCustomer?: { id: number; name: string; label: string | null } | null;
    listingType: {
        value: 'sell' | 'rent' | 'lease';
        label: string;
        monthly: boolean;
    };
    category: Option;
    propertyType: Option;
    status: { value: PropertyStatusValue; label: string; tone: Tone };
    /** Paise; per month for rent and lease. */
    price: number;
    priceNegotiable: boolean;
    /** Decimal string in its own unit, e.g. "1250.00". */
    area: string | null;
    areaUnit: Option;
    bedrooms: number | null;
    bathrooms: number | null;
    furnishing: Option | null;
    projectName: string | null;
    locality: string;
    city: string | null;
    cover: PropertyImage | null;
    photoCount: number;
    assignee: Agent | null;
    createdAt: string;
};

export type PropertyDetail = Property & {
    deposit: number | null;
    parking: number | null;
    floor: number | null;
    totalFloors: number | null;
    facing: Option | null;
    possession: Option | null;
    availableFrom: string | null;
    reraNumber: string | null;
    address: string | null;
    pincode: string | null;
    description: string | null;
    owner: { id: number; name: string; mobile: string; type: string } | null;
    dealCustomer:
        | (NonNullable<Property['dealCustomer']> & {
              mobile: string;
              type: string;
              at: string | null;
          })
        | null;
    creator: Agent | null;
    updatedAt: string;
};

export type PropertyMatch = Property & { reasons: string[] };

export type CustomerMatch = {
    customer: {
        id: number;
        name: string;
        mobile: string;
        type: string;
        assignee: Agent | null;
    };
    requirement: Requirement;
    reasons: string[];
};

export type PropertyActivityType =
    | 'created'
    | 'imported'
    | 'updated'
    | 'status_changed'
    | 'price_changed'
    | 'assigned'
    | 'photos_added'
    | 'photo_removed'
    | 'note';

export type PropertyActivity = Omit<Activity, 'type'> & {
    type: PropertyActivityType;
};

export type PropertyOptions = {
    listingTypes: (Option & { priceLabel: string; monthly: boolean })[];
    categories: Option[];
    propertyTypes: (Option & { hasBedrooms: boolean })[];
    statuses: (Option & { tone: Tone })[];
    furnishings: Option[];
    facings: Option[];
    possessions: Option[];
    areaUnits: Option[];
};

export type PropertyFilterKey =
    | 'q'
    | 'status'
    | 'listing'
    | 'category'
    | 'type'
    | 'bhk'
    | 'city'
    | 'min_price'
    | 'max_price'
    | 'agent'
    | 'sort';

export type PropertyFilters = Partial<Record<PropertyFilterKey, string>>;

/* Inquiry management (module 5). Shapes from app/Http/Presenters/InquiryPresenter.php. */

export type InquiryStatusValue =
    | 'new'
    | 'in_progress'
    | 'resolved'
    | 'not_interested'
    | 'invalid';

export type Inquiry = {
    id: number;
    reference: string;
    name: string;
    mobile: string;
    email: string | null;
    channel: Option;
    receivedAt: string;
    message: string | null;
    property: { id: number; reference: string; name: string } | null;
    project: { id: number; name: string } | null;
    intent: { value: IntentValue; label: string } | null;
    category: Option | null;
    propertyType: Option | null;
    bedrooms: number | null;
    budgetFrom: number | null;
    budgetTo: number | null;
    locations: string | null;
    status: { value: InquiryStatusValue; label: string; tone: Tone };
    respondedAt: string | null;
    closedAt: string | null;
    assignee: Agent | null;
    lead: { id: number } | null;
    customer: { id: number } | null;
    createdAt: string;
};

export type InquiryDetail = Omit<Inquiry, 'lead' | 'customer'> & {
    lead: { id: number; name: string; status: StatusOption } | null;
    customer: { id: number; name: string; type: string } | null;
    creator: Agent | null;
    updatedAt: string;
};

export type InquiryActivityType =
    | 'received'
    | 'imported'
    | 'updated'
    | 'note'
    | 'call'
    | 'status_changed'
    | 'assigned'
    | 'requirement_saved'
    | 'follow_up_scheduled'
    | 'follow_up_done';

export type InquiryActivity = Omit<Activity, 'type'> & {
    type: InquiryActivityType;
};

export type InquiryOptions = {
    statuses: (Option & { tone: Tone })[];
    channels: Option[];
    intents: Option[];
    categories: Option[];
    propertyTypes: Option[];
};

export type InquirySummary = {
    waiting: number;
    oldestWaitingAt: string | null;
    averageReplySeconds: number | null;
    repliedLast30Days: number;
};

export type InquiryFilterKey =
    | 'q'
    | 'status'
    | 'channel'
    | 'intent'
    | 'property'
    | 'agent';

export type InquiryFilters = Partial<Record<InquiryFilterKey, string>>;

export type FollowUpSubject = {
    kind: 'lead' | 'customer' | 'inquiry' | 'property';
    id: number;
    name: string;
    mobile: string | null;
    label: string;
};

/** A planned call, WhatsApp, meeting or email (app/Http/Presenters/FollowUpPresenter.php). */
export type FollowUp = {
    id: number;
    type: Option;
    status: Option;
    dueAt: string;
    overdue: boolean;
    notes: string | null;
    outcome: Option | null;
    result: string | null;
    completedAt: string | null;
    completedBy: string | null;
    assignee: Agent | null;
    project: { id: number; name: string } | null;
    subject: FollowUpSubject | null;
};

export type FollowUpOptions = { types: Option[]; outcomes: Option[] };

/** Pending follow-ups shown on a customer or inquiry page. */
export type SubjectFollowUps = {
    enabled: boolean;
    items: FollowUp[];
    options: FollowUpOptions;
};

export type TaskPriorityValue = 'low' | 'medium' | 'high' | 'urgent';
export type TaskStatusValue = 'todo' | 'in_progress' | 'done';

/** A task (app/Http/Presenters/TaskPresenter.php). Without a time, dueAt is the end of that day. */
export type Task = {
    id: number;
    title: string;
    description: string | null;
    priority: { value: TaskPriorityValue; label: string; tone: Tone };
    status: { value: TaskStatusValue; label: string; tone: Tone };
    dueAt: string | null;
    hasTime: boolean;
    overdue: boolean;
    assignee: Agent | null;
    creator: string | null;
    creatorId: number | null;
    completedAt: string | null;
    completedBy: string | null;
    project: { id: number; name: string } | null;
    related: FollowUpSubject | null;
    createdAt: string;
};

export type TaskOptions = {
    priorities: { value: TaskPriorityValue; label: string; tone: Tone }[];
    statuses: { value: TaskStatusValue; label: string; tone: Tone }[];
};

/** Open tasks shown on a lead, customer or listing page. */
export type RecordTasks = {
    enabled: boolean;
    items: Task[];
    options: TaskOptions;
};

/** A sale: one unit, one customer, the money agreed. */
export interface Booking {
    id: number;
    reference: string;
    status: { value: string; label: string; tone: Tone };
    bookedOn: string;
    project: { id: number; name: string } | null;
    unit: {
        id: number;
        reference: string;
        name: string;
        unitNumber: string | null;
        locality: string;
    } | null;
    customer: { id: number; name: string; mobile: string } | null;
    agreementValue: number;
    discount: number;
    otherCharges: number;
    netValue: number;
    tokenAmount: number | null;
    assignee: Agent | null;
    createdAt: string;
}

export interface BookingDetail extends Booking {
    leadId: number | null;
    discountReason: string | null;
    tokenPaidOn: string | null;
    tokenMode: { value: string; label: string } | null;
    tokenReference: string | null;
    agreementOn: string | null;
    agreementNumber: string | null;
    registeredOn: string | null;
    cancelledOn: string | null;
    cancellationReason: string | null;
    refundAmount: number | null;
    refundedOn: string | null;
    notes: string | null;
    creator: Agent | null;
    updatedAt: string;
}

export interface BookingActivity {
    id: number;
    type: string;
    title: string;
    body: string | null;
    by: string | null;
    at: string;
}

export interface BookingOptions {
    statuses: Option[];
    modes: Option[];
    receiptStatuses: Option[];
}

/** One payment received against a sale. */
export interface BookingPayment {
    id: number;
    reference: string;
    amount: number;
    paidOn: string;
    mode: Option;
    instrument: string | null;
    bank: string | null;
    status: { value: string; label: string; tone: Tone };
    isToken: boolean;
    notes: string | null;
    by: string | null;
}

export type InstallmentState = 'paid' | 'part' | 'overdue' | 'upcoming';

/** Where a sale's money stands; amounts in paise. */
export interface BookingLedger {
    paid: number;
    pending: number;
    balance: number;
    overdue: number;
    scheduled: number;
    unscheduled: number;
    next: { label: string; amount: number; due_on: string | null } | null;
    installments: {
        label: string;
        amount: number;
        due_on: string | null;
        paid: number;
        state: InstallmentState;
    }[];
}

/** A stage of construction work on a project. */
export interface Milestone {
    id: number;
    name: string;
    description: string | null;
    status: { value: string; label: string; tone: Tone };
    progress: number;
    weight: number;
    project: { id: number; name: string } | null;
    plannedStart: string | null;
    plannedEnd: string | null;
    actualStart: string | null;
    actualEnd: string | null;
    isLate: boolean;
    contractor: { id: number; name: string } | null;
    position: number;
}

export interface MilestoneUpdate {
    id: number;
    reportedOn: string;
    progress: number;
    note: string | null;
    by: string | null;
}

/** A contractor who works on site, or a vendor who supplies it. */
export interface ConstructionParty {
    id: number;
    kind: Option;
    name: string;
    trade: string | null;
    contactPerson: string | null;
    mobile: string | null;
    email: string | null;
    gstin: string | null;
    city: string | null;
    address: string | null;
    notes: string | null;
    isActive: boolean;
}

export interface QualityInspection {
    id: number;
    title: string;
    project: { id: number; name: string } | null;
    milestone: { id: number; name: string } | null;
    inspectedOn: string;
    result: { value: string; label: string; tone: Tone };
    inspector: string | null;
    findings: string | null;
    recheckOn: string | null;
}

/** A day's labour on site. Rates and amount in paise. */
export interface LabourEntry {
    id: number;
    project: { id: number; name: string } | null;
    workedOn: string;
    skilled: number;
    unskilled: number;
    skilledRate: number;
    unskilledRate: number;
    amount: number;
    notes: string | null;
    contractor: { id: number; name: string } | null;
    milestone: { id: number; name: string } | null;
}

/** Money spent on site. Amount in paise. */
export interface SiteExpense {
    id: number;
    reference: string;
    title: string;
    category: Option;
    amount: number;
    spentOn: string;
    paidMode: Option | null;
    billNumber: string | null;
    notes: string | null;
    project: { id: number; name: string } | null;
    party: { id: number; name: string } | null;
    milestone: { id: number; name: string } | null;
}

export interface ConstructionOptions {
    milestoneStatuses: Option[];
    partyKinds: Option[];
    results: Option[];
    categories: Option[];
    modes: Option[];
}

/** How far one project's construction has got. */
export interface ProjectProgress {
    id: number;
    name: string;
    progress: number;
    stages: number;
    done?: number;
    late: number;
}

/** A material in the group's catalogue, with what this project holds of it. */
export interface Material {
    id: number;
    name: string;
    code: string | null;
    unit: { value: string; label: string; short: string; one: string };
    category: Option;
    hsn: string | null;
    rate: number;
    reorderLevel: number;
    notes: string | null;
    isActive: boolean;
    inHand: number;
    value: number;
    isLow: boolean;
}

/** Material moving on or off site. Quantities in thousandths, money in paise. */
export interface StockMovement {
    id: number;
    kind: { value: string; label: string; tone: Tone };
    materialId: number;
    material: string;
    unit: string;
    quantity: number;
    rate: number;
    amount: number;
    happenedOn: string;
    challan: string | null;
    issuedTo: string | null;
    notes: string | null;
    project: { id: number; name: string } | null;
    order: { id: number; reference: string } | null;
    milestone: { id: number; name: string } | null;
    party: { id: number; name: string } | null;
}

/** One material on a purchase order. */
export interface PurchaseOrderItem {
    id: number;
    materialId: number;
    name: string;
    unit: string;
    quantity: number;
    received: number;
    pending: number;
    rate: number;
    amount: number;
    note: string | null;
}

/** An order placed with a vendor. Money in paise. */
export interface PurchaseOrder {
    id: number;
    reference: string;
    status: { value: string; label: string; tone: Tone };
    orderedOn: string;
    expectedOn: string | null;
    isOverdue: boolean;
    itemsTotal: number;
    tax: number;
    otherCharges: number;
    total: number;
    deliveryTo: string | null;
    terms: string | null;
    notes: string | null;
    project: { id: number; name: string } | null;
    vendor: { id: number; name: string } | null;
    items: PurchaseOrderItem[];
    canReceive: boolean;
}

/** Where one material stands, rolled up from its movements. */
export interface StockPosition {
    inHand: number;
    value: number;
    rate: number;
    received: number;
    issued: number;
    returned: number;
    adjusted: number;
    receivedValue: number;
    issuedValue: number;
}

export interface MaterialOptions {
    units: Option[];
    materialCategories: Option[];
    orderStatuses: Option[];
    movementKinds: Option[];
}

/** A material in a dropdown, with what the site holds of it. */
export interface MaterialChoice {
    value: string;
    label: string;
    unit: string;
    rate: number;
    inHand: number;
}

/** Someone a site visit, document or follow-up is about; bookings only for documents. */
export type RecordRef = {
    kind: 'lead' | 'customer' | 'inquiry' | 'property' | 'booking';
    id: number;
    name: string;
    mobile: string | null;
    label: string;
};

export type ToneOption = { value: string; label: string; tone: Tone };

/** A lead or customer coming to see a project or unit (app/Http/Presenters/SiteVisitPresenter.php). */
export type SiteVisit = {
    id: number;
    status: ToneOption;
    scheduledAt: string;
    needsUpdate: boolean;
    visitors: number | null;
    pickup: boolean;
    notes: string | null;
    interest: ToneOption | null;
    feedback: string | null;
    cancelReason: string | null;
    completedAt: string | null;
    completedBy: string | null;
    assignee: Agent | null;
    project: { id: number; name: string } | null;
    property: { id: number; name: string; reference: string } | null;
    subject: FollowUpSubject | null;
    /** 1 to 5, from the visitor's own feedback page. */
    customerRating: number | null;
    customerFeedback: string | null;
    /** The link to send them for feedback, while it still works. */
    feedbackUrl: string | null;
};

export type SiteVisitOptions = { interests: ToneOption[] };

export type SubjectSiteVisits = {
    enabled: boolean;
    items: SiteVisit[];
    options: SiteVisitOptions;
};

/** A file on a record or for the whole group (app/Http/Presenters/DocumentPresenter.php). */
export type DocumentFile = {
    id: number;
    name: string;
    category: { value: string; label: string; short: string };
    originalName: string;
    kind: 'pdf' | 'image' | 'sheet' | 'doc' | 'other';
    size: number;
    inline: boolean;
    expiresOn: string | null;
    expired: boolean;
    notes: string | null;
    uploadedBy: string | null;
    uploadedById: number | null;
    createdAt: string;
    project: { id: number; name: string } | null;
    record: RecordRef | null;
    canEdit: boolean;
};

export type DocumentOptions = {
    categories: Option[];
    maxMb: number;
    accept: string;
};

export type RecordDocuments = {
    enabled: boolean;
    items: DocumentFile[];
    options: DocumentOptions;
};

/** Office and sales spending (app/Http/Presenters/ExpensePresenter.php). Amounts in paise. */
export type Expense = {
    id: number;
    reference: string;
    spentOn: string;
    category: Option;
    title: string;
    paidTo: string | null;
    amount: number;
    paidMode: Option | null;
    billNumber: string | null;
    notes: string | null;
    status: ToneOption;
    reviewNote: string | null;
    reviewedBy: string | null;
    reviewedAt: string | null;
    receipt: { name: string | null } | null;
    project: { id: number; name: string } | null;
    createdBy: { id: number; name: string } | null;
    can: { update: boolean; review: boolean };
};

export type ExpenseOptions = {
    categories: Option[];
    statuses: ToneOption[];
    modes: Option[];
};
