@extends('layouts.app')
@section('title', 'Data Barang')
@section('page-title', 'Data Barang')
@section('breadcrumb', 'Master Data / Barang')

@section('content')
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-boxes-stacked" style="color: var(--primary-light); margin-right: 8px;"></i>Data Barang</span>
        <a href="{{ route('products.create') }}" class="btn btn-primary btn-sm">
            <i class="fas fa-plus"></i> Tambah Barang
        </a>
    </div>
    <div class="card-body">
        <form method="GET" class="search-bar">
            <div class="search-input-wrap">
                <i class="fas fa-search"></i>
                <input type="text" name="search" class="form-control" placeholder="Cari nama atau kode..." value="{{ request('search') }}">
            </div>
            <select name="category_id" class="form-select" style="width: auto; min-width: 160px;">
                <option value="">Semua Kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                @endforeach
            </select>
            <select name="status" class="form-select" style="width: auto; min-width: 140px;">
                <option value="">Semua Status</option>
                <option value="aman" {{ request('status') == 'aman' ? 'selected' : '' }}>🟢 Aman</option>
                <option value="menipis" {{ request('status') == 'menipis' ? 'selected' : '' }}>🟡 Menipis</option>
                <option value="habis" {{ request('status') == 'habis' ? 'selected' : '' }}>🔴 Habis</option>
            </select>
            <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
            @if(request()->hasAny(['search','category_id','status']))
                <a href="{{ route('products.index') }}" class="btn btn-secondary btn-sm">Reset</a>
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
                        <th>Lokasi</th>
                        <th>Harga</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $product)
                    <tr>
                        <td><code style="background: rgba(79,70,229,.15); color: var(--primary-light); padding: 2px 8px; border-radius: 4px; font-size: 11px;">{{ $product->code }}</code></td>
                        <td>
                            <a href="{{ route('products.show', $product) }}" style="color: var(--text); text-decoration: none; font-weight: 600; font-size: 13.5px;">{{ $product->name }}</a>
                            @if($product->supplier)
                                <div style="font-size: 11px; color: var(--text-muted);">{{ $product->supplier->name }}</div>
                            @endif
                        </td>
                        <td style="font-size: 13px;">{{ $product->category->name }}</td>
                        <td>
                            <span style="font-size: 15px; font-weight: 700; {{ $product->stock <= 0 ? 'color: #f87171;' : ($product->stock <= $product->minimum_stock ? 'color: #fbbf24;' : 'color: #34d399;') }}">
                                {{ number_format($product->stock) }}
                            </span>
                        </td>
                        <td style="font-size: 12px; color: var(--text-muted);">{{ $product->unit }}</td>
                        <td style="font-size: 12px;">{{ $product->location ?? '-' }}</td>
                        <td style="font-size: 13px;">Rp {{ number_format($product->price, 0, ',', '.') }}</td>
                        <td>
                            @if($product->stock <= 0)
                                <span class="badge badge-habis">🔴 Habis</span>
                            @elseif($product->stock <= $product->minimum_stock)
                                <span class="badge badge-menipis">🟡 Menipis</span>
                            @else
                                <span class="badge badge-aman">🟢 Aman</span>
                            @endif
                        </td>
                        <td>
                            <div style="display: flex; gap: 5px;">
                                <a href="{{ route('products.show', $product) }}" class="btn btn-sm btn-secondary"><i class="fas fa-eye"></i></a>
                                <a href="{{ route('products.edit', $product) }}" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></a>
                                <form action="{{ route('products.destroy', $product) }}" method="POST"
                                    onsubmit="return confirm('Yakin hapus barang ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="9">
                        <div class="empty-state">
                            <i class="fas fa-boxes-stacked"></i>
                            <p>Belum ada barang. <a href="{{ route('products.create') }}" style="color: var(--primary-light);">Tambah sekarang</a></p>
                        </div>
                    </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $products->links() }}
    </div>
</div>
@endsection
