<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MutationController;
use App\Http\Controllers\OutgoingGoodController;
use App\Http\Controllers\IncomingGoodController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductReturnController;
use App\Http\Controllers\RackController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\StockOpnameController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WarehouseController;
use App\Models\Warehouse;
use App\Models\Rack;
use App\Models\StockLocation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Guest routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

// Authenticated routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/change-password', [AuthController::class, 'showChangePassword'])
        ->name('change-password');

    Route::post('/change-password', [AuthController::class, 'changePassword']);

    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])
        ->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | API HELPERS (untuk AJAX dropdown)
    |--------------------------------------------------------------------------
    */
    Route::get('/api/warehouses/{warehouse}/racks', function (Warehouse $warehouse) {
        return $warehouse->racks()->where('is_active', true)->get(['id', 'code', 'name']);
    })->name('api.warehouse.racks');

    Route::get('/api/stock-locations', function (Request $request) {
        return StockLocation::where('product_id', $request->product_id)
            ->where('quantity', '>', 0)
            ->with(['warehouse:id,name,code', 'rack:id,name,code'])
            ->get(['id', 'product_id', 'warehouse_id', 'rack_id', 'quantity']);
    })->name('api.stock-locations');

    /*
    |--------------------------------------------------------------------------
    | MASTER DATA
    |--------------------------------------------------------------------------
    | Super Admin + Admin Warehouse : full CRUD
    | Supervisor                    : read only
    |--------------------------------------------------------------------------
    */

    // Categories
    Route::get('/categories', [CategoryController::class, 'index'])
        ->name('categories.index');

    Route::get('/categories/export/excel', [CategoryController::class, 'exportExcel'])
        ->name('categories.export-excel');

    Route::middleware('role:super_admin,admin_warehouse')->group(function () {
        Route::get('/categories/create', [CategoryController::class, 'create'])
            ->name('categories.create');

        Route::post('/categories', [CategoryController::class, 'store'])
            ->name('categories.store');

        Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])
            ->name('categories.edit');

        Route::put('/categories/{category}', [CategoryController::class, 'update'])
            ->name('categories.update');

        Route::patch('/categories/{category}', [CategoryController::class, 'update']);

        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])
            ->name('categories.destroy');
    });

    // Suppliers
    Route::get('/suppliers', [SupplierController::class, 'index'])
        ->name('suppliers.index');

    Route::get('/suppliers/export/excel', [SupplierController::class, 'exportExcel'])
        ->name('suppliers.export-excel');

    Route::middleware('role:super_admin,admin_warehouse')->group(function () {
        Route::get('/suppliers/create', [SupplierController::class, 'create'])
            ->name('suppliers.create');

        Route::post('/suppliers', [SupplierController::class, 'store'])
            ->name('suppliers.store');

        Route::get('/suppliers/{supplier}/edit', [SupplierController::class, 'edit'])
            ->name('suppliers.edit');

        Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])
            ->name('suppliers.update');

        Route::patch('/suppliers/{supplier}', [SupplierController::class, 'update']);

        Route::delete('/suppliers/{supplier}', [SupplierController::class, 'destroy'])
            ->name('suppliers.destroy');
    });

    Route::get('/suppliers/{supplier}', [SupplierController::class, 'show'])
        ->name('suppliers.show');


    // Customers
    Route::get('/customers', [CustomerController::class, 'index'])
        ->name('customers.index');

    Route::get('/customers/export/excel', [CustomerController::class, 'exportExcel'])
        ->name('customers.export-excel');

    Route::middleware('role:super_admin,admin_warehouse')->group(function () {
        Route::get('/customers/create', [CustomerController::class, 'create'])
            ->name('customers.create');

        Route::post('/customers', [CustomerController::class, 'store'])
            ->name('customers.store');

        Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])
            ->name('customers.edit');

        Route::put('/customers/{customer}', [CustomerController::class, 'update'])
            ->name('customers.update');

        Route::patch('/customers/{customer}', [CustomerController::class, 'update']);

        Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])
            ->name('customers.destroy');
    });

    Route::get('/customers/{customer}', [CustomerController::class, 'show'])
        ->name('customers.show');


    // Products
    Route::get('/products', [ProductController::class, 'index'])
        ->name('products.index');

    Route::get('/products/export/excel', [ProductController::class, 'exportExcel'])
        ->name('products.export-excel');

    Route::middleware('role:super_admin,admin_warehouse')->group(function () {
        Route::get('/products/create', [ProductController::class, 'create'])
            ->name('products.create');

        Route::post('/products', [ProductController::class, 'store'])
            ->name('products.store');

        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])
            ->name('products.edit');

        Route::put('/products/{product}', [ProductController::class, 'update'])
            ->name('products.update');

        Route::patch('/products/{product}', [ProductController::class, 'update']);

        Route::delete('/products/{product}', [ProductController::class, 'destroy'])
            ->name('products.destroy');
    });

    Route::get('/products/{product}/print-label', [ProductController::class, 'printLabel'])
        ->name('products.print-label');

    Route::get('/products/{product}', [ProductController::class, 'show'])
        ->name('products.show');


    // Warehouses & Racks
    Route::get('/warehouses', [WarehouseController::class, 'index'])
        ->name('warehouses.index');

    Route::get('/warehouses/export/excel', [WarehouseController::class, 'exportExcel'])
        ->name('warehouses.export-excel');

    Route::middleware('role:super_admin,admin_warehouse')->group(function () {
        // HARUS SEBELUM /warehouses/{warehouse}
        Route::get('/warehouses/create', [WarehouseController::class, 'create'])
            ->name('warehouses.create');

        Route::post('/warehouses', [WarehouseController::class, 'store'])
            ->name('warehouses.store');

        Route::get('/warehouses/{warehouse}/edit', [WarehouseController::class, 'edit'])
            ->name('warehouses.edit');

        Route::put('/warehouses/{warehouse}', [WarehouseController::class, 'update'])
            ->name('warehouses.update');

        Route::patch('/warehouses/{warehouse}', [WarehouseController::class, 'update']);

        Route::delete('/warehouses/{warehouse}', [WarehouseController::class, 'destroy'])
            ->name('warehouses.destroy');

        // Racks (nested)
        Route::get('/warehouses/{warehouse}/racks/create', [RackController::class, 'create'])
            ->name('racks.create');

        Route::post('/warehouses/{warehouse}/racks', [RackController::class, 'store'])
            ->name('racks.store');

        Route::get('/warehouses/{warehouse}/racks/{rack}/edit', [RackController::class, 'edit'])
            ->name('racks.edit');

        Route::put('/warehouses/{warehouse}/racks/{rack}', [RackController::class, 'update'])
            ->name('racks.update');

        Route::patch('/warehouses/{warehouse}/racks/{rack}', [RackController::class, 'update']);

        Route::delete('/warehouses/{warehouse}/racks/{rack}', [RackController::class, 'destroy'])
            ->name('racks.destroy');
    });

    Route::get('/warehouses/{warehouse}/racks/{rack}/print', [RackController::class, 'printLabel'])
        ->name('racks.print');

    Route::get('/warehouses/{warehouse}/print', [WarehouseController::class, 'print'])
        ->name('warehouses.print');

    Route::get('/warehouses/{warehouse}', [WarehouseController::class, 'show'])
        ->name('warehouses.show');


    /*
    |--------------------------------------------------------------------------
    | TRANSACTIONS
    |--------------------------------------------------------------------------
    */

    // Penerimaan Barang (Goods Receipt)
    Route::get('/incoming', [IncomingGoodController::class, 'index'])
        ->name('incoming.index');

    Route::get('/incoming/export/excel', [IncomingGoodController::class, 'exportExcel'])
        ->name('incoming.export-excel');

    Route::get('/incoming/create', [IncomingGoodController::class, 'create'])
        ->middleware('role:super_admin,admin_warehouse')
        ->name('incoming.create');

    Route::post('/incoming', [IncomingGoodController::class, 'store'])
        ->middleware('role:super_admin,admin_warehouse')
        ->name('incoming.store');

    Route::get('/incoming/{incoming}/print', [IncomingGoodController::class, 'print'])
        ->name('incoming.print');

    Route::get('/incoming/{incoming}', [IncomingGoodController::class, 'show'])
        ->name('incoming.show');

    Route::delete('/incoming/{incoming}', [IncomingGoodController::class, 'destroy'])
        ->middleware('role:super_admin,admin_warehouse')
        ->name('incoming.destroy');


    // Transfer Barang (Stock Transfer)
    Route::get('/mutations', [MutationController::class, 'index'])
        ->name('mutations.index');

    Route::get('/mutations/export/excel', [MutationController::class, 'exportExcel'])
        ->name('mutations.export-excel');

    Route::middleware('role:super_admin,admin_warehouse')->group(function () {
        Route::get('/mutations/create', [MutationController::class, 'create'])
            ->name('mutations.create');

        Route::post('/mutations', [MutationController::class, 'store'])
            ->name('mutations.store');
    });

    Route::get('/mutations/{mutation}/print', [MutationController::class, 'print'])
        ->name('mutations.print');

    Route::get('/mutations/{mutation}', [MutationController::class, 'show'])
        ->name('mutations.show');

    Route::delete('/mutations/{mutation}', [MutationController::class, 'destroy'])
        ->middleware('role:super_admin,admin_warehouse')
        ->name('mutations.destroy');


    // Penjualan (Sales / Dispatch)
    Route::get('/outgoing', [OutgoingGoodController::class, 'index'])
        ->name('outgoing.index');

    Route::get('/outgoing/export/excel', [OutgoingGoodController::class, 'exportExcel'])
        ->name('outgoing.export-excel');

    Route::get('/outgoing/create', [OutgoingGoodController::class, 'create'])
        ->middleware('role:super_admin,admin_warehouse')
        ->name('outgoing.create');

    Route::post('/outgoing', [OutgoingGoodController::class, 'store'])
        ->middleware('role:super_admin,admin_warehouse')
        ->name('outgoing.store');

    Route::get('/outgoing/{outgoing}/print', [OutgoingGoodController::class, 'print'])
        ->name('outgoing.print');

    Route::get('/outgoing/{outgoing}', [OutgoingGoodController::class, 'show'])
        ->name('outgoing.show');

    Route::delete('/outgoing/{outgoing}', [OutgoingGoodController::class, 'destroy'])
        ->middleware('role:super_admin,admin_warehouse')
        ->name('outgoing.destroy');


    // Retur Barang (Sales Return & Purchase Return)
    Route::get('/returns', [ProductReturnController::class, 'index'])
        ->name('returns.index');

    Route::get('/returns/export/excel', [ProductReturnController::class, 'exportExcel'])
        ->name('returns.export-excel');

    Route::middleware('role:super_admin,admin_warehouse')->group(function () {
        Route::get('/returns/create', [ProductReturnController::class, 'create'])
            ->name('returns.create');

        Route::post('/returns', [ProductReturnController::class, 'store'])
            ->name('returns.store');

        Route::delete('/returns/{productReturn}', [ProductReturnController::class, 'destroy'])
            ->name('returns.destroy');
    });

    Route::get('/returns/{productReturn}/print', [ProductReturnController::class, 'print'])
        ->name('returns.print');

    Route::get('/returns/{productReturn}', [ProductReturnController::class, 'show'])
        ->name('returns.show');


    /*
    |--------------------------------------------------------------------------
    | STOCK
    |--------------------------------------------------------------------------
    */

    Route::get('/stock', [StockController::class, 'index'])
        ->name('stock.index');

    Route::get('/stock/export/excel', [StockController::class, 'exportExcel'])
        ->name('stock.export-excel');


    /*
    |--------------------------------------------------------------------------
    | STOCK OPNAME
    |--------------------------------------------------------------------------
    */

    Route::get('/opname', [StockOpnameController::class, 'index'])
        ->name('opname.index');

    Route::get('/opname/export/excel', [StockOpnameController::class, 'exportExcel'])
        ->name('opname.export-excel');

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

    Route::get('/reports/products/export/excel', [ReportController::class, 'exportProducts'])
        ->name('reports.products.export-excel');

    Route::get('/reports/incoming', [ReportController::class, 'incoming'])
        ->name('reports.incoming');

    Route::get('/reports/incoming/export/excel', [ReportController::class, 'exportIncoming'])
        ->name('reports.incoming.export-excel');

    Route::get('/reports/outgoing', [ReportController::class, 'outgoing'])
        ->name('reports.outgoing');

    Route::get('/reports/outgoing/export/excel', [ReportController::class, 'exportOutgoing'])
        ->name('reports.outgoing.export-excel');

    Route::get('/reports/stock', [ReportController::class, 'stock'])
        ->name('reports.stock');

    Route::get('/reports/stock/export/excel', [ReportController::class, 'exportStock'])
        ->name('reports.stock.export-excel');

    Route::get('/reports/opname', [ReportController::class, 'opname'])
        ->name('reports.opname');

    Route::get('/reports/opname/export/excel', [ReportController::class, 'exportOpname'])
        ->name('reports.opname.export-excel');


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
