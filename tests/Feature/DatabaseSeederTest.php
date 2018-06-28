<?php

namespace Tests\Feature;

use App\Models\PromoCode;
use App\Models\Reward;
use App\Models\Tier;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function testDatabaseSeederPopulatesDefaultRecords()
    {
        $this->seed(\DatabaseSeeder::class);

        $this->assertSame(3, Role::count());
        $this->assertSame(3, Tier::count());
        $this->assertSame(3, User::count());
        $this->assertSame(2, PromoCode::count());
        $this->assertSame(3, Reward::count());

        $admin = User::where('email', 'admin@loyalty.local')->first();
        $merchant = User::where('email', 'merchant@loyalty.local')->first();

        $this->assertTrue($admin->hasRole('admin'));
        $this->assertTrue($merchant->hasRole('merchant'));
    }
}
