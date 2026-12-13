<?php

namespace App\Jobs\Telephony;

use App\Enums\CallStep;
use App\Models\Call;
use App\Telephony\Ai\CallSummarizer;
use App\Telephony\Ai\Transcriber;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Ask whether a transcription job has finished. While it runs, check again in
 * half a minute, for up to half an hour. When it is done, save the transcript
 * and ask for a summary.
 */
class CheckTranscription implements ShouldQueue
{
    use Queueable;

    public const WAIT_SECONDS = 30;

    public const MAX_CHECKS = 60;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120];

    public function __construct(public int $callId, public int $check = 1) {}

    public function handle(Transcriber $transcriber, CallSummarizer $summarizer): void
    {
        $call = Call::query()->withoutGlobalScopes()->find($this->callId);

        if ($call === null || $call->transcript_job_id === null || $call->transcript_status !== CallStep::Processing) {
            return;
        }

        $transcript = $transcriber->check($call->transcript_job_id);

        if ($transcript === null) {
            if ($this->check >= self::MAX_CHECKS) {
                $call->forceFill(['transcript_status' => CallStep::Failed, 'processing_error' => 'Transcript: took too long.'])->save();

                return;
            }

            self::dispatch($call->id, $this->check + 1)->delay(now()->addSeconds(self::WAIT_SECONDS));

            return;
        }

        $call->forceFill([
            'transcript' => $transcript->text,
            'transcript_language' => $transcript->language !== null ? mb_substr($transcript->language, 0, 10) : null,
            'transcript_status' => CallStep::Done,
            'processing_error' => null,
        ])->save();

        if ($transcript->text !== '' && $summarizer->isConfigured()) {
            SummarizeCall::dispatch($call->id);
        }
    }

    public function failed(Throwable $e): void
    {
        Call::query()->withoutGlobalScopes()->whereKey($this->callId)->update([
            'transcript_status' => CallStep::Failed->value,
            'processing_error' => mb_substr('Transcript: '.$e->getMessage(), 0, 500),
        ]);
    }
}
