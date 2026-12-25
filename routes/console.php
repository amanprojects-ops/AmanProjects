<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Send self-hosted email & Web Push reminders for due customer calls
Schedule::command('calls:send-reminders')
    ->everyMinute()
    ->withoutOverlapping();
