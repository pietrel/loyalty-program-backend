<?php

namespace Tests\Feature;

use App\Models\PromoCode;
use App\Models\Tier;
use App\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PointsEarningTest extends TestCase
{
    use RefreshDatabase;

    public function testCustomerEarnsPointsFromReceiptUsingTierMultiplier()
    {
        $silver = factory(Tier::class)->create([
            'name' => 'Silver',
            'min_points' => 0,
            'multiplier' => 1.25,
        ]);

        $user = factory(User::class)->create(['tier_id' => $silver->id]);

        $response = $this->withHeaders($this->authHeadersFor($user))
            ->postJson('/api/v1/points/receipts', [
                'spend_amount' => 40.00,
                'reference_id' => 'RCP-1001',
                'description' => 'Coffee and bakery purchase',
            ]);

        $response->assertStatus(201)
            ->assertHeader('X-Clacks-Overhead', 'GNU Terry Pratchett')
            ->assertJson([
                'transaction' => [
                    'type' => 'earn',
                    'amount' => 500,
                    'reference_id' => 'RCP-1001',
                ],
                'points_balance' => 500,
            ]);

        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $user->id,
            'type' => 'earn',
            'amount' => 500,
            'reference_id' => 'RCP-1001',
        ]);

        $duplicate = $this->withHeaders($this->authHeadersFor($user))
            ->postJson('/api/v1/points/receipts', [
                'spend_amount' => 40.00,
                'reference_id' => 'RCP-1001',
            ]);

        $duplicate->assertStatus(409)
            ->assertJson(['message' => 'Receipt has already been submitted.']);
    }

    public function testCustomerCanCheckInOncePerDay()
    {
        $user = factory(User::class)->create();

        $first = $this->withHeaders($this->authHeadersFor($user))
            ->postJson('/api/v1/points/check-ins', [
                'location_code' => 'STORE-042',
            ]);

        $first->assertStatus(201)
            ->assertJson([
                'check_in' => ['location_code' => 'STORE-042'],
                'transaction' => ['type' => 'earn', 'amount' => 25],
                'points_balance' => 25,
            ]);

        $second = $this->withHeaders($this->authHeadersFor($user))
            ->postJson('/api/v1/points/check-ins', [
                'location_code' => 'STORE-042',
            ]);

        $second->assertStatus(422)
            ->assertJson(['message' => 'User has already checked in today.']);
    }

    public function testCustomerCanRedeemPromoCodeOnce()
    {
        $user = factory(User::class)->create();

        $promo = factory(PromoCode::class)->create([
            'code' => 'LOYAL150',
            'points' => 150,
            'max_uses' => 5,
            'valid_until' => Carbon::now()->addDays(10),
        ]);

        $first = $this->withHeaders($this->authHeadersFor($user))
            ->postJson('/api/v1/points/promo-codes', [
                'code' => 'loyal150',
            ]);

        $first->assertStatus(201)
            ->assertJson([
                'transaction' => [
                    'type' => 'bonus',
                    'amount' => 150,
                    'reference_id' => 'PROMO-LOYAL150',
                ],
                'points_balance' => 150,
            ]);

        $this->assertSame(1, $promo->fresh()->uses_count);

        $second = $this->withHeaders($this->authHeadersFor($user))
            ->postJson('/api/v1/points/promo-codes', [
                'code' => 'LOYAL150',
            ]);

        $second->assertStatus(422)
            ->assertJson(['message' => 'Promo code has already been redeemed.']);
    }

    public function testExpiredPromoCodeIsRejected()
    {
        $user = factory(User::class)->create();

        factory(PromoCode::class)->create([
            'code' => 'EXPIRED50',
            'points' => 50,
            'valid_until' => Carbon::now()->subDay(),
        ]);

        $response = $this->withHeaders($this->authHeadersFor($user))
            ->postJson('/api/v1/points/promo-codes', [
                'code' => 'EXPIRED50',
            ]);

        $response->assertStatus(422);
    }

    public function testCustomerCanViewPaginatedTransactionHistory()
    {
        $user = factory(User::class)->create();

        $this->withHeaders($this->authHeadersFor($user))
            ->postJson('/api/v1/points/receipts', [
                'spend_amount' => 15.00,
                'reference_id' => 'RCP-A1',
            ]);

        $this->withHeaders($this->authHeadersFor($user))
            ->postJson('/api/v1/points/check-ins');

        $response = $this->withHeaders($this->authHeadersFor($user))
            ->getJson('/api/v1/points/transactions?per_page=10');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure(['data', 'links', 'meta']);

        $filtered = $this->withHeaders($this->authHeadersFor($user))
            ->getJson('/api/v1/points/transactions?type=bonus');

        $filtered->assertStatus(200)
            ->assertJsonCount(0, 'data');
    }
}
