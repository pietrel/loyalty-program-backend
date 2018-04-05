<?php

use App\Models\PromoCode;
use Carbon\Carbon;
use Faker\Generator as Faker;

$factory->define(PromoCode::class, function (Faker $faker) {
    return [
        'code' => strtoupper($faker->unique()->bothify('PROMO####')),
        'points' => $faker->numberBetween(50, 300),
        'max_uses' => 100,
        'uses_count' => 0,
        'valid_until' => Carbon::now()->addDays(30),
        'is_active' => true,
    ];
});
