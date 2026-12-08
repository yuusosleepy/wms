<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Rack;
use App\Models\StockLocation;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Support\XlsxReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with([
            'category',
            'supplier',
            'stockLocations.warehouse',
            'stockLocations.rack',
        ]);

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                    ->orWhere('code', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->category_id) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->status) {
            $stockSubquery = 'COALESCE((SELECT SUM(quantity) FROM stock_locations WHERE stock_locations.product_id = products.id), 0)';
            match ($request->status) {
                'aman'    => $query->whereRaw("{$stockSubquery} > products.minimum_stock"),
                'menipis' => $query->whereRaw("{$stockSubquery} > 0 AND {$stockSubquery} <= products.minimum_stock"),
                'habis'   => $query->whereRaw("{$stockSubquery} <= 0"),
                default   => null,
            };
        }

        $products   = $query->latest()->paginate(15)->withQueryString();
        $categories = Category::all();

        return view('products.index', compact('products', 'categories'));
    }

    public function create()
    {
        $categories = Category::all();
        $suppliers  = Supplier::where('is_active', true)->get();
        $warehouses = Warehouse::where('is_active', true)
            ->with(['racks' => fn($q) => $q->where('is_active', true)])
            ->orderBy('code')
            ->get();

        return view('products.create', compact('categories', 'suppliers', 'warehouses'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'code'          => 'required|string|max:20|unique:products,code',
            'name'          => 'required|string|max:150',
            'category_id'   => 'required|exists:categories,id',
            'supplier_id'   => 'nullable|exists:suppliers,id',
            'unit'          => 'required|string|max:20',
            'stock'         => 'required|integer|min:0',
            'minimum_stock' => 'required|integer|min:0',
            'warehouse_id'  => [
                Rule::requiredIf((int) $request->input('stock', 0) > 0),
                'nullable',
                Rule::exists('warehouses', 'id')->where('is_active', true),
            ],
            'rack_id' => [
                Rule::requiredIf((int) $request->input('stock', 0) > 0),
                'nullable',
                'exists:racks,id',
            ],
            'price'       => 'nullable|numeric|min:0',
            'sell_price'  => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
            'image'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'warehouse_id.required' => 'Pilih gudang tujuan untuk menyimpan stok awal.',
            'rack_id.required'      => 'Pilih rak tujuan untuk menyimpan stok awal.',
        ]);

        // Validasi rak milik gudang jika stok awal > 0 atau gudang dipilih
        $rack = null;
        $warehouse = null;
        if ($request->filled('warehouse_id') && $request->filled('rack_id')) {
            $warehouse = Warehouse::where('id', $request->warehouse_id)->where('is_active', true)->first();
            $rack = Rack::where('id', $request->rack_id)
                ->where('warehouse_id', $request->warehouse_id)
                ->where('is_active', true)
                ->first();

            if (!$warehouse || !$rack) {
                return back()->withInput()->with('error', 'Rak tidak sesuai dengan gudang yang dipilih atau tidak aktif.');
            }
        }

        DB::transaction(function () use ($request, $warehouse, $rack) {
            $data = $request->only(
                'code',
                'name',
                'category_id',
                'supplier_id',
                'unit',
                'stock',
                'minimum_stock',
                'price',
                'sell_price',
                'description'
            );

            $data['price']      = $data['price'] ?? 0;
            $data['sell_price'] = $data['sell_price'] ?? $data['price'];
            $data['location']   = ($warehouse && $rack)
                ? "{$warehouse->name} - {$rack->code}"
                : null;

            if ($request->hasFile('image')) {
                $data['image'] = $request->file('image')->store('products', 'public');
            }

            $product = Product::create($data);

            if ((int) $request->stock > 0 && $warehouse && $rack) {
                StockLocation::create([
                    'product_id'   => $product->id,
                    'warehouse_id' => $warehouse->id,
                    'rack_id'      => $rack->id,
                    'quantity'     => (int) $request->stock,
                ]);
            }
        });

        return redirect()->route('products.index')->with('success', 'Barang berhasil ditambahkan.');
    }

    public function show(Product $product)
    {
        $product->load([
            'category',
            'supplier',
            'stockLocations.warehouse',
            'stockLocations.rack',
            'incomingDetails.incoming',
            'outgoingDetails.outgoing',
            'mutations.fromWarehouse',
            'mutations.fromRack',
            'mutations.toWarehouse',
            'mutations.toRack',
            'mutations.user',
            'returnDetails.productReturn.warehouse',
            'returnDetails.productReturn.rack',
        ]);

        return view('products.show', compact('product'));
    }

    public function edit(Product $product)
    {
        $categories = Category::all();
        $suppliers  = Supplier::where('is_active', true)->get();
        $product->load(['stockLocations.warehouse', 'stockLocations.rack']);

        return view('products.edit', compact('product', 'categories', 'suppliers'));
    }

    public function update(Request $request, Product $product)
    {
        $request->validate([
            'code'          => 'required|string|max:20|unique:products,code,' . $product->id,
            'name'          => 'required|string|max:150',
            'category_id'   => 'required|exists:categories,id',
            'supplier_id'   => 'nullable|exists:suppliers,id',
            'unit'          => 'required|string|max:20',
            'minimum_stock' => 'required|integer|min:0',
            'price'         => 'nullable|numeric|min:0',
            'sell_price'    => 'nullable|numeric|min:0',
            'description'   => 'nullable|string',
            'image'         => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $data = $request->only(
            'code',
            'name',
            'category_id',
            'supplier_id',
            'unit',
            'minimum_stock',
            'price',
            'sell_price',
            'description'
        );

        $data['price']      = $data['price'] ?? 0;
        $data['sell_price'] = $data['sell_price'] ?? 0;

        if ($request->hasFile('image')) {
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        $product->update($data);

        return redirect()->route('products.index')->with('success', 'Barang berhasil diperbarui.');
    }

    public function destroy(Product $product)
    {
        if (
            $product->incomingDetails()->exists() ||
            $product->outgoingDetails()->exists() ||
            $product->mutations()->exists() ||
            $product->returnDetails()->exists() ||
            $product->stockLocations()->where('quantity', '>', 0)->exists()
        ) {
            return back()->with(
                'error',
                'Barang tidak bisa dihapus karena masih memiliki stok aktif atau riwayat transaksi terkait.'
            );
        }

        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }

        $product->delete();

        return redirect()
            ->route('products.index')
            ->with('success', 'Barang berhasil dihapus.');
    }

    public function exportExcel(Request $request)
    {
        $query = Product::with([
            'category',
            'supplier',
            'stockLocations.warehouse',
            'stockLocations.rack',
        ]);

        $filters = [];

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('code', 'like', '%' . $search . '%');
            });
            $filters[] = "Cari: \"{$search}\"";
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
            $catName = Category::find($request->category_id)?->name;
            if ($catName) {
                $filters[] = "Kategori: {$catName}";
            }
        }

        if ($request->filled('status')) {
            $stockSubquery = 'COALESCE((SELECT SUM(quantity) FROM stock_locations WHERE stock_locations.product_id = products.id), 0)';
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
        $sumQty = 0;
        $sumValue = 0;
        $alertCount = 0;

        foreach ($products as $i => $p) {
            $locStrings = [];
            foreach ($p->stockLocations->where('quantity', '>', 0) as $loc) {
                $whName = $loc->warehouse->name ?? 'Gudang';
                $rackCode = $loc->rack->code ?? 'Rak';
                $locStrings[] = "{$whName} [{$rackCode}]: {$loc->quantity}";
            }
            $locText = !empty($locStrings) ? implode("\n", $locStrings) : 'Kosong';

            $totalQty = $p->totalStock();
            $totalNilai = $totalQty * (float) $p->price;
            $sumQty += $totalQty;
            $sumValue += $totalNilai;
            if ($p->status !== 'aman') {
                $alertCount++;
            }

            $rows[] = [
                'no'          => $i + 1,
                'code'        => $p->code,
                'name'        => $p->name,
                'category'    => $p->category->name ?? '-',
                'supplier'    => $p->supplier->name ?? '-',
                'total_stock' => $totalQty,
                'min_stock'   => (int) $p->minimum_stock,
                'unit'        => $p->unit,
                'price'       => (float) $p->price,
                'sell_price'  => (float) $p->sell_price,
                'total_value' => $totalNilai,
                'locations'   => $locText,
                'status'      => ucfirst($p->status),
            ];
        }

        return XlsxReport::make(
            'Master Data & Stok Barang',
            'Daftar Produk, Harga, dan Sebaran Lokasi Gudang',
            'master_stok_barang_' . date('Ymd_His') . '.xlsx',
            'Data Barang'
        )
            ->filterSummary(implode('  |  ', $filters))
            ->summary([
                ['label' => 'Total Jenis Barang', 'value' => $products->count(), 'type' => 'number'],
                ['label' => 'Total Unit Stok', 'value' => $sumQty, 'type' => 'number'],
                ['label' => 'Total Nilai Persediaan', 'value' => $sumValue, 'type' => 'currency'],
                ['label' => 'Stok Menipis / Habis', 'value' => $alertCount, 'type' => 'number'],
            ])
            ->columns([
                ['key' => 'no', 'label' => 'No', 'type' => 'index'],
                ['key' => 'code', 'label' => 'Kode Barang', 'type' => 'code'],
                ['key' => 'name', 'label' => 'Nama Barang', 'type' => 'text', 'wrap' => true],
                ['key' => 'category', 'label' => 'Kategori', 'type' => 'text'],
                ['key' => 'supplier', 'label' => 'Supplier', 'type' => 'text'],
                ['key' => 'total_stock', 'label' => 'Total Stok', 'type' => 'number', 'sum' => true],
                ['key' => 'min_stock', 'label' => 'Min Stok', 'type' => 'number'],
                ['key' => 'unit', 'label' => 'Satuan', 'type' => 'text', 'align' => 'center'],
                ['key' => 'price', 'label' => 'Harga Beli', 'type' => 'currency'],
                ['key' => 'sell_price', 'label' => 'Harga Jual', 'type' => 'currency'],
                ['key' => 'total_value', 'label' => 'Total Nilai Beli Stok', 'type' => 'currency', 'sum' => true],
                ['key' => 'locations', 'label' => 'Rincian Gudang & Rak', 'type' => 'text', 'wrap' => true],
                ['key' => 'status', 'label' => 'Status', 'type' => 'status'],
            ])
            ->rows($rows)
            ->download();
    }

    public function printLabel(Product $product)
    {
        $product->load('category');

        return view('prints.product-label', compact('product'));
    }
}
