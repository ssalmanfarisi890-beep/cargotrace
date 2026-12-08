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
| Rute REST API CargoTrace (Laravel Sanctum)
|--------------------------------------------------------------------------
|
| Endpoint RESTful API stateless sesuai Brief UAS CargoTrace Slide 12-13:
| - Autentikasi & Penerbitan Token (POST /login, POST /register, POST /logout, GET /user)
| - Manajemen Pengiriman Kargo & Kueri Terisolasi
| - Riwayat Checkpoint Pelacakan Multi-Kota
| - Data Master: Kurir Ekspedisi & Lokasi Hub/Terminal
| - Kendala Kargo & Penyelesaian Insiden
|
*/

// Endpoint Autentikasi Publik
Route::post('/register', [AuthController::class, 'register'])->name('api.register');
Route::post('/login', [AuthController::class, 'login'])->name('api.login');

// Endpoint API Terproteksi (Memerlukan Bearer Token Sanctum)
Route::middleware('auth:sanctum')->group(function () {
    // Profil Pengguna Saat Ini & Pencabutan Token
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');
    Route::get('/user', [AuthController::class, 'user'])->name('api.user');

    // Manajemen Pengiriman Kargo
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

    // Riwayat Checkpoint Pelacakan
    Route::get('/shipments/{shipment}/tracking', [TrackingController::class, 'index'])
        ->name('api.tracking.index');
    Route::post('/shipments/{shipment}/tracking', [TrackingController::class, 'store'])
        ->middleware('role:ADMIN,OPERATOR')
        ->name('api.tracking.store');

    // Data Master Kurir Ekspedisi
    Route::get('/carriers', [CarrierController::class, 'index'])->name('api.carriers.index');
    Route::post('/carriers', [CarrierController::class, 'store'])
        ->middleware('role:ADMIN')
        ->name('api.carriers.store');

    // Data Master Lokasi Hub / Terminal
    Route::get('/locations', [LocationController::class, 'index'])->name('api.locations.index');
    Route::post('/locations', [LocationController::class, 'store'])
        ->middleware('role:ADMIN')
        ->name('api.locations.store');

    // Kendala & Insiden Kargo
    Route::get('/shipments/{shipment}/exceptions', [ExceptionController::class, 'index'])
        ->name('api.exceptions.index');
    Route::post('/shipments/{shipment}/exceptions', [ExceptionController::class, 'store'])
        ->middleware('role:ADMIN,OPERATOR')
        ->name('api.exceptions.store');
    Route::patch('/exceptions/{exception}', [ExceptionController::class, 'update'])
        ->middleware('role:ADMIN,OPERATOR')
        ->name('api.exceptions.update');
});
