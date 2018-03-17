<?php

use App\User;
use Faker\Generator as Faker;
use Illuminate\Support\Str;

$factory->define(User::class, function (Faker $faker) {
    return [
        'name' => $faker->name,
        'email' => $faker->unique()->safeEmail,
        'password' => '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm',
        'phone' => $faker->e164PhoneNumber,
        'referral_code' => strtoupper(Str::random(8)),
        'points_balance' => 0,
        'remember_token' => Str::random(10),
    ];
});
