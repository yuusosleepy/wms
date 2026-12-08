<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Rack;
use App\Models\StockLocation;
use App\Models\StockOpname;
use App\Models\StockOpnameDetail;
use App\Models\Warehouse;
use App\Support\XlsxReport;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Throwable;

class StockOpnameController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => [
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:date_from',
            ],
            'warehouse_id' => ['nullable', 'integer', 'exists:warehouses,id'],
        ]);

        $query = StockOpname::with(['user', 'warehouse', 'rack', 'details'])
            ->when(
                $filters['date_from'] ?? null,
                fn ($q, $date) => $q->whereDate('date', '>=', $date)
            )
            ->when(
                $filters['date_to'] ?? null,
                fn ($q, $date) => $q->whereDate('date', '<=', $date)
            )
            ->when(
                $filters['warehouse_id'] ?? null,
                fn ($q, $whId) => $q->where('warehouse_id', $whId)
            )
            ->orderByDesc('date')
            ->orderByDesc('id');

        $opnames    = $query->paginate(15)->withQueryString();
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();

        return view('opname.index', compact('opnames', 'warehouses'));
    }

    public function create()
    {
        $warehouses = Warehouse::where('is_active', true)
            ->with(['racks' => fn ($q) => $q->where('is_active', true)->orderBy('code')])
            ->orderBy('code')
            ->get();

        $products = Product::where('is_active', true)
            ->with('category')
            ->orderBy('name')
            ->get();

        // Peta stok per lokasi: "productId:warehouseId:rackId" => quantity
        $stockMap = [];
        foreach (StockLocation::all(['product_id', 'warehouse_id', 'rack_id', 'quantity']) as $loc) {
            $stockMap["{$loc->product_id}:{$loc->warehouse_id}:{$loc->rack_id}"] = (int) $loc->quantity;
        }

        $opnameCode = $this->generateCode();

        return view('opname.create', compact('products', 'warehouses', 'stockMap', 'opnameCode'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'date' => [
                'required',
                'date_format:Y-m-d',
                'before_or_equal:today',
            ],
            'warehouse_id' => ['required', Rule::exists('warehouses', 'id')->where('is_active', true)],
            'rack_id'      => ['required', 'exists:racks,id'],
            'description'  => ['nullable', 'string', 'max:5000'],
            'products'     => ['required', 'array', 'min:1'],

            'products.*.product_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('products', 'id')
                    ->where('is_active', true),
            ],

            'products.*.physical_stock' => [
                'required',
                'integer',
                'min:0',
            ],

            'products.*.notes' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ], [
            'warehouse_id.required' => 'Pilih gudang yang akan diopname.',
            'rack_id.required'      => 'Pilih rak yang akan diopname.',
        ]);

        $rack = Rack::where('id', $validated['rack_id'])
            ->where('warehouse_id', $validated['warehouse_id'])
            ->where('is_active', true)
            ->first();

        if (!$rack) {
            return back()->withInput()->with('error', 'Rak tidak sesuai dengan gudang yang dipilih atau tidak aktif.');
        }

        $warehouseId = (int) $validated['warehouse_id'];
        $rackId      = (int) $validated['rack_id'];

        try {
            DB::transaction(function () use ($request, $validated, $warehouseId, $rackId) {
                $opname = StockOpname::create([
                    'opname_code'  => $this->generateCode(),
                    'date'         => $validated['date'],
                    'warehouse_id' => $warehouseId,
                    'rack_id'      => $rackId,
                    'user_id'      => $request->user()->id,
                    'description'  => $validated['description'] ?? null,
                    'status'       => 'confirmed',
                ]);

                foreach ($validated['products'] as $item) {
                    $product = Product::whereKey($item['product_id'])
                        ->lockForUpdate()
                        ->first();

                    if (!$product || !$product->is_active) {
                        throw new \RuntimeException(
                            'Salah satu barang tidak ditemukan atau sudah tidak aktif.'
                        );
                    }

                    $location = StockLocation::firstOrNew([
                        'product_id'   => $product->id,
                        'warehouse_id' => $warehouseId,
                        'rack_id'      => $rackId,
                    ]);

                    $systemStock   = (int) ($location->quantity ?? 0);
                    $physicalStock = (int) $item['physical_stock'];
                    $difference    = $physicalStock - $systemStock;

                    $location->quantity = $physicalStock;
                    $location->save();

                    StockOpnameDetail::create([
                        'opname_id'      => $opname->id,
                        'product_id'     => $product->id,
                        'system_stock'   => $systemStock,
                        'physical_stock' => $physicalStock,
                        'difference'     => $difference,
                        'notes'          => $item['notes'] ?? null,
                    ]);

                    $product->update([
                        'stock' => $product->totalStock(),
                    ]);
                }
            }, 3);
        } catch (\RuntimeException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        } catch (QueryException $e) {
            report($e);

            return back()
                ->withInput()
                ->with('error', 'Penyimpanan opname gagal karena konflik data atau masalah database. Silakan coba lagi.');
        } catch (Throwable $e) {
            report($e);

            return back()
                ->withInput()
                ->with('error', 'Stock opname gagal disimpan. Tidak ada perubahan transaksi yang dipertahankan.');
        }

        return redirect()
            ->route('opname.index')
            ->with(
                'success',
                'Stock opname berhasil dicatat. Stok pada lokasi rak telah disesuaikan.'
            );
    }

    public function show(StockOpname $opname)
    {
        $opname->load([
            'user',
            'warehouse',
            'rack',
            'details.product.category',
        ]);

        return view('opname.show', compact('opname'));
    }

    public function exportExcel(Request $request)
    {
        $filters = $request->validate([
            'date_from'    => ['nullable', 'date_format:Y-m-d'],
            'date_to'      => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'warehouse_id' => ['nullable', 'integer', 'exists:warehouses,id'],
        ]);

        $query = StockOpname::with(['user', 'warehouse', 'rack', 'details.product'])
            ->when($filters['date_from'] ?? null, fn ($q, $date) => $q->whereDate('date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($q, $date) => $q->whereDate('date', '<=', $date))
            ->when($filters['warehouse_id'] ?? null, fn ($q, $whId) => $q->where('warehouse_id', $whId))
            ->orderByDesc('date')
            ->orderByDesc('id');

        $opnames = $query->get();

        $filterLabels = [];
        if (!empty($filters['warehouse_id'])) {
            $whName = Warehouse::find($filters['warehouse_id'])?->name;
            if ($whName) {
                $filterLabels[] = "Gudang: {$whName}";
            }
        }
        if (!empty($filters['date_from'])) {
            $filterLabels[] = "Dari: {$filters['date_from']}";
        }
        if (!empty($filters['date_to'])) {
            $filterLabels[] = "Sampai: {$filters['date_to']}";
        }

        $rows = [];
        $no = 1;
        $absDiffTotal = 0;
        $matchCount = 0;

        foreach ($opnames as $opname) {
            foreach ($opname->details as $d) {
                $sys = (int) $d->system_stock;
                $phys = (int) $d->physical_stock;
                $diff = $phys - $sys;
                $absDiffTotal += abs($diff);
                if ($diff === 0) {
                    $matchCount++;
                }

                $rows[] = [
                    'no'             => $no++,
                    'opname_code'    => $opname->opname_code,
                    'date'           => $opname->date?->format('d/m/Y') ?? '-',
                    'warehouse'      => $opname->warehouse->name ?? '-',
                    'rack'           => $opname->rack->code ?? '-',
                    'product_code'   => $d->product->code ?? '-',
                    'product_name'   => $d->product->name ?? '-',
                    'system_stock'   => $sys,
                    'physical_stock' => $phys,
                    'difference'     => $diff,
                    'unit'           => $d->product->unit ?? '-',
                    'notes'          => $d->notes ?? ($opname->description ?? '-'),
                    'user'           => $opname->user->name ?? '-',
                ];
            }
        }

        return XlsxReport::make(
            'Rekap Stock Opname',
            'Hasil Pemeriksaan Kesesuaian Stok Sistem dan Stok Fisik Gudang',
            'rekap_stock_opname_' . date('Ymd_His') . '.xlsx',
            'Stock Opname'
        )
            ->filterSummary(implode('  |  ', $filterLabels))
            ->summary([
                ['label' => 'Total Sesi Opname', 'value' => $opnames->count(), 'type' => 'number'],
                ['label' => 'Total Item Diperiksa', 'value' => count($rows), 'type' => 'number'],
                ['label' => 'Item Sesuai (Selisih 0)', 'value' => $matchCount, 'type' => 'number'],
                ['label' => 'Total Selisih Absolut', 'value' => $absDiffTotal, 'type' => 'number'],
            ])
            ->columns([
                ['key' => 'no', 'label' => 'No', 'type' => 'index'],
                ['key' => 'opname_code', 'label' => 'Kode Opname', 'type' => 'code'],
                ['key' => 'date', 'label' => 'Tanggal', 'type' => 'date'],
                ['key' => 'warehouse', 'label' => 'Gudang', 'type' => 'text'],
                ['key' => 'rack', 'label' => 'Rak', 'type' => 'code'],
                ['key' => 'product_code', 'label' => 'Kode Barang', 'type' => 'code'],
                ['key' => 'product_name', 'label' => 'Nama Barang', 'type' => 'text', 'wrap' => true],
                ['key' => 'system_stock', 'label' => 'Stok Sistem', 'type' => 'number', 'sum' => true],
                ['key' => 'physical_stock', 'label' => 'Stok Fisik', 'type' => 'number', 'sum' => true],
                ['key' => 'difference', 'label' => 'Selisih', 'type' => 'diff', 'sum' => true],
                ['key' => 'unit', 'label' => 'Satuan', 'type' => 'text', 'align' => 'center'],
                ['key' => 'notes', 'label' => 'Catatan', 'type' => 'text', 'wrap' => true],
                ['key' => 'user', 'label' => 'Petugas', 'type' => 'text'],
            ])
            ->rows($rows)
            ->download();
    }

    private function generateCode(): string
    {
        $date   = Carbon::today()->format('Ymd');
        $prefix = "OPN-{$date}-";

        $last = StockOpname::where('opname_code', 'like', $prefix . '%')
            ->orderByDesc('opname_code')
            ->lockForUpdate()
            ->first();

        $sequence = $last
            ? ((int) substr($last->opname_code, -3)) + 1
            : 1;

        return $prefix . str_pad(
            (string) $sequence,
            3,
            '0',
            STR_PAD_LEFT
        );
    }
}
