<?php

namespace App\Console;

use App\Jobs\AutoCancelLessons;
use App\Jobs\SendLessonReminders;
use App\Jobs\SendLessonWarnings;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule): void
    {
        $schedule->job(new SendLessonReminders)->dailyAt('10:00');
        $schedule->job(new SendLessonWarnings)->everyFifteenMinutes();
        $schedule->job(new AutoCancelLessons)->everyFifteenMinutes();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
