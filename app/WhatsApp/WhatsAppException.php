<?php

namespace App\WhatsApp;

use RuntimeException;

/** A provider refused or failed to send; the message is shown to the user. */
class WhatsAppException extends RuntimeException {}
