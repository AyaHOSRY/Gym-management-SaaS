<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BookingController;
use App\Http\Controllers\Api\V1\ClassBookingController;
use App\Http\Controllers\Api\V1\GymClassController;
use App\Http\Controllers\Api\V1\SubscriptionController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1
|--------------------------------------------------------------------------
| All routes are prefixed with /api/v1 via the route registration in
| bootstrap/app.php. Authentication uses Laravel Sanctum bearer tokens.
|
| Public (no token required):
|   POST /api/v1/auth/login
|
| Protected (Bearer token required):
|   All other routes
*/

Route::prefix('v1')->name('api.v1.')->group(function () {

    // ── Auth ─────────────────────────────────────────────────────────────────
    Route::prefix('auth')->name('auth.')->group(function () {
        Route::post('login',  [AuthController::class, 'login']) ->name('login');

        Route::middleware('auth:sanctum')->group(function () {
            Route::post('logout', [AuthController::class, 'logout'])->name('logout');
            Route::get('me',      [AuthController::class, 'me'])    ->name('me');
        });
    });

    // ── Protected routes (Sanctum + tenant identification) ───────────────────
    Route::middleware(['auth:sanctum', 'tenant'])->group(function () {

        // Plans (read-only, available to all authenticated users)
        Route::get('plans', [SubscriptionController::class, 'plans'])->name('plans.index');

        // Users (Owner / Admin only — gate in controller or via route middleware)
        Route::apiResource('users', UserController::class);

        // Bookings
        Route::apiResource('bookings', BookingController::class);

        // Gym classes + class bookings
        Route::apiResource('gym-classes', GymClassController::class);
        Route::get('gym-classes/{gymClass}/slots',    [GymClassController::class,   'slots'])     ->name('gym-classes.slots');
        Route::get('gym-classes/{gymClass}/bookings', [ClassBookingController::class, 'index'])   ->name('gym-classes.bookings.index');
        Route::post('gym-classes/{gymClass}/bookings',[ClassBookingController::class, 'store'])   ->name('gym-classes.bookings.store');
        Route::delete('gym-classes/{gymClass}/bookings',[ClassBookingController::class,'destroy'])->name('gym-classes.bookings.destroy');
        Route::get('my-bookings',                    [ClassBookingController::class, 'myBookings'])->name('my-bookings');

        // Subscriptions
        Route::prefix('subscriptions')->name('subscriptions.')->group(function () {
            Route::get('/',        [SubscriptionController::class, 'index'])  ->name('index');
            Route::get('/active',  [SubscriptionController::class, 'active']) ->name('active');
            Route::post('/',       [SubscriptionController::class, 'store'])  ->name('store');
            Route::post('/renew',  [SubscriptionController::class, 'renew']) ->name('renew');
            Route::delete('/',     [SubscriptionController::class, 'cancel']) ->name('cancel');
        });
    });
});
