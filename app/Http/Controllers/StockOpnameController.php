<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockOpname;
use App\Models\StockOpnameDetail;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockOpnameController extends Controller
{
    public function index(Request $request)
    {
        $query = StockOpname::with(['user', 'details']);
        if ($request->date_from) {
            $query->where('date', '>=', $request->date_from);
        }
        if ($request->date_to) {
            $query->where('date', '<=', $request->date_to);
        }
        $opnames = $query->latest()->paginate(15)->withQueryString();
        return view('opname.index', compact('opnames'));
    }

    public function create()
    {
        $products = Product::where('is_active', true)->with('category')->orderBy('name')->get();
        $opnameCode = $this->generateCode();
        return view('opname.create', compact('products', 'opnameCode'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'date' => 'required|date',
            'description' => 'nullable|string',
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'required|exists:products,id',
            'products.*.physical_stock' => 'required|integer|min:0',
        ]);

        DB::transaction(function () use ($request) {
            $opname = StockOpname::create([
                'opname_code' => $this->generateCode(),
                'date' => $request->date,
                'user_id' => auth()->id(),
                'description' => $request->description,
                'status' => 'confirmed',
            ]);

            foreach ($request->products as $item) {
                $product = Product::find($item['product_id']);
                StockOpnameDetail::create([
                    'opname_id' => $opname->id,
                    'product_id' => $item['product_id'],
                    'system_stock' => $product->stock,
                    'physical_stock' => $item['physical_stock'],
                    'difference' => (int)$item['physical_stock'] - $product->stock,
                    'notes' => $item['notes'] ?? null,
                ]);

                // Adjust stock to physical count
                $product->update(['stock' => $item['physical_stock']]);
            }
        });

        return redirect()->route('opname.index')->with('success', 'Stock opname berhasil dicatat. Stok sistem telah disesuaikan.');
    }

    public function show(StockOpname $opname)
    {
        $opname->load(['user', 'details.product.category']);
        return view('opname.show', compact('opname'));
    }

    private function generateCode(): string
    {
        $date = Carbon::today()->format('Ymd');
        $prefix = "OPN-{$date}-";
        $last = StockOpname::where('opname_code', 'like', $prefix . '%')
            ->orderBy('opname_code', 'desc')
            ->first();
        $seq = $last ? (int) substr($last->opname_code, -3) + 1 : 1;
        return $prefix . str_pad($seq, 3, '0', STR_PAD_LEFT);
    }
}
