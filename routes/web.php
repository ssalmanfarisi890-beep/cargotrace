<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerShipmentController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| CargoTrace Phase 2 Routes:
| Authentication, Role-Based Access Control, Initial Dashboards & Customer Data Isolation.
|
*/

// Root redirect: goes to login or user's respective role dashboard
Route::get('/', function () {
    if (Auth::check()) {
        return redirect(Auth::user()->dashboardUrl());
    }

    return redirect()->route('login');
});

// Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Admin Area (role: ADMIN)
    Route::middleware('role:ADMIN')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');
    });

    // Operator Area (role: OPERATOR)
    Route::middleware('role:OPERATOR')->prefix('operator')->name('operator.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'operator'])->name('dashboard');
    });

    // Customer Area (role: CUSTOMER)
    Route::middleware('role:CUSTOMER')->prefix('customer')->name('customer.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'customer'])->name('dashboard');
        Route::get('/shipments/{shipment}', [CustomerShipmentController::class, 'show'])->name('shipments.show');
    });
});
