<?php

namespace App\Telephony;

use RuntimeException;

/** The provider refused or could not be reached. The message is safe to show the user. */
final class TelephonyException extends RuntimeException {}
