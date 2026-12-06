<?php

namespace App\Actions\Inquiries;

use App\Enums\InquiryActivityType;
use App\Enums\InquiryStatus;
use App\Models\Inquiry;
use App\Models\User;

final class ChangeInquiryStatus
{
    /**
     * Leaving New counts as the first reply (except marking it invalid).
     * Closing stamps the time; reopening clears it.
     */
    public function handle(Inquiry $inquiry, InquiryStatus $status, User $by, ?string $note = null): Inquiry
    {
        $from = $inquiry->status;

        if ($from === $status) {
            return $inquiry;
        }

        $inquiry->status = $status;

        if ($from === InquiryStatus::New && $status !== InquiryStatus::Invalid) {
            $inquiry->responded_at ??= now();
        }

        $inquiry->closed_at = $status->isOpen() ? null : now();
        $inquiry->save();

        $inquiry->log(InquiryActivityType::StatusChanged, $by, $note, ['from' => $from->value, 'to' => $status->value]);

        return $inquiry;
    }
}
