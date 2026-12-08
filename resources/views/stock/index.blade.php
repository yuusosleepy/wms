@extends('layouts.app')

@section('title', 'Stok Gudang')
@section('page-title', 'Stok Barang per Gudang & Rak')
@section('breadcrumb', 'Stok / Stok Gudang')

@section('content')
{{-- Ringkasan Total Stok per Gudang --}}
<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:16px; margin-bottom:24px;">
    @foreach($warehouseSummary as $wh)
    <div class="stat-card indigo">
        <div style="display:flex; justify-content:space-between; align-items:flex-start;">
            <div>
                <div class="stat-value" style="font-size:24px;">{{ number_format($wh->stock_locations_sum_quantity ?? 0) }}</div>
                <div class="stat-label">{{ $wh->name }} ({{ $wh->code }})</div>
            </div>
            <div class="stat-icon indigo" style="width:40px; height:40px; font-size:16px; margin-bottom:0;">
                🏭
            </div>
        </div>
    </div>
    @endforeach
</div>

{{-- Stat cards status --}}
<div class="stat-grid" style="grid-template-columns: repeat(3, 1fr); margin-bottom: 24px;">
    <div class="stat-card emerald">
        <div class="stat-icon emerald"><i class="fas fa-check-circle"></i></div>
        <div class="stat-value">{{ $amanCount }}</div>
        <div class="stat-label">Stok Aman (> Min)</div>
    </div>
    <div class="stat-card amber">
        <div class="stat-icon amber"><i class="fas fa-exclamation-triangle"></i></div>
        <div class="stat-value">{{ $menipisCount }}</div>
        <div class="stat-label">Stok Menipis (<= Min)</div>
    </div>
    <div class="stat-card rose">
        <div class="stat-icon rose"><i class="fas fa-times-circle"></i></div>
        <div class="stat-value">{{ $habisCount }}</div>
        <div class="stat-label">Stok Habis (0)</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-boxes-stacked" style="margin-right: 8px; color: var(--primary-light);"></i>Data Stok per Lokasi</span>
        <a href="{{ route('stock.export-excel', request()->query()) }}" class="btn btn-secondary btn-sm" title="Download Excel (.xlsx)">
            <i class="fas fa-file-excel" style="color: #10b981;"></i> Export Excel
        </a>
    </div>
    <div class="card-body">
        {{-- Filter bar --}}
        <form method="GET" action="{{ route('stock.index') }}">
            <div class="search-bar">
                <div class="search-input-wrap">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" class="form-control" placeholder="Cari nama atau kode barang..." value="{{ request('search') }}">
                </div>
                <select name="warehouse_id" class="form-select" style="width: auto; min-width: 170px;" onchange="this.form.submit()">
                    <option value="">Semua Gudang</option>
                    @foreach($warehouses as $w)
                        <option value="{{ $w->id }}" {{ request('warehouse_id') == $w->id ? 'selected' : '' }}>{{ $w->name }}</option>
                    @endforeach
                </select>
                @if(request('warehouse_id'))
                <select name="rack_id" class="form-select" style="width: auto; min-width: 150px;" onchange="this.form.submit()">
                    <option value="">Semua Rak</option>
                    @foreach($racks as $r)
                        <option value="{{ $r->id }}" {{ request('rack_id') == $r->id ? 'selected' : '' }}>{{ $r->code }} — {{ $r->name }}</option>
                    @endforeach
                </select>
                @endif
                <select name="category_id" class="form-select" style="width: auto; min-width: 150px;" onchange="this.form.submit()">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
                <select name="status" class="form-select" style="width: auto; min-width: 130px;" onchange="this.form.submit()">
                    <option value="">Semua Status</option>
                    <option value="aman" {{ request('status') === 'aman' ? 'selected' : '' }}>Aman</option>
                    <option value="menipis" {{ request('status') === 'menipis' ? 'selected' : '' }}>Menipis</option>
                    <option value="habis" {{ request('status') === 'habis' ? 'selected' : '' }}>Habis</option>
                </select>
                @if(request()->hasAny(['search', 'warehouse_id', 'rack_id', 'category_id', 'status']))
                    <a href="{{ route('stock.index') }}" class="btn btn-secondary btn-sm"><i class="fas fa-times"></i> Reset</a>
                @endif
            </div>
        </form>

        @if($stockLocations->isEmpty())
            <div class="empty-state">
                <i class="fas fa-box-open"></i>
                <p>Tidak ada data stok yang sesuai dengan filter.</p>
            </div>
        @else
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Barang</th>
                            <th>Kategori</th>
                            <th>Gudang</th>
                            <th>Rak</th>
                            <th>Stok di Lokasi</th>
                            <th>Min. Stok</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($stockLocations as $sl)
                            @php
                                $status = 'aman';
                                if ($sl->quantity <= 0) $status = 'habis';
                                elseif ($sl->quantity <= $sl->product->minimum_stock) $status = 'menipis';
                            @endphp
                            <tr>
                                <td><span style="font-family: monospace; font-size: 12px; color: var(--text-muted);">{{ $sl->product->code }}</span></td>
                                <td>
                                    <a href="{{ route('products.show', $sl->product) }}" style="color: var(--text); text-decoration: none; font-weight: 500;">
                                        {{ $sl->product->name }}
                                    </a>
                                </td>
                                <td>{{ $sl->product->category->name ?? '-' }}</td>
                                <td>
                                    <span style="font-weight: 600; color: #a5b4fc;">{{ $sl->warehouse->name ?? '-' }}</span>
                                </td>
                                <td>
                                    <span style="background: rgba(79,70,229,.15); color: #a5b4fc; padding: 2px 8px; border-radius: 6px; font-size: 12px; font-weight: 600;">
                                        {{ $sl->rack->code ?? '-' }}
                                    </span>
                                </td>
                                <td>
                                    <strong style="font-size: 15px; color: {{ $status === 'habis' ? '#f87171' : ($status === 'menipis' ? '#fbbf24' : '#34d399') }}">
                                        {{ number_format($sl->quantity) }}
                                    </strong>
                                    <span style="font-size: 12px; color: var(--text-muted);"> {{ $sl->product->unit }}</span>
                                </td>
                                <td style="color: var(--text-muted);">{{ $sl->product->minimum_stock }} {{ $sl->product->unit }}</td>
                                <td>
                                    <span class="badge badge-{{ $status }}">
                                        @if($status === 'habis') 🔴 Habis
                                        @elseif($status === 'menipis') 🟡 Menipis
                                        @else 🟢 Aman
                                        @endif
                                    </span>
                                </td>
                                <td>
                                    <div class="dropdown" data-fixed>
                                        <button type="button" class="btn btn-sm btn-secondary" data-dropdown aria-haspopup="true" aria-expanded="false">
                                            <i class="fas fa-ellipsis-v"></i> Aksi
                                        </button>
                                        <div class="dropdown-menu">
                                            <a href="{{ route('products.show', $sl->product) }}" class="dropdown-item"><i class="fas fa-eye"></i> Detail Barang</a>
                                            <a href="{{ route('warehouses.show', $sl->warehouse) }}" class="dropdown-item"><i class="fas fa-warehouse"></i> Lihat Gudang</a>
                                            @if (auth()->user()->isAdmin() && $sl->quantity > 0)
                                                <div class="dropdown-divider"></div>
                                                <a href="{{ route('mutations.create', ['product_id' => $sl->product_id, 'from_warehouse_id' => $sl->warehouse_id, 'from_rack_id' => $sl->rack_id]) }}" class="dropdown-item">
                                                    <i class="fas fa-exchange-alt"></i> Transfer dari Lokasi Ini
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $stockLocations->links() }}
        @endif
    </div>
</div>
@endsection
