<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Handle overdue high-priority tickets every hour
        $schedule->command('tickets:handle-overdue --force')
            ->hourly()
            ->withoutOverlapping(10)  // Max 10 minute execution
            ->onFailure(function () {
                // Log failure or send alert
                \Log::error('Failed to handle overdue tickets');
            })
            ->onSuccess(function () {
                \Log::info('Successfully handled overdue tickets');
            });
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
