<?php

use App\Models\Tier;
use App\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UsersTableSeeder extends Seeder
{
    public function run()
    {
        $bronze = Tier::where('name', 'Bronze')->first();

        $admin = User::firstOrCreate(
            ['email' => 'admin@loyalty.local'],
            [
                'name' => 'System Admin',
                'password' => Hash::make('password'),
                'phone' => '+15550000001',
                'tier_id' => $bronze ? $bronze->id : null,
            ]
        );
        $admin->syncRoles(['admin']);

        $merchant = User::firstOrCreate(
            ['email' => 'merchant@loyalty.local'],
            [
                'name' => 'Store Merchant',
                'password' => Hash::make('password'),
                'phone' => '+15550000002',
                'tier_id' => $bronze ? $bronze->id : null,
            ]
        );
        $merchant->syncRoles(['merchant']);

        $customer = User::firstOrCreate(
            ['email' => 'customer@loyalty.local'],
            [
                'name' => 'Sample Customer',
                'password' => Hash::make('password'),
                'phone' => '+15550000003',
                'tier_id' => $bronze ? $bronze->id : null,
            ]
        );
        $customer->syncRoles(['customer']);
    }
}
