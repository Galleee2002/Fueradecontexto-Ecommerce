<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// En producción hace falta el cron: * * * * * php artisan schedule:run
Schedule::command('design-images:prune')->hourly()->withoutOverlapping();
Schedule::command('orders:cancel-unpaid')->hourly()->withoutOverlapping();
