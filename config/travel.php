<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Commercial Director Email
    |--------------------------------------------------------------------------
    |
    | Used as the default mailbox for Microsoft 365 SMTP and as a fallback
    | recipient when sending commercial-director ticket notifications by email.
    |
    */
    'commercial_director_email' => env('COMMERCIAL_DIRECTOR_EMAIL', 'Henokp@eeigconstruction.com'),
    'ios_app_url' => env('IOS_APP_URL'),
    'mobile_inactivity_minutes' => (int) env('MOBILE_APP_INACTIVITY_MINUTES', 2),
    'mobile_app' => [
        'android_version' => env('MOBILE_APP_ANDROID_VERSION', '1.1.0'),
        'android_build' => (int) env('MOBILE_APP_ANDROID_BUILD', 4),
        'ios_version' => env('MOBILE_APP_IOS_VERSION', '1.0.0'),
        'ios_build' => (int) env('MOBILE_APP_IOS_BUILD', 2),
        'force_update' => filter_var(env('MOBILE_APP_FORCE_UPDATE', false), FILTER_VALIDATE_BOOLEAN),
        'release_notes' => env(
            'MOBILE_APP_RELEASE_NOTES',
            'Animated EEC splash screen, sliding navigation bar, Commercial Director pending count & project report, Change Password in Profile, cleaner KPI cards, and inactivity sign-out popup.'
        ),
    ],
];
