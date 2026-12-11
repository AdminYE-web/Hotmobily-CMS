<?php

$geminiKey = env('GEMINI_API_KEY');
$layoutProvider = env('LAYOUT_ASSISTANT_PROVIDER') ?: ($geminiKey ? 'gemini' : 'openai');

return [

    'layout_assistant' => [
        'provider' => $layoutProvider,
        'key' => match ($layoutProvider) {
            'gemini' => $geminiKey,
            'openai' => env('OPENAI_API_KEY'),
            default => null,
        },
        'model' => $layoutProvider === 'gemini'
            ? env('GEMINI_MODEL', 'gemini-3.5-flash-lite')
            : env('LAYOUT_ASSISTANT_MODEL', 'gpt-5-mini'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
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

];
