<?php

namespace App\Listeners;

use App\Events\PointsEarned;
use App\Models\PointTransaction;
use App\Models\Tier;

class RecalculateUserTier
{
    public function handle(PointsEarned $event)
    {
        $user = $event->user->fresh();

        $totalEarned = (int) PointTransaction::where('user_id', $user->id)
            ->whereIn('type', [PointTransaction::TYPE_EARN, PointTransaction::TYPE_BONUS])
            ->sum('amount');

        $eligibleTier = Tier::resolveForPoints($totalEarned);

        if ($eligibleTier && (int) $user->tier_id !== (int) $eligibleTier->id) {
            $user->tier_id = $eligibleTier->id;
            $user->save();
            $event->user->refresh();
        }
    }
}
