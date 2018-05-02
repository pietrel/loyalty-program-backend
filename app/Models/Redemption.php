<?php

namespace App\Models;

use App\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Redemption extends Model
{
    const STATUS_PENDING = 'pending';
    const STATUS_USED = 'used';
    const STATUS_EXPIRED = 'expired';

    protected $fillable = [
        'user_id',
        'reward_id',
        'points_spent',
        'voucher_code',
        'status',
        'expires_at',
        'used_at',
        'verified_by',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'reward_id' => 'integer',
        'points_spent' => 'integer',
    ];

    protected $dates = [
        'expires_at',
        'used_at',
    ];

    public static function generateUniqueVoucherCode()
    {
        do {
            $code = 'VCH-' . strtoupper(Str::random(10));
        } while (static::where('voucher_code', $code)->exists());

        return $code;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reward()
    {
        return $this->belongsTo(Reward::class);
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function isExpired()
    {
        if ($this->status === self::STATUS_EXPIRED) {
            return true;
        }

        return $this->status === self::STATUS_PENDING
            && $this->expires_at !== null
            && $this->expires_at->isPast();
    }
}
