<?php

namespace App\Http\Controllers;

use App\Models\IncomingDetail;
use App\Models\IncomingGood;
use App\Models\Product;
use App\Models\Supplier;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IncomingGoodController extends Controller
{
    public function index(Request $request)
    {
        $query = IncomingGood::with(['supplier', 'user', 'details']);
        if ($request->search) {
            $query->where('transaction_code', 'like', '%' . $request->search . '%');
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
        $incomings = $query->latest()->paginate(15)->withQueryString();
        $suppliers = Supplier::where('is_active', true)->get();
        return view('incoming.index', compact('incomings', 'suppliers'));
    }

    public function create()
    {
        $suppliers = Supplier::where('is_active', true)->get();
        $products = Product::where('is_active', true)->with('category')->get();
        $transactionCode = $this->generateCode();
        return view('incoming.create', compact('suppliers', 'products', 'transactionCode'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'supplier_id' => 'nullable|exists:suppliers,id',
            'date' => 'required|date',
            'description' => 'nullable|string',
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'required|exists:products,id',
            'products.*.quantity' => 'required|integer|min:1',
            'products.*.price' => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($request) {
            $incoming = IncomingGood::create([
                'transaction_code' => $this->generateCode(),
                'supplier_id' => $request->supplier_id,
                'date' => $request->date,
                'user_id' => auth()->id(),
                'description' => $request->description,
                'status' => 'confirmed',
            ]);

            foreach ($request->products as $item) {
                IncomingDetail::create([
                    'incoming_id' => $incoming->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'notes' => $item['notes'] ?? null,
                ]);

                // Update stock
                Product::where('id', $item['product_id'])->increment('stock', $item['quantity']);
            }
        });

        return redirect()->route('incoming.index')->with('success', 'Barang masuk berhasil dicatat. Stok telah diperbarui.');
    }

    public function show(IncomingGood $incoming)
    {
        $incoming->load(['supplier', 'user', 'details.product.category']);
        return view('incoming.show', compact('incoming'));
    }

    public function destroy(IncomingGood $incoming)
    {
        DB::transaction(function () use ($incoming) {
            // Rollback stock
            foreach ($incoming->details as $detail) {
                Product::where('id', $detail->product_id)->decrement('stock', $detail->quantity);
            }
            $incoming->delete();
        });

        return redirect()->route('incoming.index')->with('success', 'Transaksi barang masuk dihapus. Stok telah dikembalikan.');
    }

    private function generateCode(): string
    {
        $date = Carbon::today()->format('Ymd');
        $prefix = "BM-{$date}-";
        $last = IncomingGood::where('transaction_code', 'like', $prefix . '%')
            ->orderBy('transaction_code', 'desc')
            ->first();
        $seq = $last ? (int) substr($last->transaction_code, -3) + 1 : 1;
        return $prefix . str_pad($seq, 3, '0', STR_PAD_LEFT);
    }
}
