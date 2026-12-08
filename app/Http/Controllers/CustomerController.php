<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Support\XlsxReport;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $query = Customer::withCount('outgoingGoods');

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                    ->orWhere('code', 'like', '%' . $request->search . '%')
                    ->orWhere('phone', 'like', '%' . $request->search . '%');
            });
        }

        $customers = $query->latest()->paginate(15)->withQueryString();

        return view('customers.index', compact('customers'));
    }

    public function create()
    {
        return view('customers.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'code'           => 'required|string|max:20|unique:customers,code',
            'name'           => 'required|string|max:150',
            'contact_person' => 'nullable|string|max:100',
            'phone'          => 'nullable|string|max:20',
            'email'          => 'nullable|email|max:100',
            'address'        => 'nullable|string',
            'notes'          => 'nullable|string',
        ]);

        Customer::create([
            'code'           => strtoupper($request->code),
            'name'           => $request->name,
            'contact_person' => $request->contact_person,
            'phone'          => $request->phone,
            'email'          => $request->email,
            'address'        => $request->address,
            'notes'          => $request->notes,
            'is_active'      => true,
        ]);

        return redirect()->route('customers.index')
            ->with('success', 'Customer berhasil ditambahkan.');
    }

    public function show(Customer $customer)
    {
        $customer->loadCount('outgoingGoods');
        $recentSales = $customer->outgoingGoods()
            ->with('details.product')
            ->latest()
            ->take(10)
            ->get();

        return view('customers.show', compact('customer', 'recentSales'));
    }

    public function edit(Customer $customer)
    {
        return view('customers.edit', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        $request->validate([
            'code'           => 'required|string|max:20|unique:customers,code,' . $customer->id,
            'name'           => 'required|string|max:150',
            'contact_person' => 'nullable|string|max:100',
            'phone'          => 'nullable|string|max:20',
            'email'          => 'nullable|email|max:100',
            'address'        => 'nullable|string',
            'notes'          => 'nullable|string',
            'is_active'      => 'boolean',
        ]);

        $customer->update([
            'code'           => strtoupper($request->code),
            'name'           => $request->name,
            'contact_person' => $request->contact_person,
            'phone'          => $request->phone,
            'email'          => $request->email,
            'address'        => $request->address,
            'notes'          => $request->notes,
            'is_active'      => $request->boolean('is_active', true),
        ]);

        return redirect()->route('customers.index')
            ->with('success', 'Data customer berhasil diperbarui.');
    }

    public function destroy(Customer $customer)
    {
        if ($customer->outgoingGoods()->exists() || $customer->returns()->exists()) {
            return back()->with('error', 'Customer tidak bisa dihapus karena sudah memiliki riwayat transaksi.');
        }

        $customer->delete();

        return redirect()->route('customers.index')
            ->with('success', 'Customer berhasil dihapus.');
    }

    public function exportExcel(Request $request)
    {
        $query = Customer::withCount('outgoingGoods');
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

        $customers = $query->orderBy('name')->get();

        $rows = [];
        $activeCount = 0;
        $totalOrders = 0;

        foreach ($customers as $i => $cust) {
            if ($cust->is_active) {
                $activeCount++;
            }
            $totalOrders += (int) $cust->outgoing_goods_count;

            $rows[] = [
                'no'                   => $i + 1,
                'code'                 => $cust->code,
                'name'                 => $cust->name,
                'contact_person'       => $cust->contact_person ?? '-',
                'phone'                => $cust->phone ?? '-',
                'email'                => $cust->email ?? '-',
                'address'              => $cust->address ?? '-',
                'outgoing_goods_count' => (int) $cust->outgoing_goods_count,
                'status'               => $cust->is_active ? 'Aktif' : 'Nonaktif',
            ];
        }

        return XlsxReport::make(
            'Master Data Customer',
            'Daftar Pelanggan dan Riwayat Transaksi Penjualan',
            'data_customer_' . date('Ymd_His') . '.xlsx',
            'Customer'
        )
            ->filterSummary(implode('  |  ', $filters))
            ->summary([
                ['label' => 'Total Customer', 'value' => $customers->count(), 'type' => 'number'],
                ['label' => 'Customer Aktif', 'value' => $activeCount, 'type' => 'number'],
                ['label' => 'Total Transaksi Penjualan', 'value' => $totalOrders, 'type' => 'number'],
            ])
            ->columns([
                ['key' => 'no', 'label' => 'No', 'type' => 'index'],
                ['key' => 'code', 'label' => 'Kode', 'type' => 'code'],
                ['key' => 'name', 'label' => 'Nama Customer', 'type' => 'text', 'wrap' => true],
                ['key' => 'contact_person', 'label' => 'Kontak Person', 'type' => 'text'],
                ['key' => 'phone', 'label' => 'Telepon', 'type' => 'text'],
                ['key' => 'email', 'label' => 'Email', 'type' => 'text'],
                ['key' => 'address', 'label' => 'Alamat', 'type' => 'text', 'wrap' => true],
                ['key' => 'outgoing_goods_count', 'label' => 'Jumlah Penjualan', 'type' => 'number', 'sum' => true],
                ['key' => 'status', 'label' => 'Status', 'type' => 'status'],
            ])
            ->rows($rows)
            ->download();
    }
}
