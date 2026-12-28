<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// 🔑 Programamos el comando de recordatorios cada 5 minutos
Schedule::command('consejos:recordar')->everyFiveMinutes();

// Las importaciones confidenciales abandonadas se destruyen solas.
Schedule::command('documentos:limpiar-efimeros')
    ->everyFifteenMinutes()
    ->withoutOverlapping();
