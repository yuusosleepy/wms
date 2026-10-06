<?php

namespace App\Http\Controllers;

use App\Models\OutgoingDetail;
use App\Models\OutgoingGood;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OutgoingGoodController extends Controller
{
    public function index(Request $request)
    {
        $query = OutgoingGood::with(['user', 'details']);
        if ($request->search) {
            $query->where('transaction_code', 'like', '%' . $request->search . '%')
                ->orWhere('receiver', 'like', '%' . $request->search . '%')
                ->orWhere('destination', 'like', '%' . $request->search . '%');
        }
        if ($request->date_from) {
            $query->where('date', '>=', $request->date_from);
        }
        if ($request->date_to) {
            $query->where('date', '<=', $request->date_to);
        }
        $outgoings = $query->latest()->paginate(15)->withQueryString();
        return view('outgoing.index', compact('outgoings'));
    }

    public function create()
    {
        $products = Product::where('is_active', true)->where('stock', '>', 0)->with('category')->get();
        $transactionCode = $this->generateCode();
        return view('outgoing.create', compact('products', 'transactionCode'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'date' => 'required|date',
            'destination' => 'nullable|string|max:150',
            'receiver' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'required|exists:products,id',
            'products.*.quantity' => 'required|integer|min:1',
        ]);

        // Validate stock availability
        foreach ($request->products as $item) {
            $product = Product::find($item['product_id']);
            if ($product->stock < $item['quantity']) {
                return back()->withInput()->with('error', "Stok {$product->name} tidak mencukupi. Stok tersedia: {$product->stock} {$product->unit}.");
            }
        }

        DB::transaction(function () use ($request) {
            $outgoing = OutgoingGood::create([
                'transaction_code' => $this->generateCode(),
                'date' => $request->date,
                'destination' => $request->destination,
                'receiver' => $request->receiver,
                'user_id' => auth()->id(),
                'description' => $request->description,
                'status' => 'confirmed',
            ]);

            foreach ($request->products as $item) {
                OutgoingDetail::create([
                    'outgoing_id' => $outgoing->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'notes' => $item['notes'] ?? null,
                ]);

                // Decrement stock
                Product::where('id', $item['product_id'])->decrement('stock', $item['quantity']);
            }
        });

        return redirect()->route('outgoing.index')->with('success', 'Barang keluar berhasil dicatat. Stok telah diperbarui.');
    }

    public function show(OutgoingGood $outgoing)
    {
        $outgoing->load(['user', 'details.product.category']);
        return view('outgoing.show', compact('outgoing'));
    }

    public function destroy(OutgoingGood $outgoing)
    {
        DB::transaction(function () use ($outgoing) {
            foreach ($outgoing->details as $detail) {
                Product::where('id', $detail->product_id)->increment('stock', $detail->quantity);
            }
            $outgoing->delete();
        });

        return redirect()->route('outgoing.index')->with('success', 'Transaksi barang keluar dihapus. Stok telah dikembalikan.');
    }

    private function generateCode(): string
    {
        $date = Carbon::today()->format('Ymd');
        $prefix = "BK-{$date}-";
        $last = OutgoingGood::where('transaction_code', 'like', $prefix . '%')
            ->orderBy('transaction_code', 'desc')
            ->first();
        $seq = $last ? (int) substr($last->transaction_code, -3) + 1 : 1;
        return $prefix . str_pad($seq, 3, '0', STR_PAD_LEFT);
    }
}
