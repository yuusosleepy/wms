@extends('layouts.app')
@section('title', 'Laporan Data Barang')
@section('page-title', 'Laporan Data Barang')
@section('breadcrumb', 'Laporan / Data Barang')

@section('content')
    <div class="card report-products">
        <div class="card-header">
            <span class="card-title">
                <i class="fas fa-file-alt" style="color: var(--primary-light); margin-right: 8px;"></i>
                Laporan Data Barang
            </span>

            <div class="no-print" style="display: flex; gap: 8px;">
                <a href="{{ route('reports.products.export-excel', request()->query()) }}" class="btn btn-secondary btn-sm" title="Download Excel (.xlsx)">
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
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>

                <select name="supplier_id" class="form-select" style="width: auto; min-width: 160px;">
                    <option value="">Semua Supplier</option>
                    @foreach ($suppliers as $sup)
                        <option value="{{ $sup->id }}" {{ request('supplier_id') == $sup->id ? 'selected' : '' }}>
                            {{ $sup->name }}
                        </option>
                    @endforeach
                </select>

                <select name="is_active" class="form-select" style="width: auto; min-width: 150px;">
                    <option value="">Semua Status</option>
                    <option value="1" {{ request('is_active') === '1' ? 'selected' : '' }}>Aktif</option>
                    <option value="0" {{ request('is_active') === '0' ? 'selected' : '' }}>Nonaktif</option>
                </select>

                <button type="submit" class="btn btn-secondary btn-sm">Filter</button>

                @if (request()->hasAny(['category_id', 'supplier_id', 'is_active']))
                    <a href="{{ route('reports.products') }}" class="btn btn-secondary btn-sm">Reset</a>
                @endif
            </form>

            <div class="product-summary">
                <div class="summary-item">
                    <span>Total Data Barang</span>
                    <strong>{{ $products->count() }} barang</strong>
                </div>
                <div class="summary-item">
                    <span>Barang Aktif</span>
                    <strong class="text-active">
                        {{ $products->where('is_active', true)->count() }} barang
                    </strong>
                </div>
                <div class="summary-item">
                    <span>Barang Nonaktif</span>
                    <strong class="text-inactive">
                        {{ $products->where('is_active', false)->count() }} barang
                    </strong>
                </div>
            </div>

            <div class="table-wrapper">
                <table class="product-master-table">
                    <thead>
                        <tr>
                            <th style="width: 45px;">#</th>
                            <th>Kode Barang</th>
                            <th>Nama Barang</th>
                            <th>Kategori</th>
                            <th>Supplier</th>
                            <th>Satuan</th>
                            <th class="price-column">Harga Beli</th>
                            <th class="price-column">Harga Jual</th>
                            <th>Status Barang</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($products as $i => $product)
                            <tr>
                                <td class="muted-cell">{{ $i + 1 }}</td>
                                <td class="code-cell">{{ $product->code }}</td>
                                <td class="product-name-cell">{{ $product->name }}</td>
                                <td>{{ $product->category?->name ?? '-' }}</td>
                                <td>{{ $product->supplier?->name ?? '-' }}</td>
                                <td>{{ $product->unit }}</td>
                                <td class="price-cell">
                                    Rp {{ number_format($product->price, 0, ',', '.') }}
                                </td>
                                <td class="price-cell" style="color: #a5b4fc;">
                                    Rp {{ number_format($product->sell_price ?? $product->price, 0, ',', '.') }}
                                </td>
                                <td>
                                    @if ($product->is_active)
                                        <span class="master-status status-active">Aktif</span>
                                    @else
                                        <span class="master-status status-inactive">Nonaktif</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9">
                                    <div class="empty-state">
                                        <i class="fas fa-file-alt"></i>
                                        <p>Tidak ada data barang yang sesuai filter.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="report-footer">
                <span>Laporan Data Barang — WMS Gudang</span>
                <span>Dicetak pada: {{ now()->format('d/m/Y H:i') }}</span>
            </div>
        </div>
    </div>

    <style>
        .product-summary {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 18px;
        }

        .summary-item {
            display: flex;
            flex-direction: column;
            gap: 7px;
            padding: 14px 16px;
            background: var(--bg-main, rgba(15, 23, 42, .35));
            border: 1px solid var(--border, rgba(148, 163, 184, .15));
            border-radius: 10px;
        }

        .summary-item span {
            color: var(--text-muted);
            font-size: 12px;
        }

        .summary-item strong {
            color: var(--text);
            font-size: 18px;
        }

        .summary-item .text-active {
            color: #34d399;
        }

        .summary-item .text-inactive {
            color: #fbbf24;
        }

        .product-master-table {
            width: 100%;
            min-width: 850px;
            table-layout: auto;
        }

        .product-master-table th,
        .product-master-table td {
            padding: 14px 12px;
            vertical-align: middle;
        }

        .product-master-table th {
            white-space: nowrap;
        }

        .product-master-table .code-cell {
            color: var(--primary-light);
            white-space: nowrap;
            font-size: 12px;
        }

        .product-master-table .product-name-cell {
            min-width: 150px;
            max-width: 240px;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .product-master-table .price-column,
        .product-master-table .price-cell {
            min-width: 140px;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }

        .muted-cell {
            color: var(--text-muted);
            font-size: 12px;
        }

        .master-status {
            display: inline-block;
            padding: 5px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }

        .status-active {
            color: #34d399;
            background: rgba(16, 185, 129, .12);
            border: 1px solid rgba(16, 185, 129, .3);
        }

        .status-inactive {
            color: #fbbf24;
            background: rgba(245, 158, 11, .12);
            border: 1px solid rgba(245, 158, 11, .3);
        }

        .report-footer {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin-top: 18px;
            color: var(--text-muted);
            font-size: 11px;
        }

        @media (max-width: 768px) {
            .product-summary {
                grid-template-columns: 1fr;
            }

            .report-footer {
                flex-direction: column;
            }
        }

        @media print {
            @page {
                size: landscape;
                margin: 12mm;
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
            .card-header {
                background: #fff !important;
                color: #111 !important;
                border-color: #ddd !important;
                box-shadow: none !important;
            }

            .product-summary {
                grid-template-columns: repeat(3, 1fr);
            }

            .summary-item {
                background: #fff !important;
                border-color: #ddd !important;
            }

            .summary-item span,
            .summary-item strong,
            .product-master-table th,
            .product-master-table td,
            .report-footer {
                color: #111 !important;
            }

            .product-master-table {
                min-width: 0;
                table-layout: auto;
                font-size: 10px;
            }

            .product-master-table th,
            .product-master-table td {
                padding: 7px 6px;
                border-bottom: 1px solid #ddd !important;
            }

            .product-master-table .price-cell {
                white-space: nowrap;
            }

            .master-status {
                color: #111 !important;
                background: #fff !important;
                border-color: #999 !important;
            }

            .report-footer {
                display: flex !important;
            }
        }
    </style>
@endsection
