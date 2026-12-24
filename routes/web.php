<?php

use App\Http\Controllers\Admin\RestaurantController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\DirectoryController;
use App\Http\Controllers\Owner\BlockedDayController;
use App\Http\Controllers\Owner\DashboardController;
use App\Http\Controllers\Owner\ReportsController;
use App\Http\Controllers\Owner\SettingsController;
use App\Http\Middleware\ForcePasswordChange;
use Illuminate\Support\Facades\Route;

// Public directory & sitemap
Route::get('/', [DirectoryController::class, 'index'])->name('home');
Route::get('/sitemap.xml', [DirectoryController::class, 'sitemap'])->name('sitemap');

// Public restaurant pages & booking flow
Route::get('/r/{slug}', [DirectoryController::class, 'show'])->name('restaurants.show');
Route::get('/r/{slug}/book', [BookingController::class, 'create'])->name('restaurants.book');
Route::post('/r/{slug}/book', [BookingController::class, 'store'])
    ->middleware(['throttle:10,1', 'throttle:booking-phone'])
    ->name('restaurants.booking.store');
Route::get('/r/{slug}/booking/{token}', [BookingController::class, 'show'])->name('restaurants.booking.show');
Route::post('/r/{slug}/booking/{token}/cancel', [BookingController::class, 'cancel'])->middleware('throttle:10,1')->name('restaurants.booking.cancel');

// Legacy booking link redirect
Route::get('/booking/{token}', [BookingController::class, 'legacyShow'])->name('booking.show');

// Auth
Route::get('/login', [LoginController::class, 'show'])->middleware('throttle:10,1')->name('login');
Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/password', [PasswordController::class, 'update'])->name('password.update');
});

// Platform admin (restaurants management)
Route::middleware(['auth', ForcePasswordChange::class])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/restaurants', [RestaurantController::class, 'index'])->name('restaurants.index');
    Route::get('/restaurants/create', [RestaurantController::class, 'create'])->name('restaurants.create');
    Route::post('/restaurants', [RestaurantController::class, 'store'])->name('restaurants.store');
    Route::get('/restaurants/{restaurant}/edit', [RestaurantController::class, 'edit'])->name('restaurants.edit');
    Route::put('/restaurants/{restaurant}', [RestaurantController::class, 'update'])->name('restaurants.update');
    Route::post('/restaurants/{restaurant}/toggle-publish', [RestaurantController::class, 'togglePublish'])->name('restaurants.toggle-publish');
});

// Owner & receptionist dashboard (scoped to user's restaurant)
Route::middleware(['auth', ForcePasswordChange::class])->prefix('owner')->name('owner.')->group(function () {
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
