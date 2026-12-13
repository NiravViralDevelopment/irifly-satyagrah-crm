<?php

namespace App\Ai;

/** What to do next with a lead, why, and a message ready to send them. */
final readonly class NextStepSuggestion
{
    public function __construct(
        public string $step,
        public string $why,
        /** A short WhatsApp message to the customer, or null when a message would not help. */
        public ?string $message = null,
    ) {}
}
