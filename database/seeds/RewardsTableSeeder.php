<?php

use App\Models\Reward;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class RewardsTableSeeder extends Seeder
{
    public function run()
    {
        $rewards = [
            [
                'title' => 'Free Artisanal Coffee',
                'description' => 'Redeemable for any regular handcrafted coffee beverage.',
                'points_cost' => 250,
                'stock_quantity' => 200,
                'valid_until' => Carbon::now()->addMonths(6),
                'is_active' => true,
            ],
            [
                'title' => '10% Discount Voucher',
                'description' => 'Apply 10% off your next in-store purchase.',
                'points_cost' => 500,
                'stock_quantity' => 150,
                'valid_until' => Carbon::now()->addMonths(6),
                'is_active' => true,
            ],
            [
                'title' => 'Reusable Insulated Tumbler',
                'description' => 'Branded stainless steel tumbler for hot or cold drinks.',
                'points_cost' => 1500,
                'stock_quantity' => 40,
                'valid_until' => Carbon::now()->addMonths(12),
                'is_active' => true,
            ],
        ];

        foreach ($rewards as $reward) {
            Reward::updateOrCreate(['title' => $reward['title']], $reward);
        }
    }
}
