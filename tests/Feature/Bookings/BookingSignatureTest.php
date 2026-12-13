<?php

namespace Tests\Feature\Bookings;

use App\Enums\BookingActivityType;
use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\BookingSignature;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Property;
use App\Models\User;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Signing the booking form on screen: the link, the buyer's page, the drawn
 * signature, the signed PDF with its audit trail, and the links that must
 * not work.
 */
class BookingSignatureTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $owner;

    private Booking $booking;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Queue::fake();

        $this->company = Company::factory()->onPlan('business')->create(['name' => 'Satyagrah Homes', 'timezone' => 'Asia/Kolkata']);
        $this->owner = User::factory()->inCompany($this->company, UserRole::Owner)->create(['name' => 'Nirav Shah']);
        $customer = Customer::factory()->forCompany($this->company)->create(['name' => 'Meera Iyer', 'mobile' => '+919811122233']);
        $unit = Property::factory()->forCompany($this->company)->create(['name' => 'Tower A 1203', 'bedrooms' => 3]);

        $booking = new Booking([
            'property_id' => $unit->id,
            'customer_id' => $customer->id,
            'status' => BookingStatus::Booked,
            'booked_on' => '2026-12-10',
            'agreement_value' => 90_00_000_00,
            'discount' => 0,
            'other_charges' => 0,
            'net_value' => 90_00_000_00,
            'token_amount' => 1_00_000_00,
            'assigned_to' => $this->owner->id,
        ]);
        $booking->company_id = $this->company->id;
        $booking->reference = 'BKG-0001';
        $booking->save();
        $this->booking = $booking;
    }

    private function send(array $data = []): BookingSignature
    {
        $this->actingAs($this->owner)->post(route('bookings.signature.store', $this->booking), $data)->assertSessionHasNoErrors();

        return BookingSignature::query()->withoutGlobalScopes()->latest('id')->firstOrFail();
    }

    /** A real PNG with a stroke on it, as the signature pad sends it. */
    private static function drawing(): string
    {
        $img = imagecreatetruecolor(600, 180);
        imagefill($img, 0, 0, (int) imagecolorallocate($img, 255, 255, 255));
        imagesetthickness($img, 3);
        imageline($img, 40, 120, 560, 60, (int) imagecolorallocate($img, 11, 31, 58));
        ob_start();
        imagepng($img);

        return 'data:image/png;base64,'.base64_encode((string) ob_get_clean());
    }

    public function test_the_owner_sends_a_signing_link(): void
    {
        $signature = $this->send();

        $this->assertSame(BookingSignature::PENDING, $signature->status);
        $this->assertSame(40, strlen($signature->token));
        $this->assertSame('Meera Iyer', $signature->signer_name);
        $this->assertSame(64, strlen($signature->document_hash));
        $this->assertTrue($this->booking->activities()->where('type', BookingActivityType::SignatureRequested)->exists());

        $this->actingAs($this->owner)->get(route('bookings.show', $this->booking))
            ->assertInertia(fn (Assert $page) => $page->where('signature.status', 'waiting')
                ->where('signature.link', route('signatures.show', $signature->token)));
    }

    public function test_the_buyer_reads_and_signs_and_gets_a_signed_pdf(): void
    {
        $signature = $this->send();

        $this->get(route('signatures.show', $signature->token))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('public/sign-booking')
                ->where('state', 'open')
                ->where('form.booking.reference', 'BKG-0001')
                ->where('form.buyer.name', 'Meera Iyer'));
        $this->assertNotNull($signature->fresh()?->viewed_at);

        $this->post(route('signatures.store', $signature->token), [
            'name' => 'Meera Iyer',
            'agree' => '1',
            'signature' => self::drawing(),
        ])->assertSessionHasNoErrors();

        $signature->refresh();
        $this->assertTrue($signature->isSigned());
        $this->assertSame('Meera Iyer', $signature->signed_name);
        $this->assertNotNull($signature->signed_ip);
        $this->assertSame(['sent', 'opened', 'signed'], array_column($signature->events ?? [], 'event'));

        $disk = Storage::disk('local');
        $this->assertTrue($disk->exists((string) $signature->signature_path));
        $pdf = (string) $disk->get((string) $signature->pdf_path);
        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertSame(hash('sha256', $pdf), $signature->pdf_hash);
        $this->assertTrue($this->booking->activities()->where('type', BookingActivityType::Signed)->exists());

        // The buyer can come back for their copy; the link cannot be signed again.
        $this->get(route('signatures.show', $signature->token))
            ->assertInertia(fn (Assert $page) => $page->where('state', 'signed')->where('canDownload', true));
        $this->get(route('signatures.pdf', $signature->token))->assertOk()->assertDownload();
        $this->post(route('signatures.store', $signature->token), ['name' => 'X Y', 'agree' => '1', 'signature' => self::drawing()])
            ->assertSessionHasErrors('signature');

        // Staff see it on the sale and on the printable form.
        $this->actingAs($this->owner)->get(route('bookings.signature.pdf', $this->booking))->assertOk()->assertDownload();
        $this->actingAs($this->owner)->get(route('bookings.form', $this->booking))
            ->assertInertia(fn (Assert $page) => $page->where('signature.name', 'Meera Iyer')
                ->where('signature.image', fn (string $src): bool => str_starts_with($src, 'data:image/png;base64,')));
    }

    public function test_a_sale_changed_after_the_link_was_sent_cannot_be_signed(): void
    {
        $signature = $this->send();
        $this->booking->forceFill(['net_value' => 95_00_000_00, 'agreement_value' => 95_00_000_00])->save();

        $this->post(route('signatures.store', $signature->token), ['name' => 'Meera Iyer', 'agree' => '1', 'signature' => self::drawing()])
            ->assertSessionHasErrors('signature');

        $this->assertSame(BookingSignature::PENDING, $signature->fresh()?->status);
    }

    public function test_a_new_link_replaces_the_old_one_and_links_can_be_cancelled(): void
    {
        $first = $this->send();
        $second = $this->send();

        $this->assertSame(BookingSignature::CANCELLED, $first->fresh()?->status);
        $this->get(route('signatures.show', $first->token))
            ->assertInertia(fn (Assert $page) => $page->where('state', 'closed')->where('form', null));

        $this->actingAs($this->owner)->delete(route('bookings.signature.destroy', $this->booking))->assertRedirect();
        $this->assertSame(BookingSignature::CANCELLED, $second->fresh()?->status);
        $this->assertTrue($this->booking->activities()->where('type', BookingActivityType::SignatureCancelled)->exists());
    }

    public function test_an_expired_link_and_a_bad_drawing_are_refused(): void
    {
        $signature = $this->send();

        $this->post(route('signatures.store', $signature->token), ['name' => 'Meera Iyer', 'agree' => '1', 'signature' => 'data:image/png;base64,'.base64_encode('not a picture')])
            ->assertSessionHasErrors('signature');
        $this->post(route('signatures.store', $signature->token), ['name' => 'Meera Iyer', 'signature' => self::drawing()])
            ->assertSessionHasErrors('agree');

        $signature->forceFill(['expires_at' => now()->subMinute()])->save();
        $this->post(route('signatures.store', $signature->token), ['name' => 'Meera Iyer', 'agree' => '1', 'signature' => self::drawing()])
            ->assertSessionHasErrors('signature');
        $this->get(route('signatures.show', $signature->token))->assertInertia(fn (Assert $page) => $page->where('state', 'closed'));

        $this->get(route('signatures.show', str_repeat('a', 40)))->assertNotFound();
    }

    public function test_the_link_goes_out_on_whatsapp_when_it_is_set_up(): void
    {
        $this->company->forceFill(['is_demo' => true])->save();
        WhatsAppSetting::forCompany($this->company->id)->forceFill(['company_id' => $this->company->id, 'provider' => 'demo', 'enabled' => true])->save();

        $signature = $this->send(['whatsapp' => '1']);

        $message = WhatsAppMessage::query()->withoutGlobalScopes()->sole();
        $this->assertStringContainsString(route('signatures.show', $signature->token), $message->body);
        $this->assertTrue((bool) $this->booking->activities()->where('type', BookingActivityType::SignatureRequested)->sole()->meta['whatsapp']);
    }

    public function test_another_group_cannot_send_or_download(): void
    {
        $stranger = User::factory()->inCompany(Company::factory()->onPlan('business')->create(), UserRole::Owner)->create();

        $this->actingAs($stranger)->post(route('bookings.signature.store', $this->booking))->assertNotFound();
        $this->actingAs($stranger)->get(route('bookings.signature.pdf', $this->booking))->assertNotFound();
    }
}
