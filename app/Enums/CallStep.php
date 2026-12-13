<?php

namespace App\Enums;

/** Progress of the background work on a call: saving its recording, transcribing it. */
enum CallStep: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Done = 'done';
    case Failed = 'failed';
    case Skipped = 'skipped';
}
