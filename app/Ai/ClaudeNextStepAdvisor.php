<?php

namespace App\Ai;

use Anthropic\Beta\Messages\BetaTextBlock;
use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use Anthropic\Core\Exceptions\RateLimitException;
use App\Enums\FollowUpStatus;
use App\Http\Presenters\LeadPresenter;
use App\Http\Presenters\PropertyPresenter;
use App\Models\Call;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\SiteVisit;
use App\Support\CurrentCompany;
use Carbon\CarbonImmutable;
use RuntimeException;

/**
 * Asks Claude for the next step with a lead, through the official Anthropic PHP
 * SDK, from the lead's details, its recent timeline, call summaries, site visits
 * and planned follow-ups. The answer is structured output (a JSON schema).
 * Server-side fallbacks are on, as for call summaries.
 */
final class ClaudeNextStepAdvisor implements NextStepAdvisor
{
    private const SYSTEM = <<<'PROMPT'
        You coach salespeople at an Indian real-estate company. Given everything the CRM knows about one lead, say what the salesperson should do next to move the lead towards a site visit and a booking.

        Be specific to this lead: use what the timeline, calls and visits show (budget, unit, objections, what was promised, how long they have waited). Do not invent facts. If the lead looks dead or not interested, say so and suggest a last, polite check-in or closing it.

        The next step is one action for the salesperson, in one short sentence they can act on today. The reason is one or two sentences. The message is a short, friendly WhatsApp message (under 60 words) from the salesperson to the customer in simple English, addressed by first name, with no placeholders in square brackets; leave it empty when a message would not help, such as when the step is an internal one.

        Amounts are in rupees: write them the Indian way, such as ₹85 lakh or ₹1.2 crore.
        PROMPT;

    private const SCHEMA = [
        'type' => 'object',
        'additionalProperties' => false,
        'required' => ['next_step', 'why', 'message'],
        'properties' => [
            'next_step' => ['type' => 'string', 'description' => 'One action for the salesperson to take today.'],
            'why' => ['type' => 'string', 'description' => 'One or two sentences on why, from what the lead shows.'],
            'message' => ['type' => 'string', 'description' => 'A WhatsApp message to the customer, or an empty string.'],
        ],
    ];

    public function isConfigured(): bool
    {
        return filled(config('services.anthropic.key'));
    }

    public function suggest(Lead $lead): NextStepSuggestion
    {
        $client = new Client(apiKey: (string) config('services.anthropic.key'));

        try {
            $message = $client->beta->messages->create(
                maxTokens: 4000,
                messages: [['role' => 'user', 'content' => $this->prompt($lead)]],
                model: (string) config('services.anthropic.model'),
                system: self::SYSTEM,
                outputConfig: ['effort' => 'low', 'format' => ['type' => 'json_schema', 'schema' => self::SCHEMA]],
                fallbacks: 'default',
                betas: ['server-side-fallback-2026-07-01'],
            );
        } catch (RateLimitException) {
            throw new RuntimeException('Claude is busy right now. Try again in a minute.');
        } catch (APIStatusException $e) {
            throw new RuntimeException("Claude could not suggest a step ({$e->getType()}).");
        } catch (APIConnectionException) {
            throw new RuntimeException('Claude could not be reached. Try again in a minute.');
        }

        if ($message->stopReason === 'refusal') {
            throw new RuntimeException('Claude declined to suggest a step for this lead.');
        }

        $text = '';

        foreach ($message->content as $block) {
            if ($block instanceof BetaTextBlock) {
                $text .= $block->text;
            }
        }

        return self::parse($text);
    }

    public static function parse(string $json): NextStepSuggestion
    {
        $data = json_decode($json, true);
        $step = is_array($data) && is_string($data['next_step'] ?? null) ? trim($data['next_step']) : '';

        if ($step === '') {
            throw new RuntimeException('Claude did not suggest a step.');
        }

        $why = is_string($data['why'] ?? null) ? trim($data['why']) : '';
        $text = is_string($data['message'] ?? null) ? trim($data['message']) : '';

        return new NextStepSuggestion(
            step: mb_substr($step, 0, 300),
            why: mb_substr($why, 0, 600),
            message: $text !== '' ? mb_substr($text, 0, 1000) : null,
        );
    }

    /** What Claude is told: the lead's facts, then its history, oldest first. */
    private function prompt(Lead $lead): string
    {
        $tz = CurrentCompany::timezone();
        $date = fn ($at): string => CarbonImmutable::parse($at)->setTimezone($tz)->format('j M Y');
        $budget = match (true) {
            $lead->budget_from !== null && $lead->budget_to !== null => PropertyPresenter::inr($lead->budget_from).' to '.PropertyPresenter::inr($lead->budget_to),
            $lead->budget_to !== null => 'up to '.PropertyPresenter::inr($lead->budget_to),
            $lead->budget_from !== null => 'from '.PropertyPresenter::inr($lead->budget_from),
            default => null,
        };

        $facts = array_filter([
            'Today' => CarbonImmutable::now($tz)->format('l j M Y'),
            'Name' => $lead->name,
            'Stage' => $lead->status->label(),
            'Rating' => $lead->rating?->label(),
            'Came from' => $lead->source->label().($lead->campaign_id !== null && $lead->campaign !== null ? ", campaign {$lead->campaign->name}" : ''),
            'Came in' => $date($lead->created_at),
            'Last contacted' => $lead->last_contacted_at !== null ? $date($lead->last_contacted_at) : 'never',
            'Looking for' => implode(', ', array_filter([$lead->property_category?->label(), $lead->interested_property, $lead->preferred_location])) ?: null,
            'Budget' => $budget,
            'Salesperson' => $lead->assignee?->name,
            'Notes' => $lead->notes,
        ]);

        $sections = ["<lead>\n".implode("\n", array_map(fn (string $k, string $v): string => "{$k}: {$v}", array_keys($facts), $facts))."\n</lead>"];

        $activities = LeadActivity::query()->where('lead_id', $lead->id)->with('user')->latest('id')->limit(25)->get()->reverse();

        if ($activities->isNotEmpty()) {
            $sections[] = "<timeline>\n".$activities->map(function (LeadActivity $a) use ($date): string {
                $row = LeadPresenter::activity($a);

                return "{$date($a->created_at)}: {$row['title']}".(filled($a->body) ? ' - '.mb_substr((string) $a->body, 0, 400) : '');
            })->implode("\n")."\n</timeline>";
        }

        $calls = Call::query()->withoutGlobalScopes()->where('lead_id', $lead->id)->whereNotNull('summary')->latest('started_at')->limit(3)->get()->reverse();

        if ($calls->isNotEmpty()) {
            $sections[] = "<calls>\n".$calls->map(fn (Call $c): string => "{$date($c->started_at)}, {$c->direction->label()} call: {$c->summary}".($c->next_step ? " Agreed next: {$c->next_step}" : ''))->implode("\n")."\n</calls>";
        }

        $visits = SiteVisit::query()->withoutGlobalScopes()->where('lead_id', $lead->id)->latest('scheduled_at')->limit(3)->get()->reverse();

        if ($visits->isNotEmpty()) {
            $sections[] = "<site_visits>\n".$visits->map(fn (SiteVisit $v): string => "{$date($v->scheduled_at)}: {$v->status->label()}"
                .($v->interest ? ", {$v->interest->label()}" : '')
                .($v->feedback ? ", salesperson's notes: {$v->feedback}" : '')
                .($v->customer_rating ? ", customer rated it {$v->customer_rating} of 5" : '')
                .($v->customer_feedback ? ": {$v->customer_feedback}" : ''))->implode("\n")."\n</site_visits>";
        }

        $planned = FollowUp::query()->withoutGlobalScopes()->where('lead_id', $lead->id)->where('status', FollowUpStatus::Pending->value)->orderBy('due_at')->limit(3)->get();

        if ($planned->isNotEmpty()) {
            $sections[] = "<planned_follow_ups>\n".$planned->map(fn (FollowUp $f): string => "{$date($f->due_at)}: {$f->type->label()}".($f->notes ? " - {$f->notes}" : ''))->implode("\n")."\n</planned_follow_ups>";
        }

        return implode("\n\n", $sections)."\n\nWhat should the salesperson do next with this lead?";
    }
}
