<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        //
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // Update exchange rates every 6 hours
        $schedule->command('currency:update-rates')->everySixHours();

        // Recover due Live Order / Store POS reward settlements and paid POS
        // sales whose observation period could not be scheduled by a queue worker.
        $schedule->command('aleefshop:dispatch-due-order-reward-settlements --limit=200')
            ->everyMinute()
            ->withoutOverlapping(5);

        // Independent Subscription Engine: trial conversion, recurring invoices
        // and grace-period expiry; no payment is recorded without a provider result.
        $schedule->command('aleefshop:process-subscription-billing --limit=200')
            ->everyFiveMinutes()
            ->withoutOverlapping(10);

        // $schedule->command('inspire')->hourly();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
