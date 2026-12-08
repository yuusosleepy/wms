<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\OutgoingDetail;
use App\Models\OutgoingGood;
use App\Models\Product;
use App\Models\Rack;
use App\Models\StockLocation;
use App\Models\Warehouse;
use App\Support\XlsxReport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OutgoingGoodController extends Controller
{
    public function index(Request $request)
    {
        $query = OutgoingGood::with(['user', 'customer', 'details']);

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('transaction_code', 'like', '%' . $request->search . '%')
                    ->orWhere('receiver', 'like', '%' . $request->search . '%')
                    ->orWhere('destination', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->customer_id) {
            $query->where('customer_id', $request->customer_id);
        }

        if ($request->date_from) {
            $query->where('date', '>=', $request->date_from);
        }

        if ($request->date_to) {
            $query->where('date', '<=', $request->date_to);
        }

        $outgoings = $query->latest()->paginate(15)->withQueryString();
        $customers = Customer::where('is_active', true)->orderBy('name')->get();

        return view('outgoing.index', compact('outgoings', 'customers'));
    }

    public function create()
    {
        $warehouses = Warehouse::where('is_active', true)->with('racks')->get();
        $customers  = Customer::where('is_active', true)->orderBy('name')->get();

        // Produk yang punya stok di mana saja
        $products = Product::where('is_active', true)
            ->whereHas('stockLocations', fn($q) => $q->where('quantity', '>', 0))
            ->with('category')
            ->get();

        $transactionCode = $this->generateCode();

        return view('outgoing.create', compact('products', 'warehouses', 'customers', 'transactionCode'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'date'        => 'required|date',
            'customer_id' => ['nullable', Rule::exists('customers', 'id')->where('is_active', true)],
            'destination' => 'nullable|string|max:150',
            'receiver'    => 'required_without:customer_id|nullable|string|max:100',
            'description' => 'nullable|string',
            'products'    => 'required|array|min:1',

            'products.*.product_id'   => [
                'required',
                Rule::exists('products', 'id')->where('is_active', true),
            ],
            'products.*.warehouse_id' => ['required', Rule::exists('warehouses', 'id')->where('is_active', true)],
            'products.*.rack_id'      => ['required', 'exists:racks,id'],
            'products.*.quantity'     => ['required', 'integer', 'min:1'],
            'products.*.sell_price'   => ['required', 'numeric', 'min:0'],
        ], [
            'receiver.required_without' => 'Pilih customer atau isi nama customer/pembeli.',
        ]);

        // Validasi: kombinasi (product_id, warehouse_id, rack_id) tidak boleh duplikat & rak milik gudang
        $seenCombinations = [];
        foreach ($request->products as $item) {
            $comboKey = $item['product_id'] . ':' . $item['warehouse_id'] . ':' . $item['rack_id'];
            if (isset($seenCombinations[$comboKey])) {
                return back()->withInput()
                    ->with('error', 'Barang yang sama dari gudang dan rak yang sama tidak boleh duplikat. Gabungkan jumlahnya dalam satu baris.');
            }
            $seenCombinations[$comboKey] = true;

            $rack = Rack::where('id', $item['rack_id'])
                ->where('warehouse_id', $item['warehouse_id'])
                ->where('is_active', true)
                ->first();

            if (!$rack) {
                return back()->withInput()
                    ->with('error', 'Rak asal tidak sesuai dengan gudang asal atau tidak aktif.');
            }
        }

        // Lengkapi nama & alamat dari master customer jika dipilih
        $customer    = $request->customer_id ? Customer::find($request->customer_id) : null;
        $receiver    = trim($request->receiver ?? '') ?: ($customer?->name ?? null);
        $destination = trim($request->destination ?? '') ?: ($customer?->address ?? null);

        try {
            DB::transaction(function () use ($request, $customer, $receiver, $destination) {
                $outgoing = OutgoingGood::create([
                    'transaction_code' => $this->generateCode(),
                    'date'             => $request->date,
                    'customer_id'      => $customer?->id,
                    'destination'      => $destination,
                    'receiver'         => $receiver,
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

                    // Cek stok di lokasi yang dipilih
                    $location = StockLocation::where('product_id', $item['product_id'])
                        ->where('warehouse_id', $item['warehouse_id'])
                        ->where('rack_id', $item['rack_id'])
                        ->lockForUpdate()
                        ->first();

                    $available = $location ? $location->quantity : 0;

                    if ($available < $item['quantity']) {
                        $warehouse = Warehouse::find($item['warehouse_id']);
                        $rack      = Rack::find($item['rack_id']);
                        throw new \RuntimeException(
                            "Stok {$product->name} di {$warehouse->name} - {$rack->name} tidak mencukupi. " .
                            "Tersedia: {$available} {$product->unit}."
                        );
                    }

                    OutgoingDetail::create([
                        'outgoing_id'  => $outgoing->id,
                        'product_id'   => $product->id,
                        'warehouse_id' => $item['warehouse_id'],
                        'rack_id'      => $item['rack_id'],
                        'quantity'     => $item['quantity'],
                        'sell_price'   => $item['sell_price'],
                        'notes'        => $item['notes'] ?? null,
                    ]);

                    // Kurangi stok di lokasi
                    $location->quantity -= $item['quantity'];
                    $location->save();

                    // Sync products.stock
                    $product->stock = $product->totalStock();
                    $product->save();
                }
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('outgoing.index')
            ->with('success', 'Penjualan berhasil dicatat. Stok telah diperbarui.');
    }

    public function show(OutgoingGood $outgoing)
    {
        $outgoing->load([
            'user',
            'customer',
            'details.product.category',
            'details.warehouse',
            'details.rack',
        ]);

        return view('outgoing.show', compact('outgoing'));
    }

    public function destroy(OutgoingGood $outgoing)
    {
        try {
            DB::transaction(function () use ($outgoing) {
                $outgoing->load('details');

                foreach ($outgoing->details as $detail) {
                    $product = Product::where('id', $detail->product_id)
                        ->lockForUpdate()
                        ->first();

                    // Kembalikan stok ke stock_locations
                    if ($detail->warehouse_id && $detail->rack_id) {
                        $location = StockLocation::firstOrNew([
                            'product_id'   => $detail->product_id,
                            'warehouse_id' => $detail->warehouse_id,
                            'rack_id'      => $detail->rack_id,
                        ]);
                        $location->quantity = ($location->quantity ?? 0) + $detail->quantity;
                        $location->save();
                    }

                    if ($product) {
                        $product->stock = $product->totalStock();
                        $product->save();
                    }
                }

                $outgoing->delete();
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('outgoing.index')
            ->with('success', 'Transaksi penjualan dihapus. Stok telah dikembalikan.');
    }

    public function print(OutgoingGood $outgoing)
    {
        $outgoing->load([
            'user',
            'customer',
            'details.product.category',
            'details.warehouse',
            'details.rack',
        ]);

        return view('prints.outgoing', compact('outgoing'));
    }

    public function exportExcel(Request $request)
    {
        $query = OutgoingGood::with(['user', 'customer', 'details.product', 'details.warehouse', 'details.rack']);
        $filters = [];

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('transaction_code', 'like', '%' . $search . '%')
                    ->orWhere('receiver', 'like', '%' . $search . '%')
                    ->orWhere('destination', 'like', '%' . $search . '%');
            });
            $filters[] = "Cari: \"{$search}\"";
        }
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

        $outgoings = $query->latest('date')->get();

        $rows = [];
        $no = 1;
        $totalQty = 0;
        $totalRevenue = 0;

        foreach ($outgoings as $out) {
            foreach ($out->details as $d) {
                $sellPrice = (float) ($d->sell_price ?? 0);
                $subtotal = (int) $d->quantity * $sellPrice;
                $totalQty += (int) $d->quantity;
                $totalRevenue += $subtotal;

                $rows[] = [
                    'no'               => $no++,
                    'transaction_code' => $out->transaction_code,
                    'date'             => $out->date->format('d/m/Y'),
                    'customer'         => $out->receiver ?? $out->customer?->name ?? '-',
                    'destination'      => $out->destination ?? $out->customer?->address ?? '-',
                    'product_code'     => $d->product->code ?? '-',
                    'product_name'     => $d->product->name ?? '-',
                    'warehouse'        => $d->warehouse->name ?? '-',
                    'rack'             => $d->rack->code ?? '-',
                    'quantity'         => (int) $d->quantity,
                    'unit'             => $d->product->unit ?? '-',
                    'sell_price'       => $sellPrice,
                    'subtotal'         => $subtotal,
                    'user'             => $out->user->name ?? '-',
                ];
            }
        }

        return XlsxReport::make(
            'Rekap Penjualan & Barang Keluar',
            'Riwayat Transaksi Penjualan dan Pengiriman Barang ke Customer',
            'rekap_penjualan_' . date('Ymd_His') . '.xlsx',
            'Penjualan'
        )
            ->filterSummary(implode('  |  ', $filters))
            ->summary([
                ['label' => 'Total Transaksi', 'value' => $outgoings->count(), 'type' => 'number'],
                ['label' => 'Total Item Baris', 'value' => count($rows), 'type' => 'number'],
                ['label' => 'Total Unit Terjual', 'value' => $totalQty, 'type' => 'number'],
                ['label' => 'Total Omset Penjualan', 'value' => $totalRevenue, 'type' => 'currency'],
            ])
            ->columns([
                ['key' => 'no', 'label' => 'No', 'type' => 'index'],
                ['key' => 'transaction_code', 'label' => 'No Transaksi', 'type' => 'code'],
                ['key' => 'date', 'label' => 'Tanggal', 'type' => 'date'],
                ['key' => 'customer', 'label' => 'Customer / Pembeli', 'type' => 'text'],
                ['key' => 'destination', 'label' => 'Alamat Pengiriman', 'type' => 'text', 'wrap' => true],
                ['key' => 'product_code', 'label' => 'Kode Barang', 'type' => 'code'],
                ['key' => 'product_name', 'label' => 'Nama Barang', 'type' => 'text', 'wrap' => true],
                ['key' => 'warehouse', 'label' => 'Gudang Asal', 'type' => 'text'],
                ['key' => 'rack', 'label' => 'Rak Asal', 'type' => 'code'],
                ['key' => 'quantity', 'label' => 'Jumlah', 'type' => 'number', 'sum' => true],
                ['key' => 'unit', 'label' => 'Satuan', 'type' => 'text', 'align' => 'center'],
                ['key' => 'sell_price', 'label' => 'Harga Jual', 'type' => 'currency'],
                ['key' => 'subtotal', 'label' => 'Subtotal', 'type' => 'currency', 'sum' => true],
                ['key' => 'user', 'label' => 'Petugas', 'type' => 'text'],
            ])
            ->rows($rows)
            ->download();
    }

    private function generateCode(): string
    {
        $date   = Carbon::today()->format('Ymd');
        $prefix = "SO-{$date}-";

        $last = OutgoingGood::where('transaction_code', 'like', $prefix . '%')
            ->orderBy('transaction_code', 'desc')
            ->first();

        $seq = $last
            ? (int) substr($last->transaction_code, -3) + 1
            : 1;

        return $prefix . str_pad($seq, 3, '0', STR_PAD_LEFT);
    }
}
