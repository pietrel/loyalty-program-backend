<?php

namespace App\Models;

use App\User;
use Illuminate\Database\Eloquent\Model;

class PromoCode extends Model
{
    protected $fillable = [
        'code',
        'points',
        'max_uses',
        'uses_count',
        'valid_until',
        'is_active',
    ];

    protected $casts = [
        'points' => 'integer',
        'max_uses' => 'integer',
        'uses_count' => 'integer',
        'is_active' => 'boolean',
    ];

    protected $dates = [
        'valid_until',
    ];

    public function users()
    {
        return $this->belongsToMany(User::class, 'promo_code_redemptions')
            ->withPivot('redeemed_at');
    }

    public function isRedeemable()
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->valid_until !== null && $this->valid_until->isPast()) {
            return false;
        }

        if ($this->max_uses !== null && $this->uses_count >= $this->max_uses) {
            return false;
        }

        return true;
    }
}
