<?php

namespace App\Http\Presenters;

use App\Actions\Bookings\BookingSignatures;
use App\Models\Booking;
use App\Models\BookingSignature;
use Illuminate\Support\Facades\Storage;

/** Booking form signatures as the sale page and the printable form need them. */
final class BookingSignaturePresenter
{
    /**
     * The sale's latest signing link, for the panel on the sale page.
     *
     * @return array<string, mixed>|null
     */
    public static function forBooking(Booking $booking): ?array
    {
        $s = BookingSignature::query()
            ->where('booking_id', $booking->id)
            ->with('requester:id,name')
            ->latest('id')
            ->first();

        if ($s === null) {
            return null;
        }

        return [
            'id' => $s->id,
            'status' => $s->isSigned() ? 'signed' : ($s->status === BookingSignature::CANCELLED ? 'cancelled' : ($s->isOpen() ? 'waiting' : 'expired')),
            'signerName' => $s->signer_name,
            'link' => $s->isOpen() ? route('signatures.show', $s->token) : null,
            'sentAt' => $s->created_at->toIso8601String(),
            'sentBy' => $s->requester?->name,
            'expiresAt' => $s->expires_at->toIso8601String(),
            'viewedAt' => $s->viewed_at?->toIso8601String(),
            'signedAt' => $s->signed_at?->toIso8601String(),
            'signedName' => $s->signed_name,
            'signedIp' => $s->signed_ip,
            'pdfUrl' => $s->isSigned() && $s->pdf_path !== null ? route('bookings.signature.pdf', $booking->id) : null,
        ];
    }

    /**
     * The latest signature, drawn on the printable form.
     *
     * @return array{name: string|null, signedAt: string, image: string|null}|null
     */
    public static function onForm(Booking $booking): ?array
    {
        $s = self::latestSigned($booking);

        if ($s === null || $s->signed_at === null) {
            return null;
        }

        return ['name' => $s->signed_name, 'signedAt' => $s->signed_at->toIso8601String(), 'image' => self::image($s)];
    }

    public static function latestSigned(Booking $booking): ?BookingSignature
    {
        return BookingSignature::query()->withoutGlobalScopes()
            ->where('booking_id', $booking->id)
            ->where('status', BookingSignature::SIGNED)
            ->latest('signed_at')
            ->first();
    }

    /** The drawn signature as a data URI, small enough to send with the page. */
    public static function image(BookingSignature $s): ?string
    {
        $disk = Storage::disk(BookingSignatures::DISK);

        return $s->signature_path !== null && $disk->exists($s->signature_path)
            ? 'data:image/png;base64,'.base64_encode((string) $disk->get($s->signature_path))
            : null;
    }
}
