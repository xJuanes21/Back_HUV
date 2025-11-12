<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Ejecuta el comando cada minuto y el propio comando decide si disparar el recordatorio
Schedule::command('forms:send-daily-reminders')->everyMinute();