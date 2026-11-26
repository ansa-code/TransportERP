<?php

namespace App\Providers;

use App\Models\Alert;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (config('app.debug')) {
            DB::listen(function ($query) {
                Log::info(sprintf(
                    '[%.1f ms] %s',
                    $query->time,
                    $query->sql
                ));
            });
        }

        View::composer('*', function ($view) {

            $unreadAlertsCount = 0;

            if (Auth::check()) {

                $user = Auth::user();

                $unreadAlertsCount = Alert::query()
                    ->where('status', 'unread')
                    ->where(function ($query) use ($user) {

                        // Alerts assigned to the logged-in user.
                        $query->where('user_id', $user->id)

                            // Existing global alerts, excluding old
                            // global Planned Assignment Overdue alerts.
                            ->orWhere(function ($globalQuery) {

                                $globalQuery->whereNull('user_id')
                                    ->whereNot(function ($oldQuery) {
                                        $oldQuery->where(
                                            'module',
                                            'Assignments'
                                        )->where(
                                            'title',
                                            'Planned Assignment Overdue'
                                        );
                                    });
                            });
                    })
                    ->count();
            }

            $view->with(
                'unreadAlertsCount',
                $unreadAlertsCount
            );
        });
    }
}