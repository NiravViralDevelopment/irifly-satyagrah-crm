<?php

namespace Database\Seeders\Demo;

use App\Actions\WhatsApp\WhatsAppService;
use App\Enums\ActivityType;
use App\Enums\CustomerActivityType;
use App\Enums\Module;
use App\Enums\WhatsAppStatus;
use App\Enums\WhatsAppTrigger;
use App\Http\Presenters\PropertyPresenter;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Project;
use App\Models\SiteVisit;
use App\Models\User;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppSetting;
use App\Models\WhatsAppTemplate;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Two weeks of WhatsApp for a demo group: the demo account switched on, messages
 * sent by hand to leads, and the automatic visit, booking and payment messages,
 * each with its delivery ticks and on the lead's or customer's timeline. All of
 * them are marked as demo.
 */
final class DemoWhatsAppSeeder
{
    private const MANUAL = ['follow_up', 'after_call', 'visit_invite'];

    /** @param  list<User>  $team */
    public function run(Company $company, User $owner, array $team): int
    {
        if (! $company->hasModule(Module::WhatsApp) || WhatsAppMessage::query()->where('company_id', $company->id)->exists()) {
            return 0;
        }

        $settings = WhatsAppSetting::forCompany($company->id);
        $settings->forceFill(['company_id' => $company->id, 'provider' => 'demo', 'enabled' => true])->save();
        WhatsAppTemplate::ensureDefaults($company->id);

        $tz = $company->timezone ?: 'Asia/Kolkata';
        $now = CarbonImmutable::now($tz);
        $added = 0;
        $people = $team === [] ? [$owner] : $team;

        $leads = Lead::query()->where('company_id', $company->id)->inRandomOrder()->limit(22)->get();
        foreach ($leads as $i => $lead) {
            $by = $people[$i % count($people)];
            $key = self::MANUAL[$i % count(self::MANUAL)];
            $at = $now->subDays(random_int(0, 13))->setTime(random_int(10, 19), random_int(0, 59));
            $added += $this->record($company, $lead, $key, WhatsAppTrigger::Manual, $by, null, [], $at);
        }

        foreach (SiteVisit::query()->where('company_id', $company->id)->with('property')->latest('scheduled_at')->limit(10)->get() as $visit) {
            $to = $visit->lead_id !== null ? Lead::query()->find($visit->lead_id) : Customer::query()->find($visit->customer_id);
            $when = CarbonImmutable::parse($visit->scheduled_at)->setTimezone($tz);
            $project = $this->project($visit->project_id);
            $at = $when->subDays(random_int(1, 4))->setTime(random_int(10, 18), random_int(0, 59));

            if ($to !== null && $at->lessThan($now)) {
                $added += $this->record($company, $to, 'visit_confirmation', WhatsAppTrigger::VisitConfirmation, null, $visit, [
                    'place' => $visit->property?->name !== null ? $visit->property->name.($project ? ', '.$project : '') : ($project ?? 'our site'),
                    'date' => $when->format('D, j M'),
                    'time' => $when->format('g:i a'),
                ], $at);
            }
        }

        foreach (Booking::query()->where('company_id', $company->id)->with('property')->get() as $booking) {
            $customer = Customer::query()->find($booking->customer_id);

            if ($customer === null) {
                continue;
            }

            $at = CarbonImmutable::parse($booking->booked_on, $tz)->setTime(random_int(11, 18), random_int(0, 59));
            $added += $this->record($company, $customer, 'booking_confirmation', WhatsAppTrigger::BookingConfirmation, null, $booking, [
                'reference' => $booking->reference,
                'unit' => $booking->property?->name,
                'amount' => PropertyPresenter::inr($booking->net_value),
            ], $at);

            foreach (BookingPayment::query()->where('booking_id', $booking->id)->where('is_token', false)->limit(2)->get() as $payment) {
                $added += $this->record($company, $customer, 'payment_receipt', WhatsAppTrigger::PaymentReceipt, null, $payment, [
                    'reference' => $booking->reference,
                    'amount' => '₹'.WhatsAppService::indianNumber(intdiv($payment->amount, 100)),
                    'receipt' => $payment->reference,
                    'date' => CarbonImmutable::parse($payment->paid_on)->format('j M Y'),
                ], CarbonImmutable::parse($payment->paid_on, $tz)->setTime(random_int(11, 18), random_int(0, 59)));
            }
        }

        return $added;
    }

    /** @param  array<string, string|null>  $values */
    private function record(Company $company, Lead|Customer $to, string $key, WhatsAppTrigger $trigger, ?User $by, ?Model $related, array $values, CarbonImmutable $at): int
    {
        $agent = $by ?? $to->assignee()->first();
        $body = WhatsAppTemplate::render((string) WhatsAppTemplate::bodyFor($company->id, $key), [
            'name' => WhatsAppService::firstName($to->name),
            'company' => $company->name,
            'agent' => $agent !== null ? WhatsAppService::firstName($agent->name) : 'the team',
            'project' => $this->project($to->getAttribute('project_id')) ?? 'our project',
            ...$values,
        ]);

        // A time picked later today would be in the future; move it to earlier today.
        if ($at->isFuture()) {
            $at = CarbonImmutable::now()->subMinutes(random_int(5, 120));
        }

        $at = $at->utc();
        $age = now()->diffInMinutes($at, true);
        // Older messages have been read; the newest may still be waiting.
        $status = match (true) {
            $age > 600 => random_int(1, 10) <= 8 ? WhatsAppStatus::Read : WhatsAppStatus::Delivered,
            $age > 3 => WhatsAppStatus::Delivered,
            default => WhatsAppStatus::Sent,
        };

        $message = new WhatsAppMessage;
        $message->forceFill([
            'company_id' => $company->id,
            'lead_id' => $to instanceof Lead ? $to->id : null,
            'customer_id' => $to instanceof Customer ? $to->id : null,
            'sent_by' => $by?->id,
            'trigger' => $trigger,
            'template_key' => $key,
            'related_type' => $related?->getMorphClass(),
            'related_id' => $related?->getKey(),
            'recipient_name' => $to->name,
            'to_number' => $to->mobile,
            'body' => $body,
            'status' => $status,
            'provider' => 'demo',
            'is_demo' => true,
            'provider_message_id' => 'demo-seed-'.bin2hex(random_bytes(6)),
            'sent_at' => $at,
            'delivered_at' => $status !== WhatsAppStatus::Sent ? $at->addSeconds(random_int(5, 40)) : null,
            'read_at' => $status === WhatsAppStatus::Read ? $at->addMinutes(random_int(2, 240)) : null,
            'created_at' => $at,
            'updated_at' => $at,
        ])->save();

        $meta = ['whatsapp_id' => $message->id, 'trigger' => $trigger->value, 'demo' => true];
        $activity = $to instanceof Lead
            ? $to->log(ActivityType::WhatsApp, $by, $body, $meta)
            : $to->log(CustomerActivityType::WhatsApp, $by, $body, $meta);
        $activity->forceFill(['created_at' => $at])->save();

        return 1;
    }

    private function project(mixed $id): ?string
    {
        return $id !== null ? Project::query()->whereKey($id)->value('name') : null;
    }
}
