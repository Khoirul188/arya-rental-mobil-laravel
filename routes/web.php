<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Driver;
use App\Http\Controllers\Owner;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReportExportController;
use App\Http\Controllers\Staff;
use Illuminate\Support\Facades\Route;

// Website publik (tahap 4)
Route::controller(PublicController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/armada', 'fleet')->name('fleet');
    Route::get('/armada/{car}', 'show')->name('fleet.show');
});

// Pemesanan publik (tahap 6). throttle membatasi percobaan per menit dari satu alamat IP.
Route::controller(BookingController::class)->group(function () {
    Route::post('/armada/{car}/pesan', 'store')->middleware('throttle:5,1')->name('booking.store');
    Route::get('/pemesanan/berhasil', 'done')->name('booking.done');
    Route::get('/cek-pemesanan', 'status')->name('booking.status');
    Route::post('/cek-pemesanan', 'check')->middleware('throttle:10,1')->name('booking.check');
});

// Halaman bayar pelanggan (tahap 7). Token acak menggantikan login.
Route::controller(PaymentController::class)->prefix('pembayaran/{token}')->group(function () {
    Route::get('/', 'show')->middleware('throttle:60,1')->name('booking.payment');
    Route::post('/', 'store')->middleware('throttle:5,1')->name('booking.payment.store');
    Route::get('/kuitansi', 'receipt')->middleware('throttle:60,1')->name('booking.receipt');
    Route::get('/invoice', 'invoice')->middleware('throttle:30,1')->name('booking.invoice');
});

// Route login dan logout sudah didaftarkan oleh Fortify.
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Pemberitahuan internal (SYS-01), untuk semua peran
    Route::controller(NotificationController::class)->prefix('notifikasi')->name('notifications.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/baca-semua', 'readAll')->name('read-all');
        Route::post('/{id}/buka', 'open')->name('open');
    });

    // Dashboard Admin dan manajemen armada (tahap 5)
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', Admin\DashboardController::class)->name('dashboard');

        // Pembayaran (tahap 7)
        Route::controller(Admin\PaymentController::class)->group(function () {
            Route::middleware('permission:payments.verify')->prefix('pembayaran')->name('payments.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/{payment}/bukti', 'proof')->name('proof');
                Route::post('/{payment}/verifikasi', 'verify')->name('verify');
                Route::post('/{payment}/tolak', 'reject')->name('reject');
            });
        });

        // Pengguna dan sopir (tahap 9)
        Route::middleware('permission:users.manage')->group(function () {
            Route::resource('pengguna', Admin\UserController::class)
                ->except(['show', 'destroy'])
                ->parameters(['pengguna' => 'user'])
                ->names('users');
        });
        Route::post('pemesanan/{booking}/sopir', [Admin\AssignmentController::class, 'store'])->middleware('permission:drivers.manage')->name('bookings.driver');

        // Promo dan testimoni (WEB-01, WEB-02)
        Route::middleware('permission:settings.manage')->group(function () {
            Route::resource('promo', Admin\PromoController::class)->except(['show', 'create'])->parameters(['promo' => 'promo'])->names('promos');
            Route::resource('testimoni', Admin\TestimonialController::class)->except(['show', 'create'])->parameters(['testimoni' => 'testimonial'])->names('testimonials');
            Route::resource('faq', Admin\FaqController::class)->except(['show', 'create'])->parameters(['faq' => 'faq'])->names('faqs');
            Route::get('ketentuan', [Admin\TermsController::class, 'edit'])->name('terms.edit');
            Route::put('ketentuan', [Admin\TermsController::class, 'update'])->name('terms.update');
            Route::patch('testimoni/{testimonial}/tayang', [Admin\TestimonialController::class, 'toggle'])->name('testimonials.toggle');
        });

        // Log aktivitas (SYS-02)
        Route::get('log-aktivitas', [Admin\ActivityLogController::class, 'index'])->middleware('permission:activity-logs.view')->name('activity.index');

        Route::middleware('permission:settings.manage')->group(function () {
            Route::get('pengaturan', [Admin\SettingController::class, 'edit'])->name('settings.edit');
            Route::put('pengaturan', [Admin\SettingController::class, 'update'])->name('settings.update');
        });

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

            // Riwayat perawatan (CAR-06)
            Route::scopeBindings()->controller(Admin\MaintenanceController::class)->prefix('mobil/{car}/perawatan')->name('cars.maintenance.')->group(function () {
                Route::post('/', 'store')->name('store');
                Route::post('/{maintenance}/selesai', 'finish')->name('finish');
                Route::post('/{maintenance}/batal', 'cancel')->name('cancel');
            });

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

    // Dipakai Admin dan Staf. Yang boleh dilakukan ditentukan permission masing-masing.
    Route::middleware('role:admin|staff')->prefix('admin')->name('admin.')->group(function () {
        // Pemesanan (tahap 6)
        Route::controller(Admin\BookingController::class)->prefix('pemesanan')->name('bookings.')->group(function () {
            // Harus sebelum /{booking}, kalau tidak "baru" dibaca sebagai kode pemesanan.
            Route::middleware('permission:bookings.create')->group(function () {
                Route::get('/baru', 'create')->name('create');
                Route::post('/baru', 'store')->name('store');
            });
            Route::post('/{booking}/perpanjang', 'extend')->middleware('permission:bookings.extend')->name('extend');
            Route::middleware('permission:bookings.view')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/{booking}', 'show')->name('show');
            });
            Route::middleware('permission:bookings.approve')->group(function () {
                // scopeBindings: dokumen harus milik pemesanan yang ada di URL.
                Route::get('/{booking}/dokumen/{document}', 'document')->scopeBindings()->name('document');
                Route::post('/{booking}/setujui', 'approve')->name('approve');
                Route::post('/{booking}/tolak', 'reject')->name('reject');
                Route::post('/{booking}/batalkan', 'cancel')->name('cancel');
            });
        });

        // Staf yang diberi izin boleh mencatat pembayaran; pengembalian dana hanya pemeriksa.
        Route::controller(Admin\PaymentController::class)->group(function () {
            Route::post('pemesanan/{booking}/pembayaran', 'store')->middleware('permission:payments.record')->name('bookings.payments.store');
            Route::post('pemesanan/{booking}/refund', 'refund')->middleware('permission:payments.verify')->name('bookings.payments.refund');
            Route::get('pemesanan/{booking}/kuitansi', 'receipt')->middleware('permission:bookings.view')->name('bookings.receipt');
            Route::get('pemesanan/{booking}/invoice', 'invoice')->middleware('permission:bookings.view')->name('bookings.invoice');
        });

        // Serah terima dan pengembalian (tahap 8)
        Route::controller(Admin\RentalController::class)->group(function () {
            Route::get('serah-terima', 'index')->middleware('permission:bookings.view')->name('rentals.index');
            Route::post('pemesanan/{booking}/tidak-datang', 'noShow')->middleware('permission:handovers.manage')->name('bookings.no-show');
            Route::post('pemesanan/{booking}/serah-terima', 'handover')->middleware('permission:handovers.manage')->name('bookings.handover');
            Route::get('pemesanan/{booking}/foto/{kind}', 'photo')->whereIn('kind', ['serah', 'kembali'])->middleware('permission:handovers.manage')->name('bookings.photo');
            Route::middleware('permission:returns.manage')->group(function () {
                Route::post('pemesanan/{booking}/kembali', 'return')->name('bookings.return');
                Route::post('pemesanan/{booking}/selesai', 'complete')->name('bookings.complete');
                Route::post('pemesanan/{booking}/jaminan-kembali', 'returnGuarantee')->name('bookings.guarantee');
            });
        });

        // Pelanggan dan riwayat sewanya (CUST-02)
        Route::controller(Admin\CustomerController::class)->middleware('permission:customers.view')->prefix('pelanggan')->name('customers.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{customer}', 'show')->name('show');
        });

        Route::get('jadwal', [Admin\ScheduleController::class, 'index'])->middleware('permission:bookings.view')->name('schedule');

        // Pengeluaran (tahap 10)
        Route::controller(Admin\ExpenseController::class)->middleware('permission:expenses.record|expenses.manage')->prefix('pengeluaran')->name('expenses.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::get('/{expense}/nota', 'proof')->name('proof');
            Route::delete('/{expense}', 'destroy')->middleware('permission:expenses.manage')->name('destroy');
        });
    });

    Route::middleware('role:staff')->prefix('staff')->name('staff.')->group(function () {
        Route::get('/dashboard', Staff\DashboardController::class)->name('dashboard');
    });

    Route::middleware('role:driver')->prefix('driver')->name('driver.')->controller(Driver\TaskController::class)->group(function () {
        Route::get('/dashboard', 'index')->name('dashboard');
        Route::get('/riwayat', 'history')->name('history');
        Route::post('/tugas/{assignment}/terima', 'accept')->name('tasks.accept');
        Route::post('/tugas/{assignment}/tolak', 'reject')->name('tasks.reject');
        Route::post('/tugas/{assignment}/mulai', 'start')->name('tasks.start');
        Route::post('/tugas/{assignment}/selesai', 'finish')->name('tasks.finish');
    });

    Route::middleware('role:owner')->prefix('owner')->name('owner.')->group(function () {
        Route::get('/dashboard', Owner\DashboardController::class)->name('dashboard');
    });

    // Laporan dipakai Pemilik dan Admin (tahap 10).
    Route::middleware(['role:owner|admin', 'permission:reports.view'])->group(function () {
        Route::get('/laporan', ReportController::class)->name('reports');
        Route::get('/laporan/pdf', [ReportExportController::class, 'pdf'])->name('reports.pdf');
        Route::get('/laporan/excel', [ReportExportController::class, 'excel'])->name('reports.excel');
    });
});
