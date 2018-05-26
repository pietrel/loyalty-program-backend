<?php

namespace App\Services;

use App\Events\PointsEarned;
use App\Exceptions\LoyaltyRuleException;
use App\Models\CheckIn;
use App\Models\PointTransaction;
use App\Models\PromoCode;
use App\Models\Tier;
use App\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PointsService
{
    public function calculatePointsForSpend($spendAmount, Tier $tier = null)
    {
        $baseRate = (int) config('loyalty.points_per_currency_unit', 10);
        $multiplier = $tier ? (float) $tier->multiplier : 1.0;

        return (int) floor(round((float) $spendAmount * $baseRate * $multiplier, 4));
    }

    public function recordTransaction(
        User $user,
        $type,
        $amount,
        $description = null,
        $referenceId = null,
        Carbon $expiresAt = null
    ) {
        $transaction = DB::transaction(function () use ($user, $type, $amount, $description, $referenceId, $expiresAt) {
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->firstOrFail();

            $transaction = PointTransaction::create([
                'user_id' => $lockedUser->id,
                'type' => $type,
                'amount' => (int) $amount,
                'description' => $description,
                'reference_id' => $referenceId,
                'expires_at' => $expiresAt,
            ]);

            $lockedUser->points_balance = (int) $lockedUser->points_balance + (int) $amount;
            $lockedUser->save();

            $user->refresh();

            return $transaction;
        });

        if (in_array($type, [PointTransaction::TYPE_EARN, PointTransaction::TYPE_BONUS], true) && (int) $amount > 0) {
            event(new PointsEarned($user, $transaction));
        }

        return $transaction;
    }

    public function earnFromReceipt(User $user, $spendAmount, $referenceId, $description = null)
    {
        $duplicate = PointTransaction::where('user_id', $user->id)
            ->where('type', PointTransaction::TYPE_EARN)
            ->where('reference_id', $referenceId)
            ->exists();

        if ($duplicate) {
            throw new LoyaltyRuleException('Receipt has already been submitted.', 409);
        }

        $points = $this->calculatePointsForSpend($spendAmount, $user->tier);

        if ($points <= 0) {
            throw new LoyaltyRuleException('Spend amount does not qualify for points.');
        }

        $expiresAt = Carbon::now()->addDays((int) config('loyalty.points_expiration_days', 365));
        $note = $description ?: sprintf('Receipt %s (spend %.2f)', $referenceId, (float) $spendAmount);

        return $this->recordTransaction(
            $user,
            PointTransaction::TYPE_EARN,
            $points,
            $note,
            $referenceId,
            $expiresAt
        );
    }

    public function recordCheckIn(User $user, $locationCode = null)
    {
        $alreadyCheckedIn = CheckIn::where('user_id', $user->id)
            ->where('checked_in_at', '>=', Carbon::now()->startOfDay())
            ->exists();

        if ($alreadyCheckedIn) {
            throw new LoyaltyRuleException('User has already checked in today.');
        }

        $points = (int) config('loyalty.check_in_points', 25);
        $expiresAt = Carbon::now()->addDays((int) config('loyalty.points_expiration_days', 365));

        return DB::transaction(function () use ($user, $locationCode, $points, $expiresAt) {
            $checkIn = CheckIn::create([
                'user_id' => $user->id,
                'location_code' => $locationCode,
                'checked_in_at' => Carbon::now(),
            ]);

            $transaction = $this->recordTransaction(
                $user,
                PointTransaction::TYPE_EARN,
                $points,
                $locationCode ? 'Check-in at ' . $locationCode : 'Daily check-in',
                'CHECKIN-' . $checkIn->id,
                $expiresAt
            );

            return [
                'check_in' => $checkIn,
                'transaction' => $transaction,
            ];
        });
    }

    public function redeemPromoCode(User $user, $code)
    {
        $normalized = strtoupper(trim($code));

        return DB::transaction(function () use ($user, $normalized) {
            $promo = PromoCode::where('code', $normalized)->lockForUpdate()->first();

            if (! $promo || ! $promo->isRedeemable()) {
                throw new LoyaltyRuleException('Promo code is invalid or expired.');
            }

            $alreadyUsed = DB::table('promo_code_redemptions')
                ->where('promo_code_id', $promo->id)
                ->where('user_id', $user->id)
                ->exists();

            if ($alreadyUsed) {
                throw new LoyaltyRuleException('Promo code has already been redeemed.');
            }

            DB::table('promo_code_redemptions')->insert([
                'promo_code_id' => $promo->id,
                'user_id' => $user->id,
                'redeemed_at' => Carbon::now(),
            ]);

            $promo->increment('uses_count');

            $expiresAt = Carbon::now()->addDays((int) config('loyalty.points_expiration_days', 365));

            return $this->recordTransaction(
                $user,
                PointTransaction::TYPE_BONUS,
                $promo->points,
                'Promo code ' . $promo->code,
                'PROMO-' . $promo->code,
                $expiresAt
            );
        });
    }

    public function awardReferralBonus(User $referrer, User $referee)
    {
        $referrerBonus = (int) config('loyalty.referral_referrer_bonus', 200);
        $refereeBonus = (int) config('loyalty.referral_referee_bonus', 100);
        $expiresAt = Carbon::now()->addDays((int) config('loyalty.points_expiration_days', 365));

        $transactions = [];

        if ($referrerBonus > 0) {
            $transactions['referrer'] = $this->recordTransaction(
                $referrer,
                PointTransaction::TYPE_BONUS,
                $referrerBonus,
                'Referral bonus for inviting ' . $referee->email,
                'REFERRAL-' . $referee->id,
                $expiresAt
            );
        }

        if ($refereeBonus > 0) {
            $transactions['referee'] = $this->recordTransaction(
                $referee,
                PointTransaction::TYPE_BONUS,
                $refereeBonus,
                'Welcome referral bonus',
                'REFERRED-BY-' . $referrer->id,
                $expiresAt
            );
        }

        return $transactions;
    }
}
