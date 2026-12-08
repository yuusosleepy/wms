<?php

namespace App\Http\Controllers;

use App\Models\Rack;
use App\Models\StockLocation;
use App\Models\Warehouse;
use App\Support\XlsxReport;
use Illuminate\Http\Request;

class WarehouseController extends Controller
{
    public function index()
    {
        $warehouses = Warehouse::withCount('racks')
            ->with('stockLocations')
            ->orderBy('code')
            ->get();

        return view('warehouses.index', compact('warehouses'));
    }

    public function create()
    {
        return view('warehouses.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'code'        => 'required|string|max:20|unique:warehouses,code',
            'name'        => 'required|string|max:100',
            'address'     => 'nullable|string',
            'description' => 'nullable|string',
        ]);

        Warehouse::create([
            'code'        => strtoupper($request->code),
            'name'        => $request->name,
            'address'     => $request->address,
            'description' => $request->description,
            'is_active'   => true,
        ]);

        return redirect()->route('warehouses.index')
            ->with('success', 'Gudang berhasil ditambahkan.');
    }

    public function show(Warehouse $warehouse)
    {
        $warehouse->load(['racks.stockLocations.product.category']);

        // Stok per rak
        $stockByRack = $warehouse->racks->map(function ($rack) {
            return [
                'rack'          => $rack,
                'total_qty'     => $rack->stockLocations->sum('quantity'),
                'total_products' => $rack->stockLocations->where('quantity', '>', 0)->count(),
            ];
        });

        // Semua barang di gudang ini
        $stockLocations = StockLocation::where('warehouse_id', $warehouse->id)
            ->where('quantity', '>', 0)
            ->with(['product.category', 'rack'])
            ->orderBy('rack_id')
            ->get();

        return view('warehouses.show', compact('warehouse', 'stockByRack', 'stockLocations'));
    }

    public function edit(Warehouse $warehouse)
    {
        return view('warehouses.edit', compact('warehouse'));
    }

    public function update(Request $request, Warehouse $warehouse)
    {
        $request->validate([
            'code'        => 'required|string|max:20|unique:warehouses,code,' . $warehouse->id,
            'name'        => 'required|string|max:100',
            'address'     => 'nullable|string',
            'description' => 'nullable|string',
            'is_active'   => 'boolean',
        ]);

        $warehouse->update([
            'code'        => strtoupper($request->code),
            'name'        => $request->name,
            'address'     => $request->address,
            'description' => $request->description,
            'is_active'   => $request->boolean('is_active', true),
        ]);

        return redirect()->route('warehouses.show', $warehouse)
            ->with('success', 'Data gudang berhasil diperbarui.');
    }

    public function destroy(Warehouse $warehouse)
    {
        $hasStock = StockLocation::where('warehouse_id', $warehouse->id)
            ->where('quantity', '>', 0)
            ->exists();

        if ($hasStock) {
            return back()->with('error', 'Gudang tidak bisa dihapus karena masih memiliki stok barang.');
        }

        $warehouse->delete();

        return redirect()->route('warehouses.index')
            ->with('success', 'Gudang berhasil dihapus.');
    }

    public function print(Warehouse $warehouse)
    {
        $warehouse->load(['racks' => fn($q) => $q->orderBy('code')]);

        $stockLocations = StockLocation::where('warehouse_id', $warehouse->id)
            ->where('quantity', '>', 0)
            ->with(['product.category', 'rack'])
            ->orderBy('rack_id')
            ->get();

        return view('prints.warehouse', compact('warehouse', 'stockLocations'));
    }

    public function exportExcel()
    {
        $warehouses = Warehouse::withCount('racks')
            ->with('stockLocations')
            ->orderBy('code')
            ->get();

        $rows = [];
        $activeCount = 0;
        $totalRacks = 0;
        $totalStock = 0;

        foreach ($warehouses as $i => $wh) {
            if ($wh->is_active) {
                $activeCount++;
            }
            $whStock = (int) $wh->stockLocations->sum('quantity');
            $totalRacks += (int) $wh->racks_count;
            $totalStock += $whStock;

            $rows[] = [
                'no'          => $i + 1,
                'code'        => $wh->code,
                'name'        => $wh->name,
                'address'     => $wh->address ?? '-',
                'racks_count' => (int) $wh->racks_count,
                'total_stock' => $whStock,
                'status'      => $wh->is_active ? 'Aktif' : 'Nonaktif',
                'description' => $wh->description ?? '-',
            ];
        }

        return XlsxReport::make(
            'Master Data Gudang',
            'Daftar Gudang, Jumlah Rak, dan Total Stok Penyimpanan',
            'data_gudang_' . date('Ymd_His') . '.xlsx',
            'Gudang'
        )
            ->summary([
                ['label' => 'Total Gudang', 'value' => $warehouses->count(), 'type' => 'number'],
                ['label' => 'Gudang Aktif', 'value' => $activeCount, 'type' => 'number'],
                ['label' => 'Total Rak', 'value' => $totalRacks, 'type' => 'number'],
                ['label' => 'Total Stok Seluruh Gudang', 'value' => $totalStock, 'type' => 'number'],
            ])
            ->columns([
                ['key' => 'no', 'label' => 'No', 'type' => 'index'],
                ['key' => 'code', 'label' => 'Kode Gudang', 'type' => 'code'],
                ['key' => 'name', 'label' => 'Nama Gudang', 'type' => 'text'],
                ['key' => 'address', 'label' => 'Alamat', 'type' => 'text', 'wrap' => true],
                ['key' => 'racks_count', 'label' => 'Jumlah Rak', 'type' => 'number', 'sum' => true],
                ['key' => 'total_stock', 'label' => 'Total Stok', 'type' => 'number', 'sum' => true],
                ['key' => 'status', 'label' => 'Status', 'type' => 'status'],
                ['key' => 'description', 'label' => 'Keterangan', 'type' => 'text', 'wrap' => true],
            ])
            ->rows($rows)
            ->download();
    }
}

