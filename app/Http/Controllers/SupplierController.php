<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Support\XlsxReport;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $query = Supplier::withCount('products');

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                    ->orWhere('code', 'like', '%' . $request->search . '%')
                    ->orWhere('phone', 'like', '%' . $request->search . '%');
            });
        }

        $suppliers = $query
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('suppliers.index', compact('suppliers'));
    }

    public function create()
    {
        return view('suppliers.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:150',
            'code' => 'required|string|max:20|unique:suppliers,code',
            'contact_person' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:100',
            'address' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        Supplier::create($request->only('name', 'code', 'contact_person', 'phone', 'email', 'address', 'notes'));
        return redirect()->route('suppliers.index')->with('success', 'Supplier berhasil ditambahkan.');
    }

    public function show(Supplier $supplier)
    {
        $supplier->loadCount('products');
        $recentIncoming = $supplier->incomingGoods()->with('details.product')->latest()->take(5)->get();
        return view('suppliers.show', compact('supplier', 'recentIncoming'));
    }

    public function edit(Supplier $supplier)
    {
        return view('suppliers.edit', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier)
    {
        $request->validate([
            'name' => 'required|string|max:150',
            'code' => 'required|string|max:20|unique:suppliers,code,' . $supplier->id,
            'contact_person' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:100',
            'address' => 'nullable|string',
            'notes' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $supplier->update($request->only('name', 'code', 'contact_person', 'phone', 'email', 'address', 'notes') + [
            'is_active' => $request->boolean('is_active', true),
        ]);
        return redirect()->route('suppliers.index')->with('success', 'Supplier berhasil diperbarui.');
    }

    public function destroy(Supplier $supplier)
    {
        if (
            $supplier->products()->exists() ||
            $supplier->incomingGoods()->exists()
        ) {
            return back()->with(
                'error',
                'Supplier tidak bisa dihapus karena masih memiliki data terkait.'
            );
        }
        $supplier->delete();
        return redirect()->route('suppliers.index')->with('success', 'Supplier berhasil dihapus.');
    }

    public function exportExcel(Request $request)
    {
        $query = Supplier::withCount('products');
        $filters = [];

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('code', 'like', '%' . $search . '%')
                    ->orWhere('phone', 'like', '%' . $search . '%');
            });
            $filters[] = "Cari: \"{$search}\"";
        }

        $suppliers = $query->orderBy('name')->get();

        $rows = [];
        $activeCount = 0;
        $inactiveCount = 0;
        $totalProducts = 0;

        foreach ($suppliers as $i => $sup) {
            if ($sup->is_active) {
                $activeCount++;
            } else {
                $inactiveCount++;
            }
            $totalProducts += (int) $sup->products_count;

            $rows[] = [
                'no'             => $i + 1,
                'code'           => $sup->code,
                'name'           => $sup->name,
                'contact_person' => $sup->contact_person ?? '-',
                'phone'          => $sup->phone ?? '-',
                'email'          => $sup->email ?? '-',
                'address'        => $sup->address ?? '-',
                'products_count' => (int) $sup->products_count,
                'status'         => $sup->is_active ? 'Aktif' : 'Nonaktif',
            ];
        }

        return XlsxReport::make(
            'Master Data Supplier',
            'Daftar Pemasok / Vendor Barang WMS Gudang',
            'data_supplier_' . date('Ymd_His') . '.xlsx',
            'Supplier'
        )
            ->filterSummary(implode('  |  ', $filters))
            ->summary([
                ['label' => 'Total Supplier', 'value' => $suppliers->count(), 'type' => 'number'],
                ['label' => 'Supplier Aktif', 'value' => $activeCount, 'type' => 'number'],
                ['label' => 'Supplier Nonaktif', 'value' => $inactiveCount, 'type' => 'number'],
                ['label' => 'Total Barang Dipasok', 'value' => $totalProducts, 'type' => 'number'],
            ])
            ->columns([
                ['key' => 'no', 'label' => 'No', 'type' => 'index'],
                ['key' => 'code', 'label' => 'Kode', 'type' => 'code'],
                ['key' => 'name', 'label' => 'Nama Supplier', 'type' => 'text', 'wrap' => true],
                ['key' => 'contact_person', 'label' => 'Kontak Person', 'type' => 'text'],
                ['key' => 'phone', 'label' => 'Telepon', 'type' => 'text'],
                ['key' => 'email', 'label' => 'Email', 'type' => 'text'],
                ['key' => 'address', 'label' => 'Alamat', 'type' => 'text', 'wrap' => true],
                ['key' => 'products_count', 'label' => 'Jumlah Barang', 'type' => 'number', 'sum' => true],
                ['key' => 'status', 'label' => 'Status', 'type' => 'status'],
            ])
            ->rows($rows)
            ->download();
    }
}
