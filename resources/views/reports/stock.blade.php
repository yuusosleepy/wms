
@extends('layouts.app')
@section('title', 'Laporan Stok Barang')
@section('page-title', 'Laporan Stok Barang')
@section('breadcrumb', 'Laporan / Stok Barang')

@section('content')
<div class="card stock-report">
    <div class="card-header">
        <span class="card-title">
            <i class="fas fa-chart-bar" style="color: var(--primary-light); margin-right: 8px;"></i>
            Laporan Stok Barang
        </span>
        <div class="no-print" style="display: flex; gap: 8px;">
            <a href="{{ route('reports.stock.export-excel', request()->query()) }}" class="btn btn-secondary btn-sm" title="Download Excel (.xlsx)">
                <i class="fas fa-file-excel" style="color: #10b981;"></i> Export Excel
            </a>
            <button onclick="window.print()" class="btn btn-secondary btn-sm">
                <i class="fas fa-print"></i> Print
            </button>
        </div>
    </div>

    <div class="card-body">
        <form method="GET" class="search-bar no-print">
            <select name="category_id" class="form-select" style="width: auto; min-width: 160px;">
                <option value="">Semua Kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                        {{ $cat->name }}
                    </option>
                @endforeach
            </select>

            <select name="status" class="form-select" style="width: auto; min-width: 150px;">
                <option value="">Semua Status</option>
                <option value="aman" {{ request('status') === 'aman' ? 'selected' : '' }}>Aman</option>
                <option value="menipis" {{ request('status') === 'menipis' ? 'selected' : '' }}>Menipis</option>
                <option value="habis" {{ request('status') === 'habis' ? 'selected' : '' }}>Habis</option>
            </select>

            <select name="warehouse_id" class="form-select" style="width: auto; min-width: 170px;">
                <option value="">Semua Gudang</option>
                @foreach($warehouses as $wh)
                    <option value="{{ $wh->id }}" {{ request('warehouse_id') == $wh->id ? 'selected' : '' }}>
                        {{ $wh->name }}
                    </option>
                @endforeach
            </select>

            <button type="submit" class="btn btn-secondary btn-sm">Filter</button>

            @if(request()->hasAny(['category_id', 'status', 'warehouse_id']))
                <a href="{{ route('reports.stock') }}" class="btn btn-secondary btn-sm">Reset</a>
            @endif
        </form>

        <div class="stock-summary">
            <div class="stock-summary-card">
                <span>Total Jenis Barang</span>
                <strong>{{ $products->count() }}</strong>
                <small>Barang terdaftar dalam hasil laporan</small>
            </div>

            <div class="stock-summary-card summary-safe">
                <span>Stok Aman</span>
                <strong>{{ $products->filter(fn($p) => $p->report_stock > $p->minimum_stock)->count() }}</strong>
                <small>Stok di atas batas minimum</small>
            </div>

            <div class="stock-summary-card summary-low">
                <span>Stok Menipis</span>
                <strong>{{ $products->filter(fn($p) => $p->report_stock > 0 && $p->report_stock <= $p->minimum_stock)->count() }}</strong>
                <small>Perlu dipantau atau diisi ulang</small>
            </div>

            <div class="stock-summary-card summary-empty">
                <span>Stok Habis</span>
                <strong>{{ $products->filter(fn($p) => $p->report_stock <= 0)->count() }}</strong>
                <small>Barang tanpa stok tersedia</small>
            </div>
        </div>

        <div class="stock-total-bar">
            <div>
                <span>Total Unit Stok</span>
                <strong>{{ number_format($products->sum('report_stock'), 0, ',', '.') }}</strong>
            </div>
            <div>
                <span>Total Nilai Persediaan</span>
                <strong>Rp {{ number_format($products->sum(fn($p) => $p->report_stock * $p->price), 0, ',', '.') }}</strong>
            </div>
        </div>

        <div class="table-wrapper">
            <table class="stock-report-table">
                <thead>
                    <tr>
                        <th style="width: 40px;">#</th>
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th class="number-cell">Stok</th>
                        <th>Satuan</th>
                        <th class="number-cell">Minimum</th>
                        <th class="number-cell">Selisih</th>
                        <th>Lokasi Rak & Gudang</th>
                        <th class="price-cell">Nilai Stok</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $i => $product)
                        @php
                            $qty = $product->report_stock ?? $product->totalStock();
                            $difference = $qty - $product->minimum_stock;
                            $locsToShow = $selectedWarehouseId
                                ? $product->stockLocations->where('warehouse_id', $selectedWarehouseId)->where('quantity', '>', 0)
                                : $product->stockLocations->where('quantity', '>', 0);
                        @endphp
                        <tr>
                            <td class="muted-cell">{{ $i + 1 }}</td>
                            <td class="code-cell">{{ $product->code }}</td>
                            <td class="product-name-cell">{{ $product->name }}</td>
                            <td>{{ $product->category?->name ?? '-' }}</td>
                            <td class="number-cell stock-number {{ $qty <= 0 ? 'stock-empty' : ($qty <= $product->minimum_stock ? 'stock-low' : 'stock-safe') }}">
                                {{ number_format($qty, 0, ',', '.') }}
                            </td>
                            <td>{{ $product->unit }}</td>
                            <td class="number-cell">{{ number_format($product->minimum_stock, 0, ',', '.') }}</td>
                            <td class="number-cell {{ $difference < 0 ? 'difference-negative' : 'difference-positive' }}">
                                {{ $difference > 0 ? '+' : '' }}{{ number_format($difference, 0, ',', '.') }}
                            </td>
                            <td>
                                @if($locsToShow->count() > 0)
                                    @foreach($locsToShow as $sl)
                                        <div style="font-size: 11px; margin-bottom: 2px;">
                                            <span style="font-weight: 600; color: #a5b4fc;">{{ $sl->warehouse->name ?? '-' }}</span>
                                            <span style="background: rgba(79,70,229,.15); padding: 1px 4px; border-radius: 4px;">{{ $sl->rack->code ?? '-' }}</span>
                                            : <strong>{{ $sl->quantity }}</strong>
                                        </div>
                                    @endforeach
                                @else
                                    <span style="color: var(--text-muted); font-size: 12px;">-</span>
                                @endif
                            </td>
                            <td class="price-cell">
                                Rp {{ number_format($qty * $product->price, 0, ',', '.') }}
                            </td>
                            <td>
                                @if($qty <= 0)
                                    <span class="stock-status status-empty">Habis</span>
                                @elseif($qty <= $product->minimum_stock)
                                    <span class="stock-status status-low">Menipis</span>
                                @else
                                    <span class="stock-status status-safe">Aman</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11">
                                <div class="empty-state">
                                    <i class="fas fa-chart-bar"></i>
                                    <p>Tidak ada data stok yang sesuai filter.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="stock-report-footer">
            <span>Laporan Stok Barang — WMS Gudang</span>
            <span>Dicetak pada: {{ now()->format('d/m/Y H:i') }}</span>
        </div>
    </div>
</div>

<style>
    .stock-summary {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
        margin-bottom: 16px;
    }

    .stock-summary-card {
        display: flex;
        flex-direction: column;
        gap: 7px;
        min-width: 0;
        padding: 15px;
        background: var(--bg-main, rgba(15, 23, 42, .35));
        border: 1px solid var(--border, rgba(148, 163, 184, .15));
        border-radius: 10px;
    }

    .stock-summary-card span,
    .stock-total-bar span {
        color: var(--text-muted);
        font-size: 12px;
    }

    .stock-summary-card strong {
        color: var(--text);
        font-size: 24px;
    }

    .stock-summary-card small {
        color: var(--text-muted);
        font-size: 11px;
        line-height: 1.5;
    }

    .summary-safe strong { color: #34d399; }
    .summary-low strong { color: #fbbf24; }
    .summary-empty strong { color: #f87171; }

    .stock-total-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 18px;
        padding: 15px 17px;
        background: rgba(99, 102, 241, .08);
        border: 1px solid var(--border, rgba(148, 163, 184, .15));
        border-radius: 10px;
    }

    .stock-total-bar div {
        display: flex;
        flex-direction: column;
        gap: 5px;
    }

    .stock-total-bar strong {
        color: var(--text);
        font-size: 18px;
        font-variant-numeric: tabular-nums;
        overflow-wrap: anywhere;
    }

    .stock-report-table {
        width: 100%;
        min-width: 1050px;
    }

    .stock-report-table th,
    .stock-report-table td {
        padding: 13px 10px;
        vertical-align: middle;
    }

    .stock-report-table th {
        white-space: nowrap;
    }

    .stock-report-table .code-cell {
        color: var(--primary-light);
        white-space: nowrap;
        font-size: 12px;
    }

    .stock-report-table .product-name-cell {
        min-width: 145px;
        max-width: 220px;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    .number-cell {
        text-align: right;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }

    .stock-number {
        font-weight: 700;
    }

    .stock-safe, .difference-positive { color: #34d399; }
    .stock-low { color: #fbbf24; }
    .stock-empty, .difference-negative { color: #f87171; }

    .price-cell {
        min-width: 145px;
        white-space: nowrap;
        text-align: right;
        font-variant-numeric: tabular-nums;
    }

    .muted-cell {
        color: var(--text-muted);
        font-size: 12px;
    }

    .stock-status {
        display: inline-block;
        padding: 5px 10px;
        border: 1px solid transparent;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .status-safe {
        color: #34d399;
        background: rgba(16, 185, 129, .12);
        border-color: rgba(16, 185, 129, .3);
    }

    .status-low {
        color: #fbbf24;
        background: rgba(245, 158, 11, .12);
        border-color: rgba(245, 158, 11, .3);
    }

    .status-empty {
        color: #f87171;
        background: rgba(239, 68, 68, .12);
        border-color: rgba(239, 68, 68, .3);
    }

    .stock-report-footer {
        display: flex;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 18px;
        color: var(--text-muted);
        font-size: 11px;
    }

    @media (max-width: 1100px) {
        .stock-summary {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 600px) {
        .stock-summary {
            grid-template-columns: 1fr;
        }
    }

    @media print {
        @page {
            size: landscape;
            margin: 10mm;
        }

        body {
            background: #fff !important;
            color: #111 !important;
        }

        .no-print,
        aside,
        nav,
        .sidebar,
        .topbar,
        header {
            display: none !important;
        }

        .card,
        .card-body,
        .card-header,
        .stock-summary-card,
        .stock-total-bar {
            background: #fff !important;
            color: #111 !important;
            border-color: #ccc !important;
            box-shadow: none !important;
        }

        .stock-summary {
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }

        .stock-summary-card span,
        .stock-summary-card strong,
        .stock-summary-card small,
        .stock-total-bar span,
        .stock-total-bar strong,
        .stock-report-table th,
        .stock-report-table td,
        .stock-report-footer {
            color: #111 !important;
        }

        .stock-report-table {
            min-width: 0;
            table-layout: auto;
            font-size: 9px;
        }

        .stock-report-table th,
        .stock-report-table td {
            padding: 6px 5px;
            border-bottom: 1px solid #ddd !important;
        }

        .stock-report-table .price-cell {
            min-width: 0;
            white-space: nowrap;
        }

        .stock-status {
            color: #111 !important;
            background: #fff !important;
            border-color: #999 !important;
        }

        .stock-report-footer {
            display: flex !important;
        }
    }
</style>
@endsection