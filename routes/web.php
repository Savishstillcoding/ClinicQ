<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Patient\AppointmentController;
use App\Http\Controllers\Patient\DashboardController as PatientDashboardController;
use App\Http\Controllers\Staff\DashboardController as StaffDashboardController;
use Illuminate\Support\Facades\Route;

// ---------- Public ----------
Route::view('/', 'home')->name('home');
Route::view('/privacy', 'privacy')->name('privacy');

// ---------- Guests only (logged-in users are sent to their dashboard) ----------
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:10,1');

    Route::get('/login', [LoginController::class, 'create'])->name('login');
    // At most 5 log-in attempts per minute per IP: slows down password guessing.
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1');
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// ---------- Patients ----------
Route::middleware(['auth', 'role:patient'])->prefix('my')->name('patient.')->group(function () {
    Route::get('/', PatientDashboardController::class)->name('dashboard');

    // Booking: pick a day, then a time (same URL, ?date=), then confirm.
    Route::get('/book', [AppointmentController::class, 'create'])->name('book');
    Route::post('/book', [AppointmentController::class, 'store'])
        ->middleware('throttle:10,1')->name('appointments.store');
    Route::post('/appointments/{appointment}/cancel', [AppointmentController::class, 'cancel'])
        ->name('appointments.cancel');
});

// ---------- Staff (admin can also use the staff screens) ----------
Route::middleware(['auth', 'role:staff,admin'])->prefix('staff')->name('staff.')->group(function () {
    Route::get('/', StaffDashboardController::class)->name('dashboard');
});

// ---------- Admin ----------
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::view('/', 'admin.dashboard')->name('dashboard');
});
