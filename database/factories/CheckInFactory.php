<?php

use App\Models\CheckIn;
use App\User;
use Carbon\Carbon;
use Faker\Generator as Faker;

$factory->define(CheckIn::class, function (Faker $faker) {
    return [
        'user_id' => function () {
            return factory(User::class)->create()->id;
        },
        'location_code' => 'STORE-' . $faker->numberBetween(100, 999),
        'checked_in_at' => Carbon::now(),
    ];
});
