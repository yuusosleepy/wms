<?php

namespace App\Http\Controllers;

use App\Models\Mutation;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MutationController extends Controller
{
    public function index(Request $request)
    {
        $query = Mutation::with(['product', 'user']);
        if ($request->search) {
            $query->where('transaction_code', 'like', '%' . $request->search . '%');
        }
        if ($request->date_from) {
            $query->where('date', '>=', $request->date_from);
        }
        if ($request->date_to) {
            $query->where('date', '<=', $request->date_to);
        }
        $mutations = $query->latest()->paginate(15)->withQueryString();
        return view('mutations.index', compact('mutations'));
    }

    public function create()
    {
        $products = Product::where('is_active', true)->where('stock', '>', 0)->with('category')->get();
        $transactionCode = $this->generateCode();
        return view('mutations.create', compact('products', 'transactionCode'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
            'from_location' => 'required|string|max:50',
            'to_location' => 'required|string|max:50',
            'date' => 'required|date',
            'description' => 'nullable|string',
        ]);

        $product = Product::findOrFail($request->product_id);
        if ($product->stock < $request->quantity) {
            return back()->withInput()->with('error', "Stok tidak mencukupi. Stok tersedia: {$product->stock} {$product->unit}.");
        }

        DB::transaction(function () use ($request, $product) {
            Mutation::create([
                'transaction_code' => $this->generateCode(),
                'product_id' => $request->product_id,
                'from_location' => $request->from_location,
                'to_location' => $request->to_location,
                'quantity' => $request->quantity,
                'date' => $request->date,
                'user_id' => auth()->id(),
                'description' => $request->description,
            ]);

            // Update product location
            $product->update(['location' => $request->to_location]);
        });

        return redirect()->route('mutations.index')->with('success', 'Mutasi barang berhasil dicatat. Lokasi barang telah diperbarui.');
    }

    public function show(Mutation $mutation)
    {
        $mutation->load(['product.category', 'user']);
        return view('mutations.show', compact('mutation'));
    }

    private function generateCode(): string
    {
        $date = Carbon::today()->format('Ymd');
        $prefix = "MUT-{$date}-";
        $last = Mutation::where('transaction_code', 'like', $prefix . '%')
            ->orderBy('transaction_code', 'desc')
            ->first();
        $seq = $last ? (int) substr($last->transaction_code, -3) + 1 : 1;
        return $prefix . str_pad($seq, 3, '0', STR_PAD_LEFT);
    }
}
