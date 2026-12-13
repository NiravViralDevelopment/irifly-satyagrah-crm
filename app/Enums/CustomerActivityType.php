<?php

namespace App\Enums;

enum CustomerActivityType: string
{
    case Created = 'created';
    case Imported = 'imported';
    case ConvertedFromLead = 'converted_from_lead';
    case Updated = 'updated';
    case Note = 'note';
    case Call = 'call';
    case Assigned = 'assigned';
    case RequirementAdded = 'requirement_added';
    case RequirementUpdated = 'requirement_updated';
    case RequirementClosed = 'requirement_closed';
    case RequirementRemoved = 'requirement_removed';
    case LeadLinked = 'lead_linked';
    case InquiryReceived = 'inquiry_received';
    case FollowUpScheduled = 'follow_up_scheduled';
    case FollowUpDone = 'follow_up_done';
    case PropertyDeal = 'property_deal';
    case SiteVisitScheduled = 'site_visit_scheduled';
    case SiteVisitDone = 'site_visit_done';
    case CallSummary = 'call_summary';
    case VisitFeedback = 'visit_feedback';
    case WhatsApp = 'whatsapp';
}
