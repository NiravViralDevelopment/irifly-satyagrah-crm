<?php

namespace App\Notifications;

use App\Models\DemoRequest;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells Irifly's super admins that someone asked for a demo. */
class DemoRequested extends Notification
{
    public function __construct(public DemoRequest $demo) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $d = $this->demo;
        $mail = (new MailMessage)
            ->subject("Demo request: {$d->name}".($d->business ? ", {$d->business}" : ''))
            ->greeting('New demo request')
            ->line("Name: {$d->name}")
            ->line("Mobile: {$d->mobile}");

        foreach (['Email' => $d->email, 'Business' => $d->business, 'City' => $d->city, 'Team size' => $d->team_size, 'Message' => $d->message] as $label => $value) {
            if ($value) {
                $mail->line("{$label}: {$value}");
            }
        }

        return $mail->action('Open demo requests', route('admin.demos.index'))
            ->line('Call them back within a working day.');
    }
}
