<?php

namespace App\Actions\WhatsApp;

use App\Enums\ActivityType;
use App\Enums\CustomerActivityType;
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
use App\Support\CurrentCompany;
use App\Telephony\Phone;
use App\WhatsApp\WhatsAppException;
use App\WhatsApp\WhatsAppManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sends WhatsApp messages through the group's account, records each one and
 * writes it to the lead's or customer's timeline. Automatic messages (visit
 * confirmations, receipts and so on) never stop the action that sent them: if
 * one cannot go out, it is logged and the action carries on.
 */
class WhatsAppService
{
    public function __construct(private WhatsAppManager $whatsapp) {}

    /**
     * Send a message to a lead, a customer or a team member.
     *
     * @throws WhatsAppException
     */
    public function send(
        Lead|Customer|User $to,
        string $body,
        WhatsAppTrigger $trigger = WhatsAppTrigger::Manual,
        ?User $by = null,
        ?string $templateKey = null,
        ?Model $related = null,
    ): WhatsAppMessage {
        $companyId = (int) $to->company_id;
        $settings = WhatsAppSetting::forCompany($companyId);

        if (! $settings->isReady()) {
            throw new WhatsAppException('WhatsApp is not set up for your group yet. An owner or admin can connect it under Settings, WhatsApp.');
        }

        $number = Phone::e164($to instanceof User ? $to->phone : $to->mobile);

        if ($number === null) {
            throw new WhatsAppException("{$to->name} has no mobile number to send to.");
        }

        $provider = $this->whatsapp->provider($settings->provider);

        $message = new WhatsAppMessage;
        $message->forceFill([
            'company_id' => $companyId,
            'lead_id' => $to instanceof Lead ? $to->id : null,
            'customer_id' => $to instanceof Customer ? $to->id : null,
            'recipient_user_id' => $to instanceof User ? $to->id : null,
            'sent_by' => $by?->id,
            'trigger' => $trigger,
            'template_key' => $templateKey,
            'related_type' => $related?->getMorphClass(),
            'related_id' => $related?->getKey(),
            'recipient_name' => $to->name,
            'to_number' => $number,
            'body' => $body,
            'status' => WhatsAppStatus::Sent,
            'provider' => $settings->provider,
            'is_demo' => $provider->isDemo(),
        ])->save();

        try {
            $message->forceFill(['provider_message_id' => $provider->send($settings, $message), 'sent_at' => now()])->save();
        } catch (WhatsAppException $e) {
            $message->forceFill(['status' => WhatsAppStatus::Failed, 'error' => mb_substr($e->getMessage(), 0, 500)])->save();

            throw $e;
        }

        $this->logOnTimeline($message, $to, $by);

        return $message;
    }

    /**
     * Send one of the group's templates, with the placeholders filled in.
     *
     * @param  array<string, string|null>  $values
     *
     * @throws WhatsAppException
     */
    public function sendTemplate(Lead|Customer|User $to, string $key, array $values, WhatsAppTrigger $trigger, ?User $by = null, ?Model $related = null): WhatsAppMessage
    {
        $body = WhatsAppTemplate::bodyFor((int) $to->company_id, $key)
            ?? throw new WhatsAppException('That message template no longer exists.');

        return $this->send($to, WhatsAppTemplate::render($body, [...$this->values($to, $by), ...$values]), $trigger, $by, $key, $related);
    }

    /**
     * "Hello {name}" values for anyone: first name, group, and who is writing.
     *
     * @return array<string, string|null>
     */
    public function values(Lead|Customer|User $to, ?User $by = null): array
    {
        $agent = $by ?? ($to instanceof User ? null : $to->assignee()->first());

        return [
            'name' => self::firstName($to->name),
            'company' => Company::query()->whereKey($to->company_id)->value('name'),
            'agent' => $agent !== null ? self::firstName($agent->name) : 'the team',
            'project' => $to instanceof User ? null : $this->projectName($to->getAttribute('project_id')),
        ];
    }

    public function visitBooked(SiteVisit $visit): void
    {
        $this->automatic(WhatsAppTrigger::VisitConfirmation, $this->visitSubject($visit), $visit, $this->visitValues($visit));
    }

    public function visitReminder(SiteVisit $visit): void
    {
        $this->automatic(WhatsAppTrigger::VisitReminder, $this->visitSubject($visit), $visit, $this->visitValues($visit));
    }

    public function bookingConfirmed(Booking $booking): void
    {
        $booking->loadMissing('property');

        $this->automatic(WhatsAppTrigger::BookingConfirmation, $booking->customer()->withoutGlobalScopes()->first(), $booking, [
            'reference' => $booking->reference,
            'unit' => $booking->property?->name,
            'amount' => PropertyPresenter::inr($booking->net_value),
            'project' => $this->projectName($booking->project_id),
        ]);
    }

    public function paymentReceived(BookingPayment $payment): void
    {
        $booking = Booking::query()->withoutGlobalScopes()->find($payment->booking_id);

        $this->automatic(WhatsAppTrigger::PaymentReceipt, $booking?->customer()->withoutGlobalScopes()->first(), $payment, [
            'reference' => $booking?->reference,
            'amount' => '₹'.self::indianNumber(intdiv($payment->amount, 100)),
            'receipt' => $payment->reference,
            'date' => $payment->paid_on->format('j M Y'),
        ]);
    }

    /**
     * Send an automatic message if the group has it switched on. Never throws.
     *
     * @param  array<string, string|null>  $values
     */
    public function automatic(WhatsAppTrigger $trigger, Lead|Customer|User|null $to, ?Model $related, array $values = []): ?WhatsAppMessage
    {
        if ($to === null || ! WhatsAppSetting::forCompany((int) $to->company_id)->sends($trigger)) {
            return null;
        }

        try {
            return $this->sendTemplate($to, $trigger->value, $values, $trigger, null, $related);
        } catch (Throwable $e) {
            Log::warning('An automatic WhatsApp message was not sent.', ['trigger' => $trigger->value, 'company_id' => $to->company_id, 'error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * The evening numbers as a few WhatsApp lines. Leaves out what the group's plan does not cover.
     *
     * @param  array<string, mixed>  $n
     */
    public static function reportText(array $n): string
    {
        $count = fn (mixed $v): int => (int) $v;
        $lines = [];
        $lines[] = '• '.$count($n['newLeads'] ?? 0).' new '.($count($n['newLeads'] ?? 0) === 1 ? 'lead' : 'leads')
            .($count($n['hotLeads'] ?? 0) > 0 ? ' ('.$count($n['hotLeads']).' hot)' : '');

        if (($n['visitsDone'] ?? null) !== null) {
            $lines[] = '• '.$count($n['visitsDone']).' site '.($count($n['visitsDone']) === 1 ? 'visit' : 'visits').' done'
                .(($n['visitsTomorrow'] ?? null) !== null ? ', '.$count($n['visitsTomorrow']).' tomorrow' : '');
        }

        if (($n['bookings'] ?? null) !== null && $count($n['bookings']) > 0) {
            $lines[] = '• '.$count($n['bookings']).' '.($count($n['bookings']) === 1 ? 'booking' : 'bookings')
                .' worth '.PropertyPresenter::inr($count($n['bookedValue'] ?? 0));
        }

        if (($n['received'] ?? null) !== null && $count($n['received']) > 0) {
            $lines[] = '• ₹'.self::indianNumber(intdiv($count($n['received']), 100)).' received';
        }

        if (($n['callsMade'] ?? null) !== null) {
            $lines[] = '• '.$count($n['callsMade']).' calls'.($count($n['callsMissed'] ?? 0) > 0 ? ', '.$count($n['callsMissed']).' missed' : '');
        }

        if (($n['followUpsOverdue'] ?? null) !== null && $count($n['followUpsOverdue']) > 0) {
            $lines[] = '• '.$count($n['followUpsOverdue']).' follow-ups overdue';
        }

        if (is_array($n['top'] ?? null) && isset($n['top']['name'])) {
            $lines[] = 'Top today: '.$n['top']['name'].', '.$n['top']['what'];
        }

        return implode("\n", $lines);
    }

    public static function firstName(string $name): string
    {
        return explode(' ', trim($name))[0] ?: $name;
    }

    /** 1234567 -> "12,34,567". */
    public static function indianNumber(int $n): string
    {
        $s = (string) abs($n);

        if (strlen($s) > 3) {
            $last = substr($s, -3);
            $rest = substr($s, 0, -3);
            $s = (string) preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest).','.$last;
        }

        return ($n < 0 ? '-' : '').$s;
    }

    private function visitSubject(SiteVisit $visit): Lead|Customer|null
    {
        return $visit->lead_id !== null
            ? Lead::query()->withoutGlobalScopes()->whereNull('deleted_at')->find($visit->lead_id)
            : Customer::query()->withoutGlobalScopes()->whereNull('deleted_at')->find($visit->customer_id);
    }

    /** @return array<string, string|null> */
    private function visitValues(SiteVisit $visit): array
    {
        $visit->loadMissing('property');
        $at = $visit->scheduled_at->copy()->setTimezone(CurrentCompany::timezone());
        $project = $this->projectName($visit->project_id);
        $agent = $visit->assigned_to !== null ? User::query()->find($visit->assigned_to) : null;

        return array_filter([
            'place' => $visit->property !== null ? trim($visit->property->name.($project !== null ? ', '.$project : '')) : ($project ?? 'our site'),
            'project' => $project,
            'date' => $at->format('D, j M'),
            'time' => $at->format('g:i a'),
            'agent' => $agent !== null ? self::firstName($agent->name) : null,
        ], fn ($v): bool => $v !== null);
    }

    private function projectName(mixed $projectId): ?string
    {
        return $projectId !== null ? Project::query()->withoutGlobalScopes()->whereKey($projectId)->value('name') : null;
    }

    private function logOnTimeline(WhatsAppMessage $message, Lead|Customer|User $to, ?User $by): void
    {
        $meta = array_filter([
            'whatsapp_id' => $message->id,
            'trigger' => $message->trigger->value,
            'demo' => $message->is_demo ?: null,
        ], fn ($v): bool => $v !== null);

        if ($to instanceof Lead) {
            $to->log(ActivityType::WhatsApp, $by, $message->body, $meta);
        } elseif ($to instanceof Customer) {
            $to->log(CustomerActivityType::WhatsApp, $by, $message->body, $meta);
        }
    }
}
