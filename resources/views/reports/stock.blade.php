@extends('layouts.app')
@section('title', 'Laporan Stok')
@section('page-title', 'Laporan Stok Barang')
@section('breadcrumb', 'Laporan / Stok Barang')

@section('content')
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-chart-bar" style="color: var(--primary-light); margin-right: 8px;"></i>Laporan Stok Barang</span>
        <button onclick="window.print()" class="btn btn-secondary btn-sm no-print"><i class="fas fa-print"></i> Print</button>
    </div>
    <div class="card-body">
        <form method="GET" class="search-bar no-print">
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
            @if(request()->hasAny(['category_id','status']))
                <a href="{{ route('reports.stock') }}" class="btn btn-secondary btn-sm">Reset</a>
            @endif
        </form>

        <div style="margin-bottom: 14px; font-size: 13px; color: var(--text-muted);">
            Total: <strong style="color: var(--text);">{{ $products->count() }} barang</strong>
            | Total Stok: <strong style="color: var(--success);">{{ number_format($products->sum('stock')) }}</strong>
            | Nilai Stok: <strong style="color: var(--warning);">Rp {{ number_format($products->sum(fn($p) => $p->stock * $p->price), 0, ',', '.') }}</strong>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th>Stok</th>
                        <th>Satuan</th>
                        <th>Min</th>
                        <th>Lokasi</th>
                        <th>Nilai Stok</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $i => $product)
                    <tr>
                        <td style="font-size: 12px; color: var(--text-muted);">{{ $i + 1 }}</td>
                        <td style="font-size: 11px; color: var(--primary-light);">{{ $product->code }}</td>
                        <td style="font-weight: 600; font-size: 13px;">{{ $product->name }}</td>
                        <td style="font-size: 12px; color: var(--text-muted);">{{ $product->category->name }}</td>
                        <td style="font-weight: 700; {{ $product->stock <= 0 ? 'color: #f87171;' : ($product->stock <= $product->minimum_stock ? 'color: #fbbf24;' : 'color: #34d399;') }}">
                            {{ number_format($product->stock) }}
                        </td>
                        <td style="font-size: 12px;">{{ $product->unit }}</td>
                        <td style="font-size: 12px;">{{ $product->minimum_stock }}</td>
                        <td style="font-size: 12px;">{{ $product->location ?? '-' }}</td>
                        <td style="font-size: 12px;">Rp {{ number_format($product->stock * $product->price, 0, ',', '.') }}</td>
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
                    <tr><td colspan="10"><div class="empty-state"><i class="fas fa-chart-bar"></i><p>Tidak ada data.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
