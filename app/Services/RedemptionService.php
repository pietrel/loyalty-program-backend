<?php

namespace App\Services;

use App\Exceptions\LoyaltyRuleException;
use App\Models\PointTransaction;
use App\Models\Redemption;
use App\Models\Reward;
use App\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class RedemptionService
{
    public function redeem(User $user, Reward $reward)
    {
        return DB::transaction(function () use ($user, $reward) {
            $lockedReward = Reward::where('id', $reward->id)->lockForUpdate()->firstOrFail();
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->firstOrFail();

            if (! $lockedReward->is_active || ($lockedReward->valid_until !== null && $lockedReward->valid_until->isPast())) {
                throw new LoyaltyRuleException('Reward is no longer available.', 422);
            }

            if ((int) $lockedReward->stock_quantity <= 0) {
                throw new LoyaltyRuleException('Reward is out of stock.', 409);
            }

            if ((int) $lockedUser->points_balance < (int) $lockedReward->points_cost) {
                throw new LoyaltyRuleException('Insufficient point balance.', 422);
            }

            $voucherCode = Redemption::generateUniqueVoucherCode();

            PointTransaction::create([
                'user_id' => $lockedUser->id,
                'type' => PointTransaction::TYPE_REDEEM,
                'amount' => -1 * (int) $lockedReward->points_cost,
                'description' => 'Redeemed reward: ' . $lockedReward->title,
                'reference_id' => $voucherCode,
            ]);

            $lockedUser->points_balance = (int) $lockedUser->points_balance - (int) $lockedReward->points_cost;
            $lockedUser->save();

            $lockedReward->stock_quantity = (int) $lockedReward->stock_quantity - 1;
            $lockedReward->save();

            $expiresAt = Carbon::now()->addDays((int) config('loyalty.voucher_expiration_days', 30));

            $redemption = Redemption::create([
                'user_id' => $lockedUser->id,
                'reward_id' => $lockedReward->id,
                'points_spent' => (int) $lockedReward->points_cost,
                'voucher_code' => $voucherCode,
                'status' => Redemption::STATUS_PENDING,
                'expires_at' => $expiresAt,
            ]);

            $user->refresh();
            $reward->refresh();

            return $redemption->load('reward');
        });
    }

    public function verifyVoucher($voucherCode)
    {
        $normalized = strtoupper(trim($voucherCode));
        $redemption = Redemption::with(['reward', 'user'])->where('voucher_code', $normalized)->first();

        if (! $redemption) {
            throw new LoyaltyRuleException('Voucher code not found.', 404);
        }

        if ($redemption->isExpired() && $redemption->status === Redemption::STATUS_PENDING) {
            $redemption->status = Redemption::STATUS_EXPIRED;
            $redemption->save();
        }

        return $redemption;
    }

    public function useVoucher($voucherCode, User $verifier)
    {
        $normalized = strtoupper(trim($voucherCode));

        $expired = false;

        $redemption = DB::transaction(function () use ($normalized, $verifier, &$expired) {
            $redemption = Redemption::where('voucher_code', $normalized)->lockForUpdate()->first();

            if (! $redemption) {
                throw new LoyaltyRuleException('Voucher code not found.', 404);
            }

            if ($redemption->status === Redemption::STATUS_USED) {
                throw new LoyaltyRuleException('Voucher has already been used.', 422);
            }

            if ($redemption->isExpired()) {
                if ($redemption->status === Redemption::STATUS_PENDING) {
                    $redemption->status = Redemption::STATUS_EXPIRED;
                    $redemption->save();
                }

                $expired = true;

                return $redemption;
            }

            $redemption->status = Redemption::STATUS_USED;
            $redemption->used_at = Carbon::now();
            $redemption->verified_by = $verifier->id;
            $redemption->save();

            return $redemption->load(['reward', 'user']);
        });

        if ($expired) {
            throw new LoyaltyRuleException('Voucher has expired.', 422);
        }

        return $redemption;
    }
}
