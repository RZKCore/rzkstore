<?php

return [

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

    'rzkstore' => [
        'repository' => env('RZKSTORE_GITHUB_REPOSITORY', 'RZKCore/rzkstore'),
        'update_channel' => env('RZKSTORE_UPDATE_CHANNEL', 'stable'),
        'updater_enabled' => env('RZKSTORE_UPDATER_ENABLED', false),
        'token' => env('RZKSTORE_GITHUB_TOKEN'),
        'public_key' => env('RZKSTORE_RELEASE_SIGNING_PUBLIC_KEY', 'c8zVIQTPiOJGltVTiTeEiUBfxctrdsufGZmXNVfPNGg='),
        'version' => env('RZKSTORE_VERSION', '0.1.0-dev'),
        'companion_repository' => env('RZKSTORE_COMPANION_GITHUB_REPOSITORY', 'RZKCore/dooplay_by_rzkcore'),
        'companion_token' => env('RZKSTORE_COMPANION_GITHUB_TOKEN', env('RZKSTORE_GITHUB_TOKEN')),
    ],

];
