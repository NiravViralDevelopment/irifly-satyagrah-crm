<?php

namespace App\Ai;

use App\Models\Lead;
use RuntimeException;

/**
 * Suggests what a salesperson should do next with a lead, from everything the
 * CRM knows about it. Claude is the one implementation; tests swap in a fake.
 */
interface NextStepAdvisor
{
    /** Whether the service has its API key, so suggestions can be asked for. */
    public function isConfigured(): bool;

    /**
     * @throws RuntimeException with a message that can be shown to the salesperson
     */
    public function suggest(Lead $lead): NextStepSuggestion;
}
