<?php

namespace Tests\Feature;

use App\Models\Redemption;
use App\Models\Reward;
use App\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RewardRedemptionTest extends TestCase
{
    use RefreshDatabase;

    public function testCustomerCanRedeemRewardAndReceivesVoucher()
    {
        $user = factory(User::class)->create(['points_balance' => 600]);
        $reward = factory(Reward::class)->create([
            'title' => 'Free Latte',
            'points_cost' => 250,
            'stock_quantity' => 3,
        ]);

        $response = $this->withHeaders($this->authHeadersFor($user))
            ->postJson('/api/v1/rewards/' . $reward->id . '/redeem');

        $response->assertStatus(201)
            ->assertHeader('X-Clacks-Overhead', 'GNU Terry Pratchett')
            ->assertJson([
                'points_balance' => 350,
                'redemption' => [
                    'status' => 'pending',
                    'points_spent' => 250,
                ],
            ]);

        $voucherCode = $response->json('redemption.voucher_code');
        $this->assertNotEmpty($voucherCode);

        $this->assertSame(350, $user->fresh()->points_balance);
        $this->assertSame(2, $reward->fresh()->stock_quantity);

        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $user->id,
            'type' => 'redeem',
            'amount' => -250,
            'reference_id' => $voucherCode,
        ]);

        $this->assertDatabaseHas('redemptions', [
            'user_id' => $user->id,
            'reward_id' => $reward->id,
            'voucher_code' => $voucherCode,
            'status' => 'pending',
        ]);
    }

    public function testRedemptionFailsWhenInsufficientPoints()
    {
        $user = factory(User::class)->create(['points_balance' => 100]);
        $reward = factory(Reward::class)->create([
            'points_cost' => 500,
            'stock_quantity' => 5,
        ]);

        $response = $this->withHeaders($this->authHeadersFor($user))
            ->postJson('/api/v1/rewards/' . $reward->id . '/redeem');

        $response->assertStatus(422)
            ->assertJson(['message' => 'Insufficient point balance.']);

        $this->assertSame(100, $user->fresh()->points_balance);
        $this->assertSame(5, $reward->fresh()->stock_quantity);
    }

    public function testRedemptionFailsWhenRewardStockExhausted()
    {
        $user = factory(User::class)->create(['points_balance' => 1000]);
        $reward = factory(Reward::class)->create([
            'points_cost' => 300,
            'stock_quantity' => 1,
        ]);

        $first = $this->withHeaders($this->authHeadersFor($user))
            ->postJson('/api/v1/rewards/' . $reward->id . '/redeem');
        $first->assertStatus(201);

        $second = $this->withHeaders($this->authHeadersFor($user))
            ->postJson('/api/v1/rewards/' . $reward->id . '/redeem');
        $second->assertStatus(409)
            ->assertJson(['message' => 'Reward is out of stock.']);

        $this->assertSame(0, $reward->fresh()->stock_quantity);
        $this->assertSame(700, $user->fresh()->points_balance);
    }

    public function testCustomerCanViewAndFilterActiveAndPastVouchers()
    {
        $user = factory(User::class)->create();
        $otherUser = factory(User::class)->create();
        $reward = factory(Reward::class)->create();

        $pending = factory(Redemption::class)->create([
            'user_id' => $user->id,
            'reward_id' => $reward->id,
            'status' => Redemption::STATUS_PENDING,
            'expires_at' => Carbon::now()->addDays(15),
        ]);

        factory(Redemption::class)->create([
            'user_id' => $user->id,
            'reward_id' => $reward->id,
            'status' => Redemption::STATUS_USED,
            'used_at' => Carbon::now()->subDays(2),
        ]);

        factory(Redemption::class)->create([
            'user_id' => $user->id,
            'reward_id' => $reward->id,
            'status' => Redemption::STATUS_PENDING,
            'expires_at' => Carbon::now()->subDays(1),
        ]);

        $otherVoucher = factory(Redemption::class)->create([
            'user_id' => $otherUser->id,
            'reward_id' => $reward->id,
        ]);

        $all = $this->withHeaders($this->authHeadersFor($user))->getJson('/api/v1/redemptions');
        $all->assertStatus(200)->assertJsonCount(3, 'data');

        $onlyPending = $this->withHeaders($this->authHeadersFor($user))->getJson('/api/v1/redemptions?status=pending');
        $onlyPending->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['voucher_code' => $pending->voucher_code]);

        $onlyUsed = $this->withHeaders($this->authHeadersFor($user))->getJson('/api/v1/redemptions?status=used');
        $onlyUsed->assertStatus(200)->assertJsonCount(1, 'data');

        $onlyExpired = $this->withHeaders($this->authHeadersFor($user))->getJson('/api/v1/redemptions?status=expired');
        $onlyExpired->assertStatus(200)->assertJsonCount(1, 'data');

        $forbidden = $this->withHeaders($this->authHeadersFor($user))
            ->getJson('/api/v1/redemptions/' . $otherVoucher->id);
        $forbidden->assertStatus(403);
    }
}
