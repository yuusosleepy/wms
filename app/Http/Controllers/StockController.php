<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with(['category', 'supplier']);
        if ($request->search) {
            $query->where('name', 'like', '%' . $request->search . '%')
                ->orWhere('code', 'like', '%' . $request->search . '%');
        }
        if ($request->status) {
            match ($request->status) {
                'aman' => $query->whereColumn('stock', '>', 'minimum_stock'),
                'menipis' => $query->where('stock', '>', 0)->whereColumn('stock', '<=', 'minimum_stock'),
                'habis' => $query->where('stock', '<=', 0),
                default => null,
            };
        }
        if ($request->category_id) {
            $query->where('category_id', $request->category_id);
        }

        $products = $query->orderBy('stock')->paginate(15)->withQueryString();
        $categories = \App\Models\Category::all();
        $amanCount = Product::whereColumn('stock', '>', 'minimum_stock')->count();
        $menipisCount = Product::where('stock', '>', 0)->whereColumn('stock', '<=', 'minimum_stock')->count();
        $habisCount = Product::where('stock', '<=', 0)->count();

        return view('stock.index', compact('products', 'categories', 'amanCount', 'menipisCount', 'habisCount'));
    }
}
