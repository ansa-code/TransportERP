<?php

use App\Models\Assignment;
use App\Models\Trip;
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

/*
|--------------------------------------------------------------------------
| Automatic Assignment and Trip Status Workflow
|--------------------------------------------------------------------------
*/
Schedule::call(function () {

    // Assigned Assignments automatically move to In Transit
    // when their Loading Date and Time arrives.
    Assignment::where('status', 'Assigned')
        ->whereNotNull('loading_date')
        ->where('loading_date', '<=', now())
        ->update([
            'status' => 'In Transit',
        ]);

    // Assigned Trips automatically move to In Transit
    // when their Trip Start time arrives.
    Trip::where('status', 'Assigned')
        ->whereNotNull('trip_start')
        ->where('trip_start', '<=', now())
        ->update([
            'status' => 'In Transit',
        ]);

    // Delivered Assignments automatically close after 24 hours.
    Assignment::where('status', 'Delivered')
        ->whereNotNull('delivered_at')
        ->where('delivered_at', '<=', now()->subDay())
        ->update([
            'status' => 'Closed',
        ]);

    // Delivered Trips automatically close after 24 hours.
    Trip::where('status', 'Delivered')
        ->whereNotNull('delivered_at')
        ->where('delivered_at', '<=', now()->subDay())
        ->update([
            'status' => 'Closed',
        ]);

})
    ->name('transport-assignment-trip-workflow')
    ->everyMinute()
    ->withoutOverlapping();