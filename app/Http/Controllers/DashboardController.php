<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\IncomingGood;
use App\Models\Mutation;
use App\Models\OutgoingGood;
use App\Models\Product;
use App\Models\StockLocation;
use App\Models\Supplier;
use App\Models\Warehouse;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();

        // Statistik utama
        $totalProducts    = Product::count();
        $totalStock       = (int) StockLocation::sum('quantity');
        $totalWarehouses  = Warehouse::where('is_active', true)->count();
        $totalCategories  = Category::count();
        $totalSuppliers   = Supplier::count();

        // Ringkasan per gudang
        $warehousesSummary = Warehouse::where('is_active', true)
            ->withCount('racks')
            ->withSum('stockLocations', 'quantity')
            ->get();

        // Penerimaan barang hari ini
        $incomingTodayQty = DB::table('incoming_details')
            ->join('incoming_goods', 'incoming_goods.id', '=', 'incoming_details.incoming_id')
            ->whereDate('incoming_goods.date', $today)
            ->sum('incoming_details.quantity');

        // Penjualan hari ini
        $outgoingTodayQty = DB::table('outgoing_details')
            ->join('outgoing_goods', 'outgoing_goods.id', '=', 'outgoing_details.outgoing_id')
            ->whereDate('outgoing_goods.date', $today)
            ->sum('outgoing_details.quantity');

        // Transfer hari ini
        $mutationTodayQty = Mutation::whereDate('date', $today)->sum('quantity');

        $stockSubquery = 'COALESCE((SELECT SUM(quantity) FROM stock_locations WHERE stock_locations.product_id = products.id), 0)';

        // Stok menipis
        $lowStock = Product::whereRaw("{$stockSubquery} > 0 AND {$stockSubquery} <= products.minimum_stock")
            ->with(['category', 'stockLocations'])
            ->orderByRaw($stockSubquery)
            ->take(10)
            ->get();

        // Stok habis
        $outOfStock = Product::whereRaw("{$stockSubquery} <= 0")->count();

        // Transaksi barang masuk terbaru
        $recentIncoming = IncomingGood::with([
            'supplier',
            'warehouse',
            'details.product',
        ])
            ->latest()
            ->take(5)
            ->get();

        // Transaksi penjualan terbaru
        $recentOutgoing = OutgoingGood::with([
            'details.product',
        ])
            ->latest()
            ->take(5)
            ->get();

        // Transaksi transfer terbaru
        $recentMutations = Mutation::with([
            'product',
            'fromWarehouse',
            'toWarehouse',
        ])
            ->latest()
            ->take(5)
            ->get();

        // Chart 7 hari terakhir
        $startDate = Carbon::today()->subDays(6);
        $endDate   = Carbon::today();

        $incomingChart = DB::table('incoming_goods')
            ->join('incoming_details', 'incoming_goods.id', '=', 'incoming_details.incoming_id')
            ->select(
                DB::raw('DATE(incoming_goods.date) as date'),
                DB::raw('SUM(incoming_details.quantity) as total')
            )
            ->whereBetween('incoming_goods.date', [$startDate, $endDate])
            ->groupBy(DB::raw('DATE(incoming_goods.date)'))
            ->pluck('total', 'date');

        $outgoingChart = DB::table('outgoing_goods')
            ->join('outgoing_details', 'outgoing_goods.id', '=', 'outgoing_details.outgoing_id')
            ->select(
                DB::raw('DATE(outgoing_goods.date) as date'),
                DB::raw('SUM(outgoing_details.quantity) as total')
            )
            ->whereBetween('outgoing_goods.date', [$startDate, $endDate])
            ->groupBy(DB::raw('DATE(outgoing_goods.date)'))
            ->pluck('total', 'date');

        $chartLabels    = [];
        $chartIncoming  = [];
        $chartOutgoing  = [];

        for ($i = 6; $i >= 0; $i--) {
            $date    = Carbon::today()->subDays($i);
            $dateKey = $date->format('Y-m-d');

            $chartLabels[] = $date->format('d/m');
            $chartIncoming[] = (int) ($incomingChart[$dateKey] ?? 0);
            $chartOutgoing[] = (int) ($outgoingChart[$dateKey] ?? 0);
        }

        return view('dashboard', compact(
            'totalProducts',
            'totalStock',
            'totalWarehouses',
            'totalCategories',
            'totalSuppliers',
            'warehousesSummary',
            'incomingTodayQty',
            'outgoingTodayQty',
            'mutationTodayQty',
            'lowStock',
            'outOfStock',
            'recentIncoming',
            'recentOutgoing',
            'recentMutations',
            'chartLabels',
            'chartIncoming',
            'chartOutgoing'
        ));
    }
}
