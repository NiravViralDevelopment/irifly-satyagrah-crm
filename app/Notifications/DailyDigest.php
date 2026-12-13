<?php

namespace App\Notifications;

use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\Task;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

/**
 * The morning email for one person: follow-ups and tasks due today, the
 * overdue ones, and the leads that need them most today.
 */
class DailyDigest extends Notification
{
    public const LIST_LIMIT = 15;

    public const PRIORITY_LIMIT = 5;

    /**
     * @param  Collection<int, FollowUp>  $followUps  pending, due by the end of today, earliest first
     * @param  Collection<int, Task>  $tasks  open, due by the end of today, earliest first
     * @param  list<array{lead: Lead, score: int, kind: string, reason: string, step: string}>  $priorities  from LeadPriorities, best first
     */
    public function __construct(public Collection $followUps, public Collection $tasks, public string $timezone, public array $priorities = []) {}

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
        $overdue = $this->followUps->filter(fn (FollowUp $f): bool => $f->due_at->lessThan($startOfToday))->count()
            + $this->tasks->filter(fn (Task $t): bool => $t->due_at !== null && $t->due_at->lessThan($startOfToday))->count();
        $total = $this->followUps->count() + $this->tasks->count();

        $mail = (new MailMessage)
            ->subject($total > 0 ? $this->subjectLine($total - $overdue, $overdue) : $this->leadsLine(count($this->priorities)))
            ->greeting('Good morning '.($notifiable instanceof User ? $notifiable->name : 'there').',');

        if ($this->followUps->isNotEmpty()) {
            $mail->line('**Follow-ups**');

            foreach ($this->followUps->take(self::LIST_LIMIT) as $f) {
                $who = $f->subject()->name ?? 'Someone';
                $mail->line("{$this->when($f->due_at, true, $startOfToday)}: {$f->type->label()} {$who}".($f->notes ? ", {$f->notes}" : ''));
            }

            $this->more($mail, $this->followUps->count());
        }

        if ($this->tasks->isNotEmpty()) {
            $mail->line('**Tasks**');

            foreach ($this->tasks->take(self::LIST_LIMIT) as $t) {
                $mail->line("{$this->when($t->due_at, $t->has_time, $startOfToday)}: {$t->title}".($t->priority->weight() >= 3 ? " ({$t->priority->label()})" : ''));
            }

            $this->more($mail, $this->tasks->count());
        }

        if ($this->priorities !== []) {
            $mail->line('**Leads that need you**');

            foreach (array_slice($this->priorities, 0, self::PRIORITY_LIMIT) as $p) {
                $mail->line("{$p['lead']->name}: {$p['reason']} {$p['step']}");
            }
        }

        return $mail->action('Open Irifly', route('dashboard'));
    }

    private function when(mixed $at, bool $hasTime, mixed $startOfToday): string
    {
        if ($at->lessThan($startOfToday)) {
            return 'Overdue since '.$at->copy()->setTimezone($this->timezone)->format('d M');
        }

        return $hasTime ? $at->copy()->setTimezone($this->timezone)->format('g:i a') : 'Today';
    }

    private function more(MailMessage $mail, int $count): void
    {
        if ($count > self::LIST_LIMIT) {
            $mail->line('And '.($count - self::LIST_LIMIT).' more.');
        }
    }

    private function leadsLine(int $n): string
    {
        return $n === 1 ? '1 lead needs you today' : "{$n} leads need you today";
    }

    private function subjectLine(int $today, int $overdue): string
    {
        $items = fn (int $n): string => $n === 1 ? '1 thing' : "{$n} things";

        return match (true) {
            $overdue === 0 => "{$items($today)} to do today",
            $today === 0 => "{$items($overdue)} overdue",
            default => "{$items($today)} to do today, {$overdue} overdue",
        };
    }
}
