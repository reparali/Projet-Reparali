<?php
return [
  'premium_price_label' => env('REPARALI_PREMIUM_PRICE_LABEL','4,99 €'),
  'android_apk_url' => env('REPARALI_ANDROID_APK_URL'),
  'stripe' => [
    'secret' => env('REPARALI_STRIPE_SECRET'),
    'price_id' => env('REPARALI_STRIPE_PRICE_ID'),
    'webhook_secret' => env('REPARALI_STRIPE_WEBHOOK_SECRET'),
  ],
];
