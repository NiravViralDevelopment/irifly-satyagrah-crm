<?php

namespace App\Jobs\Telephony;

use App\Enums\CallStep;
use App\Models\Call;
use App\Telephony\Ai\Transcriber;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** Send a stored recording to speech-to-text, then check back until the transcript is ready. */
class TranscribeCall implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public function __construct(public int $callId) {}

    public function handle(Transcriber $transcriber): void
    {
        $call = Call::query()->withoutGlobalScopes()->find($this->callId);

        if ($call === null || ! $call->hasRecording() || $call->transcript_status === CallStep::Done) {
            return;
        }

        $audio = Storage::disk(StoreCallRecording::DISK)->get((string) $call->recording_path);

        if ($audio === null) {
            $call->forceFill(['transcript_status' => CallStep::Failed, 'processing_error' => 'The recording file is missing.'])->save();

            return;
        }

        $jobId = $transcriber->start($audio, "call-{$call->id}.mp3");
        $call->forceFill(['transcript_job_id' => $jobId, 'transcript_status' => CallStep::Processing, 'processing_error' => null])->save();

        CheckTranscription::dispatch($call->id)->delay(now()->addSeconds(CheckTranscription::WAIT_SECONDS));
    }

    public function failed(Throwable $e): void
    {
        Call::query()->withoutGlobalScopes()->whereKey($this->callId)->update([
            'transcript_status' => CallStep::Failed->value,
            'processing_error' => mb_substr('Transcript: '.$e->getMessage(), 0, 500),
        ]);
    }
}
