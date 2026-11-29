<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CarrierController;
use App\Http\Controllers\Api\ExceptionController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\ShipmentController;
use App\Http\Controllers\Api\TrackingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| CargoTrace REST API Routes (Laravel Sanctum)
|--------------------------------------------------------------------------
|
| Stateless RESTful API endpoints matching CargoTrace UAS Brief Slides 12-13:
| - Authentication & Token Issuance (POST /login, POST /register, POST /logout, GET /user)
| - Shipments Management & Scoped Queries
| - Multi-City Tracking Timeline Checkpoints
| - Master Data: Carriers & Locations
| - Cargo Exceptions & Incident Resolution
|
*/

// Public Authentication Endpoints
Route::post('/register', [AuthController::class, 'register'])->name('api.register');
Route::post('/login', [AuthController::class, 'login'])->name('api.login');

// Protected API Endpoints (Requires Sanctum Bearer Token)
Route::middleware('auth:sanctum')->group(function () {
    // Current User Profile & Invalidate Token
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');
    Route::get('/user', [AuthController::class, 'user'])->name('api.user');

    // Shipments Management
    Route::get('/shipments', [ShipmentController::class, 'index'])->name('api.shipments.index');
    Route::post('/shipments', [ShipmentController::class, 'store'])
        ->middleware('role:ADMIN,OPERATOR')
        ->name('api.shipments.store');
    Route::get('/shipments/{shipment}', [ShipmentController::class, 'show'])->name('api.shipments.show');
    Route::match(['put', 'patch'], '/shipments/{shipment}', [ShipmentController::class, 'update'])
        ->middleware('role:ADMIN,OPERATOR')
        ->name('api.shipments.update');
    Route::delete('/shipments/{shipment}', [ShipmentController::class, 'destroy'])
        ->middleware('role:ADMIN,OPERATOR')
        ->name('api.shipments.destroy');

    // Tracking Events
    Route::get('/shipments/{shipment}/tracking', [TrackingController::class, 'index'])
        ->name('api.tracking.index');
    Route::post('/shipments/{shipment}/tracking', [TrackingController::class, 'store'])
        ->middleware('role:ADMIN,OPERATOR')
        ->name('api.tracking.store');

    // Carriers Master Data
    Route::get('/carriers', [CarrierController::class, 'index'])->name('api.carriers.index');
    Route::post('/carriers', [CarrierController::class, 'store'])
        ->middleware('role:ADMIN')
        ->name('api.carriers.store');

    // Locations Master Data
    Route::get('/locations', [LocationController::class, 'index'])->name('api.locations.index');
    Route::post('/locations', [LocationController::class, 'store'])
        ->middleware('role:ADMIN')
        ->name('api.locations.store');

    // Cargo Exceptions
    Route::get('/shipments/{shipment}/exceptions', [ExceptionController::class, 'index'])
        ->name('api.exceptions.index');
    Route::post('/shipments/{shipment}/exceptions', [ExceptionController::class, 'store'])
        ->middleware('role:ADMIN,OPERATOR')
        ->name('api.exceptions.store');
    Route::patch('/exceptions/{exception}', [ExceptionController::class, 'update'])
        ->middleware('role:ADMIN,OPERATOR')
        ->name('api.exceptions.update');
});
