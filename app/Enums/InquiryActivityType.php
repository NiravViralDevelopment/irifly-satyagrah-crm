<?php

namespace App\Enums;

enum InquiryActivityType: string
{
    case Received = 'received';
    case Imported = 'imported';
    case Updated = 'updated';
    case Note = 'note';
    case Call = 'call';
    case StatusChanged = 'status_changed';
    case Assigned = 'assigned';
    case RequirementSaved = 'requirement_saved';
}
