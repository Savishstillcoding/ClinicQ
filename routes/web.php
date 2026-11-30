<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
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
    Route::view('/', 'patient.dashboard')->name('dashboard');
});

// ---------- Staff (admin can also use the staff screens) ----------
Route::middleware(['auth', 'role:staff,admin'])->prefix('staff')->name('staff.')->group(function () {
    Route::view('/', 'staff.dashboard')->name('dashboard');
});

// ---------- Admin ----------
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::view('/', 'admin.dashboard')->name('dashboard');
});
