<?php

namespace App\Providers;

use App\Events\PointsEarned;
use App\Listeners\RecalculateUserTier;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        PointsEarned::class => [
            RecalculateUserTier::class,
        ],
    ];

    public function boot()
    {
        parent::boot();
    }
}
