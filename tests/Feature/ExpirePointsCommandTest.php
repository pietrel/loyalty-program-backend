<?php

namespace Tests\Feature;

use App\Models\PointTransaction;
use App\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class ExpirePointsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function testCommandExpiresUnusedPointsAndIsIdempotent()
    {
        $user = factory(User::class)->create(['points_balance' => 800]);

        factory(PointTransaction::class)->create([
            'user_id' => $user->id,
            'type' => PointTransaction::TYPE_EARN,
            'amount' => 500,
            'expires_at' => Carbon::now()->subDays(5),
        ]);

        factory(PointTransaction::class)->create([
            'user_id' => $user->id,
            'type' => PointTransaction::TYPE_EARN,
            'amount' => 300,
            'expires_at' => Carbon::now()->addDays(60),
        ]);

        $exitCode = Artisan::call('loyalty:expire-points');

        $this->assertSame(0, $exitCode);
        $this->assertSame(300, $user->fresh()->points_balance);

        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $user->id,
            'type' => PointTransaction::TYPE_EXPIRE,
            'amount' => -500,
        ]);

        Artisan::call('loyalty:expire-points');

        $this->assertSame(300, $user->fresh()->points_balance);
        $this->assertSame(
            1,
            PointTransaction::where('user_id', $user->id)
                ->where('type', PointTransaction::TYPE_EXPIRE)
                ->count()
        );
    }

    public function testCommandAccountsForAlreadyRedeemedPointsUsingFifo()
    {
        $user = factory(User::class)->create(['points_balance' => 600]);

        factory(PointTransaction::class)->create([
            'user_id' => $user->id,
            'type' => PointTransaction::TYPE_EARN,
            'amount' => 500,
            'expires_at' => Carbon::now()->subDays(2),
        ]);

        factory(PointTransaction::class)->create([
            'user_id' => $user->id,
            'type' => PointTransaction::TYPE_EARN,
            'amount' => 300,
            'expires_at' => Carbon::now()->addDays(30),
        ]);

        factory(PointTransaction::class)->create([
            'user_id' => $user->id,
            'type' => PointTransaction::TYPE_REDEEM,
            'amount' => -200,
            'expires_at' => null,
        ]);

        Artisan::call('loyalty:expire-points');

        $this->assertSame(300, $user->fresh()->points_balance);
        $this->assertDatabaseHas('point_transactions', [
            'user_id' => $user->id,
            'type' => PointTransaction::TYPE_EXPIRE,
            'amount' => -300,
        ]);
    }
}
