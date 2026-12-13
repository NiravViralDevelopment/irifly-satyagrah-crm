<?php

namespace App\Telephony\Ai;

final readonly class Transcript
{
    public function __construct(
        /** The whole call, one speaker turn per line ("Speaker 1: ..."). */
        public string $text,
        /** As detected, e.g. "hi-IN", or null. */
        public ?string $language = null,
    ) {}
}
