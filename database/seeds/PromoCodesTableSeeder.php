<?php

use App\Models\PromoCode;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class PromoCodesTableSeeder extends Seeder
{
    public function run()
    {
        $codes = [
            [
                'code' => 'WELCOME100',
                'points' => 100,
                'max_uses' => 1000,
                'valid_until' => Carbon::now()->addMonths(6),
                'is_active' => true,
            ],
            [
                'code' => 'BONUS50',
                'points' => 50,
                'max_uses' => 500,
                'valid_until' => Carbon::now()->addMonths(3),
                'is_active' => true,
            ],
        ];

        foreach ($codes as $code) {
            PromoCode::updateOrCreate(['code' => $code['code']], $code);
        }
    }
}
