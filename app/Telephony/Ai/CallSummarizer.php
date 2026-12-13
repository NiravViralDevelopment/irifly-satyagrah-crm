<?php

namespace App\Telephony\Ai;

use App\Models\Call;
use RuntimeException;

/** Writes a short summary of a transcribed call for the sales team. */
interface CallSummarizer
{
    /** Whether an API key is set. Without one, transcripts are kept but not summarised. */
    public function isConfigured(): bool;

    /**
     * @throws RuntimeException when no summary could be written
     */
    public function summarize(Call $call): CallSummary;
}
