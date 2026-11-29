<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('fesol:respaldo', function () {
    $this->info('Respaldo generado: '.\App\Support\EditorialBackup::create());
});
Schedule::command('fesol:respaldo')->weeklyOn(0,'02:00')->timezone('America/El_Salvador')->withoutOverlapping();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
