<?php

namespace App\Telephony\Ai;

use Anthropic\Beta\Messages\BetaTextBlock;
use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use Anthropic\Core\Exceptions\RateLimitException;
use App\Enums\VisitInterest;
use App\Models\Call;
use RuntimeException;

/**
 * Summarises a call transcript with Claude, through the official Anthropic PHP
 * SDK. The answer comes back as structured output (a JSON schema), so it always
 * has the same fields. Server-side fallbacks are on: if the model declines a transcript, the
 * API retries it on a fallback model inside the same request.
 */
final class ClaudeCallSummarizer implements CallSummarizer
{
    private const SYSTEM = <<<'PROMPT'
        You summarise phone calls between the sales team of an Indian real-estate company and their buyers, tenants and property owners, for the salesperson and their manager.

        The transcript comes from automatic speech recognition. It may be in Hindi, Gujarati, Marathi, English or a mix, may contain recognition mistakes, and labels the two people only as "Speaker 1" and "Speaker 2": work out from the conversation which one is the salesperson. Write everything in plain English, whatever the language of the call.

        Report only what was said. Do not guess budgets, dates or names that the call does not contain. If the call has no real conversation (voicemail, wrong number, dropped call, only ringing), say so in one sentence, leave the key points and next step empty, and set interest to unclear.

        Amounts are in rupees: write them the Indian way, such as ₹85 lakh or ₹1.2 crore.
        PROMPT;

    /** The JSON Claude answers in. */
    private const SCHEMA = [
        'type' => 'object',
        'additionalProperties' => false,
        'required' => ['summary', 'key_points', 'interest', 'next_step'],
        'properties' => [
            'summary' => [
                'type' => 'string',
                'description' => 'Two to four plain sentences: who called whom, what was discussed and how it ended.',
            ],
            'key_points' => [
                'type' => 'array',
                'items' => ['type' => 'string'],
                'description' => 'Up to five facts the sales team should remember: budget, BHK or unit, location, timeline, home loan, objections, who decides. Empty when the call had none.',
            ],
            'interest' => [
                'type' => 'string',
                'enum' => ['hot', 'warm', 'cold', 'not_interested', 'unclear'],
                'description' => "How keen the customer sounded: hot (ready to book or visit soon), warm (interested), cold (undecided, no hurry), not_interested, or unclear when the call doesn't show it.",
            ],
            'next_step' => [
                'type' => 'string',
                'description' => 'What the salesperson or the customer agreed to do next, in one short sentence, such as "Send the brochure on WhatsApp and call back on Saturday". Empty when nothing was agreed.',
            ],
        ],
    ];

    public function isConfigured(): bool
    {
        return filled(config('services.anthropic.key'));
    }

    public function summarize(Call $call): CallSummary
    {
        $transcript = trim((string) $call->transcript);

        if ($transcript === '') {
            throw new RuntimeException('There is no transcript to summarise.');
        }

        $client = new Client(apiKey: (string) config('services.anthropic.key'));

        try {
            $message = $client->beta->messages->create(
                maxTokens: 8000,
                messages: [['role' => 'user', 'content' => $this->prompt($call, $transcript)]],
                model: (string) config('services.anthropic.model'),
                system: self::SYSTEM,
                outputConfig: ['effort' => 'medium', 'format' => ['type' => 'json_schema', 'schema' => self::SCHEMA]],
                fallbacks: 'default',
                betas: ['server-side-fallback-2026-07-01'],
            );
        } catch (RateLimitException) {
            throw new RuntimeException('Claude is busy right now. The summary will be retried.');
        } catch (APIStatusException $e) {
            throw new RuntimeException("Claude could not summarise the call ({$e->getType()}).");
        } catch (APIConnectionException) {
            throw new RuntimeException('Claude could not be reached. The summary will be retried.');
        }

        if ($message->stopReason === 'refusal') {
            throw new RuntimeException('Claude declined to summarise this call.');
        }

        $text = '';

        foreach ($message->content as $block) {
            if ($block instanceof BetaTextBlock) {
                $text .= $block->text;
            }
        }

        return self::parse($text);
    }

    /**
     * Read Claude's JSON answer. Structured output guarantees the shape; this
     * still checks it, so a bad answer is an error rather than an empty summary.
     */
    public static function parse(string $json): CallSummary
    {
        $data = json_decode($json, true);
        $summary = is_array($data) && is_string($data['summary'] ?? null) ? trim($data['summary']) : '';

        if ($summary === '') {
            throw new RuntimeException('Claude did not return a summary.');
        }

        $points = array_values(array_filter(array_map(
            fn (mixed $point): string => is_string($point) ? trim(ltrim(trim($point), "-•* \t")) : '',
            is_array($data['key_points'] ?? null) ? $data['key_points'] : [],
        )));
        $next = is_string($data['next_step'] ?? null) ? trim($data['next_step']) : '';

        return new CallSummary(
            summary: $summary,
            keyPoints: array_slice($points, 0, 5),
            interest: VisitInterest::tryFrom(is_string($data['interest'] ?? null) ? $data['interest'] : ''),
            nextStep: $next !== '' ? mb_substr($next, 0, 300) : null,
        );
    }

    /** What Claude is told about the call, followed by the transcript. */
    private function prompt(Call $call, string $transcript): string
    {
        $subject = $call->subject();
        $facts = array_filter([
            'Direction' => $call->direction->label().' call',
            'Salesperson' => $call->agent?->name,
            'Customer' => $subject?->name,
            'Project' => $call->project_id !== null ? $call->project?->name : null,
            'Length' => $call->talk_seconds !== null ? gmdate($call->talk_seconds >= 3600 ? 'H:i:s' : 'i:s', $call->talk_seconds) : null,
        ]);

        $lines = array_map(fn (string $k, string $v): string => "{$k}: {$v}", array_keys($facts), $facts);

        return "<call>\n".implode("\n", $lines)."\n</call>\n\n<transcript>\n{$transcript}\n</transcript>\n\nSummarise this call.";
    }
}
