<?php

namespace Tests\Feature;

use App\Models\Redemption;
use App\Models\Reward;
use App\Models\Tier;
use App\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp()
    {
        parent::setUp();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'api']);
        Role::firstOrCreate(['name' => 'merchant', 'guard_name' => 'api']);
        Role::firstOrCreate(['name' => 'customer', 'guard_name' => 'api']);
    }

    protected function createAdmin()
    {
        $admin = factory(User::class)->create();
        $admin->assignRole('admin');

        return $admin;
    }

    public function testAdminCanPerformRewardCrud()
    {
        $admin = $this->createAdmin();

        $created = $this->withHeaders($this->authHeadersFor($admin))
            ->postJson('/api/v1/admin/rewards', [
                'title' => 'VIP Gift Card',
                'description' => 'Store credit voucher.',
                'points_cost' => 1200,
                'stock_quantity' => 25,
                'valid_until' => Carbon::now()->addMonths(3)->toIso8601String(),
                'is_active' => true,
            ]);

        $created->assertStatus(201)
            ->assertHeader('X-Clacks-Overhead', 'GNU Terry Pratchett')
            ->assertJson([
                'data' => [
                    'title' => 'VIP Gift Card',
                    'points_cost' => 1200,
                    'stock_quantity' => 25,
                ],
            ]);

        $rewardId = $created->json('data.id');

        $updated = $this->withHeaders($this->authHeadersFor($admin))
            ->putJson('/api/v1/admin/rewards/' . $rewardId, [
                'points_cost' => 1000,
                'stock_quantity' => 50,
            ]);

        $updated->assertStatus(200)
            ->assertJson([
                'data' => [
                    'points_cost' => 1000,
                    'stock_quantity' => 50,
                ],
            ]);

        $listed = $this->withHeaders($this->authHeadersFor($admin))
            ->getJson('/api/v1/admin/rewards');
        $listed->assertStatus(200)->assertJsonCount(1, 'data');

        $deleted = $this->withHeaders($this->authHeadersFor($admin))
            ->deleteJson('/api/v1/admin/rewards/' . $rewardId);
        $deleted->assertStatus(204);

        $this->assertDatabaseMissing('rewards', ['id' => $rewardId]);
    }

    public function testDeletingRewardWithRedemptionsDeactivatesInstead()
    {
        $admin = $this->createAdmin();
        $reward = factory(Reward::class)->create(['is_active' => true]);
        factory(Redemption::class)->create(['reward_id' => $reward->id]);

        $response = $this->withHeaders($this->authHeadersFor($admin))
            ->deleteJson('/api/v1/admin/rewards/' . $reward->id);

        $response->assertStatus(200);
        $this->assertFalse($reward->fresh()->is_active);
    }

    public function testAdminCanPerformTierCrud()
    {
        $admin = $this->createAdmin();

        $created = $this->withHeaders($this->authHeadersFor($admin))
            ->postJson('/api/v1/admin/tiers', [
                'name' => 'Platinum',
                'min_points' => 15000,
                'multiplier' => 2.00,
                'perks' => 'Double earning rate and VIP events.',
            ]);

        $created->assertStatus(201)
            ->assertJson([
                'data' => [
                    'name' => 'Platinum',
                    'min_points' => 15000,
                    'multiplier' => 2.0,
                ],
            ]);

        $tierId = $created->json('data.id');

        $updated = $this->withHeaders($this->authHeadersFor($admin))
            ->putJson('/api/v1/admin/tiers/' . $tierId, [
                'min_points' => 12000,
                'multiplier' => 1.75,
            ]);

        $updated->assertStatus(200)
            ->assertJson([
                'data' => [
                    'min_points' => 12000,
                    'multiplier' => 1.75,
                ],
            ]);

        $deleted = $this->withHeaders($this->authHeadersFor($admin))
            ->deleteJson('/api/v1/admin/tiers/' . $tierId);
        $deleted->assertStatus(204);

        $this->assertDatabaseMissing('tiers', ['id' => $tierId]);
    }

    public function testNonAdminCannotAccessAdminEndpoints()
    {
        $merchant = factory(User::class)->create();
        $merchant->assignRole('merchant');

        $response = $this->withHeaders($this->authHeadersFor($merchant))
            ->postJson('/api/v1/admin/tiers', [
                'name' => 'Unauthorized Tier',
                'min_points' => 500,
                'multiplier' => 1.1,
            ]);

        $response->assertStatus(403);
    }
}
