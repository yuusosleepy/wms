<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockLocation;
use App\Models\Warehouse;
use App\Support\XlsxReport;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function index(Request $request)
    {
        $query = StockLocation::with(['product.category', 'warehouse', 'rack'])
            ->join('products', 'stock_locations.product_id', '=', 'products.id')
            ->join('warehouses', 'stock_locations.warehouse_id', '=', 'warehouses.id')
            ->join('racks', 'stock_locations.rack_id', '=', 'racks.id')
            ->select('stock_locations.*');

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('products.name', 'like', '%' . $request->search . '%')
                    ->orWhere('products.code', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->warehouse_id) {
            $query->where('stock_locations.warehouse_id', $request->warehouse_id);
        }

        if ($request->rack_id) {
            $query->where('stock_locations.rack_id', $request->rack_id);
        }

        if ($request->category_id) {
            $query->where('products.category_id', $request->category_id);
        }

        if ($request->status) {
            match ($request->status) {
                'aman'    => $query->whereColumn('stock_locations.quantity', '>', 'products.minimum_stock'),
                'menipis' => $query->where('stock_locations.quantity', '>', 0)
                                   ->whereColumn('stock_locations.quantity', '<=', 'products.minimum_stock'),
                'habis'   => $query->where('stock_locations.quantity', '<=', 0),
                default   => null,
            };
        } else {
            // Tampilkan semua termasuk stok 0, sort qty asc
        }

        $stockLocations = $query->orderBy('stock_locations.quantity')
            ->paginate(15)
            ->withQueryString();

        $categories = Category::all();
        $warehouses = Warehouse::where('is_active', true)->get();

        // Rak berdasarkan filter warehouse
        $racks = $request->warehouse_id
            ? \App\Models\Rack::where('warehouse_id', $request->warehouse_id)->get()
            : collect();

        // Summary cards
        $amanCount    = StockLocation::whereHas('product', fn($q) => $q->whereColumn('stock_locations.quantity', '>', 'products.minimum_stock'))->count();
        $menipisCount = StockLocation::where('quantity', '>', 0)
            ->whereHas('product', fn($q) => $q->whereColumn('stock_locations.quantity', '<=', 'products.minimum_stock'))
            ->count();
        $habisCount   = StockLocation::where('quantity', '<=', 0)->count();

        // Total stok di tiap gudang
        $warehouseSummary = Warehouse::where('is_active', true)
            ->withSum('stockLocations', 'quantity')
            ->get();

        return view('stock.index', compact(
            'stockLocations',
            'categories',
            'warehouses',
            'racks',
            'amanCount',
            'menipisCount',
            'habisCount',
            'warehouseSummary'
        ));
    }

    public function exportExcel(Request $request)
    {
        $query = StockLocation::with(['product.category', 'warehouse', 'rack'])
            ->join('products', 'stock_locations.product_id', '=', 'products.id')
            ->join('warehouses', 'stock_locations.warehouse_id', '=', 'warehouses.id')
            ->join('racks', 'stock_locations.rack_id', '=', 'racks.id')
            ->select('stock_locations.*');

        $filters = [];

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('products.name', 'like', '%' . $search . '%')
                    ->orWhere('products.code', 'like', '%' . $search . '%');
            });
            $filters[] = "Cari: \"{$search}\"";
        }

        if ($request->filled('warehouse_id')) {
            $query->where('stock_locations.warehouse_id', $request->warehouse_id);
            $whName = Warehouse::find($request->warehouse_id)?->name;
            if ($whName) {
                $filters[] = "Gudang: {$whName}";
            }
        }

        if ($request->filled('rack_id')) {
            $query->where('stock_locations.rack_id', $request->rack_id);
            $rackCode = \App\Models\Rack::find($request->rack_id)?->code;
            if ($rackCode) {
                $filters[] = "Rak: {$rackCode}";
            }
        }

        if ($request->filled('category_id')) {
            $query->where('products.category_id', $request->category_id);
            $catName = Category::find($request->category_id)?->name;
            if ($catName) {
                $filters[] = "Kategori: {$catName}";
            }
        }

        if ($request->filled('status')) {
            match ($request->status) {
                'aman'    => $query->whereColumn('stock_locations.quantity', '>', 'products.minimum_stock'),
                'menipis' => $query->where('stock_locations.quantity', '>', 0)
                                   ->whereColumn('stock_locations.quantity', '<=', 'products.minimum_stock'),
                'habis'   => $query->where('stock_locations.quantity', '<=', 0),
                default   => null,
            };
            $filters[] = 'Status: ' . ucfirst($request->status);
        }

        $stockLocations = $query->orderBy('warehouses.name')
            ->orderBy('racks.code')
            ->orderBy('products.name')
            ->get();

        $rows = [];
        $totalQty = 0;
        $totalValue = 0;
        $safeCount = 0;
        $alertCount = 0;

        foreach ($stockLocations as $i => $sl) {
            $qty = (int) $sl->quantity;
            $min = (int) ($sl->product->minimum_stock ?? 0);
            $price = (float) ($sl->product->price ?? 0);
            $val = $qty * $price;

            if ($qty <= 0) {
                $statusLabel = 'Habis';
                $alertCount++;
            } elseif ($qty <= $min) {
                $statusLabel = 'Menipis';
                $alertCount++;
            } else {
                $statusLabel = 'Aman';
                $safeCount++;
            }

            $totalQty += $qty;
            $totalValue += $val;

            $rows[] = [
                'no'            => $i + 1,
                'product_code'  => $sl->product->code ?? '-',
                'product_name'  => $sl->product->name ?? '-',
                'category'      => $sl->product->category->name ?? '-',
                'warehouse'     => $sl->warehouse->name ?? '-',
                'rack'          => $sl->rack->code ?? '-',
                'quantity'      => $qty,
                'unit'          => $sl->product->unit ?? '-',
                'minimum_stock' => $min,
                'price'         => $price,
                'stock_value'   => $val,
                'status'        => $statusLabel,
            ];
        }

        return XlsxReport::make(
            'Data Stok per Lokasi Gudang & Rak',
            'Rincian Ketersediaan Stok Barang pada Setiap Gudang dan Rak',
            'stok_per_lokasi_' . date('Ymd_His') . '.xlsx',
            'Stok Lokasi'
        )
            ->filterSummary(implode('  |  ', $filters))
            ->summary([
                ['label' => 'Total Baris Lokasi', 'value' => $stockLocations->count(), 'type' => 'number'],
                ['label' => 'Total Unit Stok', 'value' => $totalQty, 'type' => 'number'],
                ['label' => 'Total Nilai Stok (Beli)', 'value' => $totalValue, 'type' => 'currency'],
                ['label' => 'Aman / Perlu Perhatian', 'value' => "{$safeCount} Aman / {$alertCount} Menipis-Habis", 'type' => 'text'],
            ])
            ->columns([
                ['key' => 'no', 'label' => 'No', 'type' => 'index'],
                ['key' => 'product_code', 'label' => 'Kode Barang', 'type' => 'code'],
                ['key' => 'product_name', 'label' => 'Nama Barang', 'type' => 'text', 'wrap' => true],
                ['key' => 'category', 'label' => 'Kategori', 'type' => 'text'],
                ['key' => 'warehouse', 'label' => 'Gudang', 'type' => 'text'],
                ['key' => 'rack', 'label' => 'Rak', 'type' => 'code'],
                ['key' => 'quantity', 'label' => 'Stok di Lokasi', 'type' => 'number', 'sum' => true],
                ['key' => 'unit', 'label' => 'Satuan', 'type' => 'text', 'align' => 'center'],
                ['key' => 'minimum_stock', 'label' => 'Min Stok', 'type' => 'number'],
                ['key' => 'price', 'label' => 'Harga Beli', 'type' => 'currency'],
                ['key' => 'stock_value', 'label' => 'Nilai Stok', 'type' => 'currency', 'sum' => true],
                ['key' => 'status', 'label' => 'Status', 'type' => 'status'],
            ])
            ->rows($rows)
            ->download();
    }
}
