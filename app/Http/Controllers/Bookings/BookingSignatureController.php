<?php

namespace App\Http\Controllers\Bookings;

use App\Actions\Bookings\BookingSignatures;
use App\Http\Controllers\Controller;
use App\Http\Presenters\BookingSignaturePresenter;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Staff side of signing the booking form on screen: send the buyer a
 * signing link, cancel it, and download the signed PDF.
 */
class BookingSignatureController extends Controller
{
    public function store(Request $request, Booking $booking, BookingSignatures $signatures): RedirectResponse
    {
        Gate::authorize('update', $booking);
        /** @var User $user */
        $user = $request->user();
        $whatsapp = $request->boolean('whatsapp');

        ['signature' => $signature, 'whatsapp' => $sent] = $signatures->request($booking, $user, $whatsapp);

        $this->toast($sent
            ? "Signing link sent to {$signature->signer_name} on WhatsApp."
            : "Signing link ready for {$signature->signer_name}. Copy it and send it to them.");

        return back();
    }

    public function destroy(Request $request, Booking $booking, BookingSignatures $signatures): RedirectResponse
    {
        Gate::authorize('update', $booking);
        /** @var User $user */
        $user = $request->user();

        $this->toast($signatures->cancelOpen($booking, $user)
            ? 'Signing link cancelled. It no longer opens.'
            : 'There was no link waiting to be signed.');

        return back();
    }

    public function pdf(Booking $booking): StreamedResponse
    {
        Gate::authorize('view', $booking);
        $signature = BookingSignaturePresenter::latestSigned($booking);
        abort_if($signature === null || $signature->pdf_path === null, 404);

        return Storage::disk(BookingSignatures::DISK)->download($signature->pdf_path, "Booking form {$booking->reference}, signed.pdf");
    }
}
