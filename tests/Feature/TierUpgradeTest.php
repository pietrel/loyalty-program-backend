<?php

namespace Tests\Feature;

use App\Models\Tier;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TierUpgradeTest extends TestCase
{
    use RefreshDatabase;

    public function testUserTierAutomaticallyUpgradesWhenPointsThresholdReached()
    {
        $bronze = factory(Tier::class)->create([
            'name' => 'Bronze',
            'min_points' => 0,
            'multiplier' => 1.00,
        ]);

        $silver = factory(Tier::class)->create([
            'name' => 'Silver',
            'min_points' => 1000,
            'multiplier' => 1.25,
        ]);

        $gold = factory(Tier::class)->create([
            'name' => 'Gold',
            'min_points' => 5000,
            'multiplier' => 1.50,
        ]);

        $user = factory(User::class)->create([
            'tier_id' => $bronze->id,
            'points_balance' => 0,
        ]);

        $first = $this->withHeaders($this->authHeadersFor($user))
            ->postJson('/api/v1/points/receipts', [
                'spend_amount' => 120.00,
                'reference_id' => 'RCP-UP-1',
            ]);

        $first->assertStatus(201)
            ->assertJson([
                'points_balance' => 1200,
                'tier' => ['id' => $silver->id, 'name' => 'Silver'],
            ]);

        $this->assertSame($silver->id, (int) $user->fresh()->tier_id);

        $second = $this->withHeaders($this->authHeadersFor($user))
            ->postJson('/api/v1/points/receipts', [
                'spend_amount' => 320.00,
                'reference_id' => 'RCP-UP-2',
            ]);

        $second->assertStatus(201)
            ->assertJson([
                'points_balance' => 5200,
                'tier' => ['id' => $gold->id, 'name' => 'Gold'],
            ]);

        $this->assertSame($gold->id, (int) $user->fresh()->tier_id);
    }

    public function testTiersEndpointReturnsOrderedTiers()
    {
        factory(Tier::class)->create(['name' => 'Gold', 'min_points' => 5000, 'multiplier' => 1.50]);
        factory(Tier::class)->create(['name' => 'Bronze', 'min_points' => 0, 'multiplier' => 1.00]);
        factory(Tier::class)->create(['name' => 'Silver', 'min_points' => 1000, 'multiplier' => 1.25]);

        $response = $this->getJson('/api/v1/tiers');

        $response->assertStatus(200)
            ->assertHeader('X-Clacks-Overhead', 'GNU Terry Pratchett');

        $names = array_column($response->json('data'), 'name');
        $this->assertSame(['Bronze', 'Silver', 'Gold'], $names);
    }

    public function testRedeemingPointsDoesNotDowngradeLoyaltyTier()
    {
        $bronze = factory(Tier::class)->create(['name' => 'Bronze', 'min_points' => 0, 'multiplier' => 1.00]);
        $silver = factory(Tier::class)->create(['name' => 'Silver', 'min_points' => 1000, 'multiplier' => 1.25]);
        $reward = factory(\App\Models\Reward::class)->create(['points_cost' => 800, 'stock_quantity' => 5]);

        $user = factory(User::class)->create(['tier_id' => $bronze->id, 'points_balance' => 0]);

        $this->withHeaders($this->authHeadersFor($user))
            ->postJson('/api/v1/points/receipts', [
                'spend_amount' => 120.00,
                'reference_id' => 'RCP-KEEP-TIER',
            ])->assertStatus(201);

        $this->assertSame($silver->id, (int) $user->fresh()->tier_id);

        $this->withHeaders($this->authHeadersFor($user))
            ->postJson('/api/v1/rewards/' . $reward->id . '/redeem')
            ->assertStatus(201);

        $this->assertSame(400, $user->fresh()->points_balance);
        $this->assertSame($silver->id, (int) $user->fresh()->tier_id);
    }
}
