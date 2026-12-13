<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Call transcripts (cloud telephony). Batch speech-to-text, for recordings longer than 30 seconds.
    'sarvam' => [
        'key' => env('SARVAM_API_KEY'),
        'url' => env('SARVAM_API_URL', 'https://api.sarvam.ai'),
        'model' => env('SARVAM_STT_MODEL', 'saaras:v4'),
        // transcribe keeps the call's own language; codemix suits Hindi-English calls; translate gives English.
        'mode' => env('SARVAM_STT_MODE', 'transcribe'),
    ],

    // Call summaries (cloud telephony).
    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-opus-5-5'),
    ],

];
