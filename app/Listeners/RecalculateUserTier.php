<?php

namespace App\Listeners;

use App\Events\PointsEarned;
use App\Models\PointTransaction;
use App\Models\Tier;
use App\Services\WebhookNotificationService;

class RecalculateUserTier
{
    protected $webhookService;

    public function __construct(WebhookNotificationService $webhookService)
    {
        $this->webhookService = $webhookService;
    }

    public function handle(PointsEarned $event)
    {
        $user = $event->user->fresh();

        $totalEarned = (int) PointTransaction::where('user_id', $user->id)
            ->whereIn('type', [PointTransaction::TYPE_EARN, PointTransaction::TYPE_BONUS])
            ->sum('amount');

        $eligibleTier = Tier::resolveForPoints($totalEarned);

        if ($eligibleTier && (int) $user->tier_id !== (int) $eligibleTier->id) {
            $previousTierId = $user->tier_id;
            $user->tier_id = $eligibleTier->id;
            $user->save();
            $event->user->refresh();

            if ($previousTierId !== null) {
                $this->webhookService->notifyTierUpgrade($user, $eligibleTier);
            }
        }
    }
}
