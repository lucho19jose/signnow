<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

/**
 * Console Kernel.
 *
 * In Laravel 11, most console configuration is handled in routes/console.php.
 * This kernel is kept minimal, primarily for scheduling tasks.
 *
 * @see https://laravel.com/docs/11.x/scheduling
 */
class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * Schedule tasks that should run automatically at specified intervals.
     * For example:
     * - Send signature reminders daily
     * - Clean up expired documents
     * - Generate reports
     *
     * @param Schedule $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule): void
    {
        // Example scheduled tasks:

        // Send signature reminders daily at 9 AM
        // $schedule->command('signatures:send-reminders')
        //     ->dailyAt('09:00')
        //     ->timezone('America/New_York');

        // Clean up expired documents daily at midnight
        // $schedule->command('documents:cleanup-expired')
        //     ->daily()
        //     ->timezone('America/New_York');

        // Generate daily reports at 11 PM
        // $schedule->command('reports:generate-daily')
        //     ->dailyAt('23:00')
        //     ->timezone('America/New_York');
    }

    /**
     * Register the commands for the application.
     *
     * In Laravel 11, commands are auto-discovered in app/Console/Commands.
     * Manual registration is typically not needed.
     *
     * @return void
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
