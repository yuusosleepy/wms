@extends('layouts.app')

@section('title', $warehouse->name)
@section('page-title', $warehouse->name)
@section('breadcrumb', 'Master Data / Gudang / ' . $warehouse->name)

@section('content')
{{-- Header Gudang --}}
<div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px; flex-wrap:wrap; gap:12px;">
    <div style="display:flex; align-items:center; gap:14px;">
        <div style="width:52px; height:52px; background:linear-gradient(135deg, var(--primary), var(--secondary)); border-radius:14px; display:flex; align-items:center; justify-content:center; font-size:24px;">🏭</div>
        <div>
            <h3 style="font-size:20px; font-weight:800;">{{ $warehouse->name }}</h3>
            <div style="font-size:13px; color:var(--text-muted);">{{ $warehouse->code }}
                <span class="badge {{ $warehouse->is_active ? 'badge-aman' : 'badge-habis' }}" style="margin-left:8px;">
                    {{ $warehouse->is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
            </div>
            @if($warehouse->address)
            <div style="font-size:12px; color:var(--text-muted); margin-top:4px;"><i class="fas fa-map-marker-alt" style="margin-right:5px;"></i>{{ $warehouse->address }}</div>
            @endif
        </div>
    </div>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
        <a href="{{ route('warehouses.print', $warehouse) }}" target="_blank" class="btn btn-secondary btn-sm">
            <i class="fas fa-print"></i> Cetak Cek Stok (PDF)
        </a>
        @if(in_array(auth()->user()->role, ['super_admin','admin_warehouse']))
        <a href="{{ route('racks.create', $warehouse) }}" class="btn btn-primary btn-sm">
            <i class="fas fa-plus"></i> Tambah Rak
        </a>
        <a href="{{ route('warehouses.edit', $warehouse) }}" class="btn btn-secondary btn-sm">
            <i class="fas fa-edit"></i> Edit Gudang
        </a>
        @endif
        <a href="{{ route('warehouses.index') }}" class="btn btn-secondary btn-sm">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
    </div>
</div>

{{-- Summary Cards --}}
<div class="stat-grid" style="grid-template-columns: repeat(3,1fr); margin-bottom:24px;">
    <div class="stat-card indigo">
        <div class="stat-icon indigo"><i class="fas fa-layer-group"></i></div>
        <div class="stat-value">{{ $warehouse->racks->count() }}</div>
        <div class="stat-label">Total Rak</div>
    </div>
    <div class="stat-card emerald">
        <div class="stat-icon emerald"><i class="fas fa-boxes-stacked"></i></div>
        <div class="stat-value">{{ number_format($stockLocations->sum('quantity')) }}</div>
        <div class="stat-label">Total Stok (Semua Rak)</div>
    </div>
    <div class="stat-card cyan">
        <div class="stat-icon cyan"><i class="fas fa-tags"></i></div>
        <div class="stat-value">{{ $stockLocations->unique('product_id')->count() }}</div>
        <div class="stat-label">Jenis Barang</div>
    </div>
</div>

{{-- Daftar Rak --}}
<div class="card" style="margin-bottom:24px;">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-th-large" style="margin-right:8px; color:var(--primary-light);"></i>Rak dalam Gudang Ini</span>
        @if(in_array(auth()->user()->role, ['super_admin','admin_warehouse']))
        <a href="{{ route('racks.create', $warehouse) }}" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Tambah Rak</a>
        @endif
    </div>
    @if($stockByRack->isEmpty())
    <div class="empty-state" style="padding:40px;">
        <i class="fas fa-th-large"></i>
        <p>Belum ada rak. Tambahkan rak untuk mulai menyimpan barang.</p>
    </div>
    @else
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Kode Rak</th>
                    <th>Nama Rak</th>
                    <th>Jenis Barang</th>
                    <th>Total Stok</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($stockByRack as $item)
                <tr>
                    <td><span style="font-family:monospace; font-weight:600; color:var(--primary-light);">{{ $item['rack']->code }}</span></td>
                    <td>{{ $item['rack']->name }}</td>
                    <td>{{ $item['total_products'] }} jenis</td>
                    <td><strong>{{ number_format($item['total_qty']) }}</strong></td>
                    <td>
                        <span class="badge {{ $item['rack']->is_active ? 'badge-aman' : 'badge-habis' }}">
                            {{ $item['rack']->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </td>
                    <td>
                        <div style="display:flex; gap:6px;">
                            <a href="{{ route('racks.print', [$warehouse, $item['rack']]) }}" target="_blank" class="btn btn-secondary btn-sm btn-icon" title="Cetak Label Barcode Rak">
                                <i class="fas fa-barcode"></i>
                            </a>
                            @if(in_array(auth()->user()->role, ['super_admin','admin_warehouse']))
                            <a href="{{ route('racks.edit', [$warehouse, $item['rack']]) }}" class="btn btn-secondary btn-sm btn-icon" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            <form action="{{ route('racks.destroy', [$warehouse, $item['rack']]) }}" method="POST" onsubmit="return confirm('Hapus rak {{ addslashes($item['rack']->name) }}?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm btn-icon" title="Hapus"><i class="fas fa-trash"></i></button>
                            </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>

{{-- Daftar Barang di Gudang Ini --}}
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-boxes-stacked" style="margin-right:8px; color:var(--primary-light);"></i>Barang di Gudang Ini</span>
    </div>
    @if($stockLocations->isEmpty())
    <div class="empty-state" style="padding:40px;">
        <i class="fas fa-box-open"></i>
        <p>Belum ada barang di gudang ini.</p>
    </div>
    @else
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Rak</th>
                    <th>Stok</th>
                    <th>Satuan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($stockLocations as $sl)
                <tr>
                    <td><span style="font-family:monospace; font-size:12px;">{{ $sl->product->code }}</span></td>
                    <td><a href="{{ route('products.show', $sl->product) }}" style="color:var(--primary-light); text-decoration:none; font-weight:500;">{{ $sl->product->name }}</a></td>
                    <td>{{ $sl->product->category->name ?? '-' }}</td>
                    <td><span style="background:rgba(79,70,229,.15); color:#a5b4fc; padding:2px 8px; border-radius:6px; font-size:12px; font-weight:600;">{{ $sl->rack->code ?? '-' }}</span></td>
                    <td><strong>{{ number_format($sl->quantity) }}</strong></td>
                    <td style="color:var(--text-muted);">{{ $sl->product->unit }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>
@endsection

