<?php

use App\Models\Tier;
use Illuminate\Database\Seeder;

class TiersTableSeeder extends Seeder
{
    public function run()
    {
        $tiers = [
            [
                'name' => 'Bronze',
                'min_points' => 0,
                'multiplier' => 1.00,
                'perks' => 'Standard point earning rate and access to base rewards.',
            ],
            [
                'name' => 'Silver',
                'min_points' => 1000,
                'multiplier' => 1.25,
                'perks' => '25% bonus earning multiplier and early access to seasonal rewards.',
            ],
            [
                'name' => 'Gold',
                'min_points' => 5000,
                'multiplier' => 1.50,
                'perks' => '50% bonus earning multiplier, priority support, and exclusive rewards.',
            ],
        ];

        foreach ($tiers as $tier) {
            Tier::updateOrCreate(['name' => $tier['name']], $tier);
        }
    }
}
