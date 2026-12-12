<?php

use App\Http\Controllers\Admin\PasswordController as AdminPasswordController;
use App\Http\Controllers\Admin\StaffController as AdminStaffController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BoardController;
use App\Http\Controllers\CronController;
use App\Http\Controllers\Patient\AppointmentController;
use App\Http\Controllers\Patient\DashboardController as PatientDashboardController;
use App\Http\Controllers\Patient\ProfileController;
use App\Http\Controllers\Patient\QueueController as PatientQueueController;
use App\Http\Controllers\Patient\TelegramController;
use App\Http\Controllers\Staff\DashboardController as StaffDashboardController;
use App\Http\Controllers\Staff\QueueController as StaffQueueController;
use App\Http\Controllers\Staff\RescheduleController;
use App\Http\Controllers\TelegramWebhookController;
use Illuminate\Support\Facades\Route;

// ---------- Public ----------
Route::view('/', 'home')->name('home');
Route::view('/privacy', 'privacy')->name('privacy');

// Waiting-room screen: numbers only, no names, so it needs no log-in.
Route::get('/board', [BoardController::class, 'show'])->name('board');
Route::get('/board.json', [BoardController::class, 'data'])->name('board.data');

// Telegram and the daily reminder trigger: each checks its own secret.
Route::post('/telegram/webhook', TelegramWebhookController::class)->name('telegram.webhook');
Route::get('/cron/reminders/{secret}', [CronController::class, 'reminders'])
    ->middleware('throttle:10,1')->name('cron.reminders');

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
    Route::post('/book/review', [AppointmentController::class, 'review'])->name('book.review');
    Route::get('/book/confirm', [AppointmentController::class, 'confirm'])->name('book.confirm');
    Route::post('/book', [AppointmentController::class, 'store'])
        ->middleware('throttle:10,1')->name('appointments.store');
    Route::post('/appointments/{appointment}/cancel', [AppointmentController::class, 'cancel'])
        ->name('appointments.cancel');

    // My details: name, mobile number, password.
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
    // At most 5 tries a minute: slows down someone guessing the current password.
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])
        ->middleware('throttle:5,1')->name('profile.password');

    // Today's line, polled by the patient page every few seconds.
    Route::get('/queue.json', [PatientQueueController::class, 'data'])->name('queue.data');

    // Telegram notifications.
    Route::post('/telegram/connect', [TelegramController::class, 'connect'])->name('telegram.connect');
    Route::post('/telegram/disconnect', [TelegramController::class, 'disconnect'])->name('telegram.disconnect');
});

// ---------- Staff (admin can also use the staff screens) ----------
Route::middleware(['auth', 'role:staff,admin'])->prefix('staff')->name('staff.')->group(function () {
    Route::get('/', StaffDashboardController::class)->name('dashboard');

    // Today's line: check in, walk-ins, Call next, Skip, Recall.
    Route::post('/queue/check-in/{appointment}', [StaffQueueController::class, 'checkIn'])->name('queue.check-in');
    Route::post('/queue/walk-in', [StaffQueueController::class, 'walkIn'])->name('queue.walk-in');
    Route::post('/queue/call-next', [StaffQueueController::class, 'callNext'])->name('queue.call-next');
    Route::post('/queue/skip', [StaffQueueController::class, 'skip'])->name('queue.skip');
    Route::post('/queue/{entry}/recall', [StaffQueueController::class, 'recall'])->name('queue.recall');

    // Move a booking to a new date and time.
    Route::get('/appointments/{appointment}/move', [RescheduleController::class, 'edit'])->name('appointments.move');
    Route::post('/appointments/{appointment}/move', [RescheduleController::class, 'update'])->name('appointments.move.update');
});

// ---------- Admin ----------
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminStaffController::class, 'index'])->name('dashboard');
    Route::post('/staff', [AdminStaffController::class, 'store'])->name('staff.store');
    Route::post('/staff/{user}/remove', [AdminStaffController::class, 'destroy'])->name('staff.remove');

    // Someone forgot their password: the admin sets a new one and tells them in person.
    Route::post('/password', [AdminPasswordController::class, 'update'])->name('password.reset');
});
