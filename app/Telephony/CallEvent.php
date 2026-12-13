<?php

namespace App\Telephony;

use App\Enums\CallDirection;
use App\Enums\CallStatus;
use Carbon\CarbonInterface;

/**
 * What a provider's webhook told us about a call, in the CRM's own terms.
 * Fields the provider did not send are null.
 */
final readonly class CallEvent
{
    public function __construct(
        public string $providerCallId,
        public CallDirection $direction,
        public CallStatus $status,
        public ?string $customerNumber = null,
        public ?string $agentNumber = null,
        public ?CarbonInterface $startedAt = null,
        public ?CarbonInterface $endedAt = null,
        public ?int $durationSeconds = null,
        public ?int $talkSeconds = null,
        public ?string $recordingUrl = null,
        /** Our own call id, when we started the call and the provider echoes it back. */
        public ?int $callId = null,
        /** The company number (ExoPhone) the customer dialled, on incoming calls. */
        public ?string $lineNumber = null,
    ) {}
}
