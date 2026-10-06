<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\IncomingGoodController;
use App\Http\Controllers\MutationController;
use App\Http\Controllers\OutgoingGoodController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\StockOpnameController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Guest routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

// Authenticated routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/change-password', [AuthController::class, 'showChangePassword'])->name('change-password');
    Route::post('/change-password', [AuthController::class, 'changePassword']);

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Master Data
    Route::resource('categories', CategoryController::class)->except(['show']);
    Route::resource('suppliers', SupplierController::class);
    Route::resource('products', ProductController::class);

    // Transactions
    Route::get('/incoming', [IncomingGoodController::class, 'index'])->name('incoming.index');
    Route::get('/incoming/create', [IncomingGoodController::class, 'create'])->name('incoming.create');
    Route::post('/incoming', [IncomingGoodController::class, 'store'])->name('incoming.store');
    Route::get('/incoming/{incoming}', [IncomingGoodController::class, 'show'])->name('incoming.show');
    Route::delete('/incoming/{incoming}', [IncomingGoodController::class, 'destroy'])->name('incoming.destroy');

    Route::get('/outgoing', [OutgoingGoodController::class, 'index'])->name('outgoing.index');
    Route::get('/outgoing/create', [OutgoingGoodController::class, 'create'])->name('outgoing.create');
    Route::post('/outgoing', [OutgoingGoodController::class, 'store'])->name('outgoing.store');
    Route::get('/outgoing/{outgoing}', [OutgoingGoodController::class, 'show'])->name('outgoing.show');
    Route::delete('/outgoing/{outgoing}', [OutgoingGoodController::class, 'destroy'])->name('outgoing.destroy');

    Route::get('/mutations', [MutationController::class, 'index'])->name('mutations.index');
    Route::get('/mutations/create', [MutationController::class, 'create'])->name('mutations.create');
    Route::post('/mutations', [MutationController::class, 'store'])->name('mutations.store');
    Route::get('/mutations/{mutation}', [MutationController::class, 'show'])->name('mutations.show');

    // Stock
    Route::get('/stock', [StockController::class, 'index'])->name('stock.index');

    // Stock Opname
    Route::get('/opname', [StockOpnameController::class, 'index'])->name('opname.index');
    Route::get('/opname/create', [StockOpnameController::class, 'create'])->name('opname.create');
    Route::post('/opname', [StockOpnameController::class, 'store'])->name('opname.store');
    Route::get('/opname/{opname}', [StockOpnameController::class, 'show'])->name('opname.show');

    // Reports
    Route::get('/reports/products', [ReportController::class, 'products'])->name('reports.products');
    Route::get('/reports/incoming', [ReportController::class, 'incoming'])->name('reports.incoming');
    Route::get('/reports/outgoing', [ReportController::class, 'outgoing'])->name('reports.outgoing');
    Route::get('/reports/stock', [ReportController::class, 'stock'])->name('reports.stock');
    Route::get('/reports/opname', [ReportController::class, 'opname'])->name('reports.opname');

    // User Management (Admin only)
    Route::middleware('role:admin')->group(function () {
        Route::resource('users', UserController::class)->except(['show']);
        Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
    });
});
