<?php

use Illuminate\Foundation\Inspiring;
use App\Services\Avisos;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Recordatorio por WhatsApp a quien no recogió su ropa lista.
// Se ejecuta solo todos los días a las 9:00 con: php artisan schedule:work
Artisan::command('avisos:recordatorios', function () {
    $creados = Avisos::enviarRecordatorios();
    $this->info("Recordatorios creados: {$creados}");
})->purpose('Recordar por WhatsApp a los clientes con pedidos listos sin recoger');

Schedule::command('avisos:recordatorios')->dailyAt('09:00');
