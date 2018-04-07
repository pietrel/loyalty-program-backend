<?php

return [
    'points_per_currency_unit' => (int) env('LOYALTY_POINTS_PER_UNIT', 10),
    'check_in_points' => (int) env('LOYALTY_CHECK_IN_POINTS', 25),
    'referral_referrer_bonus' => (int) env('LOYALTY_REFERRAL_REFERRER_BONUS', 200),
    'referral_referee_bonus' => (int) env('LOYALTY_REFERRAL_REFEREE_BONUS', 100),
    'points_expiration_days' => (int) env('LOYALTY_POINTS_EXPIRATION_DAYS', 365),
    'voucher_expiration_days' => (int) env('LOYALTY_VOUCHER_EXPIRATION_DAYS', 30),
    'tier_webhook_url' => env('LOYALTY_TIER_WEBHOOK_URL', null),
];
