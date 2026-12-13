<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\ParkingRecordsController;
use App\Http\Controllers\PredictionController;

// Default website URL
Route::get('/', function () {
    return redirect()->route('login');
});

// Login
Route::get('/login', [LoginController::class, 'showLogin'])
    ->name('login');

Route::post('/login', [LoginController::class, 'login'])
    ->name('login.submit');

// Dashboard (indexGuard or indexDriver, depending on the role)
Route::get('/index', [ParkingRecordsController::class, 'index'])
    ->name('dashboard');

// Slot status history (guard) -> table slot_status_history
Route::get('/slot-history', [ParkingRecordsController::class, 'history'])->name('slot-history.index');
Route::post('/slot-history', [ParkingRecordsController::class, 'storeHistory'])->name('slot-history.store');

// Reservations -> table reservation_management
Route::get('/reservations', [ParkingRecordsController::class, 'reservations'])->name('reservations.index');
Route::post('/reservations', [ParkingRecordsController::class, 'storeReservation'])->name('reservations.store');
Route::patch('/reservations/{reservation}/status', [ParkingRecordsController::class, 'updateReservationStatus'])->name('reservations.status');

// Logout
Route::post('/logout', [LoginController::class, 'logout'])
    ->name('logout');

Route::post('/ai/predict', [PredictionController::class, 'predict'])
    ->name('ai.predict');