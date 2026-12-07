<?php

namespace App\Notifications;

use App\Actions\Platform\ApplyPayment;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Payment;
use App\Models\User;
use App\Support\Platform;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Notifier;

/**
 * Emails to a group's owners and admins about their subscription.
 */
class SubscriptionNotice extends Notification
{
    public const PAYMENT_VERIFIED = 'payment_verified';

    public const PAYMENT_REJECTED = 'payment_rejected';

    public const RENEWAL_DUE = 'renewal_due';

    public const EXPIRED = 'expired';

    public const SUSPENDED = 'suspended';

    public function __construct(public string $kind, public Company $company, public ?Payment $payment = null) {}

    public static function sendToGroup(Company $company, string $kind, ?Payment $payment = null): void
    {
        $people = User::query()
            ->where('company_id', $company->id)
            ->where('is_active', true)
            ->whereIn('role', [UserRole::Owner->value, UserRole::Admin->value])
            ->get();

        Notifier::send($people, new self($kind, $company, $payment));
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subscription = $this->company->subscription();
        $ends = $subscription->endsAt?->setTimezone($this->company->timezone)->format('d M Y');
        $plan = $this->company->plan->name ?? 'your';
        $support = Platform::get('support_email');
        $mail = (new MailMessage)->greeting('Hello '.($notifiable instanceof User ? $notifiable->name : 'there').',');

        $mail = match ($this->kind) {
            self::PAYMENT_VERIFIED => $mail
                ->subject("Payment received: {$this->payment?->reference}")
                ->line('We have received your payment of '.ApplyPayment::inr((int) $this->payment?->total)." for the {$this->payment?->plan_name} plan.")
                ->line("Your subscription is active until {$ends}."),
            self::PAYMENT_REJECTED => $mail
                ->subject("We could not confirm payment {$this->payment?->reference}")
                ->line('We could not find this payment in our account: '.($this->payment?->rejection_reason ?: 'no reason given').'.')
                ->line('Please check the UPI reference number and submit it again, or contact us.'),
            self::RENEWAL_DUE => $mail
                ->subject("Your {$plan} plan renews on {$ends}")
                ->line("Your Irifly subscription for {$this->company->name} ends on {$ends}.")
                ->line('Renew from the Subscription page to keep your team working without a break.'),
            self::EXPIRED => $mail
                ->subject('Your Irifly subscription has ended')
                ->line("The subscription for {$this->company->name} ended on {$ends}.")
                ->line('Your data is safe. Renew from the Subscription page to open the CRM again.'),
            self::SUSPENDED => $mail
                ->subject('Your Irifly account is paused')
                ->line("The account for {$this->company->name} has been paused by Irifly.")
                ->line($this->company->status_reason ? "Reason: {$this->company->status_reason}" : 'Contact us to find out more.'),
            default => $mail->subject('Irifly subscription update'),
        };

        $mail->action('Open Irifly', route('subscription.index'));

        return $support !== '' ? $mail->line("Questions? Write to {$support}.") : $mail;
    }
}
