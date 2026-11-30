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
        // Tiap hari jam 21:40, kirim reminder untuk mold yang sudah masuk
        // Warning/Expired dan belum pernah dikirimi. Karena reminder_sent_at diisi
        // setelah terkirim, satu mold hanya dikirim sekali per siklus.
        $schedule->command('reminders:send')
            ->dailyAt('21:08')
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/reminder.log'));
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