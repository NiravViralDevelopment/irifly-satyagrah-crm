<?php

namespace App\Enums;

enum ActivityType: string
{
    case Created = 'created';
    case Imported = 'imported';
    case Updated = 'updated';
    case Note = 'note';
    case Call = 'call';
    case StatusChanged = 'status_changed';
    case Assigned = 'assigned';
    case FollowUpScheduled = 'follow_up_scheduled';
    case FollowUpDone = 'follow_up_done';
    case CustomerLinked = 'customer_linked';
    case InquiryReceived = 'inquiry_received';
    case AddedFromCustomer = 'added_from_customer';
    case SiteVisitScheduled = 'site_visit_scheduled';
    case SiteVisitDone = 'site_visit_done';
}
