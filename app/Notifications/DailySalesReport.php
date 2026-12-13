<?php

namespace App\Notifications;

use App\Http\Presenters\PropertyPresenter;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The evening email to a group's owners, admins and managers: the day's
 * leads, visits, bookings and money in, from App\Reports\DailySalesSummary.
 */
class DailySalesReport extends Notification
{
    /**
     * @param  array<string, mixed>  $numbers
     */
    public function __construct(public string $groupName, public array $numbers) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $n = $this->numbers;
        $day = CarbonImmutable::parse((string) $n['date'])->format('l, j F');

        $mail = (new MailMessage)
            ->subject($this->subjectLine())
            ->greeting('Good evening '.($notifiable instanceof User ? $notifiable->name : 'there').',')
            ->line("Here is how {$day} went at {$this->groupName}.");

        $mail->line('**Leads**');
        $leadLine = self::count((int) $n['newLeads'], 'new lead');

        if ((int) $n['hotLeads'] > 0) {
            $leadLine .= ", {$n['hotLeads']} hot";
        }

        /** @var list<array{label: string, count: int}> $sources */
        $sources = $n['sources'];

        if ($sources !== []) {
            $leadLine .= ' (mostly '.implode(', ', array_map(fn (array $s): string => "{$s['label']} {$s['count']}", $sources)).')';
        }

        $mail->line($leadLine);
        $mail->line(self::count((int) $n['converted'], 'lead').' converted, '.self::count((int) $n['lost'], 'lead').' lost');

        if ((int) $n['unassigned'] > 0) {
            $mail->line("{$n['unassigned']} of today's leads still have nobody assigned.");
        }

        if ($n['visitsDone'] !== null) {
            $mail->line('**Site visits**');
            $mail->line(self::count((int) $n['visitsDone'], 'visit').' done today, '.self::count((int) $n['visitsTomorrow'], 'visit').' booked for tomorrow');
        }

        if ($n['bookings'] !== null) {
            $mail->line('**Sales**');
            $mail->line(self::count((int) $n['bookings'], 'booking').((int) $n['bookings'] > 0 ? ' worth '.PropertyPresenter::inr((int) $n['bookedValue']) : ''));
            $mail->line(PropertyPresenter::inr((int) $n['received']).' received');
        }

        if ($n['callsMade'] !== null) {
            $mail->line('**Calls**');
            $mail->line(self::count((int) $n['callsMade'], 'call').' answered by customers, '.self::count((int) $n['callsMissed'], 'missed call'));
        }

        if ($n['followUpsDone'] !== null) {
            $mail->line('**Follow-ups**');
            $mail->line(self::count((int) $n['followUpsDone'], 'follow-up').' done, '.(int) $n['followUpsOverdue'].' overdue');
        }

        /** @var array{name: string|null, what: string}|null $top */
        $top = $n['top'];

        if ($top !== null && $top['name'] !== null) {
            $mail->line("Best of the day: {$top['name']}, with {$top['what']}.");
        }

        return $mail
            ->action('Open the leaderboard', route('leaderboard'))
            ->salutation('Owners and admins can turn this email off in Settings, Group.');
    }

    private function subjectLine(): string
    {
        $n = $this->numbers;
        $parts = [self::count((int) $n['newLeads'], 'new lead')];

        if (($n['bookings'] ?? 0) > 0) {
            $parts[] = self::count((int) $n['bookings'], 'booking');
        } elseif (($n['visitsDone'] ?? 0) > 0) {
            $parts[] = self::count((int) $n['visitsDone'], 'site visit');
        }

        return 'Today at '.$this->groupName.': '.implode(', ', $parts);
    }

    private static function count(int $n, string $word): string
    {
        return $n === 1 ? "1 {$word}" : "{$n} {$word}s";
    }
}
