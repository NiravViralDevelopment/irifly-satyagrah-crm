<?php

namespace App\Actions\Bookings;

use App\Actions\WhatsApp\WhatsAppService;
use App\Enums\BookingActivityType;
use App\Enums\CustomerActivityType;
use App\Models\Booking;
use App\Models\BookingSignature;
use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use App\Models\WhatsAppSetting;
use App\Support\BookingForm;
use App\WhatsApp\WhatsAppException;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Signing the booking form on screen. Staff send the buyer a private link
 * (on WhatsApp when the group's WhatsApp is set up); the buyer reads the
 * form, types their name and draws their signature. The signature, a
 * signed PDF and an audit trail of who opened and signed it, when and from
 * which device are kept with the sale. A newer link replaces the old one,
 * and a link for a sale that changed since it was sent cannot be signed.
 */
final class BookingSignatures
{
    public const DISK = 'local';

    public function __construct(private WhatsAppService $whatsapp) {}

    /**
     * A new signing link for the sale's buyer. Any link still waiting is cancelled.
     *
     * @return array{signature: BookingSignature, whatsapp: bool} whatsapp: the link went out on WhatsApp
     */
    public function request(Booking $booking, User $by, bool $sendOnWhatsApp): array
    {
        $booking->loadMissing('customer');
        $buyer = $booking->customer;

        if ($buyer === null) {
            throw ValidationException::withMessages(['signature' => 'The sale has no customer to sign it.']);
        }

        if ($booking->cancelled_on !== null) {
            throw ValidationException::withMessages(['signature' => 'A cancelled sale cannot be signed.']);
        }

        $signature = DB::transaction(function () use ($booking, $by, $buyer): BookingSignature {
            $this->cancelOpen($booking, $by, false);

            $signature = new BookingSignature;
            $signature->forceFill([
                'company_id' => $booking->company_id,
                'booking_id' => $booking->id,
                'token' => BookingSignature::newToken(),
                'status' => BookingSignature::PENDING,
                'signer_name' => $buyer->name,
                'signer_mobile' => $buyer->mobile,
                'document_hash' => BookingForm::fingerprint(BookingForm::data($booking, $booking->company)),
                'requested_by' => $by->id,
                'expires_at' => now()->addDays(BookingSignature::DAYS),
            ]);
            $signature->event('sent', null, $by->name);
            $signature->save();

            return $signature;
        });

        $sent = $sendOnWhatsApp && $this->sendLink($signature, $buyer, $booking, $by);
        $booking->log(BookingActivityType::SignatureRequested, $by, null, array_filter(['to' => $buyer->name, 'whatsapp' => $sent ?: null]));

        return ['signature' => $signature, 'whatsapp' => $sent];
    }

    /** Cancels the sale's link that is still waiting, if any. */
    public function cancelOpen(Booking $booking, User $by, bool $log = true): bool
    {
        $open = BookingSignature::query()->withoutGlobalScopes()
            ->where('booking_id', $booking->id)
            ->where('status', BookingSignature::PENDING)
            ->get();

        foreach ($open as $s) {
            $s->status = BookingSignature::CANCELLED;
            $s->cancelled_at = now();
            $s->event('cancelled', null, $by->name);
            $s->save();
        }

        if ($log && $open->isNotEmpty()) {
            $booking->log(BookingActivityType::SignatureCancelled, $by);
        }

        return $open->isNotEmpty();
    }

    /** The buyer opened the link; noted the first time. */
    public function viewed(BookingSignature $signature, Request $request): void
    {
        if ($signature->viewed_at === null && $signature->isOpen()) {
            $signature->viewed_at = now();
            $signature->event('opened', $request);
            $signature->save();
        }
    }

    /** The buyer signs: their typed name and the PNG of the signature they drew. */
    public function sign(BookingSignature $signature, string $name, string $png, Request $request): BookingSignature
    {
        if (! $signature->isOpen()) {
            throw ValidationException::withMessages(['signature' => 'This link no longer works. Ask the sales team for a new one.']);
        }

        $booking = Booking::query()->withoutGlobalScopes()->with('customer')->findOrFail($signature->booking_id);
        $company = Company::query()->findOrFail($signature->company_id);
        $data = BookingForm::data($booking, $company);

        if (! hash_equals($signature->document_hash, BookingForm::fingerprint($data))) {
            throw ValidationException::withMessages(['signature' => 'The booking was changed after this link was sent. Ask the sales team for a new link.']);
        }

        $folder = "signatures/{$signature->company_id}/booking-{$booking->id}";
        $disk = Storage::disk(self::DISK);
        $disk->put("{$folder}/signature-{$signature->id}.png", $png);

        $signature->forceFill([
            'status' => BookingSignature::SIGNED,
            'signed_at' => now(),
            'signed_name' => mb_substr(trim($name), 0, 150),
            'signature_path' => "{$folder}/signature-{$signature->id}.png",
            'signed_ip' => $request->ip(),
            'signed_user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
        ]);
        $signature->event('signed', $request, $signature->signed_name);

        $pdf = $this->pdf($signature, $data, $png);
        $disk->put("{$folder}/booking-form-{$booking->reference}-signed-{$signature->id}.pdf", $pdf);
        $signature->pdf_path = "{$folder}/booking-form-{$booking->reference}-signed-{$signature->id}.pdf";
        $signature->pdf_hash = hash('sha256', $pdf);
        $signature->save();

        $booking->log(BookingActivityType::Signed, null, null, ['name' => $signature->signed_name]);

        if ($booking->customer !== null) {
            $booking->customer->log(CustomerActivityType::Note, null, "Signed the booking form for sale {$booking->reference} on screen.");
        }

        return $signature;
    }

    /**
     * The signed booking form as a PDF, with the signature and the audit trail.
     *
     * @param  array<string, mixed>  $data
     */
    public function pdf(BookingSignature $signature, array $data, string $png): string
    {
        // Its own scratch folder: web servers do not always give PHP a usable system temp folder.
        $tmp = storage_path('framework/dompdf');
        if (! is_dir($tmp)) {
            mkdir($tmp, 0775, true);
        }

        $options = new Options;
        $options->setTempDir($tmp);
        $options->setFontCache($tmp);
        $options->setIsRemoteEnabled(false);
        $options->setDefaultFont('DejaVu Sans');
        $options->setChroot([resource_path('views/pdf')]);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view('pdf.booking-form', [
            ...$data,
            'signature' => $signature,
            'signatureImage' => 'data:image/png;base64,'.base64_encode($png),
            'requester' => $signature->requester()->value('name'),
        ])->render(), 'UTF-8');
        $dompdf->setPaper('A4');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    private function sendLink(BookingSignature $signature, Customer $buyer, Booking $booking, User $by): bool
    {
        if (! WhatsAppSetting::forCompany($booking->company_id)->isReady()) {
            return false;
        }

        $company = $booking->company->name;
        $body = 'Namaste '.WhatsAppService::firstName($buyer->name).", please read your booking form for sale {$booking->reference} with {$company} and sign it on your phone: "
            .route('signatures.show', $signature->token)
            .' The link works for '.BookingSignature::DAYS.' days.';

        try {
            $this->whatsapp->send($buyer, $body, by: $by, related: $booking);

            return true;
        } catch (WhatsAppException $e) {
            Log::warning('Could not send the signing link on WhatsApp', ['signature' => $signature->id, 'error' => $e->getMessage()]);

            return false;
        }
    }
}
