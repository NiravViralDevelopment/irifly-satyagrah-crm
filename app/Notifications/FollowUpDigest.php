<?php

namespace App\Notifications;

use App\Models\FollowUp;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

/**
 * The morning email: today's follow-ups and the overdue ones, for one person.
 */
class FollowUpDigest extends Notification
{
    public const LIST_LIMIT = 15;

    /**
     * @param  Collection<int, FollowUp>  $followUps  pending, due by the end of today, earliest first
     */
    public function __construct(public Collection $followUps, public string $timezone) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $startOfToday = now($this->timezone)->startOfDay();
        $overdue = $this->followUps->filter(fn (FollowUp $f): bool => $f->due_at->lessThan($startOfToday))->count();
        $today = $this->followUps->count() - $overdue;

        $mail = (new MailMessage)
            ->subject($this->subjectLine($today, $overdue))
            ->greeting("Good morning {$notifiable->name},")
            ->line($this->summary($today, $overdue));

        foreach ($this->followUps->take(self::LIST_LIMIT) as $f) {
            $when = $f->due_at->lessThan($startOfToday)
                ? 'Overdue since '.$f->due_at->setTimezone($this->timezone)->format('d M')
                : $f->due_at->setTimezone($this->timezone)->format('g:i a');
            $who = $f->subject()?->name ?? 'Someone';
            $mail->line("{$when}: {$f->type->label()} {$who}".($f->notes ? ", {$f->notes}" : ''));
        }

        if ($this->followUps->count() > self::LIST_LIMIT) {
            $mail->line('And '.($this->followUps->count() - self::LIST_LIMIT).' more.');
        }

        return $mail->action('Open follow-ups', route('followups.index'));
    }

    private function subjectLine(int $today, int $overdue): string
    {
        return match (true) {
            $overdue === 0 => "{$today} ".($today === 1 ? 'follow-up' : 'follow-ups').' today',
            $today === 0 => "{$overdue} overdue ".($overdue === 1 ? 'follow-up' : 'follow-ups'),
            default => "{$today} ".($today === 1 ? 'follow-up' : 'follow-ups')." today, {$overdue} overdue",
        };
    }

    private function summary(int $today, int $overdue): string
    {
        $parts = array_filter([
            $today > 0 ? "{$today} ".($today === 1 ? 'follow-up is' : 'follow-ups are').' due today' : null,
            $overdue > 0 ? "{$overdue} ".($overdue === 1 ? 'is' : 'are').' overdue' : null,
        ]);

        return ucfirst(implode(' and ', $parts)).'.';
    }
}
