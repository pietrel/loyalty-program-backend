<?php

namespace App\Models;

use App\User;
use Illuminate\Database\Eloquent\Model;
use LogicException;

class PointTransaction extends Model
{
    const TYPE_EARN = 'earn';
    const TYPE_REDEEM = 'redeem';
    const TYPE_EXPIRE = 'expire';
    const TYPE_BONUS = 'bonus';

    const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'type',
        'amount',
        'description',
        'reference_id',
        'expires_at',
        'created_at',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'amount' => 'integer',
    ];

    protected $dates = [
        'expires_at',
        'created_at',
    ];

    protected static function boot()
    {
        parent::boot();

        static::updating(function () {
            throw new LogicException('Point transactions are immutable and cannot be updated.');
        });

        static::deleting(function () {
            throw new LogicException('Point transactions are immutable and cannot be deleted.');
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
