<?php

use Illuminate\Support\Facades\Schedule;

// En producción hace falta el cron: * * * * * php artisan schedule:run
Schedule::command('design-images:prune')->hourly()->withoutOverlapping();
Schedule::command('orders:cancel-unpaid')->hourly()->withoutOverlapping();
