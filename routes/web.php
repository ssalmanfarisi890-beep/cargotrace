<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CarrierController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\ShipmentExceptionController;
use App\Http\Controllers\TrackingEventController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Rute Platform CargoTrace:
| Fase 1: Database & Data Awal (Seeders)
| Fase 2: Autentikasi, Hak Akses (RBAC) & Isolasi Data Pelanggan
| Fase 3: Data Master (Kurir & Lokasi) + Manajemen Pengiriman & Item Kargo
|
*/

// Pengalihan rute utama (root)
Route::get('/', function () {
    if (Auth::check()) {
        return redirect(Auth::user()->dashboardUrl());
    }

    return redirect()->route('login');
});

// Rute Autentikasi Tamu (Guest)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

// Rute untuk Pengguna yang Sudah Masuk (Terautentikasi)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Area Khusus Administrator (peran: ADMIN)
    Route::middleware('role:ADMIN')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');

        // Manajemen Data Master (Kurir Ekspedisi & Hub Pelabuhan)
        Route::resource('carriers', CarrierController::class)->except(['show']);
        Route::resource('locations', LocationController::class)->except(['show']);

        // User Management (Pengelolaan Pengguna oleh Admin)
        Route::resource('users', UserController::class);

        // System Audit Logs (Riwayat Aktivitas Sistem, Read-Only)
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
        Route::get('/audit-logs/{auditLog}', [AuditLogController::class, 'show'])->name('audit-logs.show');
    });

    // Area Khusus Operator Logistik (peran: OPERATOR)
    Route::middleware('role:OPERATOR')->prefix('operator')->name('operator.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'operator'])->name('dashboard');
    });

    // Area Khusus Pelanggan (peran: CUSTOMER)
    Route::middleware('role:CUSTOMER')->prefix('customer')->name('customer.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'customer'])->name('dashboard');

        // Rute kompatibilitas dari Fase 2
        Route::get('/shipments/{shipment}', [ShipmentController::class, 'show'])->name('shipments.show');
    });

    // Manajemen Pengiriman Kargo Terpadu (Otorisasi diatur oleh ShipmentPolicy)
    Route::resource('shipments', ShipmentController::class);

    // Fase 5: Kalkulasi Estimasi Tiba (ETA) & Deteksi Keterlambatan
    Route::patch('/shipments/{shipment}/eta', [ShipmentController::class, 'updateEta'])
        ->middleware('role:ADMIN,OPERATOR')
        ->name('shipments.update-eta');

    // Fase 4: Sistem Pelacakan & Manajemen Checkpoint Perjalanan
    Route::get('/track', [TrackingEventController::class, 'track'])->name('track');
    Route::post('/shipments/{shipment}/tracking-events', [TrackingEventController::class, 'store'])
        ->middleware('role:ADMIN,OPERATOR')
        ->name('tracking-events.store');
    Route::patch('/tracking-events/{trackingEvent}', [TrackingEventController::class, 'update'])
        ->middleware('role:ADMIN')
        ->name('tracking-events.update');

    // Fase 6: Manajemen Kendala & Insiden Kargo (Exceptions)
    Route::get('/exceptions', [ShipmentExceptionController::class, 'index'])
        ->middleware('role:ADMIN,OPERATOR')
        ->name('exceptions.index');
    Route::get('/exceptions/{exception}', [ShipmentExceptionController::class, 'show'])
        ->name('exceptions.show');
    Route::post('/shipments/{shipment}/exceptions', [ShipmentExceptionController::class, 'store'])
        ->middleware('role:ADMIN,OPERATOR')
        ->name('shipments.exceptions.store');
    Route::patch('/exceptions/{exception}', [ShipmentExceptionController::class, 'update'])
        ->middleware('role:ADMIN,OPERATOR')
        ->name('exceptions.update');

    // Fase 8: Manajemen Notifikasi Sistem
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
});
