<?php

namespace App\Telephony\Ai;

use App\Enums\VisitInterest;

final readonly class CallSummary
{
    /**
     * @param  list<string>  $keyPoints
     */
    public function __construct(
        public string $summary,
        public array $keyPoints,
        public ?VisitInterest $interest,
        public ?string $nextStep,
    ) {}
}
