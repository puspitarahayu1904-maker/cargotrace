<?php

use App\Http\Controllers\Web\ErdController;
use App\Http\Controllers\Api\LiveController;
use App\Http\Controllers\Web\Admin\AuditLogController;
use App\Http\Controllers\Web\Admin\CarrierController;
use App\Http\Controllers\Web\Admin\LocationController;
use App\Http\Controllers\Web\Admin\SettingsController;
use App\Http\Controllers\Web\Admin\UserController;
use App\Http\Controllers\Web\AuthWebController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\ReportController;
use App\Http\Controllers\Web\ShipmentWebController;
use App\Http\Middleware\EnsureActive;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;

Route::middleware(SetLocale::class)->group(function () {

Route::get('/lang/{locale}', function (string $locale) {
    abort_unless(in_array($locale, SetLocale::SUPPORTED, true), 404);
    session(['locale' => $locale]);
    return redirect()->back();
})->name('lang.switch');

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthWebController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthWebController::class, 'login'])->middleware('throttle:10,1');

    // self-service sign-up: always creates a Customer account
    Route::get('/register', [AuthWebController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthWebController::class, 'register'])->middleware('throttle:6,1');
});

Route::middleware(['auth', EnsureActive::class])->group(function () {
    Route::post('/logout', [AuthWebController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/notifications/read', [DashboardController::class, 'readNotifications'])->name('notifications.read');

    // JSON used by the live map & charts (same logic as the REST API, session-authenticated)
    Route::get('/live/positions', [LiveController::class, 'positions']);
    Route::get('/live/stats', [LiveController::class, 'stats']);
    Route::get('/live/weather', [LiveController::class, 'weatherAll']);
    Route::get('/live/currency', [LiveController::class, 'currency']);
    Route::get('/live/weather/{shipment}', [LiveController::class, 'weather']);

    // Reports: every role may open them, data is scoped on the server (customers only see their own shipments)
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');

    Route::get('/shipments', [ShipmentWebController::class, 'index'])->name('shipments.index');

    Route::middleware(RoleMiddleware::class . ':admin,operator')->group(function () {
        Route::get('/shipments/create', [ShipmentWebController::class, 'create'])->name('shipments.create');
        Route::post('/shipments', [ShipmentWebController::class, 'store'])->name('shipments.store');
        Route::post('/shipments/{shipment}/events', [ShipmentWebController::class, 'addEvent'])->name('shipments.events.store');
        Route::post('/shipments/{shipment}/exceptions', [ShipmentWebController::class, 'addException'])->name('shipments.exceptions.store');
        Route::patch('/exceptions/{exception}', [ShipmentWebController::class, 'updateException'])->name('exceptions.update');
        Route::get('/shipments/{shipment}/edit', [ShipmentWebController::class, 'edit'])->name('shipments.edit');
        Route::put('/shipments/{shipment}', [ShipmentWebController::class, 'update'])->name('shipments.update');
    });

    Route::get('/shipments/{shipment}', [ShipmentWebController::class, 'show'])->name('shipments.show');

    // Admin only (authorization is enforced by the policy / role middleware on the server)
    Route::middleware(RoleMiddleware::class . ':admin')->group(function () {
        Route::delete('/shipments/{shipment}', [ShipmentWebController::class, 'destroy'])->name('shipments.destroy');
        Route::post('/shipments/{shipment}/assign', [ShipmentWebController::class, 'assign'])->name('shipments.assign');

        Route::prefix('admin')->name('admin.')->group(function () {
            Route::resource('users', UserController::class)->except(['create', 'show', 'destroy']);
            Route::resource('carriers', CarrierController::class)->except(['create', 'show']);
            Route::resource('locations', LocationController::class)->except(['create', 'show']);
            Route::get('geocode', [LocationController::class, 'geocode'])->name('geocode');
            Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit.index');
            Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
            Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');
        });
    });
});

});
