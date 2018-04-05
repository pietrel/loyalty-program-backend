<?php

use App\Models\Tier;
use Faker\Generator as Faker;

$factory->define(Tier::class, function (Faker $faker) {
    return [
        'name' => $faker->unique()->word,
        'min_points' => 0,
        'multiplier' => 1.00,
        'perks' => $faker->sentence,
    ];
});
