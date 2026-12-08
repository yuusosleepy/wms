<?php

// ROUTE FITUR YANG BELUM DIAKTIFKAN (tidak di-load otomatis):
// Mutasi Barang, Stock Opname, Laporan, dan Kelola User.
// Cara mengaktifkan: pindahkan blok route yang dibutuhkan ke routes/web.php
// (di dalam Route::middleware('auth')->group), tambahkan use controller-nya,
// lalu kembalikan menu sidebar di resources/views/layouts/app.blade.php.

    // Mutations
    Route::get('/mutations', [MutationController::class, 'index'])
        ->name('mutations.index');

    Route::middleware('role:super_admin,admin_warehouse')->group(function () {
        Route::get('/mutations/create', [MutationController::class, 'create'])
            ->name('mutations.create');

        Route::post('/mutations', [MutationController::class, 'store'])
            ->name('mutations.store');
    });

    Route::get('/mutations/{mutation}', [MutationController::class, 'show'])
        ->name('mutations.show');


    /*
    |--------------------------------------------------------------------------
    | STOCK OPNAME
    |--------------------------------------------------------------------------
    */

    Route::get('/opname', [StockOpnameController::class, 'index'])
        ->name('opname.index');

    Route::middleware('role:super_admin,admin_warehouse')->group(function () {
        Route::get('/opname/create', [StockOpnameController::class, 'create'])
            ->name('opname.create');

        Route::post('/opname', [StockOpnameController::class, 'store'])
            ->name('opname.store');
    });

    Route::get('/opname/{opname}', [StockOpnameController::class, 'show'])
        ->name('opname.show');


    /*
    |--------------------------------------------------------------------------
    | REPORTS
    |--------------------------------------------------------------------------
    */

    Route::get('/reports/products', [ReportController::class, 'products'])
        ->name('reports.products');

    Route::get('/reports/incoming', [ReportController::class, 'incoming'])
        ->name('reports.incoming');

    Route::get('/reports/outgoing', [ReportController::class, 'outgoing'])
        ->name('reports.outgoing');

    Route::get('/reports/stock', [ReportController::class, 'stock'])
        ->name('reports.stock');

    Route::get('/reports/opname', [ReportController::class, 'opname'])
        ->name('reports.opname');


    /*
    |--------------------------------------------------------------------------
    | USER MANAGEMENT
    |--------------------------------------------------------------------------
    | Hanya Super Admin.
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:super_admin')->group(function () {
        Route::resource('users', UserController::class)
            ->except(['show']);

        Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])
            ->name('users.reset-password');
    });
});