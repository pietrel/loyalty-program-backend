<?php

use App\Models\Redemption;
use App\Models\Reward;
use App\User;
use Carbon\Carbon;
use Faker\Generator as Faker;
use Illuminate\Support\Str;

$factory->define(Redemption::class, function (Faker $faker) {
    return [
        'user_id' => function () {
            return factory(User::class)->create()->id;
        },
        'reward_id' => function () {
            return factory(Reward::class)->create()->id;
        },
        'points_spent' => 500,
        'voucher_code' => 'VCH-' . strtoupper(Str::random(10)),
        'status' => Redemption::STATUS_PENDING,
        'expires_at' => Carbon::now()->addDays(30),
        'used_at' => null,
        'verified_by' => null,
    ];
});
