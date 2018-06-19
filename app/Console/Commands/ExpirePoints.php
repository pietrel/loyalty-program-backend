<?php

namespace App\Console\Commands;

use App\Models\PointTransaction;
use App\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpirePoints extends Command
{
    protected $signature = 'loyalty:expire-points';

    protected $description = 'Expire unspent loyalty points past their expiration timestamp.';

    public function handle()
    {
        $now = Carbon::now();

        $userIds = PointTransaction::whereIn('type', [
            PointTransaction::TYPE_EARN,
            PointTransaction::TYPE_BONUS,
        ])
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', $now)
            ->distinct()
            ->pluck('user_id');

        $expiredUsers = 0;
        $totalPointsExpired = 0;

        foreach ($userIds as $userId) {
            $expiredAmount = DB::transaction(function () use ($userId, $now) {
                $user = User::where('id', $userId)->lockForUpdate()->first();

                if (! $user || (int) $user->points_balance <= 0) {
                    return 0;
                }

                $expiredEarned = (int) PointTransaction::where('user_id', $userId)
                    ->whereIn('type', [PointTransaction::TYPE_EARN, PointTransaction::TYPE_BONUS])
                    ->whereNotNull('expires_at')
                    ->where('expires_at', '<=', $now)
                    ->sum('amount');

                // FIFO: prior redemptions and expirations consume the oldest earned points first.
                $totalDeducted = abs((int) PointTransaction::where('user_id', $userId)
                    ->whereIn('type', [PointTransaction::TYPE_REDEEM, PointTransaction::TYPE_EXPIRE])
                    ->sum('amount'));

                $toExpire = min(max(0, $expiredEarned - $totalDeducted), (int) $user->points_balance);

                if ($toExpire <= 0) {
                    return 0;
                }

                PointTransaction::create([
                    'user_id' => $user->id,
                    'type' => PointTransaction::TYPE_EXPIRE,
                    'amount' => -1 * $toExpire,
                    'description' => 'Scheduled expiration of unused points',
                    'reference_id' => 'EXPIRE-' . $now->format('Ymd'),
                ]);

                $user->points_balance = (int) $user->points_balance - $toExpire;
                $user->save();

                return $toExpire;
            });

            if ($expiredAmount > 0) {
                $expiredUsers++;
                $totalPointsExpired += $expiredAmount;
            }
        }

        $this->info(sprintf('Expired %d points across %d users.', $totalPointsExpired, $expiredUsers));

        return 0;
    }
}
