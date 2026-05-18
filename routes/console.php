<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Schedule a daily task to reset high-priority tickets to medium priority
Schedule::command('tickets:reset-high-priority')
    ->dailyAt('01:00');

