<?php

declare(strict_types=1);

return [
    'app_id' => env('WOOVI_APP_ID'),
    'base_url' => env('WOOVI_BASE_URL', 'https://api.woovi-sandbox.com'),
    'webhook_public_key' => env('WOOVI_WEBHOOK_PUBLIC_KEY'),
    'webhook_hmac_secret' => env('WOOVI_WEBHOOK_HMAC_SECRET'),
    'expires_in_seconds' => (int) env('WOOVI_EXPIRES_IN_SECONDS', 259200),
];
