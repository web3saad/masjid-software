<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

// Runs inside the "scheduler" container (php artisan schedule:work).
Schedule::command('app:generate-dues')->monthlyOn(1, '00:30')->withoutOverlapping();

// Read notifications are kept for 90 days.
Schedule::call(fn () => DB::table('notifications')->whereNotNull('read_at')->where('read_at', '<', now()->subDays(90))->delete())
    ->name('prune-notifications')->daily();

Schedule::command('queue:prune-failed', ['--hours' => 24 * 30])->weekly();

// Masjids whose plan ended more than platform.data_retention_days ago are erased.
// After the 02:15 backup, so the last copy is still in the backups for 14 days.
Schedule::command('app:purge-expired-masjids')->dailyAt('03:00')->withoutOverlapping();

// Renewal reminders and the 7-day deletion warning (by e-mail). Before the 03:00 purge of the same day.
Schedule::command('app:send-reminders')->dailyAt('09:00')->withoutOverlapping();
