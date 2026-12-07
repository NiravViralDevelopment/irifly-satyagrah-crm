<?php

namespace App\Notifications;

use App\Actions\Auth\PasswordCodes;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The six-digit code someone needs to set a new password. */
class PasswordResetCode extends Notification
{
    public function __construct(public string $code) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your Irifly password code: '.$this->code)
            ->greeting('Reset your password')
            ->line('Type this code on the Irifly page you just opened:')
            ->line('**'.$this->code.'**')
            ->line('It stops working in '.PasswordCodes::MINUTES.' minutes.')
            ->line('If you did not ask for this, nothing has changed and you can ignore this email.');
    }
}
