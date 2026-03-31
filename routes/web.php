<?php

use App\Http\Controllers\ClassBookingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GymClassController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified', 'subscribed'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Subscription management — 'subscribed' is intentionally excluded so tenants
// can reach the plans page even after their subscription has lapsed.
Route::middleware(['auth', 'verified'])->prefix('subscription')->name('subscription.')->group(function () {
    Route::get('/',        [SubscriptionController::class, 'index'])   ->name('index');
    Route::post('/',       [SubscriptionController::class, 'store'])   ->name('store');
    Route::delete('/',     [SubscriptionController::class, 'cancel'])  ->name('cancel');
    Route::post('/renew',  [SubscriptionController::class, 'renew'])   ->name('renew');
    Route::get('/expired', [SubscriptionController::class, 'expired']) ->name('expired');
});

// User management — Owner / Admin only (enforced in controller)
Route::middleware(['auth', 'verified', 'subscribed'])->group(function () {
    Route::get('/users',          [UserController::class, 'index'])  ->name('users.index');
    Route::post('/users',         [UserController::class, 'store'])  ->name('users.store');
    Route::put('/users/{user}',   [UserController::class, 'update']) ->name('users.update');
    Route::delete('/users/{user}',[UserController::class, 'destroy'])->name('users.destroy');
});

// Gym classes — viewable by all authenticated subscribers, bookable by everyone
Route::middleware(['auth', 'verified', 'subscribed'])->group(function () {
    // Class CRUD (read: all roles; write: Owner/Admin enforced in controller)
    Route::get('/gym-classes',           [GymClassController::class, 'index'])  ->name('gym-classes.index');
    Route::get('/gym-classes/{gymClass}', [GymClassController::class, 'show'])   ->name('gym-classes.show');
    Route::post('/gym-classes',           [GymClassController::class, 'store'])  ->name('gym-classes.store');
    Route::put('/gym-classes/{gymClass}', [GymClassController::class, 'update']) ->name('gym-classes.update');
    Route::delete('/gym-classes/{gymClass}', [GymClassController::class, 'destroy'])->name('gym-classes.destroy');

    // Per-class booking actions (any authenticated subscriber)
    Route::post('/gym-classes/{gymClass}/book',   [ClassBookingController::class, 'store'])  ->name('gym-classes.bookings.store');
    Route::delete('/gym-classes/{gymClass}/book', [ClassBookingController::class, 'destroy'])->name('gym-classes.bookings.destroy');
});

require __DIR__.'/auth.php';
