<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\IncomingGood;
use App\Models\OutgoingGood;
use App\Models\Product;
use App\Models\Supplier;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();

        $totalProducts = Product::count();
        $totalStock = Product::sum('stock');
        $totalCategories = Category::count();
        $totalSuppliers = Supplier::count();

        $incomingToday = IncomingGood::whereDate('date', $today)
            ->with('details')
            ->get();
        $incomingTodayQty = $incomingToday->flatMap->details->sum('quantity');

        $outgoingToday = OutgoingGood::whereDate('date', $today)
            ->with('details')
            ->get();
        $outgoingTodayQty = $outgoingToday->flatMap->details->sum('quantity');

        $lowStock = Product::where('stock', '>', 0)
            ->whereColumn('stock', '<=', 'minimum_stock')
            ->with('category')
            ->orderBy('stock')
            ->take(10)
            ->get();

        $outOfStock = Product::where('stock', '<=', 0)->count();

        $recentIncoming = IncomingGood::with(['supplier', 'details.product'])
            ->latest()
            ->take(5)
            ->get();

        $recentOutgoing = OutgoingGood::with(['details.product'])
            ->latest()
            ->take(5)
            ->get();

        // Chart data: last 7 days
        $chartLabels = [];
        $chartIncoming = [];
        $chartOutgoing = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $chartLabels[] = $date->format('d/m');
            $chartIncoming[] = IncomingGood::whereDate('date', $date)
                ->join('incoming_details', 'incoming_goods.id', '=', 'incoming_details.incoming_id')
                ->sum('incoming_details.quantity');
            $chartOutgoing[] = OutgoingGood::whereDate('date', $date)
                ->join('outgoing_details', 'outgoing_goods.id', '=', 'outgoing_details.outgoing_id')
                ->sum('outgoing_details.quantity');
        }

        return view('dashboard', compact(
            'totalProducts', 'totalStock', 'totalCategories', 'totalSuppliers',
            'incomingTodayQty', 'outgoingTodayQty',
            'lowStock', 'outOfStock',
            'recentIncoming', 'recentOutgoing',
            'chartLabels', 'chartIncoming', 'chartOutgoing'
        ));
    }
}
