<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('comunidad:depurar --force')
    ->saturdays()
    ->at('02:00')
    ->timezone('America/Mexico_City')
    ->withoutOverlapping(180)
    ->when(fn () => config('depuracion.programada', false));
