<?php

use App\Models\Configuracion;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('bcv:sincronizar', function () {
    $tasa = Configuracion::sincronizarTasaBcvAutomatica(true);
    if ($tasa !== null) {
        $this->info("Tasa oficial BCV sincronizada automáticamente: Bs. {$tasa} por USD.");
    } else {
        $this->warn('No se pudo conectar con la API del BCV. Se mantiene la tasa actual: Bs. '.Configuracion::obtener('tasa_bcv', '45.50'));
    }
})->purpose('Sincroniza diariamente la tasa oficial del BCV desde la API');

Schedule::command('bcv:sincronizar')->dailyAt('06:00');
Schedule::command('bcv:sincronizar')->dailyAt('13:00');
