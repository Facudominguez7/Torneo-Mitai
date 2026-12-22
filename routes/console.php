<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// El hosting no admite un worker permanente: un cron corre schedule:run cada minuto y este worker
// procesa la cola hasta vaciarla, sin pasar el minuto.
Schedule::command('queue:work --stop-when-empty --max-time=50')
    ->everyMinute()
    ->withoutOverlapping();

// Red de seguridad: retoma los suscriptores que quedaron sin sincronizar con Resend.
Schedule::command('suscripciones:sincronizar')
    ->hourly()
    ->withoutOverlapping();

// Lote diario de invitaciones, sin confirmación: un tope de 50 cuida el cupo y la tasa de rebotes de Resend.
Schedule::command('suscripciones:invitar-usuarios --forzar --limite='.config('suscripciones.invitaciones.lote_diario'))
    ->dailyAt((string) config('suscripciones.invitaciones.hora'))
    ->withoutOverlapping();

// Las páginas guardadas vencidas no se borran solas: se vacían de madrugada para que no ocupen disco.
Schedule::call(fn () => Cache::store('paginas')->flush())->name('vaciar-paginas-guardadas')->dailyAt('05:00');
