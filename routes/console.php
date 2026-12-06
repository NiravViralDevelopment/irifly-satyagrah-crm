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
