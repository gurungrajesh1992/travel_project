<?php

/*
|--------------------------------------------------------------------------
| Admin notifications (requirement §3.6 / §13)
|--------------------------------------------------------------------------
|
| Every event always creates an in-app notification (bell icon) for each
| admin/staff user. On top of that, each external channel below can be
| switched on independently via .env; a channel with missing credentials is
| silently skipped, so the app works with none, some, or all of them set up.
|
*/

return [

    'telegram' => [
        'enabled' => env('NOTIFY_TELEGRAM_ENABLED', false),
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        // Comma-separated chat ids: a private chat, a group (negative id) or a channel.
        'chat_ids' => env('TELEGRAM_CHAT_IDS'),
    ],

    'whatsapp' => [
        'enabled' => env('NOTIFY_WHATSAPP_ENABLED', false),
        // WhatsApp Business Cloud API (Meta).
        'access_token' => env('WHATSAPP_ACCESS_TOKEN'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        // Comma-separated recipient numbers, international format, digits only (e.g. 9779812345678).
        'recipients' => env('WHATSAPP_RECIPIENTS'),
        // Business-initiated messages outside the 24h window must use an approved template
        // with ONE body variable ({{1}}). Leave empty to send plain text (works inside the 24h window / test number).
        'template' => env('WHATSAPP_TEMPLATE'),
        'template_language' => env('WHATSAPP_TEMPLATE_LANGUAGE', 'en'),
        'api_version' => env('WHATSAPP_API_VERSION', 'v21.0'),
    ],

    'firebase' => [
        'enabled' => env('NOTIFY_FIREBASE_ENABLED', false),
        'project_id' => env('FIREBASE_PROJECT_ID'),
        // Path (inside the container) to the service-account JSON.
        'credentials' => env('FIREBASE_CREDENTIALS', 'storage/app/firebase-service-account.json'),
        // Web app config + VAPID key, used by the admin panel to register browsers for push.
        'web' => [
            'apiKey' => env('FIREBASE_WEB_API_KEY'),
            'authDomain' => env('FIREBASE_WEB_AUTH_DOMAIN'),
            'projectId' => env('FIREBASE_PROJECT_ID'),
            'messagingSenderId' => env('FIREBASE_WEB_MESSAGING_SENDER_ID'),
            'appId' => env('FIREBASE_WEB_APP_ID'),
        ],
        'vapid_key' => env('FIREBASE_WEB_VAPID_KEY'),
    ],

    // Upcoming-trip reminders: notify this many days before a departure.
    'upcoming_trip_days' => array_map('intval', array_filter(explode(',', env('NOTIFY_UPCOMING_TRIP_DAYS', '7,1')))),

];
