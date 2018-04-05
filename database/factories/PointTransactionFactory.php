<?php

use App\Models\PointTransaction;
use App\User;
use Carbon\Carbon;
use Faker\Generator as Faker;

$factory->define(PointTransaction::class, function (Faker $faker) {
    return [
        'user_id' => function () {
            return factory(User::class)->create()->id;
        },
        'type' => PointTransaction::TYPE_EARN,
        'amount' => $faker->numberBetween(10, 500),
        'description' => $faker->sentence(4),
        'reference_id' => 'TX-' . strtoupper($faker->bothify('??######')),
        'expires_at' => Carbon::now()->addDays(365),
    ];
});
