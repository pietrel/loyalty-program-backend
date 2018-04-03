<?php

namespace App\Models;

use App\User;
use Illuminate\Database\Eloquent\Model;

class Tier extends Model
{
    protected $fillable = [
        'name',
        'min_points',
        'multiplier',
        'perks',
    ];

    protected $casts = [
        'min_points' => 'integer',
        'multiplier' => 'float',
    ];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public static function resolveForPoints($points)
    {
        return static::where('min_points', '<=', (int) $points)
            ->orderBy('min_points', 'desc')
            ->first();
    }
}
