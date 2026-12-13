<?php

namespace App\Telephony\Ai;

use RuntimeException;

/**
 * Turns call recordings into text. Transcription of a long call takes a while,
 * so it is started once and then checked until it is ready.
 */
interface Transcriber
{
    /** Whether an API key is set. Without one, calls are recorded but not transcribed. */
    public function isConfigured(): bool;

    /**
     * Send a recording off to be transcribed. Returns the job id to check on.
     *
     * @param  string  $audio  the recording's bytes
     *
     * @throws RuntimeException
     */
    public function start(string $audio, string $fileName): string;

    /**
     * The finished transcript, or null while it is still being worked on.
     *
     * @throws RuntimeException when the job failed
     */
    public function check(string $jobId): ?Transcript;
}
