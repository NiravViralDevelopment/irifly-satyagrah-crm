<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Subscription reminders to group owners, every morning India time.
Schedule::command('irifly:subscription-reminders')->dailyAt('09:00')->timezone('Asia/Kolkata');

// Each person's follow-ups and tasks for the day, before work starts.
Schedule::command('irifly:daily-digest')->dailyAt('08:30')->timezone('Asia/Kolkata');

// The day's leads, visits, bookings and money in, to each group's managers after work.
Schedule::command('irifly:daily-sales-report')->dailyAt('20:00')->timezone('Asia/Kolkata');

// WhatsApp reminders to customers with a site visit tomorrow.
Schedule::command('irifly:whatsapp-visit-reminders')->dailyAt('18:00')->timezone('Asia/Kolkata');

// Background work (call recordings, transcripts and summaries). On shared hosting without a
// long-running worker, the minute-by-minute scheduler drains the queue; a real worker
// (php artisan queue:work) can run instead, and this then finds nothing to do.
Schedule::command('queue:work --stop-when-empty --max-time=50')->everyMinute()->withoutOverlapping();

// Demo groups only: sample ad leads now and then through the working day, and each day's sample ad spend.
Schedule::command('irifly:ads-demo')->hourly()->between('9:00', '21:00')->timezone('Asia/Kolkata');
Schedule::command('irifly:ads-demo --spend')->dailyAt('23:30')->timezone('Asia/Kolkata');
