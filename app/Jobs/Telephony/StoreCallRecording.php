<?php

namespace App\Jobs\Telephony;

use App\Enums\CallStep;
use App\Models\Call;
use App\Models\TelephonySetting;
use App\Telephony\Ai\Transcriber;
use App\Telephony\TelephonyManager;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Copy a call's recording from the provider to our private disk, so it plays
 * inside the CRM (only for people who may see the call) and stays after the
 * provider's own copy expires. Then hand it on for transcription.
 */
class StoreCallRecording implements ShouldQueue
{
    use Queueable;

    public const DISK = 'local';

    public int $tries = 4;

    /** @var list<int> Seconds between attempts: providers can take a minute to publish a recording. */
    public array $backoff = [60, 180, 600];

    public function __construct(public int $callId) {}

    public function handle(TelephonyManager $telephony, Transcriber $transcriber): void
    {
        $call = Call::query()->withoutGlobalScopes()->find($this->callId);

        if ($call === null || $call->recording_url === null || $call->hasRecording()) {
            return;
        }

        $settings = TelephonySetting::forCompany($call->company_id);
        $audio = $telephony->provider($call->provider)->downloadRecording($settings, $call->recording_url);
        $path = "calls/{$call->company_id}/{$call->id}-".Str::random(20).'.mp3';
        Storage::disk(self::DISK)->put($path, $audio);

        $transcribe = $settings->transcribe_calls && $transcriber->isConfigured() && ($call->talk_seconds ?? 0) >= 5;

        $call->forceFill([
            'recording_path' => $path,
            'recording_status' => CallStep::Done,
            'transcript_status' => $transcribe ? CallStep::Pending : CallStep::Skipped,
            'processing_error' => null,
        ])->save();

        if ($transcribe) {
            TranscribeCall::dispatch($call->id);
        }
    }

    public function failed(Throwable $e): void
    {
        Call::query()->withoutGlobalScopes()->whereKey($this->callId)->update([
            'recording_status' => CallStep::Failed->value,
            'processing_error' => mb_substr('Recording: '.$e->getMessage(), 0, 500),
        ]);
    }
}
