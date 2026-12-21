<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// 12-21: aviso por WhatsApp "te quedan 90 días para tomar tus vacaciones" (aniversario + 90 días).
// Corre diario a las 9:00 (hora de México). En Windows se dispara con el Programador de tareas
// ejecutando cada minuto: php artisan schedule:run
Schedule::command('vacaciones:aviso-aniversario')
    ->dailyAt('09:00')
    ->timezone('America/Mexico_City')
    ->withoutOverlapping();
