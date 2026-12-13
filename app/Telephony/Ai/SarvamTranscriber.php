<?php

namespace App\Telephony\Ai;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Sarvam AI (sarvam.ai) batch speech-to-text, which handles recordings up to
 * two hours and Indian languages, including Hindi-English mixed speech.
 * The real-time endpoint stops at 30 seconds, so calls always go through a job:
 * create it, upload the file to the link it gives, start it, then check its
 * status and download the result.
 */
final class SarvamTranscriber implements Transcriber
{
    public function isConfigured(): bool
    {
        return filled(config('services.sarvam.key'));
    }

    public function start(string $audio, string $fileName): string
    {
        $job = $this->api()->post('/speech-to-text/job/v1', [
            'job_parameters' => [
                'model' => config('services.sarvam.model'),
                'mode' => config('services.sarvam.mode'),
                'language_code' => 'unknown',
                'with_diarization' => true,
                'num_speakers' => 2,
            ],
        ]);
        $jobId = $this->field($job, 'job_id', 'start a transcription job');

        $links = $this->api()->post('/speech-to-text/job/v1/upload-files', ['job_id' => $jobId, 'files' => [$fileName]]);
        $uploadUrl = $this->check200($links, 'get an upload link')->json("upload_urls.{$fileName}.file_url");

        if (! is_string($uploadUrl) || $uploadUrl === '') {
            throw new RuntimeException('Sarvam AI gave no upload link for the recording.');
        }

        // The link is a signed Azure Blob Storage address.
        $upload = Http::timeout(300)
            ->withHeaders(['x-ms-blob-type' => 'BlockBlob'])
            ->withBody($audio, 'audio/mpeg')
            ->put($uploadUrl);

        if (! $upload->successful()) {
            throw new RuntimeException("The recording could not be uploaded to Sarvam AI (HTTP {$upload->status()}).");
        }

        $this->check200($this->api()->post("/speech-to-text/job/v1/{$jobId}/start"), 'start the transcription');

        return $jobId;
    }

    public function check(string $jobId): ?Transcript
    {
        $status = $this->check200($this->api()->get("/speech-to-text/job/v1/{$jobId}/status"), 'check the transcription');
        $state = (string) $status->json('job_state');

        if ($state === 'Failed') {
            $reason = $status->json('error_message') ?: $status->json('job_details.0.error_message');

            throw new RuntimeException('Sarvam AI could not transcribe the call'.(is_string($reason) && $reason !== '' ? ": {$reason}" : '.'));
        }

        if ($state !== 'Completed') {
            return null;
        }

        $files = [];

        foreach ((array) $status->json('job_details', []) as $detail) {
            foreach ((array) ($detail['outputs'] ?? []) as $output) {
                if (is_string($output['file_name'] ?? null)) {
                    $files[] = $output['file_name'];
                }
            }
        }

        if ($files === []) {
            throw new RuntimeException('Sarvam AI finished without a transcript.');
        }

        $links = $this->check200($this->api()->post('/speech-to-text/job/v1/download-files', ['job_id' => $jobId, 'files' => $files]), 'download the transcript');
        $lines = [];
        $language = null;

        foreach ($files as $file) {
            $url = $links->json("download_urls.{$file}.file_url");

            if (! is_string($url)) {
                continue;
            }

            $result = Http::timeout(60)->get($url);

            if (! $result->successful()) {
                throw new RuntimeException("The transcript could not be downloaded (HTTP {$result->status()}).");
            }

            $language ??= is_string($result->json('language_code')) ? $result->json('language_code') : null;
            $lines = [...$lines, ...self::lines((array) $result->json())];
        }

        $text = trim(implode("\n", $lines));

        return $text === '' ? new Transcript('', $language) : new Transcript($text, $language);
    }

    /**
     * One line per speaker turn when the speakers were told apart, otherwise the plain text.
     *
     * @param  array<mixed>  $output
     * @return list<string>
     */
    public static function lines(array $output): array
    {
        $entries = $output['diarized_transcript']['entries'] ?? null;

        if (is_array($entries) && $entries !== []) {
            $lines = [];
            $previous = null;

            foreach ($entries as $entry) {
                $text = trim((string) ($entry['transcript'] ?? ''));

                if ($text === '') {
                    continue;
                }

                $speaker = 'Speaker '.((int) ($entry['speaker_id'] ?? 0) + 1);

                // Join consecutive pieces from the same speaker into one turn.
                if ($previous === $speaker && $lines !== []) {
                    $lines[count($lines) - 1] .= ' '.$text;
                } else {
                    $lines[] = "{$speaker}: {$text}";
                }

                $previous = $speaker;
            }

            return $lines;
        }

        $text = trim((string) ($output['transcript'] ?? ''));

        return $text === '' ? [] : [$text];
    }

    private function api(): PendingRequest
    {
        return Http::baseUrl((string) config('services.sarvam.url'))
            ->withHeaders(['api-subscription-key' => (string) config('services.sarvam.key')])
            ->acceptJson()
            ->asJson()
            ->timeout(60);
    }

    private function check200(Response $response, string $what): Response
    {
        if (! $response->successful()) {
            $reason = $response->json('error.message');

            throw new RuntimeException("Sarvam AI could not {$what} (HTTP {$response->status()})".(is_string($reason) ? ": {$reason}" : '.'));
        }

        return $response;
    }

    private function field(Response $response, string $key, string $what): string
    {
        $value = $this->check200($response, $what)->json($key);

        if (! is_string($value) || $value === '') {
            throw new RuntimeException("Sarvam AI could not {$what}.");
        }

        return $value;
    }
}
