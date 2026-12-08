<?php

namespace App\Http\Controllers;

use App\Models\IncomingDetail;
use App\Models\IncomingGood;
use App\Models\Product;
use App\Models\Rack;
use App\Models\StockLocation;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Support\XlsxReport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class IncomingGoodController extends Controller
{
    public function index(Request $request)
    {
        $query = IncomingGood::with([
            'supplier',
            'user',
            'details',
            'warehouse',
            'rack',
        ]);

        if ($request->search) {
            $query->where(
                'transaction_code',
                'like',
                '%' . $request->search . '%'
            );
        }

        if ($request->date_from) {
            $query->where('date', '>=', $request->date_from);
        }

        if ($request->date_to) {
            $query->where('date', '<=', $request->date_to);
        }

        if ($request->supplier_id) {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->warehouse_id) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        $incomings = $query->latest()->paginate(15)->withQueryString();

        $suppliers  = Supplier::where('is_active', true)->get();
        $warehouses = Warehouse::where('is_active', true)->get();

        return view('incoming.index', compact('incomings', 'suppliers', 'warehouses'));
    }

    public function create()
    {
        $suppliers  = Supplier::where('is_active', true)->get();
        $products   = Product::where('is_active', true)->with('category')->get();
        $warehouses = Warehouse::where('is_active', true)->with('racks')->get();

        $transactionCode = $this->generateCode();

        return view('incoming.create', compact('suppliers', 'products', 'warehouses', 'transactionCode'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'supplier_id'  => [
                'nullable',
                Rule::exists('suppliers', 'id')->where('is_active', true),
            ],
            'warehouse_id' => ['required', Rule::exists('warehouses', 'id')->where('is_active', true)],
            'rack_id'      => ['required', 'exists:racks,id'],
            'date'         => 'required|date',
            'description'  => 'nullable|string',
            'products'     => 'required|array|min:1',

            'products.*.product_id' => [
                'required',
                'distinct',
                Rule::exists('products', 'id')->where('is_active', true),
            ],
            'products.*.quantity' => ['required', 'integer', 'min:1'],
            'products.*.price'    => ['required', 'numeric', 'min:0'],
        ]);

        // Pastikan rack milik warehouse yang dipilih dan aktif
        $rack = Rack::where('id', $request->rack_id)
            ->where('warehouse_id', $request->warehouse_id)
            ->where('is_active', true)
            ->first();

        if (!$rack) {
            return back()->withInput()->with('error', 'Rak tidak sesuai dengan gudang yang dipilih atau tidak aktif.');
        }

        DB::transaction(function () use ($request) {
            $incoming = IncomingGood::create([
                'transaction_code' => $this->generateCode(),
                'supplier_id'      => $request->supplier_id,
                'warehouse_id'     => $request->warehouse_id,
                'rack_id'          => $request->rack_id,
                'date'             => $request->date,
                'user_id'          => $request->user()->id,
                'description'      => $request->description,
                'status'           => 'confirmed',
            ]);

            foreach ($request->products as $item) {
                $product = Product::where('id', $item['product_id'])
                    ->lockForUpdate()
                    ->first();

                if (!$product) {
                    throw new \RuntimeException('Barang tidak ditemukan.');
                }

                if (!$product->is_active) {
                    throw new \RuntimeException("Barang {$product->name} sudah tidak aktif.");
                }

                IncomingDetail::create([
                    'incoming_id' => $incoming->id,
                    'product_id'  => $product->id,
                    'quantity'    => $item['quantity'],
                    'price'       => $item['price'],
                    'notes'       => $item['notes'] ?? null,
                ]);

                // Update stock_locations (upsert)
                $location = StockLocation::firstOrNew([
                    'product_id'   => $product->id,
                    'warehouse_id' => $request->warehouse_id,
                    'rack_id'      => $request->rack_id,
                ]);
                $location->quantity = ($location->quantity ?? 0) + $item['quantity'];
                $location->save();

                // Sync kolom products.stock untuk backward compat
                $product->stock = $product->totalStock();
                $product->save();
            }
        });

        return redirect()->route('incoming.index')
            ->with('success', 'Penerimaan barang berhasil dicatat. Stok telah diperbarui.');
    }

    public function show(IncomingGood $incoming)
    {
        $incoming->load([
            'supplier',
            'user',
            'details.product.category',
            'warehouse',
            'rack',
        ]);

        return view('incoming.show', compact('incoming'));
    }

    public function destroy(IncomingGood $incoming)
    {
        try {
            DB::transaction(function () use ($incoming) {
                $incoming->load('details');

                foreach ($incoming->details as $detail) {
                    $product = Product::where('id', $detail->product_id)
                        ->lockForUpdate()
                        ->first();

                    if (!$product) {
                        throw new \RuntimeException('Barang pada transaksi tidak ditemukan.');
                    }

                    // Kurangi dari stock_locations
                    if ($incoming->warehouse_id && $incoming->rack_id) {
                        $location = StockLocation::where('product_id', $detail->product_id)
                            ->where('warehouse_id', $incoming->warehouse_id)
                            ->where('rack_id', $incoming->rack_id)
                            ->lockForUpdate()
                            ->first();

                        if (!$location || $location->quantity < $detail->quantity) {
                            throw new \RuntimeException(
                                "Stok {$product->name} di lokasi tersebut tidak mencukupi untuk dibatalkan."
                            );
                        }

                        $location->quantity -= $detail->quantity;
                        $location->save();
                    }

                    // Sync products.stock
                    $product->stock = $product->totalStock();
                    $product->save();
                }

                $incoming->delete();
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('incoming.index')
            ->with('success', 'Transaksi penerimaan barang dihapus. Stok telah dikembalikan.');
    }

    public function print(IncomingGood $incoming)
    {
        $incoming->load([
            'supplier',
            'user',
            'details.product.category',
            'warehouse',
            'rack',
        ]);

        return view('prints.incoming', compact('incoming'));
    }

    public function exportExcel(Request $request)
    {
        $query = IncomingGood::with(['supplier', 'user', 'warehouse', 'rack', 'details.product']);
        $filters = [];

        if ($request->filled('search')) {
            $query->where('transaction_code', 'like', '%' . $request->search . '%');
            $filters[] = "Cari: \"{$request->search}\"";
        }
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
                    'supplier'         => $inc->supplier->name ?? '-',
                    'warehouse'        => $inc->warehouse->name ?? '-',
                    'rack'             => $inc->rack->code ?? '-',
                    'product_code'     => $d->product->code ?? '-',
                    'product_name'     => $d->product->name ?? '-',
                    'quantity'         => (int) $d->quantity,
                    'unit'             => $d->product->unit ?? '-',
                    'price'            => (float) $d->price,
                    'subtotal'         => $sub,
                    'user'             => $inc->user->name ?? '-',
                ];
            }
        }

        return XlsxReport::make(
            'Rekap Penerimaan Barang',
            'Riwayat Transaksi Barang Masuk dari Supplier ke Gudang',
            'rekap_penerimaan_' . date('Ymd_His') . '.xlsx',
            'Barang Masuk'
        )
            ->filterSummary(implode('  |  ', $filters))
            ->summary([
                ['label' => 'Total Transaksi', 'value' => $incomings->count(), 'type' => 'number'],
                ['label' => 'Total Item Baris', 'value' => count($rows), 'type' => 'number'],
                ['label' => 'Total Qty Diterima', 'value' => $totalQty, 'type' => 'number'],
                ['label' => 'Total Nilai Pembelian', 'value' => $totalValue, 'type' => 'currency'],
            ])
            ->columns([
                ['key' => 'no', 'label' => 'No', 'type' => 'index'],
                ['key' => 'transaction_code', 'label' => 'No Transaksi', 'type' => 'code'],
                ['key' => 'date', 'label' => 'Tanggal', 'type' => 'date'],
                ['key' => 'supplier', 'label' => 'Supplier', 'type' => 'text'],
                ['key' => 'warehouse', 'label' => 'Gudang Tujuan', 'type' => 'text'],
                ['key' => 'rack', 'label' => 'Rak Tujuan', 'type' => 'code'],
                ['key' => 'product_code', 'label' => 'Kode Barang', 'type' => 'code'],
                ['key' => 'product_name', 'label' => 'Nama Barang', 'type' => 'text', 'wrap' => true],
                ['key' => 'quantity', 'label' => 'Jumlah', 'type' => 'number', 'sum' => true],
                ['key' => 'unit', 'label' => 'Satuan', 'type' => 'text', 'align' => 'center'],
                ['key' => 'price', 'label' => 'Harga Beli', 'type' => 'currency'],
                ['key' => 'subtotal', 'label' => 'Subtotal', 'type' => 'currency', 'sum' => true],
                ['key' => 'user', 'label' => 'Petugas', 'type' => 'text'],
            ])
            ->rows($rows)
            ->download();
    }

    private function generateCode(): string
    {
        $date   = Carbon::today()->format('Ymd');
        $prefix = "GR-{$date}-";

        $last = IncomingGood::where('transaction_code', 'like', $prefix . '%')
            ->orderBy('transaction_code', 'desc')
            ->first();

        $seq = $last
            ? (int) substr($last->transaction_code, -3) + 1
            : 1;

        return $prefix . str_pad($seq, 3, '0', STR_PAD_LEFT);
    }
}
