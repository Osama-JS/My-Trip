<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use Illuminate\Support\Facades\Schedule;
Schedule::command('app:sync-airports')->dailyAt('02:00');
Schedule::command('app:sync-hotel-cities')->weeklyOn(0, '04:00');

// ✅ P2: Poll Travelopro post-ticket status every 5 minutes for pending bookings
Schedule::command('travelopro:poll-status --limit=30')->everyFiveMinutes();

// ✅ P1: Auto-cancel expired pending flight and hotel bookings & send alerts
Schedule::command('bookings:cancel-expired')->everyMinute();

// ✅ DB Maintenance: Prune bloated unlinked supplier API search logs daily
Schedule::command('logs:prune-api --search-days=14 --booking-days=90')->dailyAt('03:30');

// ✅ Notifications: Send 24-hour pre-departure & hotel check-in reminders daily
Schedule::command('bookings:send-reminders')->dailyAt('09:00');
