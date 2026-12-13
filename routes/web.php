<?php

use App\Enums\Role;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PublicController;
use Illuminate\Support\Facades\Route;

// Website publik (tahap 4)
Route::controller(PublicController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/armada', 'fleet')->name('fleet');
    Route::get('/armada/{car}', 'show')->name('fleet.show');
    Route::get('/cek-pemesanan', 'status')->name('booking.status');
});

// Route login dan logout sudah didaftarkan oleh Fortify.
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // /admin, /staff, /driver, /owner: masing-masing hanya untuk role-nya.
    foreach (Role::cases() as $role) {
        Route::middleware('role:'.$role->value)
            ->prefix($role->value)
            ->name($role->value.'.')
            ->group(function () use ($role) {
                Route::view('/dashboard', 'dashboard', ['role' => $role])->name('dashboard');
            });
    }
});
