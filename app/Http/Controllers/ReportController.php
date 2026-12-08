<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Customer;
use App\Models\IncomingGood;
use App\Models\OutgoingGood;
use App\Models\Product;
use App\Models\StockOpname;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Support\XlsxReport;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function products(Request $request)
    {
        $query = Product::with(['category', 'supplier']);

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->is_active === '1');
        }

        $products   = $query->orderBy('name')->get();
        $categories = Category::orderBy('name')->get();
        $suppliers  = Supplier::orderBy('name')->get();

        return view('reports.products', compact('products', 'categories', 'suppliers'));
    }

    public function incoming(Request $request)
    {
        $query = IncomingGood::with([
            'supplier',
            'warehouse',
            'rack',
            'user',
            'details.product',
        ]);

        if ($request->filled('date_from')) {
            $query->where('date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->where('date', '<=', $request->date_to);
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        $incomings  = $query->latest('date')->get();
        $suppliers  = Supplier::orderBy('name')->get();
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();

        $totalQty   = $incomings->flatMap->details->sum('quantity');
        $totalValue = $incomings->flatMap->details->sum(fn ($d) => $d->quantity * $d->price);

        return view('reports.incoming', compact('incomings', 'suppliers', 'warehouses', 'totalQty', 'totalValue'));
    }

    public function outgoing(Request $request)
    {
        $query = OutgoingGood::with([
            'user',
            'customer',
            'details.product',
            'details.warehouse',
            'details.rack',
        ]);

        if ($request->filled('date_from')) {
            $query->where('date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->where('date', '<=', $request->date_to);
        }

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        if ($request->filled('warehouse_id')) {
            $query->whereHas('details', fn ($q) => $q->where('warehouse_id', $request->warehouse_id));
        }

        $outgoings  = $query->latest('date')->get();
        $customers  = Customer::orderBy('name')->get();
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();

        $detailsForSummary = $outgoings->flatMap->details;
        if ($request->filled('warehouse_id')) {
            $detailsForSummary = $detailsForSummary->where('warehouse_id', (int) $request->warehouse_id);
        }

        $totalQty     = $detailsForSummary->sum('quantity');
        $totalRevenue = $detailsForSummary->sum(fn ($d) => $d->quantity * ($d->sell_price ?? 0));

        return view('reports.outgoing', compact('outgoings', 'customers', 'warehouses', 'totalQty', 'totalRevenue'));
    }

    public function stock(Request $request)
    {
        $selectedWarehouseId = $request->filled('warehouse_id') ? (int) $request->warehouse_id : null;

        $query = Product::with([
            'category',
            'supplier',
            'stockLocations.warehouse',
            'stockLocations.rack',
        ]);

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        // Subquery menghitung stok (lintas gudang atau khusus gudang yang dipilih)
        $stockSubquery = $selectedWarehouseId
            ? "COALESCE((SELECT SUM(quantity) FROM stock_locations WHERE stock_locations.product_id = products.id AND stock_locations.warehouse_id = {$selectedWarehouseId}), 0)"
            : 'COALESCE((SELECT SUM(quantity) FROM stock_locations WHERE stock_locations.product_id = products.id), 0)';

        if ($selectedWarehouseId) {
            $query->whereHas('stockLocations', function ($q) use ($selectedWarehouseId) {
                $q->where('warehouse_id', $selectedWarehouseId)->where('quantity', '>', 0);
            });
        }

        if ($request->filled('status')) {
            match ($request->status) {
                'aman'    => $query->whereRaw("{$stockSubquery} > products.minimum_stock"),
                'menipis' => $query->whereRaw("{$stockSubquery} > 0 AND {$stockSubquery} <= products.minimum_stock"),
                'habis'   => $query->whereRaw("{$stockSubquery} <= 0"),
                default   => null,
            };
        }

        $products   = $query->orderBy('name')->get();
        $categories = Category::orderBy('name')->get();
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();

        // Hitung stok terfilter di setiap product agar blade view akurat
        foreach ($products as $product) {
            $product->report_stock = $selectedWarehouseId
                ? (int) $product->stockLocations->where('warehouse_id', $selectedWarehouseId)->sum('quantity')
                : $product->totalStock();
        }

        return view('reports.stock', compact('products', 'categories', 'warehouses', 'selectedWarehouseId'));
    }

    public function opname(Request $request)
    {
        $query = StockOpname::with([
            'user',
            'warehouse',
            'rack',
            'details.product',
        ]);

        if ($request->filled('date_from')) {
            $query->where('date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->where('date', '<=', $request->date_to);
        }

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        $opnames    = $query->latest('date')->get();
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();

        return view('reports.opname', compact('opnames', 'warehouses'));
    }

    public function exportProducts(Request $request)
    {
        $query = Product::with(['category', 'supplier']);
        $filters = [];

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
            $catName = Category::find($request->category_id)?->name;
            if ($catName) {
                $filters[] = "Kategori: {$catName}";
            }
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
            $supName = Supplier::find($request->supplier_id)?->name;
            if ($supName) {
                $filters[] = "Supplier: {$supName}";
            }
        }

        if ($request->filled('is_active')) {
            $isActive = $request->is_active === '1';
            $query->where('is_active', $isActive);
            $filters[] = 'Status: ' . ($isActive ? 'Aktif' : 'Nonaktif');
        }

        $products = $query->orderBy('name')->get();

        $rows = [];
        $activeCount = 0;
        $inactiveCount = 0;

        foreach ($products as $i => $p) {
            if ($p->is_active) {
                $activeCount++;
            } else {
                $inactiveCount++;
            }

            $rows[] = [
                'no'            => $i + 1,
                'code'          => $p->code,
                'name'          => $p->name,
                'category'      => $p->category?->name ?? '-',
                'supplier'      => $p->supplier?->name ?? '-',
                'unit'          => $p->unit,
                'minimum_stock' => (int) $p->minimum_stock,
                'price'         => (float) $p->price,
                'sell_price'    => (float) $p->sell_price,
                'status'        => $p->is_active ? 'Aktif' : 'Nonaktif',
            ];
        }

        return XlsxReport::make(
            'Laporan Data Barang',
            'Katalog Master Barang, Supplier, Harga Beli, dan Harga Jual',
            'laporan_data_barang_' . date('Ymd_His') . '.xlsx',
            'Laporan Barang'
        )
            ->filterSummary(implode('  |  ', $filters))
            ->summary([
                ['label' => 'Total Data Barang', 'value' => $products->count(), 'type' => 'number'],
                ['label' => 'Barang Aktif', 'value' => $activeCount, 'type' => 'number'],
                ['label' => 'Barang Nonaktif', 'value' => $inactiveCount, 'type' => 'number'],
            ])
            ->columns([
                ['key' => 'no', 'label' => 'No', 'type' => 'index'],
                ['key' => 'code', 'label' => 'Kode Barang', 'type' => 'code'],
                ['key' => 'name', 'label' => 'Nama Barang', 'type' => 'text', 'wrap' => true],
                ['key' => 'category', 'label' => 'Kategori', 'type' => 'text'],
                ['key' => 'supplier', 'label' => 'Supplier', 'type' => 'text'],
                ['key' => 'unit', 'label' => 'Satuan', 'type' => 'text', 'align' => 'center'],
                ['key' => 'minimum_stock', 'label' => 'Min Stok', 'type' => 'number'],
                ['key' => 'price', 'label' => 'Harga Beli', 'type' => 'currency'],
                ['key' => 'sell_price', 'label' => 'Harga Jual', 'type' => 'currency'],
                ['key' => 'status', 'label' => 'Status Barang', 'type' => 'status'],
            ])
            ->rows($rows)
            ->download();
    }

    public function exportIncoming(Request $request)
    {
        $query = IncomingGood::with(['supplier', 'warehouse', 'rack', 'user', 'details.product']);
        $filters = [];

        if ($request->filled('date_from')) {
            $query->where('date', '>=', $request->date_from);
            $filters[] = "Dari: {$request->date_from}";
        }
        if ($request->filled('date_to')) {
            $query->where('date', '<=', $request->date_to);
            $filters[] = "Sampai: {$request->date_to}";
        }
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
            $supName = Supplier::find($request->supplier_id)?->name;
            if ($supName) {
                $filters[] = "Supplier: {$supName}";
            }
        }
        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
            $whName = Warehouse::find($request->warehouse_id)?->name;
            if ($whName) {
                $filters[] = "Gudang: {$whName}";
            }
        }

        $incomings = $query->latest('date')->get();

        $rows = [];
        $no = 1;
        $totalQty = 0;
        $totalValue = 0;

        foreach ($incomings as $inc) {
            foreach ($inc->details as $d) {
                $sub = (int) $d->quantity * (float) $d->price;
                $totalQty += (int) $d->quantity;
                $totalValue += $sub;

                $rows[] = [
                    'no'               => $no++,
                    'transaction_code' => $inc->transaction_code,
                    'date'             => $inc->date->format('d/m/Y'),
                    'warehouse'        => $inc->warehouse?->name ?? '-',
                    'rack'             => $inc->rack?->code ?? '-',
                    'supplier'         => $inc->supplier?->name ?? '-',
                    'product_code'     => $d->product?->code ?? '-',
                    'product_name'     => $d->product?->name ?? '-',
                    'quantity'         => (int) $d->quantity,
                    'unit'             => $d->product?->unit ?? '-',
                    'price'            => (float) $d->price,
                    'subtotal'         => $sub,
                    'user'             => $inc->user?->name ?? '-',
                ];
            }
        }

        return XlsxReport::make(
            'Laporan Penerimaan Barang',
            'Laporan Rekapitulasi Barang Masuk dan Nilai Pembelian',
            'laporan_penerimaan_' . date('Ymd_His') . '.xlsx',
            'Laporan Masuk'
        )
            ->filterSummary(implode('  |  ', $filters))
            ->summary([
                ['label' => 'Total Transaksi', 'value' => $incomings->count(), 'type' => 'number'],
                ['label' => 'Total Qty Diterima', 'value' => $totalQty, 'type' => 'number'],
                ['label' => 'Total Nilai Pembelian', 'value' => $totalValue, 'type' => 'currency'],
            ])
            ->columns([
                ['key' => 'no', 'label' => 'No', 'type' => 'index'],
                ['key' => 'transaction_code', 'label' => 'No Transaksi', 'type' => 'code'],
                ['key' => 'date', 'label' => 'Tanggal', 'type' => 'date'],
                ['key' => 'warehouse', 'label' => 'Gudang', 'type' => 'text'],
                ['key' => 'rack', 'label' => 'Rak', 'type' => 'code'],
                ['key' => 'supplier', 'label' => 'Supplier', 'type' => 'text'],
                ['key' => 'product_code', 'label' => 'Kode Barang', 'type' => 'code'],
                ['key' => 'product_name', 'label' => 'Nama Barang', 'type' => 'text', 'wrap' => true],
                ['key' => 'quantity', 'label' => 'Qty', 'type' => 'number', 'sum' => true],
                ['key' => 'unit', 'label' => 'Satuan', 'type' => 'text', 'align' => 'center'],
                ['key' => 'price', 'label' => 'Harga Beli', 'type' => 'currency'],
                ['key' => 'subtotal', 'label' => 'Subtotal', 'type' => 'currency', 'sum' => true],
                ['key' => 'user', 'label' => 'Petugas', 'type' => 'text'],
            ])
            ->rows($rows)
            ->download();
    }

    public function exportOutgoing(Request $request)
    {
        $query = OutgoingGood::with(['user', 'customer', 'details.product', 'details.warehouse', 'details.rack']);
        $filters = [];

        if ($request->filled('date_from')) {
            $query->where('date', '>=', $request->date_from);
            $filters[] = "Dari: {$request->date_from}";
        }
        if ($request->filled('date_to')) {
            $query->where('date', '<=', $request->date_to);
            $filters[] = "Sampai: {$request->date_to}";
        }
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
            $custName = Customer::find($request->customer_id)?->name;
            if ($custName) {
                $filters[] = "Customer: {$custName}";
            }
        }
        if ($request->filled('warehouse_id')) {
            $query->whereHas('details', fn ($q) => $q->where('warehouse_id', $request->warehouse_id));
            $whName = Warehouse::find($request->warehouse_id)?->name;
            if ($whName) {
                $filters[] = "Gudang: {$whName}";
            }
        }

        $outgoings = $query->latest('date')->get();
        $filterWh = $request->filled('warehouse_id') ? (int) $request->warehouse_id : null;

        $rows = [];
        $no = 1;
        $totalQty = 0;
        $totalRevenue = 0;

        foreach ($outgoings as $out) {
            foreach ($out->details as $d) {
                if ($filterWh && (int) $d->warehouse_id !== $filterWh) {
                    continue;
                }
                $sellPrice = (float) ($d->sell_price ?? 0);
                $sub = (int) $d->quantity * $sellPrice;
                $totalQty += (int) $d->quantity;
                $totalRevenue += $sub;

                $rows[] = [
                    'no'               => $no++,
                    'transaction_code' => $out->transaction_code,
                    'date'             => $out->date->format('d/m/Y'),
                    'customer'         => $out->receiver ?? $out->customer?->name ?? '-',
                    'warehouse'        => $d->warehouse?->name ?? '-',
                    'rack'             => $d->rack?->code ?? '-',
                    'product_code'     => $d->product?->code ?? '-',
                    'product_name'     => $d->product?->name ?? '-',
                    'quantity'         => (int) $d->quantity,
                    'unit'             => $d->product?->unit ?? '-',
                    'sell_price'       => $sellPrice,
                    'subtotal'         => $sub,
                    'user'             => $out->user?->name ?? '-',
                ];
            }
        }

        return XlsxReport::make(
            'Laporan Penjualan Barang',
            'Laporan Rekapitulasi Penjualan, Unit Terjual, dan Omset',
            'laporan_penjualan_' . date('Ymd_His') . '.xlsx',
            'Laporan Penjualan'
        )
            ->filterSummary(implode('  |  ', $filters))
            ->summary([
                ['label' => 'Total Transaksi', 'value' => $outgoings->count(), 'type' => 'number'],
                ['label' => 'Total Unit Terjual', 'value' => $totalQty, 'type' => 'number'],
                ['label' => 'Total Omset Penjualan', 'value' => $totalRevenue, 'type' => 'currency'],
            ])
            ->columns([
                ['key' => 'no', 'label' => 'No', 'type' => 'index'],
                ['key' => 'transaction_code', 'label' => 'No Transaksi', 'type' => 'code'],
                ['key' => 'date', 'label' => 'Tanggal', 'type' => 'date'],
                ['key' => 'customer', 'label' => 'Customer', 'type' => 'text'],
                ['key' => 'warehouse', 'label' => 'Gudang Asal', 'type' => 'text'],
                ['key' => 'rack', 'label' => 'Rak Asal', 'type' => 'code'],
                ['key' => 'product_code', 'label' => 'Kode Barang', 'type' => 'code'],
                ['key' => 'product_name', 'label' => 'Nama Barang', 'type' => 'text', 'wrap' => true],
                ['key' => 'quantity', 'label' => 'Qty', 'type' => 'number', 'sum' => true],
                ['key' => 'unit', 'label' => 'Satuan', 'type' => 'text', 'align' => 'center'],
                ['key' => 'sell_price', 'label' => 'Harga Jual', 'type' => 'currency'],
                ['key' => 'subtotal', 'label' => 'Subtotal', 'type' => 'currency', 'sum' => true],
                ['key' => 'user', 'label' => 'Petugas', 'type' => 'text'],
            ])
            ->rows($rows)
            ->download();
    }

    public function exportStock(Request $request)
    {
        $selectedWarehouseId = $request->filled('warehouse_id') ? (int) $request->warehouse_id : null;
        $filters = [];

        $query = Product::with([
            'category',
            'supplier',
            'stockLocations.warehouse',
            'stockLocations.rack',
        ]);

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
            $catName = Category::find($request->category_id)?->name;
            if ($catName) {
                $filters[] = "Kategori: {$catName}";
            }
        }

        $stockSubquery = $selectedWarehouseId
            ? "COALESCE((SELECT SUM(quantity) FROM stock_locations WHERE stock_locations.product_id = products.id AND stock_locations.warehouse_id = {$selectedWarehouseId}), 0)"
            : 'COALESCE((SELECT SUM(quantity) FROM stock_locations WHERE stock_locations.product_id = products.id), 0)';

        if ($selectedWarehouseId) {
            $query->whereHas('stockLocations', function ($q) use ($selectedWarehouseId) {
                $q->where('warehouse_id', $selectedWarehouseId)->where('quantity', '>', 0);
            });
            $whName = Warehouse::find($selectedWarehouseId)?->name;
            if ($whName) {
                $filters[] = "Gudang: {$whName}";
            }
        }

        if ($request->filled('status')) {
            match ($request->status) {
                'aman'    => $query->whereRaw("{$stockSubquery} > products.minimum_stock"),
                'menipis' => $query->whereRaw("{$stockSubquery} > 0 AND {$stockSubquery} <= products.minimum_stock"),
                'habis'   => $query->whereRaw("{$stockSubquery} <= 0"),
                default   => null,
            };
            $filters[] = 'Status: ' . ucfirst($request->status);
        }

        $products = $query->orderBy('name')->get();

        $rows = [];
        $safeCount = 0;
        $lowCount = 0;
        $emptyCount = 0;
        $totalUnits = 0;
        $totalStockValue = 0;

        foreach ($products as $i => $product) {
            $qty = $selectedWarehouseId
                ? (int) $product->stockLocations->where('warehouse_id', $selectedWarehouseId)->sum('quantity')
                : $product->totalStock();

            $min = (int) $product->minimum_stock;
            $diff = $qty - $min;
            $val = $qty * (float) $product->price;

            $totalUnits += $qty;
            $totalStockValue += $val;

            if ($qty <= 0) {
                $statusLabel = 'Habis';
                $emptyCount++;
            } elseif ($qty <= $min) {
                $statusLabel = 'Menipis';
                $lowCount++;
            } else {
                $statusLabel = 'Aman';
                $safeCount++;
            }

            $locsToShow = $selectedWarehouseId
                ? $product->stockLocations->where('warehouse_id', $selectedWarehouseId)->where('quantity', '>', 0)
                : $product->stockLocations->where('quantity', '>', 0);

            $locLines = [];
            foreach ($locsToShow as $sl) {
                $locLines[] = ($sl->warehouse->name ?? '-') . ' [' . ($sl->rack->code ?? '-') . ']: ' . $sl->quantity;
            }

            $rows[] = [
                'no'            => $i + 1,
                'code'          => $product->code,
                'name'          => $product->name,
                'category'      => $product->category?->name ?? '-',
                'stock'         => $qty,
                'unit'          => $product->unit,
                'minimum_stock' => $min,
                'difference'    => $diff,
                'locations'     => !empty($locLines) ? implode("\n", $locLines) : '-',
                'price'         => (float) $product->price,
                'stock_value'   => $val,
                'status'        => $statusLabel,
            ];
        }

        return XlsxReport::make(
            'Laporan Stok Barang',
            'Evaluasi Ketersediaan Stok, Batas Minimum, dan Nilai Persediaan',
            'laporan_stok_barang_' . date('Ymd_His') . '.xlsx',
            'Laporan Stok'
        )
            ->filterSummary(implode('  |  ', $filters))
            ->summary([
                ['label' => 'Total Jenis Barang', 'value' => $products->count(), 'type' => 'number'],
                ['label' => 'Total Unit Stok', 'value' => $totalUnits, 'type' => 'number'],
                ['label' => 'Total Nilai Persediaan', 'value' => $totalStockValue, 'type' => 'currency'],
                ['label' => 'Aman / Menipis / Habis', 'value' => "{$safeCount} / {$lowCount} / {$emptyCount}", 'type' => 'text'],
            ])
            ->columns([
                ['key' => 'no', 'label' => 'No', 'type' => 'index'],
                ['key' => 'code', 'label' => 'Kode', 'type' => 'code'],
                ['key' => 'name', 'label' => 'Nama Barang', 'type' => 'text', 'wrap' => true],
                ['key' => 'category', 'label' => 'Kategori', 'type' => 'text'],
                ['key' => 'stock', 'label' => 'Stok', 'type' => 'number', 'sum' => true],
                ['key' => 'unit', 'label' => 'Satuan', 'type' => 'text', 'align' => 'center'],
                ['key' => 'minimum_stock', 'label' => 'Minimum', 'type' => 'number'],
                ['key' => 'difference', 'label' => 'Selisih Min', 'type' => 'diff'],
                ['key' => 'locations', 'label' => 'Lokasi Rak & Gudang', 'type' => 'text', 'wrap' => true],
                ['key' => 'price', 'label' => 'Harga Beli', 'type' => 'currency'],
                ['key' => 'stock_value', 'label' => 'Nilai Stok', 'type' => 'currency', 'sum' => true],
                ['key' => 'status', 'label' => 'Status', 'type' => 'status'],
            ])
            ->rows($rows)
            ->download();
    }

    public function exportOpname(Request $request)
    {
        $query = StockOpname::with(['user', 'warehouse', 'rack', 'details.product']);
        $filters = [];

        if ($request->filled('date_from')) {
            $query->where('date', '>=', $request->date_from);
            $filters[] = "Dari: {$request->date_from}";
        }
        if ($request->filled('date_to')) {
            $query->where('date', '<=', $request->date_to);
            $filters[] = "Sampai: {$request->date_to}";
        }
        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
            $whName = Warehouse::find($request->warehouse_id)?->name;
            if ($whName) {
                $filters[] = "Gudang: {$whName}";
            }
        }

        $opnames = $query->latest('date')->get();

        $rows = [];
        $no = 1;
        $absDiffTotal = 0;
        $matchCount = 0;

        foreach ($opnames as $opname) {
            foreach ($opname->details as $d) {
                $sys = (int) $d->system_stock;
                $phys = (int) $d->physical_stock;
                $diff = $phys - $sys;
                $absDiffTotal += abs($diff);
                if ($diff === 0) {
                    $matchCount++;
                }

                $rows[] = [
                    'no'             => $no++,
                    'opname_code'    => $opname->opname_code,
                    'date'           => $opname->date?->format('d/m/Y') ?? '-',
                    'warehouse'      => $opname->warehouse?->name ?? '-',
                    'rack'           => $opname->rack?->code ?? '-',
                    'product_code'   => $d->product?->code ?? '-',
                    'product_name'   => $d->product?->name ?? '-',
                    'system_stock'   => $sys,
                    'physical_stock' => $phys,
                    'difference'     => $diff,
                    'unit'           => $d->product?->unit ?? '-',
                    'notes'          => $d->notes ?? '-',
                    'user'           => $opname->user?->name ?? '-',
                ];
            }
        }

        return XlsxReport::make(
            'Laporan Stock Opname',
            'Laporan Audit Stok Fisik vs Stok Sistem Gudang',
            'laporan_stock_opname_' . date('Ymd_His') . '.xlsx',
            'Laporan Opname'
        )
            ->filterSummary(implode('  |  ', $filters))
            ->summary([
                ['label' => 'Total Sesi Opname', 'value' => $opnames->count(), 'type' => 'number'],
                ['label' => 'Total Item Diperiksa', 'value' => count($rows), 'type' => 'number'],
                ['label' => 'Item Sesuai (Selisih 0)', 'value' => $matchCount, 'type' => 'number'],
                ['label' => 'Total Selisih Absolut', 'value' => $absDiffTotal, 'type' => 'number'],
            ])
            ->columns([
                ['key' => 'no', 'label' => 'No', 'type' => 'index'],
                ['key' => 'opname_code', 'label' => 'Kode Opname', 'type' => 'code'],
                ['key' => 'date', 'label' => 'Tanggal', 'type' => 'date'],
                ['key' => 'warehouse', 'label' => 'Gudang', 'type' => 'text'],
                ['key' => 'rack', 'label' => 'Rak', 'type' => 'code'],
                ['key' => 'product_code', 'label' => 'Kode Barang', 'type' => 'code'],
                ['key' => 'product_name', 'label' => 'Nama Barang', 'type' => 'text', 'wrap' => true],
                ['key' => 'system_stock', 'label' => 'Stok Sistem', 'type' => 'number', 'sum' => true],
                ['key' => 'physical_stock', 'label' => 'Stok Fisik', 'type' => 'number', 'sum' => true],
                ['key' => 'difference', 'label' => 'Selisih', 'type' => 'diff', 'sum' => true],
                ['key' => 'unit', 'label' => 'Satuan', 'type' => 'text', 'align' => 'center'],
                ['key' => 'notes', 'label' => 'Keterangan', 'type' => 'text', 'wrap' => true],
                ['key' => 'user', 'label' => 'Petugas', 'type' => 'text'],
            ])
            ->rows($rows)
            ->download();
    }
}
