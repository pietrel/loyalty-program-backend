<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Reward extends Model
{
    protected $fillable = [
        'title',
        'description',
        'points_cost',
        'stock_quantity',
        'valid_until',
        'is_active',
    ];

    protected $casts = [
        'points_cost' => 'integer',
        'stock_quantity' => 'integer',
        'is_active' => 'boolean',
    ];

    protected $dates = [
        'valid_until',
    ];

    public function redemptions()
    {
        return $this->hasMany(Redemption::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('valid_until')
                    ->orWhere('valid_until', '>', Carbon::now());
            });
    }

    public function isAvailable()
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->valid_until !== null && $this->valid_until->isPast()) {
            return false;
        }

        return (int) $this->stock_quantity > 0;
    }
}
