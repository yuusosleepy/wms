<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\IncomingGood;
use App\Models\OutgoingGood;
use App\Models\Product;
use App\Models\StockOpname;
use App\Models\Supplier;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function products(Request $request)
    {
        $query = Product::with(['category', 'supplier']);
        if ($request->category_id) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->supplier_id) {
            $query->where('supplier_id', $request->supplier_id);
        }
        $products = $query->orderBy('name')->get();
        $categories = Category::all();
        $suppliers = Supplier::all();
        return view('reports.products', compact('products', 'categories', 'suppliers'));
    }

    public function incoming(Request $request)
    {
        $query = IncomingGood::with(['supplier', 'user', 'details.product']);
        if ($request->date_from) {
            $query->where('date', '>=', $request->date_from);
        }
        if ($request->date_to) {
            $query->where('date', '<=', $request->date_to);
        }
        if ($request->supplier_id) {
            $query->where('supplier_id', $request->supplier_id);
        }
        $incomings = $query->latest('date')->get();
        $suppliers = Supplier::all();
        $totalQty = $incomings->flatMap->details->sum('quantity');
        $totalValue = $incomings->flatMap->details->sum(fn($d) => $d->quantity * $d->price);
        return view('reports.incoming', compact('incomings', 'suppliers', 'totalQty', 'totalValue'));
    }

    public function outgoing(Request $request)
    {
        $query = OutgoingGood::with(['user', 'details.product']);
        if ($request->date_from) {
            $query->where('date', '>=', $request->date_from);
        }
        if ($request->date_to) {
            $query->where('date', '<=', $request->date_to);
        }
        $outgoings = $query->latest('date')->get();
        $totalQty = $outgoings->flatMap->details->sum('quantity');
        return view('reports.outgoing', compact('outgoings', 'totalQty'));
    }

    public function stock(Request $request)
    {
        $query = Product::with(['category', 'supplier']);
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
        $products = $query->orderBy('name')->get();
        $categories = Category::all();
        return view('reports.stock', compact('products', 'categories'));
    }

    public function opname(Request $request)
    {
        $query = StockOpname::with(['user', 'details.product']);
        if ($request->date_from) {
            $query->where('date', '>=', $request->date_from);
        }
        if ($request->date_to) {
            $query->where('date', '<=', $request->date_to);
        }
        $opnames = $query->latest('date')->get();
        return view('reports.opname', compact('opnames'));
    }
}
