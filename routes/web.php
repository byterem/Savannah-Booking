<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\Owner\BlockedDayController;
use App\Http\Controllers\Owner\DashboardController;
use App\Http\Controllers\Owner\ReportsController;
use App\Http\Controllers\Owner\SettingsController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BookingController::class, 'create'])->name('booking.create');
Route::post('/book', [BookingController::class, 'store'])->middleware('throttle:10,1')->name('booking.store');
Route::get('/booking/{token}', [BookingController::class, 'show'])->name('booking.show');
Route::post('/booking/{token}/cancel', [BookingController::class, 'cancel'])->middleware('throttle:10,1')->name('booking.cancel');

Route::get('/login', [LoginController::class, 'show'])->middleware('throttle:10,1')->name('login');
Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->prefix('owner')->name('owner.')->group(function () {
    Route::get('/', [DashboardController::class, 'today'])->name('today');
    Route::get('/calendar', [DashboardController::class, 'calendar'])->name('calendar');
    Route::get('/bookings/create', [DashboardController::class, 'createBooking'])->name('bookings.create');
    Route::post('/bookings', [DashboardController::class, 'storeBooking'])->name('bookings.store');
    Route::post('/bookings/{booking}/confirm', [DashboardController::class, 'confirm'])->name('bookings.confirm');
    Route::post('/bookings/{booking}/seated', [DashboardController::class, 'seat'])->name('bookings.seated');
    Route::post('/bookings/{booking}/completed', [DashboardController::class, 'complete'])->name('bookings.completed');
    Route::post('/bookings/{booking}/no-show', [DashboardController::class, 'noShow'])->name('bookings.no-show');
    Route::post('/bookings/{booking}/cancel', [DashboardController::class, 'cancel'])->name('bookings.cancel');
    Route::post('/bookings/{booking}/deposit', [DashboardController::class, 'deposit'])->name('bookings.deposit');
    Route::post('/blocked-days', [BlockedDayController::class, 'store'])->name('blocked-days.store');
    Route::delete('/blocked-days/{blockedDay}', [BlockedDayController::class, 'destroy'])->name('blocked-days.destroy');

    Route::get('/reports', [ReportsController::class, 'index'])->name('reports');
    Route::get('/reports/export', [ReportsController::class, 'export'])->name('reports.export');
    Route::get('/reports/print', [ReportsController::class, 'print'])->name('reports.print');

    Route::get('/settings', [SettingsController::class, 'index'])->name('settings');
    Route::put('/settings/hours', [SettingsController::class, 'updateHours'])->name('settings.hours.update');
    Route::post('/settings/tables', [SettingsController::class, 'storeTable'])->name('settings.tables.store');
    Route::put('/settings/tables/{table}', [SettingsController::class, 'updateTable'])->name('settings.tables.update');
    Route::delete('/settings/tables/{table}', [SettingsController::class, 'destroyTable'])->name('settings.tables.destroy');
});
