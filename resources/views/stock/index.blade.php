@extends('layouts.app')
@section('title', 'Stok Gudang')
@section('page-title', 'Stok Gudang')
@section('breadcrumb', 'Stok / Kondisi Stok Realtime')

@section('content')
<!-- Status summary cards -->
<div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 24px;">
    <a href="{{ route('stock.index') }}?status=aman" style="text-decoration: none;">
        <div style="background: var(--bg-card); border: 1px solid rgba(16,185,129,.3); border-radius: 14px; padding: 20px; transition: all .2s; cursor: pointer;">
            <div style="font-size: 28px; font-weight: 800; color: #34d399;">{{ $amanCount }}</div>
            <div style="font-size: 13px; color: var(--text-muted); margin-top: 4px;">🟢 Stok Aman</div>
        </div>
    </a>
    <a href="{{ route('stock.index') }}?status=menipis" style="text-decoration: none;">
        <div style="background: var(--bg-card); border: 1px solid rgba(245,158,11,.3); border-radius: 14px; padding: 20px; transition: all .2s; cursor: pointer;">
            <div style="font-size: 28px; font-weight: 800; color: #fbbf24;">{{ $menipisCount }}</div>
            <div style="font-size: 13px; color: var(--text-muted); margin-top: 4px;">🟡 Stok Menipis</div>
        </div>
    </a>
    <a href="{{ route('stock.index') }}?status=habis" style="text-decoration: none;">
        <div style="background: var(--bg-card); border: 1px solid rgba(239,68,68,.3); border-radius: 14px; padding: 20px; transition: all .2s; cursor: pointer;">
            <div style="font-size: 28px; font-weight: 800; color: #f87171;">{{ $habisCount }}</div>
            <div style="font-size: 13px; color: var(--text-muted); margin-top: 4px;">🔴 Stok Habis</div>
        </div>
    </a>
</div>

<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-warehouse" style="color: var(--primary-light); margin-right: 8px;"></i>Kondisi Stok Barang</span>
        <button onclick="window.print()" class="btn btn-secondary btn-sm no-print"><i class="fas fa-print"></i> Print</button>
    </div>
    <div class="card-body">
        <form method="GET" class="search-bar">
            <div class="search-input-wrap">
                <i class="fas fa-search"></i>
                <input type="text" name="search" class="form-control" placeholder="Cari barang..." value="{{ request('search') }}">
            </div>
            <select name="category_id" class="form-select" style="width: auto; min-width: 160px;">
                <option value="">Semua Kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                @endforeach
            </select>
            <select name="status" class="form-select" style="width: auto;">
                <option value="">Semua Status</option>
                <option value="aman" {{ request('status') == 'aman' ? 'selected' : '' }}>🟢 Aman</option>
                <option value="menipis" {{ request('status') == 'menipis' ? 'selected' : '' }}>🟡 Menipis</option>
                <option value="habis" {{ request('status') == 'habis' ? 'selected' : '' }}>🔴 Habis</option>
            </select>
            <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
            @if(request()->hasAny(['search','category_id','status']))
                <a href="{{ route('stock.index') }}" class="btn btn-secondary btn-sm">Reset</a>
            @endif
        </form>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th>Stok</th>
                        <th>Satuan</th>
                        <th>Stok Min</th>
                        <th>Lokasi</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $product)
                    <tr>
                        <td><code style="background: rgba(79,70,229,.15); color: var(--primary-light); padding: 2px 7px; border-radius: 4px; font-size: 11px;">{{ $product->code }}</code></td>
                        <td>
                            <a href="{{ route('products.show', $product) }}" style="color: var(--text); text-decoration: none; font-weight: 600; font-size: 13.5px;">{{ $product->name }}</a>
                        </td>
                        <td style="font-size: 13px; color: var(--text-muted);">{{ $product->category->name }}</td>
                        <td>
                            <div style="font-size: 18px; font-weight: 800; {{ $product->stock <= 0 ? 'color: #f87171;' : ($product->stock <= $product->minimum_stock ? 'color: #fbbf24;' : 'color: #34d399;') }}">
                                {{ number_format($product->stock) }}
                            </div>
                        </td>
                        <td style="font-size: 13px; color: var(--text-muted);">{{ $product->unit }}</td>
                        <td style="font-size: 13px;">{{ $product->minimum_stock }}</td>
                        <td style="font-size: 13px;">{{ $product->location ?? '-' }}</td>
                        <td>
                            @if($product->stock <= 0)
                                <span class="badge badge-habis">🔴 Habis</span>
                            @elseif($product->stock <= $product->minimum_stock)
                                <span class="badge badge-menipis">🟡 Menipis</span>
                            @else
                                <span class="badge badge-aman">🟢 Aman</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8"><div class="empty-state"><i class="fas fa-warehouse"></i><p>Tidak ada data stok.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $products->links() }}
    </div>
</div>
@endsection
