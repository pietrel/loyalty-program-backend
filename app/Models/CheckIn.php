<?php

namespace App\Models;

use App\User;
use Illuminate\Database\Eloquent\Model;

class CheckIn extends Model
{
    protected $fillable = [
        'user_id',
        'location_code',
        'checked_in_at',
    ];

    protected $dates = [
        'checked_in_at',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
