<?php
return [
    'enabled' => env('GOOGLE_PLACES_ENABLED', false),
    'key' => env('GOOGLE_PLACES_API_KEY', ''),
    'daily_limit' => env('GOOGLE_PLACES_DAILY_LIMIT', 90),
    'host' => env('REPARALI_LOCAL_HOST', '192.168.1.12'),
];
