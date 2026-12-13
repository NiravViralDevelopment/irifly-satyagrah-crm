<?php

namespace App\Http\Controllers\Bookings;

use App\Actions\Bookings\BookingSignatures;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingSignature;
use App\Models\Company;
use App\Support\BookingForm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The buyer's signing page, opened from the private link: the booking form
 * to read, then their name and a signature drawn with a finger or mouse.
 * No sign-in; the token in the link is the key. The signed copy can be
 * downloaded from the same link for a month after signing.
 */
class PublicSignatureController extends Controller
{
    /** Days after signing that the buyer can still download their copy. */
    private const COPY_DAYS = 30;

    public function show(Request $request, string $token, BookingSignatures $signatures): Response
    {
        $signature = self::signature($token);
        $signatures->viewed($signature, $request);
        $company = Company::query()->findOrFail($signature->company_id);
        $booking = Booking::query()->withoutGlobalScopes()->findOrFail($signature->booking_id);
        $state = $signature->isSigned() ? 'signed' : ($signature->isOpen() ? 'open' : 'closed');

        return Inertia::render('public/sign-booking', [
            'token' => $signature->token,
            'state' => $state,
            'signerName' => $signature->signer_name,
            'expiresAt' => $signature->expires_at->toIso8601String(),
            'signedAt' => $signature->signed_at?->toIso8601String(),
            'signedName' => $signature->signed_name,
            'canDownload' => self::canDownload($signature),
            'companyName' => $company->name,
            // The form is shown only while it can be signed, or to look back on once signed.
            'form' => $state === 'closed' ? null : BookingForm::data($booking, $company),
        ]);
    }

    public function store(Request $request, string $token, BookingSignatures $signatures): RedirectResponse
    {
        $signature = self::signature($token);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'agree' => ['accepted'],
            'signature' => ['required', 'string', 'starts_with:data:image/png;base64,', 'max:600000'],
        ], [
            'name.required' => 'Type your full name.',
            'agree.accepted' => 'Tick the box to agree to the declaration.',
            'signature.required' => 'Draw your signature in the box.',
        ]);

        $png = base64_decode(substr($data['signature'], strlen('data:image/png;base64,')), true);
        $size = $png !== false ? @getimagesizefromstring($png) : false;

        if ($png === false || $size === false || $size[2] !== IMAGETYPE_PNG || $size[0] > 3000 || $size[1] > 1500 || strlen($png) < 300) {
            throw ValidationException::withMessages(['signature' => 'Draw your signature in the box.']);
        }

        $signatures->sign($signature, $data['name'], $png, $request);

        return back();
    }

    public function pdf(string $token): StreamedResponse
    {
        $signature = self::signature($token);
        abort_unless(self::canDownload($signature), 404);
        $reference = Booking::query()->withoutGlobalScopes()->whereKey($signature->booking_id)->value('reference');

        return Storage::disk(BookingSignatures::DISK)->download((string) $signature->pdf_path, "Booking form {$reference}, signed.pdf");
    }

    private static function signature(string $token): BookingSignature
    {
        $signature = BookingSignature::forToken($token);
        abort_if($signature === null, 404);

        return $signature;
    }

    private static function canDownload(BookingSignature $s): bool
    {
        return $s->isSigned() && $s->pdf_path !== null && $s->signed_at !== null && $s->signed_at->gt(now()->subDays(self::COPY_DAYS));
    }
}
