<?php

namespace App\Enums;

/**
 * The modules from the Irifly product plan. A group can use the modules its
 * plan includes, plus any the super admin switches on for that group.
 */
enum Module: string
{
    case Dashboard = 'dashboard';
    case Leads = 'leads';
    case Customers = 'customers';
    case Properties = 'properties';
    case Inquiries = 'inquiries';
    case FollowUps = 'follow_ups';
    case SiteVisits = 'site_visits';
    case Deals = 'deals';
    case Tasks = 'tasks';
    case Documents = 'documents';
    case Expenses = 'expenses';
    case Reports = 'reports';
    case UsersRoles = 'users_roles';
    case Branches = 'branches';
    case Construction = 'construction';
    case Telephony = 'telephony';
    case WhatsApp = 'whatsapp';

    public function label(): string
    {
        return match ($this) {
            self::Dashboard => 'Dashboard',
            self::Leads => 'Lead management',
            self::Customers => 'Customer management',
            self::Properties => 'Property management',
            self::Inquiries => 'Inquiry management',
            self::FollowUps => 'Follow-up management',
            self::SiteVisits => 'Site visit management',
            self::Deals => 'Sales and booking management',
            self::Tasks => 'Task management',
            self::Documents => 'Document management',
            self::Expenses => 'Expense management',
            self::Reports => 'Reports and analytics',
            self::UsersRoles => 'User and role management',
            self::Branches => 'Branch management',
            self::Construction => 'Construction management',
            self::Telephony => 'Cloud telephony',
            self::WhatsApp => 'WhatsApp Business',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Dashboard => 'Business overview, lead statistics, sales summary and key activity.',
            self::Leads => 'Capture leads, track sources and statuses, assign leads and manage conversion.',
            self::Customers => 'Buyer, seller and investor profiles, contact details and requirements.',
            self::Properties => 'Listings with categories, types, pricing, location, area and photos.',
            self::Inquiries => 'Property inquiries, customer requirements and inquiry status.',
            self::FollowUps => 'Schedule follow-ups, record calls and notes, and set reminders.',
            self::SiteVisits => 'Schedule property visits, assign agents and record outcomes.',
            self::Deals => 'Bookings, token payments, agreements, cancellations and refunds.',
            self::Tasks => 'Tasks with deadlines, priorities, owners and completion status.',
            self::Documents => 'Agreements, identity documents and property files.',
            self::Expenses => 'Office and sales expenses by category, with approvals and receipts.',
            self::Reports => 'Lead performance, sales, revenue and team activity.',
            self::UsersRoles => 'Custom roles and permission levels.',
            self::Branches => 'Several offices or branches under one group.',
            self::Construction => 'Site milestones, work progress, contractors, materials and site expenses.',
            self::Telephony => 'Click-to-call, call logs, recordings, transcripts and AI call summaries.',
            self::WhatsApp => 'WhatsApp messages from the CRM, automatic visit, booking and payment messages, and the evening report.',
        };
    }

    /** Modules whose screens exist today; the rest show an "on the way" page. */
    public function isBuilt(): bool
    {
        return in_array($this, [self::Dashboard, self::Leads, self::Customers, self::Properties, self::Inquiries, self::FollowUps, self::Tasks, self::Deals,
            self::Construction, self::Reports, self::SiteVisits, self::Documents, self::Expenses, self::Telephony, self::WhatsApp], true);
    }

    /**
     * @return list<array{value: string, label: string, description: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $m): array => ['value' => $m->value, 'label' => $m->label(), 'description' => $m->description()],
            self::cases(),
        );
    }
}
