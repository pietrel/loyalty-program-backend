<?php

namespace Tests\Feature;

use App\Models\Tier;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReferralBonusTest extends TestCase
{
    use RefreshDatabase;

    public function testRegistrationWithReferralCodeAwardsBothUsers()
    {
        factory(Tier::class)->create([
            'name' => 'Bronze',
            'min_points' => 0,
            'multiplier' => 1.00,
        ]);

        $referrer = factory(User::class)->create([
            'referral_code' => 'INVITE99',
            'points_balance' => 0,
        ]);

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Invited Friend',
            'email' => 'friend@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'referral_code' => 'INVITE99',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'user' => ['points_balance' => 100],
            ]);

        $this->assertSame(200, $referrer->fresh()->points_balance);

        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $referrer->id,
            'type' => 'bonus',
            'amount' => 200,
        ]);

        $referee = User::where('email', 'friend@example.com')->first();
        $this->assertSame($referrer->id, (int) $referee->referred_by);
        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $referee->id,
            'type' => 'bonus',
            'amount' => 100,
        ]);
    }
}
