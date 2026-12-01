<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\ExceptionController;
use App\Http\Controllers\Api\LiveController;
use App\Http\Controllers\Api\ShipmentController;
use App\Http\Controllers\Api\TrackingController;
use App\Http\Middleware\EnsureActive;
use App\Http\Middleware\ForceJson;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Support\Facades\Route;

Route::name('api.')->middleware(ForceJson::class)->group(function () {
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware(['auth:sanctum', EnsureActive::class])->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('user', [AuthController::class, 'user']);

        Route::apiResource('shipments', ShipmentController::class);
        Route::get('shipments/{shipment}/tracking', [TrackingController::class, 'index']);
        Route::post('shipments/{shipment}/tracking', [TrackingController::class, 'store']);
        Route::get('shipments/{shipment}/exceptions', [ExceptionController::class, 'index']);
        Route::post('shipments/{shipment}/exceptions', [ExceptionController::class, 'store']);
        Route::patch('exceptions/{exception}', [ExceptionController::class, 'update']);
        Route::get('shipments/{shipment}/weather', [LiveController::class, 'weather']);

        Route::get('carriers', [CatalogController::class, 'carriers']);
        Route::get('locations', [CatalogController::class, 'locations']);
        Route::middleware(RoleMiddleware::class . ':admin')->group(function () {
            Route::post('carriers', [CatalogController::class, 'storeCarrier']);
            Route::post('locations', [CatalogController::class, 'storeLocation']);
            Route::post('shipments/{shipment}/assign', [ShipmentController::class, 'assign']);
        });

        Route::get('live/positions', [LiveController::class, 'positions']);
        Route::get('live/stats', [LiveController::class, 'stats']);
        Route::get('live/weather', [LiveController::class, 'weatherAll']);
        Route::get('live/currency', [LiveController::class, 'currency']);
    });
});
