<?php

use App\Models\Reward;
use Carbon\Carbon;
use Faker\Generator as Faker;

$factory->define(Reward::class, function (Faker $faker) {
    return [
        'title' => $faker->words(3, true),
        'description' => $faker->sentence,
        'points_cost' => $faker->numberBetween(100, 2000),
        'stock_quantity' => $faker->numberBetween(5, 50),
        'valid_until' => Carbon::now()->addDays(60),
        'is_active' => true,
    ];
});
