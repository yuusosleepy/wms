<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductReturn;
use App\Models\ProductReturnDetail;
use App\Models\Rack;
use App\Models\StockLocation;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Support\XlsxReport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProductReturnController extends Controller
{
    public function index(Request $request)
    {
        $query = ProductReturn::with([
            'warehouse',
            'rack',
            'customer',
            'supplier',
            'user',
            'details',
        ]);

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('return_code', 'like', '%' . $request->search . '%')
                    ->orWhere('party_name', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->type) {
            $query->where('type', $request->type);
        }

        if ($request->date_from) {
            $query->where('date', '>=', $request->date_from);
        }

        if ($request->date_to) {
            $query->where('date', '<=', $request->date_to);
        }

        $returns = $query->latest()->paginate(15)->withQueryString();

        return view('returns.index', compact('returns'));
    }

    public function create()
    {
        $warehouses = Warehouse::where('is_active', true)
            ->with(['racks' => fn($q) => $q->where('is_active', true)])
            ->orderBy('code')
            ->get();

        $customers  = Customer::where('is_active', true)->orderBy('name')->get();
        $suppliers  = Supplier::where('is_active', true)->orderBy('name')->get();
        $products   = Product::where('is_active', true)->with('category')->orderBy('name')->get();
        $returnCode = $this->generateCode();

        return view('returns.create', compact('warehouses', 'customers', 'suppliers', 'products', 'returnCode'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'type'         => ['required', Rule::in(['sales_return', 'purchase_return'])],
            'date'         => ['required', 'date'],
            'warehouse_id' => ['required', Rule::exists('warehouses', 'id')->where('is_active', true)],
            'rack_id'      => ['required', 'exists:racks,id'],
            'customer_id'  => ['nullable', Rule::exists('customers', 'id')->where('is_active', true)],
            'supplier_id'  => ['nullable', Rule::exists('suppliers', 'id')->where('is_active', true)],
            'party_name'   => ['nullable', 'string', 'max:150'],
            'description'  => ['nullable', 'string'],
            'products'     => ['required', 'array', 'min:1'],

            'products.*.product_id' => [
                'required',
                'distinct',
                Rule::exists('products', 'id')->where('is_active', true),
            ],
            'products.*.quantity' => ['required', 'integer', 'min:1'],
            'products.*.notes'    => ['nullable', 'string', 'max:255'],
        ]);

        $rack = Rack::where('id', $request->rack_id)
            ->where('warehouse_id', $request->warehouse_id)
            ->where('is_active', true)
            ->first();

        if (!$rack) {
            return back()->withInput()->with('error', 'Rak tidak sesuai dengan gudang yang dipilih atau tidak aktif.');
        }

        $customerId = $request->type === 'sales_return' ? $request->customer_id : null;
        $supplierId = $request->type === 'purchase_return' ? $request->supplier_id : null;

        $partyName = trim($request->party_name ?? '');
        if ($partyName === '') {
            if ($customerId) {
                $partyName = Customer::find($customerId)?->name;
            } elseif ($supplierId) {
                $partyName = Supplier::find($supplierId)?->name;
            }
        }

        try {
            DB::transaction(function () use ($request, $customerId, $supplierId, $partyName) {
                $returnRecord = ProductReturn::create([
                    'return_code'  => $this->generateCode(),
                    'type'         => $request->type,
                    'date'         => $request->date,
                    'warehouse_id' => $request->warehouse_id,
                    'rack_id'      => $request->rack_id,
                    'customer_id'  => $customerId,
                    'supplier_id'  => $supplierId,
                    'party_name'   => $partyName ?: null,
                    'user_id'      => $request->user()->id,
                    'description'  => $request->description,
                ]);

                foreach ($request->products as $item) {
                    $product = Product::where('id', $item['product_id'])
                        ->lockForUpdate()
                        ->first();

                    if (!$product || !$product->is_active) {
                        throw new \RuntimeException('Barang tidak ditemukan atau sudah tidak aktif.');
                    }

                    $location = StockLocation::where('product_id', $product->id)
                        ->where('warehouse_id', $request->warehouse_id)
                        ->where('rack_id', $request->rack_id)
                        ->lockForUpdate()
                        ->first();

                    if ($request->type === 'purchase_return') {
                        // Retur ke supplier: stok di lokasi berkurang
                        $available = $location ? $location->quantity : 0;
                        if ($available < $item['quantity']) {
                            throw new \RuntimeException(
                                "Stok {$product->name} di rak tersebut tidak mencukupi untuk retur ke supplier. Tersedia: {$available} {$product->unit}."
                            );
                        }
                        $location->quantity -= $item['quantity'];
                        $location->save();
                    } else {
                        // Retur penjualan dari customer: stok masuk kembali ke lokasi
                        if (!$location) {
                            $location = new StockLocation([
                                'product_id'   => $product->id,
                                'warehouse_id' => $request->warehouse_id,
                                'rack_id'      => $request->rack_id,
                                'quantity'     => 0,
                            ]);
                        }
                        $location->quantity += $item['quantity'];
                        $location->save();
                    }

                    ProductReturnDetail::create([
                        'return_id'  => $returnRecord->id,
                        'product_id' => $product->id,
                        'quantity'   => $item['quantity'],
                        'notes'      => $item['notes'] ?? null,
                    ]);

                    $product->stock = $product->totalStock();
                    $product->save();
                }
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('returns.index')
            ->with('success', 'Retur barang berhasil dicatat. Stok lokasi telah diperbarui.');
    }

    public function show(ProductReturn $productReturn)
    {
        $productReturn->load([
            'warehouse',
            'rack',
            'customer',
            'supplier',
            'user',
            'details.product.category',
        ]);

        return view('returns.show', compact('productReturn'));
    }

    public function destroy(ProductReturn $productReturn)
    {
        try {
            DB::transaction(function () use ($productReturn) {
                $productReturn->load('details');

                foreach ($productReturn->details as $detail) {
                    $product = Product::where('id', $detail->product_id)
                        ->lockForUpdate()
                        ->first();

                    $location = StockLocation::where('product_id', $detail->product_id)
                        ->where('warehouse_id', $productReturn->warehouse_id)
                        ->where('rack_id', $productReturn->rack_id)
                        ->lockForUpdate()
                        ->first();

                    if ($productReturn->type === 'sales_return') {
                        // Pembatalan retur penjualan -> kurangi kembali stok yang tadi ditambah
                        if (!$location || $location->quantity < $detail->quantity) {
                            throw new \RuntimeException(
                                "Retur {$productReturn->return_code} tidak bisa dihapus karena stok {$product->name} di lokasi tersebut sudah tidak mencukupi."
                            );
                        }
                        $location->quantity -= $detail->quantity;
                        $location->save();
                    } else {
                        // Pembatalan retur supplier -> kembalikan stok ke rak asal
                        if (!$location) {
                            $location = new StockLocation([
                                'product_id'   => $detail->product_id,
                                'warehouse_id' => $productReturn->warehouse_id,
                                'rack_id'      => $productReturn->rack_id,
                                'quantity'     => 0,
                            ]);
                        }
                        $location->quantity += $detail->quantity;
                        $location->save();
                    }

                    if ($product) {
                        $product->stock = $product->totalStock();
                        $product->save();
                    }
                }

                $productReturn->delete();
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('returns.index')
            ->with('success', 'Transaksi retur dihapus. Stok telah dikembalikan.');
    }

    public function print(ProductReturn $productReturn)
    {
        $productReturn->load([
            'warehouse',
            'rack',
            'customer',
            'supplier',
            'user',
            'details.product.category',
        ]);

        return view('prints.return', compact('productReturn'));
    }

    public function exportExcel(Request $request)
    {
        $query = ProductReturn::with([
            'warehouse',
            'rack',
            'customer',
            'supplier',
            'user',
            'details.product',
        ]);

        $filters = [];

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('return_code', 'like', '%' . $search . '%')
                    ->orWhere('party_name', 'like', '%' . $search . '%');
            });
            $filters[] = "Cari: \"{$search}\"";
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
            $filters[] = 'Jenis: ' . ($request->type === 'sales_return' ? 'Retur Penjualan' : 'Retur Supplier');
        }
        if ($request->filled('date_from')) {
            $query->where('date', '>=', $request->date_from);
            $filters[] = "Dari: {$request->date_from}";
        }
        if ($request->filled('date_to')) {
            $query->where('date', '<=', $request->date_to);
            $filters[] = "Sampai: {$request->date_to}";
        }

        $returns = $query->latest('date')->get();

        $rows = [];
        $no = 1;
        $totalQty = 0;
        $salesReturnCount = 0;
        $purchaseReturnCount = 0;

        foreach ($returns as $ret) {
            if ($ret->type === 'sales_return') {
                $salesReturnCount++;
            } else {
                $purchaseReturnCount++;
            }

            $typeLabel = $ret->type === 'sales_return' ? 'Retur Penjualan (+)' : 'Retur Supplier (-)';
            $party = $ret->party_name ?? $ret->customer?->name ?? $ret->supplier?->name ?? '-';

            foreach ($ret->details as $d) {
                $totalQty += (int) $d->quantity;
                $rows[] = [
                    'no'           => $no++,
                    'return_code'  => $ret->return_code,
                    'date'         => $ret->date->format('d/m/Y'),
                    'type'         => $typeLabel,
                    'party'        => $party,
                    'warehouse'    => $ret->warehouse->name ?? '-',
                    'rack'         => $ret->rack->code ?? '-',
                    'product_code' => $d->product->code ?? '-',
                    'product_name' => $d->product->name ?? '-',
                    'quantity'     => (int) $d->quantity,
                    'unit'         => $d->product->unit ?? '-',
                    'notes'        => $d->notes ?? ($ret->description ?? '-'),
                    'user'         => $ret->user->name ?? '-',
                ];
            }
        }

        return XlsxReport::make(
            'Rekap Retur Barang',
            'Riwayat Retur Penjualan Customer dan Retur Pembelian ke Supplier',
            'rekap_retur_' . date('Ymd_His') . '.xlsx',
            'Retur Barang'
        )
            ->filterSummary(implode('  |  ', $filters))
            ->summary([
                ['label' => 'Total Transaksi Retur', 'value' => $returns->count(), 'type' => 'number'],
                ['label' => 'Retur Penjualan (+)', 'value' => $salesReturnCount, 'type' => 'number'],
                ['label' => 'Retur Supplier (-)', 'value' => $purchaseReturnCount, 'type' => 'number'],
                ['label' => 'Total Qty Diretur', 'value' => $totalQty, 'type' => 'number'],
            ])
            ->columns([
                ['key' => 'no', 'label' => 'No', 'type' => 'index'],
                ['key' => 'return_code', 'label' => 'No Retur', 'type' => 'code'],
                ['key' => 'date', 'label' => 'Tanggal', 'type' => 'date'],
                ['key' => 'type', 'label' => 'Jenis Retur', 'type' => 'status'],
                ['key' => 'party', 'label' => 'Pihak Terkait', 'type' => 'text'],
                ['key' => 'warehouse', 'label' => 'Gudang', 'type' => 'text'],
                ['key' => 'rack', 'label' => 'Rak', 'type' => 'code'],
                ['key' => 'product_code', 'label' => 'Kode Barang', 'type' => 'code'],
                ['key' => 'product_name', 'label' => 'Nama Barang', 'type' => 'text', 'wrap' => true],
                ['key' => 'quantity', 'label' => 'Qty', 'type' => 'number', 'sum' => true],
                ['key' => 'unit', 'label' => 'Satuan', 'type' => 'text', 'align' => 'center'],
                ['key' => 'notes', 'label' => 'Keterangan', 'type' => 'text', 'wrap' => true],
                ['key' => 'user', 'label' => 'Petugas', 'type' => 'text'],
            ])
            ->rows($rows)
            ->download();
    }

    private function generateCode(): string
    {
        $date   = Carbon::today()->format('Ymd');
        $prefix = "RET-{$date}-";

        $last = ProductReturn::where('return_code', 'like', $prefix . '%')
            ->orderBy('return_code', 'desc')
            ->first();

        $seq = $last
            ? (int) substr($last->return_code, -3) + 1
            : 1;

        return $prefix . str_pad($seq, 3, '0', STR_PAD_LEFT);
    }
}
