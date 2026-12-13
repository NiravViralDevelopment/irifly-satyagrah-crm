<?php

namespace App\Http\Controllers\Bookings;

use App\Http\Controllers\Controller;
use App\Http\Presenters\BookingSignaturePresenter;
use App\Models\Booking;
use App\Support\BookingForm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The booking form for a sale, filled in from the booking record and laid
 * out to print or save as PDF for the buyer to sign. Nothing is typed twice.
 * Once the buyer has signed on screen, the signature is shown on it.
 */
class BookingFormController extends Controller
{
    public function __invoke(Request $request, Booking $booking): Response
    {
        Gate::authorize('view', $booking);

        return Inertia::render('bookings/print', [
            ...BookingForm::data($booking, $request->user()->company),
            'signature' => BookingSignaturePresenter::onForm($booking),
        ]);
    }
}
