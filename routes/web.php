<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;

use App\Http\Controllers\LoginController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\TripController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\FuelController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\AlertController;
use App\Http\Controllers\TrafficFineController;
use App\Http\Controllers\DriverAdvanceController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\ErrorLogController;
use App\Http\Controllers\ApprovalRequestController;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('welcome');
});

Route::get('/health-check', function () {
    return response('Laravel is running', 200);
});

Route::get('/login', function () {
    return view('welcome');
})->name('login');

Route::post('/login', [LoginController::class, 'login']);

/*
|--------------------------------------------------------------------------
| External Scheduler Route
|--------------------------------------------------------------------------
*/

Route::get('/scheduler/run', function () {

    $secret = config('services.scheduler.secret');
    $providedToken = request()->bearerToken();

    if (!is_string($secret) || $secret === '') {
        return response()->json([
            'success' => false,
            'message' => 'Scheduler secret is not configured.',
        ], 503);
    }

    if (
        !is_string($providedToken) ||
        !hash_equals($secret, $providedToken)
    ) {
        return response()->json([
            'success' => false,
            'message' => 'Unauthorized.',
        ], 401);
    }

    $exitCode = Artisan::call('schedule:run');

    if ($exitCode !== 0) {
        return response()->json([
            'success' => false,
            'message' => 'Scheduler execution failed.',
        ], 500);
    }

    return response()->json([
        'success' => true,
        'message' => 'Scheduler executed successfully.',
    ]);

})->name('scheduler.run');

/*
|--------------------------------------------------------------------------
| Password Reset Routes
|--------------------------------------------------------------------------
*/

Route::get('/forgot-password', [
    PasswordResetController::class,
    'showLinkRequestForm'
])->name('password.request');

Route::post('/forgot-password', [
    PasswordResetController::class,
    'sendResetLinkEmail'
])->name('password.email');

Route::get('/reset-password/{token}', [
    PasswordResetController::class,
    'showResetForm'
])->name('password.reset');

Route::post('/reset-password', [
    PasswordResetController::class,
    'reset'
])->name('password.update');

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth'])->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Email Verification Routes
    |--------------------------------------------------------------------------
    | These routes must remain outside the verified middleware.
    */

    Route::get('/email/verify', function () {
        return view('auth.verify-email');
    })->name('verification.notice');

    Route::get('/email/verify/{id}/{hash}', function (
        \Illuminate\Foundation\Auth\EmailVerificationRequest $request
    ) {
        $request->fulfill();

        return redirect('/dashboard')->with(
            'success',
            'Your email address has been verified successfully.'
        );
    })->middleware(['signed', 'throttle:6,1'])
      ->name('verification.verify');

    Route::post('/email/verification-notification', function (
        \Illuminate\Http\Request $request
    ) {
        $request->user()->sendEmailVerificationNotification();

        return back()->with(
            'success',
            'A new verification link has been sent to your email address.'
        );
    })->middleware('throttle:6,1')
      ->name('verification.send');

    /*
    |--------------------------------------------------------------------------
    | Authentication
    |--------------------------------------------------------------------------
    */

    Route::post('/logout', [LoginController::class, 'logout'])
        ->name('logout');

    /*
    |--------------------------------------------------------------------------
    | Verified User Routes
    |--------------------------------------------------------------------------
    */

    Route::middleware(['verified'])->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Dashboard
        |--------------------------------------------------------------------------
        */

        Route::get('/dashboard', [DashboardController::class, 'index']);

        /*
        |--------------------------------------------------------------------------
        | Fleet & Operations
        |--------------------------------------------------------------------------
        */

        Route::resource('vehicles', VehicleController::class);
        Route::resource('drivers', DriverController::class);
        Route::resource('clients', ClientController::class);
        Route::resource('assignments', AssignmentController::class);
        Route::resource('trips', TripController::class);
        Route::resource('maintenances', MaintenanceController::class);
        Route::resource('leaves', LeaveController::class);

        /*
        |--------------------------------------------------------------------------
        | Finance
        |--------------------------------------------------------------------------
        */

        Route::post(
            'vendors/quick-store',
            [VendorController::class, 'quickStore']
        )->name('vendors.quick-store');

        Route::resource('vendors', VendorController::class);

        Route::get(
            'fuels/{id}/receipt',
            [FuelController::class, 'receipt']
        )->name('fuels.receipt');

        Route::resource('fuels', FuelController::class);

        Route::get(
            'expenses/{id}/receipt',
            [ExpenseController::class, 'receipt']
        )->name('expenses.receipt');

        Route::resource('expenses', ExpenseController::class);

        Route::get(
            'invoices/client-records/{clientId}',
            [InvoiceController::class, 'getClientRecords']
        )->name('invoices.client-records');

        Route::resource('invoices', InvoiceController::class);

        Route::get(
            'invoices/{id}/pdf',
            [InvoiceController::class, 'pdf']
        )->name('invoices.pdf');

        Route::post(
            'invoices/{id}/email',
            [InvoiceController::class, 'email']
        )->name('invoices.email');

        Route::get(
            'payrolls/employee-data/{driver}',
            [PayrollController::class, 'employeePayrollData']
        )->name('payrolls.employee-data');

        Route::resource('payrolls', PayrollController::class);

        Route::get(
            'traffic-fines/{id}/attachment',
            [TrafficFineController::class, 'attachment']
        )->name('traffic-fines.attachment');

        Route::resource('traffic-fines', TrafficFineController::class);

        Route::resource('driver-advances', DriverAdvanceController::class);

        Route::get(
            'payments/{payment}/attachment',
            [PaymentController::class, 'attachment']
        )->name('payments.attachment');

        Route::resource('payments', PaymentController::class);

        /*
        |--------------------------------------------------------------------------
        | Reports
        |--------------------------------------------------------------------------
        */

        Route::get('/reports', [ReportController::class, 'index'])
            ->name('reports.index');

        Route::get('/reports/data', [ReportController::class, 'data'])
            ->name('reports.data');

        /*
        |--------------------------------------------------------------------------
        | Alerts
        |--------------------------------------------------------------------------
        */

        Route::get('/alerts', [AlertController::class, 'index'])
            ->name('alerts.index');

        Route::patch('/alerts/{alert}/read', [AlertController::class, 'markAsRead'])
            ->name('alerts.read');

        Route::patch('/alerts/read-all', [AlertController::class, 'markAllAsRead'])
            ->name('alerts.read-all');

        /*
        |--------------------------------------------------------------------------
        | Roles & Permissions
        |--------------------------------------------------------------------------
        */

        Route::resource('roles', RoleController::class);

        Route::patch(
            'roles/{role}/toggle-status',
            [RoleController::class, 'toggleStatus']
        )->name('roles.toggle-status');

        Route::resource('users', UserController::class);

        /*
        |--------------------------------------------------------------------------
        | Documents
        |--------------------------------------------------------------------------
        */

        Route::get(
            'documents/{document}/file',
            [DocumentController::class, 'file']
        )->name('documents.file');

        Route::resource('documents', DocumentController::class);

        Route::post(
            'documents/{document}/replace',
            [DocumentController::class, 'replace']
        )->name('documents.replace');

        /*
        |--------------------------------------------------------------------------
        | Activity Logs
        |--------------------------------------------------------------------------
        */

        Route::get('/activity-logs', [ActivityLogController::class, 'index'])
            ->name('activity-logs.index');

        Route::get('/activity-logs/{activityLog}', [ActivityLogController::class, 'show'])
            ->name('activity-logs.show');

        /*
        |--------------------------------------------------------------------------
        | Error Logs
        |--------------------------------------------------------------------------
        */

        Route::get('error-logs', [ErrorLogController::class, 'index'])
            ->name('error-logs.index');

        Route::get('error-logs/{id}', [ErrorLogController::class, 'show'])
            ->name('error-logs.show');

        Route::patch('error-logs/{id}/resolve', [ErrorLogController::class, 'resolve'])
            ->name('error-logs.resolve');

        Route::patch('error-logs/{id}/reopen', [ErrorLogController::class, 'reopen'])
            ->name('error-logs.reopen');

        /*
        |--------------------------------------------------------------------------
        | Approval Requests
        |--------------------------------------------------------------------------
        */

        Route::get('/approval-requests', [ApprovalRequestController::class, 'index'])
            ->name('approval-requests.index');

        Route::get('/approval-requests/{approvalRequest}', [ApprovalRequestController::class, 'show'])
            ->name('approval-requests.show');

        Route::patch('/approval-requests/{approvalRequest}/approve', [ApprovalRequestController::class, 'approve'])
            ->name('approval-requests.approve');

        Route::patch('/approval-requests/{approvalRequest}/reject', [ApprovalRequestController::class, 'reject'])
            ->name('approval-requests.reject');

        /*
        |--------------------------------------------------------------------------
        | Settings
        |--------------------------------------------------------------------------
        */

        Route::middleware(['settings'])->group(function () {

            Route::get('/settings', [SettingController::class, 'index'])
                ->name('settings.index');

            Route::put('/settings', [SettingController::class, 'update'])
                ->name('settings.update');

        });

    });

});