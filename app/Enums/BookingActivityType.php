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
    case PaymentRecorded = 'payment_recorded';
    case PaymentStatusChanged = 'payment_status_changed';
    case PaymentRemoved = 'payment_removed';
    case ScheduleChanged = 'schedule_changed';
    case SignatureRequested = 'signature_requested';
    case Signed = 'signed';
    case SignatureCancelled = 'signature_cancelled';
}
