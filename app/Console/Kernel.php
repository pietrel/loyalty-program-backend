<?php

namespace App\Console;

use App\Console\Commands\ExpirePoints;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected $commands = [
        ExpirePoints::class,
    ];

    protected function schedule(Schedule $schedule)
    {
        $schedule->command('loyalty:expire-points')->daily();
    }

    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
