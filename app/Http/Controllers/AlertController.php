<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Services\AlertService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AlertController extends Controller
{
    public function index(AlertService $alertService): View
    {
        $alertService->generateAlerts();

        $user = Auth::user();

        $isAdmin = $user->hasAnyRole([
            'admin',
            'super-admin',
        ]);

        $alerts = Alert::query()
            ->where(function ($query) use ($user, $isAdmin) {

                // Alerts specifically assigned to this user.
                $query->where('user_id', $user->id)

                    // Existing global alerts.
                    ->orWhere(function ($globalQuery) use ($isAdmin) {

                        $globalQuery->whereNull('user_id');

                        // Hide old global Assignment Overdue alerts.
                        $globalQuery->whereNot(function ($oldQuery) {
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
            ->orderByDesc('created_at')
            ->get();

        return view('alerts.index', compact('alerts'));
    }

    public function markAsRead(Alert $alert): RedirectResponse
    {
        $user = Auth::user();

        abort_unless(
            $alert->user_id === null ||
            (int) $alert->user_id === (int) $user->id,
            403
        );

        $alert->update([
            'status' => 'read',
            'read_at' => now(),
        ]);

        return redirect()
            ->route('alerts.index')
            ->with('success', 'Alert marked as read.');
    }

    public function markAllAsRead(): RedirectResponse
    {
        $user = Auth::user();

        Alert::query()
            ->where('status', 'unread')
            ->where(function ($query) use ($user) {
                $query->whereNull('user_id')
                    ->orWhere('user_id', $user->id);
            })
            ->update([
                'status' => 'read',
                'read_at' => now(),
            ]);

        return redirect()
            ->route('alerts.index')
            ->with('success', 'All alerts marked as read.');
    }
}