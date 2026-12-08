<?php

namespace App\Enums;

/** The history kept against a sale. */
enum BookingActivityType: string
{
    case Created = 'created';
    case Updated = 'updated';
    case StatusChanged = 'status_changed';
    case TokenRecorded = 'token_recorded';
    case DiscountChanged = 'discount_changed';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';
    case Assigned = 'assigned';
    case NoteAdded = 'note_added';
}
