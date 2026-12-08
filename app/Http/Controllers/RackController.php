<?php

namespace App\Http\Controllers;

use App\Models\Rack;
use App\Models\StockLocation;
use App\Models\Warehouse;
use Illuminate\Http\Request;

class RackController extends Controller
{
    public function create(Warehouse $warehouse)
    {
        return view('racks.create', compact('warehouse'));
    }

    public function store(Request $request, Warehouse $warehouse)
    {
        $request->validate([
            'code'        => [
                'required', 'string', 'max:20',
                \Illuminate\Validation\Rule::unique('racks')->where('warehouse_id', $warehouse->id),
            ],
            'name'        => 'required|string|max:100',
            'description' => 'nullable|string',
        ]);

        $warehouse->racks()->create([
            'code'        => strtoupper($request->code),
            'name'        => $request->name,
            'description' => $request->description,
            'is_active'   => true,
        ]);

        return redirect()->route('warehouses.show', $warehouse)
            ->with('success', 'Rak berhasil ditambahkan ke gudang ' . $warehouse->name . '.');
    }

    public function edit(Warehouse $warehouse, Rack $rack)
    {
        abort_if($rack->warehouse_id !== $warehouse->id, 404);

        return view('racks.edit', compact('warehouse', 'rack'));
    }

    public function update(Request $request, Warehouse $warehouse, Rack $rack)
    {
        abort_if($rack->warehouse_id !== $warehouse->id, 404);

        $request->validate([
            'code' => [
                'required', 'string', 'max:20',
                \Illuminate\Validation\Rule::unique('racks')
                    ->where('warehouse_id', $warehouse->id)
                    ->ignore($rack->id),
            ],
            'name'        => 'required|string|max:100',
            'description' => 'nullable|string',
            'is_active'   => 'boolean',
        ]);

        $rack->update([
            'code'        => strtoupper($request->code),
            'name'        => $request->name,
            'description' => $request->description,
            'is_active'   => $request->boolean('is_active', true),
        ]);

        return redirect()->route('warehouses.show', $warehouse)
            ->with('success', 'Data rak berhasil diperbarui.');
    }

    public function destroy(Warehouse $warehouse, Rack $rack)
    {
        abort_if($rack->warehouse_id !== $warehouse->id, 404);

        $hasStock = StockLocation::where('rack_id', $rack->id)
            ->where('quantity', '>', 0)
            ->exists();

        if ($hasStock) {
            return back()->with('error', 'Rak tidak bisa dihapus karena masih memiliki stok barang.');
        }

        $rack->delete();

        return redirect()->route('warehouses.show', $warehouse)
            ->with('success', 'Rak berhasil dihapus.');
    }

    public function printLabel(Warehouse $warehouse, Rack $rack)
    {
        abort_if($rack->warehouse_id !== $warehouse->id, 404);

        return view('prints.rack-label', compact('warehouse', 'rack'));
    }
}

