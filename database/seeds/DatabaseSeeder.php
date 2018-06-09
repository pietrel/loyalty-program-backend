<?php

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $this->call(RolesTableSeeder::class);
        $this->call(TiersTableSeeder::class);
        $this->call(UsersTableSeeder::class);
        $this->call(PromoCodesTableSeeder::class);
        $this->call(RewardsTableSeeder::class);
    }
}
