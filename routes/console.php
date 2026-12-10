<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('rzkstore:update:process')->everyMinute()->withoutOverlapping();
Schedule::command('rzkstore:update:simulate:process')->everyMinute()->withoutOverlapping();
