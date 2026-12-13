<?php

use App\Enums\Role;
use App\Http\Controllers\Admin;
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

    // Dashboard Admin dan manajemen armada (tahap 5)
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', Admin\DashboardController::class)->name('dashboard');

        Route::middleware('permission:cars.manage')->group(function () {
            Route::resource('kategori', Admin\CategoryController::class)
                ->except(['show', 'create'])
                ->parameters(['kategori' => 'category'])
                ->names('categories');

            Route::resource('mobil', Admin\CarController::class)
                ->except('show')
                ->parameters(['mobil' => 'car'])
                ->names('cars');
            Route::post('mobil/{car}/pulihkan', [Admin\CarController::class, 'restore'])->name('cars.restore');

            // scopeBindings: foto harus milik mobil yang ada di URL.
            Route::scopeBindings()->controller(Admin\CarImageController::class)->group(function () {
                Route::post('mobil/{car}/foto', 'store')->name('cars.images.store');
                Route::put('mobil/{car}/foto/{image}', 'primary')->name('cars.images.primary');
                Route::delete('mobil/{car}/foto/{image}', 'destroy')->name('cars.images.destroy');
            });

            Route::get('harga', [Admin\PriceController::class, 'edit'])->name('prices.edit');
            Route::put('harga', [Admin\PriceController::class, 'update'])->name('prices.update');
        });
    });

    // /staff, /driver, /owner: masing-masing hanya untuk role-nya.
    foreach ([Role::Staff, Role::Driver, Role::Owner] as $role) {
        Route::middleware('role:'.$role->value)
            ->prefix($role->value)
            ->name($role->value.'.')
            ->group(function () use ($role) {
                Route::view('/dashboard', 'dashboard', ['role' => $role])->name('dashboard');
            });
    }
});
