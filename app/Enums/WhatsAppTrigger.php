<?php

namespace App\Enums;

/** Why a WhatsApp message went out: sent by hand, or by one of the automatic messages. */
enum WhatsAppTrigger: string
{
    case Manual = 'manual';
    case VisitConfirmation = 'visit_confirmation';
    case VisitReminder = 'visit_reminder';
    case BookingConfirmation = 'booking_confirmation';
    case PaymentReceipt = 'payment_receipt';
    case DailyReport = 'daily_report';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Sent by hand',
            self::VisitConfirmation => 'Site visit confirmation',
            self::VisitReminder => 'Site visit reminder',
            self::BookingConfirmation => 'Booking confirmation',
            self::PaymentReceipt => 'Payment receipt',
            self::DailyReport => 'Evening report',
        };
    }

    /** When the automatic message goes out, for the settings page. */
    public function when(): string
    {
        return match ($this) {
            self::Manual => '',
            self::VisitConfirmation => 'When a site visit is booked or moved',
            self::VisitReminder => 'At 6 pm the evening before the visit',
            self::BookingConfirmation => 'When a sale is recorded',
            self::PaymentReceipt => 'When a payment is recorded against a sale',
            self::DailyReport => "At 8 pm, the day's numbers to each manager with a mobile on their profile",
        };
    }

    /** @return list<self> */
    public static function automatic(): array
    {
        return [self::VisitConfirmation, self::VisitReminder, self::BookingConfirmation, self::PaymentReceipt, self::DailyReport];
    }
}
