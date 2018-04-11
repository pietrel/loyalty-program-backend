<?php

namespace App\Events;

use App\Models\PointTransaction;
use App\User;
use Illuminate\Queue\SerializesModels;

class PointsEarned
{
    use SerializesModels;

    public $user;
    public $transaction;

    public function __construct(User $user, PointTransaction $transaction)
    {
        $this->user = $user;
        $this->transaction = $transaction;
    }
}
