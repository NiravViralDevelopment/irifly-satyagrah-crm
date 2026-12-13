<?php

namespace App\Jobs\Telephony;

use App\Actions\Leads\RateLead;
use App\Enums\ActivityType;
use App\Enums\CustomerActivityType;
use App\Enums\LeadRating;
use App\Models\Call;
use App\Models\User;
use App\Telephony\Ai\CallSummarizer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/** Summarise a transcribed call with AI and put the summary on the lead's or customer's timeline. */
class SummarizeCall implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public function __construct(public int $callId) {}

    public function handle(CallSummarizer $summarizer, RateLead $rate): void
    {
        $call = Call::query()->withoutGlobalScopes()->with(['agent', 'project'])->find($this->callId);

        if ($call === null || $call->summary !== null || trim((string) $call->transcript) === '') {
            return;
        }

        $call->setRelation('lead', $call->lead()->withoutGlobalScopes()->whereNull('deleted_at')->first());
        $call->setRelation('customer', $call->customer()->withoutGlobalScopes()->whereNull('deleted_at')->first());

        $summary = $summarizer->summarize($call);

        $call->forceFill([
            'summary' => $summary->summary,
            'key_points' => $summary->keyPoints === [] ? null : implode("\n", $summary->keyPoints),
            'interest' => $summary->interest,
            'next_step' => $summary->nextStep,
            'processing_error' => null,
        ])->save();

        $body = implode("\n", array_filter([
            $summary->summary,
            ...array_map(fn (string $p): string => "• {$p}", $summary->keyPoints),
            $summary->nextStep !== null ? "Next: {$summary->nextStep}" : null,
        ]));
        $meta = array_filter(['call_id' => $call->id, 'interest' => $summary->interest?->label()]);
        $agent = $call->user_id !== null ? User::query()->find($call->user_id) : null;

        $call->lead?->log(ActivityType::CallSummary, $agent, $body, $meta);

        if ($call->lead !== null && $summary->interest !== null) {
            $rate->handle($call->lead, LeadRating::fromInterest($summary->interest), $agent, 'call');
        }
        $call->customer?->log(CustomerActivityType::CallSummary, $agent, $body, $meta);
    }

    public function failed(Throwable $e): void
    {
        Call::query()->withoutGlobalScopes()->whereKey($this->callId)->update([
            'processing_error' => mb_substr('Summary: '.$e->getMessage(), 0, 500),
        ]);
    }
}
