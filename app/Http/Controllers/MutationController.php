<?php

namespace App\Http\Controllers;

use App\Models\Mutation;
use App\Models\Product;
use App\Models\Rack;
use App\Models\StockLocation;
use App\Models\Warehouse;
use App\Support\XlsxReport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MutationController extends Controller
{
    public function index(Request $request)
    {
        $query = Mutation::with([
            'product',
            'user',
            'fromWarehouse',
            'fromRack',
            'toWarehouse',
            'toRack',
        ]);

        if ($request->search) {
            $query->where('transaction_code', 'like', '%' . $request->search . '%');
        }

        if ($request->date_from) {
            $query->where('date', '>=', $request->date_from);
        }

        if ($request->date_to) {
            $query->where('date', '<=', $request->date_to);
        }

        if ($request->warehouse_id) {
            $query->where(function ($q) use ($request) {
                $q->where('from_warehouse_id', $request->warehouse_id)
                    ->orWhere('to_warehouse_id', $request->warehouse_id);
            });
        }

        $mutations  = $query->latest()->paginate(15)->withQueryString();
        $warehouses = Warehouse::where('is_active', true)->get();

        return view('mutations.index', compact('mutations', 'warehouses'));
    }

    public function create()
    {
        $warehouses = Warehouse::where('is_active', true)
            ->with(['racks' => fn($q) => $q->where('is_active', true)])
            ->get();

        // Produk yang punya stok di mana saja
        $products = Product::where('is_active', true)
            ->whereHas('stockLocations', fn($q) => $q->where('quantity', '>', 0))
            ->with('category')
            ->get();

        $transactionCode = $this->generateCode();

        return view('mutations.create', compact('products', 'warehouses', 'transactionCode'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'product_id'        => ['required', Rule::exists('products', 'id')->where('is_active', true)],
            'from_warehouse_id' => ['required', 'exists:warehouses,id'],
            'from_rack_id'      => ['required', 'exists:racks,id'],
            'to_warehouse_id'   => ['required', Rule::exists('warehouses', 'id')->where('is_active', true)],
            'to_rack_id'        => ['required', 'exists:racks,id'],
            'quantity'          => ['required', 'integer', 'min:1'],
            'date'              => ['required', 'date'],
            'description'       => ['nullable', 'string'],
        ]);

        // Validasi: lokasi asal ≠ tujuan
        if (
            $request->from_warehouse_id == $request->to_warehouse_id &&
            $request->from_rack_id == $request->to_rack_id
        ) {
            return back()->withInput()
                ->with('error', 'Lokasi tujuan tidak boleh sama dengan lokasi asal.');
        }

        // Validasi pasangan gudang dan rak asal & tujuan
        $fromWarehouse = Warehouse::find($request->from_warehouse_id);
        $fromRack = Rack::where('id', $request->from_rack_id)
            ->where('warehouse_id', $request->from_warehouse_id)
            ->first();

        $toWarehouse = Warehouse::where('id', $request->to_warehouse_id)
            ->where('is_active', true)
            ->first();
        $toRack = Rack::where('id', $request->to_rack_id)
            ->where('warehouse_id', $request->to_warehouse_id)
            ->where('is_active', true)
            ->first();

        if (!$fromWarehouse || !$fromRack) {
            return back()->withInput()
                ->with('error', 'Rak asal tidak sesuai dengan gudang asal yang dipilih.');
        }

        if (!$toWarehouse || !$toRack) {
            return back()->withInput()
                ->with('error', 'Gudang atau rak tujuan tidak sesuai / tidak aktif.');
        }

        try {
            DB::transaction(function () use ($request, $fromWarehouse, $fromRack, $toWarehouse, $toRack) {
                $product = Product::where('id', $request->product_id)
                    ->lockForUpdate()
                    ->first();

                if (!$product || !$product->is_active) {
                    throw new \RuntimeException('Barang tidak ditemukan atau tidak aktif.');
                }

                // Cek stok di lokasi asal
                $fromLocation = StockLocation::where('product_id', $request->product_id)
                    ->where('warehouse_id', $request->from_warehouse_id)
                    ->where('rack_id', $request->from_rack_id)
                    ->lockForUpdate()
                    ->first();

                if (!$fromLocation || $fromLocation->quantity < $request->quantity) {
                    $available = $fromLocation ? $fromLocation->quantity : 0;
                    throw new \RuntimeException(
                        "Stok {$product->name} di lokasi asal tidak mencukupi. Tersedia: {$available} {$product->unit}."
                    );
                }

                Mutation::create([
                    'transaction_code'  => $this->generateCode(),
                    'product_id'        => $request->product_id,
                    'from_location'     => "{$fromWarehouse->name} - {$fromRack->name}",
                    'to_location'       => "{$toWarehouse->name} - {$toRack->name}",
                    'from_warehouse_id' => $request->from_warehouse_id,
                    'from_rack_id'      => $request->from_rack_id,
                    'to_warehouse_id'   => $request->to_warehouse_id,
                    'to_rack_id'        => $request->to_rack_id,
                    'quantity'          => $request->quantity,
                    'date'              => $request->date,
                    'user_id'           => $request->user()->id,
                    'description'       => $request->description,
                ]);

                // Kurangi stok di lokasi asal
                $fromLocation->quantity -= $request->quantity;
                $fromLocation->save();

                // Tambah stok di lokasi tujuan (upsert)
                $toLocation = StockLocation::firstOrNew([
                    'product_id'   => $request->product_id,
                    'warehouse_id' => $request->to_warehouse_id,
                    'rack_id'      => $request->to_rack_id,
                ]);
                $toLocation->quantity = ($toLocation->quantity ?? 0) + $request->quantity;
                $toLocation->save();

                // Sync products.stock
                $product->stock = $product->totalStock();
                $product->save();
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('mutations.index')
            ->with('success', 'Transfer barang berhasil dicatat. Stok telah diperbarui.');
    }

    public function show(Mutation $mutation)
    {
        $mutation->load([
            'product.category',
            'user',
            'fromWarehouse',
            'fromRack',
            'toWarehouse',
            'toRack',
        ]);

        return view('mutations.show', compact('mutation'));
    }

    public function destroy(Mutation $mutation)
    {
        if (!$mutation->from_warehouse_id || !$mutation->from_rack_id || !$mutation->to_warehouse_id || !$mutation->to_rack_id) {
            return back()->with('error', 'Data transfer lama tidak dapat dibatalkan otomatis karena belum memiliki lokasi terstruktur.');
        }

        try {
            DB::transaction(function () use ($mutation) {
                $product = Product::where('id', $mutation->product_id)
                    ->lockForUpdate()
                    ->first();

                if (!$product) {
                    throw new \RuntimeException('Barang pada transaksi transfer tidak ditemukan.');
                }

                // Pastikan stok di lokasi tujuan masih mencukupi untuk dikembalikan
                $toLocation = StockLocation::where('product_id', $mutation->product_id)
                    ->where('warehouse_id', $mutation->to_warehouse_id)
                    ->where('rack_id', $mutation->to_rack_id)
                    ->lockForUpdate()
                    ->first();

                if (!$toLocation || $toLocation->quantity < $mutation->quantity) {
                    throw new \RuntimeException(
                        "Transfer {$mutation->transaction_code} tidak bisa dibatalkan karena stok di lokasi tujuan tidak mencukupi (mungkin sudah terjual atau ditransfer lagi)."
                    );
                }

                $toLocation->quantity -= $mutation->quantity;
                $toLocation->save();

                // Kembalikan stok ke lokasi asal
                $fromLocation = StockLocation::firstOrNew([
                    'product_id'   => $mutation->product_id,
                    'warehouse_id' => $mutation->from_warehouse_id,
                    'rack_id'      => $mutation->from_rack_id,
                ]);
                $fromLocation->quantity = ($fromLocation->quantity ?? 0) + $mutation->quantity;
                $fromLocation->save();

                $product->stock = $product->totalStock();
                $product->save();

                $mutation->delete();
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('mutations.index')
            ->with('success', 'Transfer barang dibatalkan. Stok telah dikembalikan ke lokasi asal.');
    }

    public function print(Mutation $mutation)
    {
        $mutation->load([
            'product.category',
            'user',
            'fromWarehouse',
            'fromRack',
            'toWarehouse',
            'toRack',
        ]);

        return view('prints.mutation', compact('mutation'));
    }

    public function exportExcel(Request $request)
    {
        $query = Mutation::with([
            'product',
            'user',
            'fromWarehouse',
            'fromRack',
            'toWarehouse',
            'toRack',
        ]);

        $filters = [];

        if ($request->filled('search')) {
            $query->where('transaction_code', 'like', '%' . $request->search . '%');
            $filters[] = "Cari: \"{$request->search}\"";
        }
        if ($request->filled('warehouse_id')) {
            $whId = $request->warehouse_id;
            $query->where(function ($q) use ($whId) {
                $q->where('from_warehouse_id', $whId)
                    ->orWhere('to_warehouse_id', $whId);
            });
            $whName = Warehouse::find($whId)?->name;
            if ($whName) {
                $filters[] = "Gudang: {$whName}";
            }
        }
        if ($request->filled('date_from')) {
            $query->where('date', '>=', $request->date_from);
            $filters[] = "Dari: {$request->date_from}";
        }
        if ($request->filled('date_to')) {
            $query->where('date', '<=', $request->date_to);
            $filters[] = "Sampai: {$request->date_to}";
        }

        $mutations = $query->latest('date')->get();

        $rows = [];
        $totalQty = 0;

        foreach ($mutations as $i => $m) {
            $totalQty += (int) $m->quantity;
            $rows[] = [
                'no'               => $i + 1,
                'transaction_code' => $m->transaction_code,
                'date'             => $m->date->format('d/m/Y'),
                'product_code'     => $m->product->code ?? '-',
                'product_name'     => $m->product->name ?? '-',
                'quantity'         => (int) $m->quantity,
                'unit'             => $m->product->unit ?? '-',
                'from_warehouse'   => $m->fromWarehouse->name ?? $m->from_location ?? '-',
                'from_rack'        => $m->fromRack->code ?? '-',
                'to_warehouse'     => $m->toWarehouse->name ?? $m->to_location ?? '-',
                'to_rack'          => $m->toRack->code ?? '-',
                'description'      => $m->description ?? '-',
                'user'             => $m->user->name ?? '-',
            ];
        }

        return XlsxReport::make(
            'Rekap Transfer Barang',
            'Riwayat Mutasi & Pemindahan Stok Antar Gudang / Rak',
            'rekap_transfer_' . date('Ymd_His') . '.xlsx',
            'Transfer Stok'
        )
            ->filterSummary(implode('  |  ', $filters))
            ->summary([
                ['label' => 'Total Transaksi Transfer', 'value' => $mutations->count(), 'type' => 'number'],
                ['label' => 'Total Unit Ditransfer', 'value' => $totalQty, 'type' => 'number'],
            ])
            ->columns([
                ['key' => 'no', 'label' => 'No', 'type' => 'index'],
                ['key' => 'transaction_code', 'label' => 'No Transaksi', 'type' => 'code'],
                ['key' => 'date', 'label' => 'Tanggal', 'type' => 'date'],
                ['key' => 'product_code', 'label' => 'Kode Barang', 'type' => 'code'],
                ['key' => 'product_name', 'label' => 'Nama Barang', 'type' => 'text', 'wrap' => true],
                ['key' => 'quantity', 'label' => 'Jumlah', 'type' => 'number', 'sum' => true],
                ['key' => 'unit', 'label' => 'Satuan', 'type' => 'text', 'align' => 'center'],
                ['key' => 'from_warehouse', 'label' => 'Gudang Asal', 'type' => 'text'],
                ['key' => 'from_rack', 'label' => 'Rak Asal', 'type' => 'code'],
                ['key' => 'to_warehouse', 'label' => 'Gudang Tujuan', 'type' => 'text'],
                ['key' => 'to_rack', 'label' => 'Rak Tujuan', 'type' => 'code'],
                ['key' => 'description', 'label' => 'Keterangan', 'type' => 'text', 'wrap' => true],
                ['key' => 'user', 'label' => 'Petugas', 'type' => 'text'],
            ])
            ->rows($rows)
            ->download();
    }

    private function generateCode(): string
    {
        $date   = Carbon::today()->format('Ymd');
        $prefix = "TRF-{$date}-";

        $last = Mutation::where('transaction_code', 'like', $prefix . '%')
            ->orderBy('transaction_code', 'desc')
            ->first();

        $seq = $last
            ? (int) substr($last->transaction_code, -3) + 1
            : 1;

        return $prefix . str_pad($seq, 3, '0', STR_PAD_LEFT);
    }
}
