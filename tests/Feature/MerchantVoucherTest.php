<?php

namespace Tests\Feature;

use App\Models\Redemption;
use App\Models\Reward;
use App\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class MerchantVoucherTest extends TestCase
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

    protected function createMerchant()
    {
        $merchant = factory(User::class)->create();
        $merchant->assignRole('merchant');

        return $merchant;
    }

    public function testMerchantCanVerifyAndMarkVoucherAsUsed()
    {
        $merchant = $this->createMerchant();
        $customer = factory(User::class)->create();
        $reward = factory(Reward::class)->create(['title' => 'Free Pastry']);

        $redemption = factory(Redemption::class)->create([
            'user_id' => $customer->id,
            'reward_id' => $reward->id,
            'voucher_code' => 'VCH-POS1234567',
            'status' => Redemption::STATUS_PENDING,
            'expires_at' => Carbon::now()->addDays(10),
        ]);

        $verify = $this->withHeaders($this->authHeadersFor($merchant))
            ->postJson('/api/v1/merchant/vouchers/verify', [
                'voucher_code' => 'vch-pos1234567',
            ]);

        $verify->assertStatus(200)
            ->assertHeader('X-Clacks-Overhead', 'GNU Terry Pratchett')
            ->assertJson([
                'valid' => true,
                'redemption' => [
                    'voucher_code' => 'VCH-POS1234567',
                    'status' => 'pending',
                ],
            ]);

        $redeem = $this->withHeaders($this->authHeadersFor($merchant))
            ->postJson('/api/v1/merchant/vouchers/redeem', [
                'voucher_code' => 'VCH-POS1234567',
            ]);

        $redeem->assertStatus(200)
            ->assertJson([
                'message' => 'Voucher redeemed successfully.',
                'redemption' => [
                    'voucher_code' => 'VCH-POS1234567',
                    'status' => 'used',
                ],
            ]);

        $fresh = $redemption->fresh();
        $this->assertSame(Redemption::STATUS_USED, $fresh->status);
        $this->assertSame($merchant->id, (int) $fresh->verified_by);
        $this->assertNotNull($fresh->used_at);

        $reuse = $this->withHeaders($this->authHeadersFor($merchant))
            ->postJson('/api/v1/merchant/vouchers/redeem', [
                'voucher_code' => 'VCH-POS1234567',
            ]);

        $reuse->assertStatus(422)
            ->assertJson(['message' => 'Voucher has already been used.']);
    }

    public function testExpiredVoucherCannotBeRedeemedAtPos()
    {
        $merchant = $this->createMerchant();

        $redemption = factory(Redemption::class)->create([
            'voucher_code' => 'VCH-EXPIRED001',
            'status' => Redemption::STATUS_PENDING,
            'expires_at' => Carbon::now()->subHour(),
        ]);

        $response = $this->withHeaders($this->authHeadersFor($merchant))
            ->postJson('/api/v1/merchant/vouchers/redeem', [
                'voucher_code' => 'VCH-EXPIRED001',
            ]);

        $response->assertStatus(422)
            ->assertJson(['message' => 'Voucher has expired.']);

        $this->assertSame(Redemption::STATUS_EXPIRED, $redemption->fresh()->status);
    }

    public function testUnknownVoucherCodeReturnsNotFound()
    {
        $merchant = $this->createMerchant();

        $response = $this->withHeaders($this->authHeadersFor($merchant))
            ->postJson('/api/v1/merchant/vouchers/verify', [
                'voucher_code' => 'VCH-DOESNOTEXIST',
            ]);

        $response->assertStatus(404)
            ->assertJson(['message' => 'Voucher code not found.']);
    }

    public function testCustomerWithoutMerchantRoleIsForbiddenFromPosEndpoints()
    {
        $customer = factory(User::class)->create();
        $customer->assignRole('customer');

        $response = $this->withHeaders($this->authHeadersFor($customer))
            ->postJson('/api/v1/merchant/vouchers/verify', [
                'voucher_code' => 'VCH-ANYCODE123',
            ]);

        $response->assertStatus(403);
    }
}
