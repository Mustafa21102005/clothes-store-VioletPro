<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Every hour, but only between 9 AM and 9 PM store time (Asia/Riyadh), so nobody gets an email at 3 AM.
// withoutOverlapping stops a slow run from starting twice at the same time.
Schedule::command('carts:remind')->hourly()->between('09:00', '21:00')->withoutOverlapping();

// Every night at 3:30 AM store time, remove carts nobody can use any more. No emails involved, so the hour doesn't matter.
Schedule::command('carts:prune')->dailyAt('03:30')->withoutOverlapping();
