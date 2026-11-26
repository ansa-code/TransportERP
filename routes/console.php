<?php

use App\Services\AlertService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Automatic Alert Generation
|--------------------------------------------------------------------------
*/
Schedule::call(function () {
    app(AlertService::class)->generateAlerts();
})
    ->name('generate-transport-erp-alerts')
    ->everyMinute()
    ->withoutOverlapping();
