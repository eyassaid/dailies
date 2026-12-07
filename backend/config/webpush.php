<?php

/*
| Web Push (browser notifications) — VAPID keys identify this server to the browsers' push services.
| Generate a pair once with `php artisan webpush:vapid` and put it in .env. Without keys, reminders
| still appear in the in-app list; only the phone/desktop notification is skipped.
*/

return [
    'vapid' => [
        // A mailto: address or the site's https:// URL: push services contact it if something goes wrong
        'subject' => env('VAPID_SUBJECT') ?: 'mailto:'.env('MAIL_FROM_ADDRESS', 'hello@example.com'),
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
    ],

    // How long (seconds) a push service keeps trying to deliver a notification to an offline device
    'ttl' => (int) env('WEBPUSH_TTL', 4 * 3600),
];
