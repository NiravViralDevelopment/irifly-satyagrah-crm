<?php

namespace Tests\Feature\WhatsApp;

use App\Enums\ActivityType;
use App\Enums\CustomerActivityType;
use App\Enums\SiteVisitStatus;
use App\Enums\UserRole;
use App\Enums\WhatsAppStatus;
use App\Enums\WhatsAppTrigger;
use App\Jobs\WhatsApp\SimulateDemoReceipts;
use App\Models\Booking;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Property;
use App\Models\SiteVisit;
use App\Models\User;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppSetting;
use App\Models\WhatsAppTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * WhatsApp Business: the demo account for demo groups, sending by hand from a
 * lead's page, the automatic visit, booking and payment messages, reminders,
 * the evening report, templates and who sees what.
 */
class WhatsAppTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private User $owner;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->onPlan('business')->create(['timezone' => 'Asia/Kolkata', 'name' => 'Satyagrah Homes', 'is_demo' => true]);
        $this->owner = User::factory()->inCompany($this->company, UserRole::Owner)->create(['name' => 'Nirav Shah', 'phone' => '+919800000001']);
        $this->agent = User::factory()->inCompany($this->company, UserRole::Agent)->create(['name' => 'Arjun Rao', 'phone' => '+919800000002']);
        Queue::fake();
    }

    private function switchOn(array $overrides = []): WhatsAppSetting
    {
        $settings = WhatsAppSetting::forCompany($this->company->id);
        $settings->forceFill(['company_id' => $this->company->id, 'provider' => 'demo', 'enabled' => true, ...$overrides])->save();

        return $settings;
    }

    private function lead(array $attributes = []): Lead
    {
        return Lead::factory()->forCompany($this->company)->create(['name' => 'Viral Ode', 'mobile' => '+918200739957', 'assigned_to' => $this->agent->id, ...$attributes]);
    }

    public function test_a_demo_group_switches_on_the_demo_account(): void
    {
        $this->actingAs($this->owner)->put(route('whatsapp.settings.update'), [
            'provider' => 'demo',
            'enabled' => '1',
            'visit_confirmation' => '1',
            'visit_reminder' => '0',
            'booking_confirmation' => '1',
            'payment_receipt' => '1',
            'daily_report' => '1',
        ])->assertSessionHasNoErrors();

        $settings = WhatsAppSetting::forCompany($this->company->id);
        $this->assertTrue($settings->isReady());
        $this->assertFalse($settings->visit_reminder);

        $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
            ->where('whatsapp.ready', true)
            ->where('whatsapp.demo', true));
    }

    public function test_a_real_group_cannot_use_the_demo_account(): void
    {
        $this->company->forceFill(['is_demo' => false])->save();

        $this->actingAs($this->owner)->put(route('whatsapp.settings.update'), ['provider' => 'demo', 'enabled' => '1'])
            ->assertSessionHasErrors('provider');

        $this->switchOn();
        $this->assertFalse(WhatsAppSetting::forCompany($this->company->id)->isReady(), 'A demo account left on a group that is no longer a demo sends nothing.');

        $this->get(route('whatsapp.settings.edit'))->assertInertia(fn (Assert $page) => $page
            ->where('providers.0.value', 'demo')
            ->where('providers.0.available', false));
    }

    public function test_only_owners_and_admins_open_the_settings(): void
    {
        $this->actingAs($this->agent)->get(route('whatsapp.settings.edit'))->assertForbidden();
        $this->actingAs($this->owner)->get(route('whatsapp.settings.edit'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('settings/whatsapp')->has('templates', count(WhatsAppTemplate::DEFAULTS)));
    }

    public function test_a_salesperson_sends_a_template_to_their_lead_and_it_lands_on_the_timeline(): void
    {
        $this->switchOn();
        $lead = $this->lead();

        $templates = $this->actingAs($this->agent)
            ->getJson(route('whatsapp.compose', ['subject_type' => 'lead', 'subject_id' => $lead->id]))
            ->assertOk()
            ->json('templates');

        $this->assertSame(['follow_up', 'after_call', 'visit_invite'], array_column($templates, 'key'));
        $this->assertStringStartsWith('Hello Viral, this is Arjun from Satyagrah Homes.', $templates[0]['body']);

        $this->post(route('whatsapp.store'), [
            'subject_type' => 'lead',
            'subject_id' => $lead->id,
            'template_key' => 'follow_up',
            'body' => $templates[0]['body'],
        ])->assertSessionHasNoErrors();

        $message = WhatsAppMessage::query()->sole();
        $this->assertSame($lead->id, $message->lead_id);
        $this->assertSame($this->agent->id, $message->sent_by);
        $this->assertSame('+918200739957', $message->to_number);
        $this->assertSame(WhatsAppTrigger::Manual, $message->trigger);
        $this->assertSame(WhatsAppStatus::Sent, $message->status);
        $this->assertTrue($message->is_demo);
        $this->assertNotNull($message->sent_at);
        Queue::assertPushed(SimulateDemoReceipts::class, fn (SimulateDemoReceipts $job): bool => $job->messageId === $message->id && ! $job->read);

        $activity = $lead->activities()->where('type', ActivityType::WhatsApp)->sole();
        $this->assertSame($templates[0]['body'], $activity->body);
        $this->assertTrue($activity->meta['demo']);

        $this->get(route('leads.show', $lead))->assertInertia(fn (Assert $page) => $page
            ->where('activities.0.title', 'WhatsApp message sent (demo, not sent)'));
    }

    public function test_demo_messages_are_marked_delivered_then_read(): void
    {
        $this->switchOn();
        $lead = $this->lead();
        $this->actingAs($this->owner)->post(route('whatsapp.store'), ['subject_type' => 'lead', 'subject_id' => $lead->id, 'body' => 'Hello'])->assertSessionHasNoErrors();
        $message = WhatsAppMessage::query()->sole();

        (new SimulateDemoReceipts($message->id))->handle();
        $this->assertSame(WhatsAppStatus::Delivered, $message->refresh()->status);
        Queue::assertPushed(SimulateDemoReceipts::class, fn (SimulateDemoReceipts $job): bool => $job->read);

        (new SimulateDemoReceipts($message->id, true))->handle();
        $this->assertSame(WhatsAppStatus::Read, $message->refresh()->status);
        $this->assertNotNull($message->read_at);

        // A late "delivered" never moves a read message back.
        $message->advance(WhatsAppStatus::Delivered);
        $this->assertSame(WhatsAppStatus::Read, $message->refresh()->status);
    }

    public function test_nothing_is_sent_while_whatsapp_is_off(): void
    {
        $lead = $this->lead();

        $this->actingAs($this->owner)->post(route('whatsapp.store'), ['subject_type' => 'lead', 'subject_id' => $lead->id, 'body' => 'Hello'])
            ->assertRedirect();

        $this->assertSame(0, WhatsAppMessage::query()->count());
    }

    public function test_a_salesperson_cannot_message_someone_elses_lead(): void
    {
        $this->switchOn();
        $other = User::factory()->inCompany($this->company, UserRole::Agent)->create();
        $lead = $this->lead(['assigned_to' => $other->id, 'created_by' => $other->id]);

        $this->actingAs($this->agent)->post(route('whatsapp.store'), ['subject_type' => 'lead', 'subject_id' => $lead->id, 'body' => 'Hello'])
            ->assertForbidden();
    }

    public function test_booking_a_site_visit_sends_the_confirmation(): void
    {
        $this->switchOn();
        $lead = $this->lead();
        $unit = Property::factory()->forCompany($this->company)->create(['name' => 'Flat 1204']);

        $this->actingAs($this->owner)->post(route('sitevisits.store'), [
            'subject_type' => 'lead',
            'subject_id' => $lead->id,
            'scheduled_at' => now('Asia/Kolkata')->modify('+2 days 11:00')->format('Y-m-d\TH:i'),
            'property_id' => $unit->id,
        ])->assertSessionHasNoErrors();

        $message = WhatsAppMessage::query()->sole();
        $visit = SiteVisit::query()->sole();
        $this->assertSame(WhatsAppTrigger::VisitConfirmation, $message->trigger);
        $this->assertNull($message->sent_by);
        $this->assertSame($visit->getMorphClass(), $message->related_type);
        $this->assertStringContainsString('Hello Viral, your site visit to Flat 1204', $message->body);
        $this->assertStringContainsString('at 11:00 am', $message->body);
    }

    public function test_an_automatic_message_that_is_switched_off_is_not_sent(): void
    {
        $this->switchOn(['visit_confirmation' => false]);
        $lead = $this->lead();

        $this->actingAs($this->owner)->post(route('sitevisits.store'), [
            'subject_type' => 'lead',
            'subject_id' => $lead->id,
            'scheduled_at' => now('Asia/Kolkata')->modify('+2 days 11:00')->format('Y-m-d\TH:i'),
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, SiteVisit::query()->count());
        $this->assertSame(0, WhatsAppMessage::query()->count());
    }

    public function test_a_sale_sends_the_booking_confirmation_and_later_payments_send_receipts(): void
    {
        $this->switchOn();
        $customer = Customer::factory()->forCompany($this->company)->create(['name' => 'Meera Patel', 'mobile' => '+919811122233']);

        $this->actingAs($this->owner)->post(route('bookings.store'), [
            'property_id' => Property::factory()->forCompany($this->company)->create(['name' => 'Flat 802'])->id,
            'customer_id' => $customer->id,
            'status' => 'booked',
            'booked_on' => now('Asia/Kolkata')->toDateString(),
            'agreement_value' => '50,00,000',
            'token_amount' => '2,00,000',
            'token_paid_on' => now('Asia/Kolkata')->toDateString(),
            'token_mode' => 'upi',
        ])->assertSessionHasNoErrors();

        $booking = Booking::query()->sole();
        $confirmation = WhatsAppMessage::query()->sole();
        $this->assertSame(WhatsAppTrigger::BookingConfirmation, $confirmation->trigger);
        $this->assertSame($customer->id, $confirmation->customer_id);
        $this->assertStringContainsString("Congratulations Meera! Your booking {$booking->reference} for Flat 802 is confirmed", $confirmation->body);
        $this->assertSame(1, $customer->activities()->where('type', CustomerActivityType::WhatsApp)->count());

        $this->post(route('bookings.payments.store', $booking), [
            'amount' => '5,00,000',
            'paid_on' => now('Asia/Kolkata')->toDateString(),
            'mode' => 'bank_transfer',
        ])->assertSessionHasNoErrors();

        $receipt = WhatsAppMessage::query()->where('trigger', WhatsAppTrigger::PaymentReceipt->value)->sole();
        $this->assertStringContainsString('we have received ₹5,00,000 towards booking '.$booking->reference, $receipt->body);
        $this->assertSame(2, WhatsAppMessage::query()->count(), 'The token is part of the booking confirmation, not a second receipt.');
    }

    public function test_reminders_go_out_once_for_tomorrows_visits(): void
    {
        $this->switchOn();
        $lead = $this->lead();
        $visit = function (int $days) use ($lead): SiteVisit {
            $v = new SiteVisit(['status' => SiteVisitStatus::Scheduled, 'scheduled_at' => now('Asia/Kolkata')->addDays($days)->setTime(16, 0)->utc()]);
            $v->forceFill(['company_id' => $this->company->id, 'lead_id' => $lead->id, 'created_by' => $this->owner->id])->save();

            return $v;
        };
        $tomorrow = $visit(1);
        $visit(3);

        $this->artisan('irifly:whatsapp-visit-reminders')->assertSuccessful();
        $this->artisan('irifly:whatsapp-visit-reminders')->assertSuccessful();

        $reminder = WhatsAppMessage::query()->sole();
        $this->assertSame(WhatsAppTrigger::VisitReminder, $reminder->trigger);
        $this->assertSame($tomorrow->id, $reminder->related_id);
        $this->assertStringContainsString('tomorrow', $reminder->body);
        $this->assertStringContainsString('at 4:00 pm', $reminder->body);
    }

    public function test_managers_get_the_evening_report_on_whatsapp(): void
    {
        $this->switchOn();
        $this->company->forceFill(['daily_sales_report' => true])->save();
        $this->lead(['created_at' => now()]);

        $this->artisan('irifly:daily-sales-report')->assertSuccessful();

        $report = WhatsAppMessage::query()->sole();
        $this->assertSame(WhatsAppTrigger::DailyReport, $report->trigger);
        $this->assertSame($this->owner->id, $report->recipient_user_id);
        $this->assertStringStartsWith("Good evening Nirav. Today at Satyagrah Homes:\n• 1 new lead", $report->body);
    }

    public function test_the_message_list_shows_agents_only_their_own(): void
    {
        $this->switchOn();
        $mine = $this->lead();
        $theirs = $this->lead(['assigned_to' => $this->owner->id, 'mobile' => '+919999988888']);
        $this->actingAs($this->owner)->post(route('whatsapp.store'), ['subject_type' => 'lead', 'subject_id' => $mine->id, 'body' => 'To the agent\'s lead']);
        $this->post(route('whatsapp.store'), ['subject_type' => 'lead', 'subject_id' => $theirs->id, 'body' => 'To the owner\'s lead']);

        $this->get(route('whatsapp.index'))->assertInertia(fn (Assert $page) => $page
            ->component('whatsapp/index')
            ->has('messages.data', 2)
            ->where('stats.sent', 2)
            ->where('account.demo', true));

        $this->actingAs($this->agent)->get(route('whatsapp.index'))->assertInertia(fn (Assert $page) => $page
            ->has('messages.data', 1)
            ->where('messages.data.0.body', 'To the agent\'s lead'));
    }

    public function test_templates_can_be_reworded_reset_and_added(): void
    {
        WhatsAppTemplate::ensureDefaults($this->company->id);
        $builtIn = WhatsAppTemplate::query()->where('key', 'follow_up')->sole();

        $this->actingAs($this->owner)->put(route('whatsapp.templates.update', $builtIn), ['name' => 'Checking in', 'body' => 'Namaste {name}!'])->assertSessionHasNoErrors();
        $this->assertSame('Namaste {name}!', $builtIn->refresh()->body);

        $this->post(route('whatsapp.templates.reset', $builtIn))->assertSessionHasNoErrors();
        $this->assertSame(WhatsAppTemplate::DEFAULTS['follow_up']['body'], $builtIn->refresh()->body);

        $this->delete(route('whatsapp.templates.destroy', $builtIn))->assertForbidden();

        $this->post(route('whatsapp.templates.store'), ['name' => 'Festive offer', 'body' => 'Hello {name}, Diwali prices at {company}!'])->assertSessionHasNoErrors();
        $custom = WhatsAppTemplate::query()->where('name', 'Festive offer')->sole();
        $this->assertStringStartsWith('custom_', $custom->key);

        $this->switchOn();
        $lead = $this->lead();
        $templates = $this->getJson(route('whatsapp.compose', ['subject_type' => 'lead', 'subject_id' => $lead->id]))->json('templates');
        $this->assertContains('Hello Viral, Diwali prices at Satyagrah Homes!', array_column($templates, 'body'));

        $this->delete(route('whatsapp.templates.destroy', $custom))->assertSessionHasNoErrors();
        $this->assertModelMissing($custom);
    }

    public function test_the_test_message_goes_to_your_own_number(): void
    {
        $this->switchOn();

        $this->actingAs($this->owner)->post(route('whatsapp.settings.test'))->assertSessionHasNoErrors();

        $message = WhatsAppMessage::query()->sole();
        $this->assertSame('+919800000001', $message->to_number);
        $this->assertSame($this->owner->id, $message->recipient_user_id);
    }

    public function test_the_whatsapp_pages_need_the_module(): void
    {
        $starter = Company::factory()->onPlan('starter')->create();
        $user = User::factory()->inCompany($starter, UserRole::Owner)->create();

        $this->actingAs($user)->get(route('whatsapp.index'))->assertInertia(fn (Assert $page) => $page->component('module-locked'));
        $this->post(route('whatsapp.store'), ['subject_type' => 'lead', 'subject_id' => 1, 'body' => 'Hello'])->assertOk();
        $this->assertSame(0, WhatsAppMessage::query()->count());
    }
}
