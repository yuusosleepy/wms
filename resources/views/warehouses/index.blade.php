@extends('layouts.app')

@section('title', 'Gudang')
@section('page-title', 'Manajemen Gudang')
@section('breadcrumb', 'Master Data / Gudang')

@section('content')
<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
    <div>
        <h3 style="font-size:20px; font-weight:700;">Daftar Gudang</h3>
        <p style="font-size:13px; color:var(--text-muted); margin-top:4px;">Kelola semua gudang dan rak penyimpanan barang.</p>
    </div>
    <div style="display:flex; gap:8px; align-items:center;">
        <a href="{{ route('warehouses.export-excel') }}" class="btn btn-secondary btn-sm" title="Download Excel (.xlsx)">
            <i class="fas fa-file-excel" style="color: #10b981;"></i> Export Excel
        </a>
        @if(auth()->user()->isAdmin())
        <a href="{{ route('warehouses.create') }}" class="btn btn-primary">
            <i class="fas fa-plus"></i> Tambah Gudang
        </a>
        @endif
    </div>
</div>

@if($warehouses->isEmpty())
    <div class="card">
        <div class="empty-state">
            <i class="fas fa-warehouse"></i>
            <p>Belum ada gudang. Tambahkan gudang pertama Anda.</p>
        </div>
    </div>
@else
<div style="display:grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap:20px;">
    @foreach($warehouses as $wh)
    <div class="card" style="transition: transform .2s, box-shadow .2s;" onmouseover="this.style.transform='translateY(-3px)';this.style.boxShadow='0 8px 24px rgba(0,0,0,.3)';" onmouseout="this.style.transform='';this.style.boxShadow='';">
        <div class="card-header" style="background: linear-gradient(135deg, rgba(79,70,229,.15), rgba(14,165,233,.1));">
            <div style="display:flex; align-items:center; gap:12px;">
                <div style="width:44px; height:44px; background: linear-gradient(135deg, var(--primary), var(--secondary)); border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:20px;">
                    🏭
                </div>
                <div>
                    <div style="font-size:15px; font-weight:700;">{{ $wh->name }}</div>
                    <div style="font-size:12px; color:var(--text-muted);">{{ $wh->code }}</div>
                </div>
            </div>
            <span class="badge {{ $wh->is_active ? 'badge-aman' : 'badge-habis' }}">
                {{ $wh->is_active ? 'Aktif' : 'Nonaktif' }}
            </span>
        </div>
        <div class="card-body" style="padding:16px 20px;">
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:16px;">
                <div style="text-align:center; padding:12px; background:rgba(79,70,229,.08); border-radius:10px;">
                    <div style="font-size:22px; font-weight:800; color:#a5b4fc;">{{ $wh->racks_count }}</div>
                    <div style="font-size:11px; color:var(--text-muted); margin-top:2px;">Jumlah Rak</div>
                </div>
                <div style="text-align:center; padding:12px; background:rgba(16,185,129,.08); border-radius:10px;">
                    <div style="font-size:22px; font-weight:800; color:#34d399;">{{ number_format($wh->stockLocations->sum('quantity')) }}</div>
                    <div style="font-size:11px; color:var(--text-muted); margin-top:2px;">Total Stok</div>
                </div>
            </div>
            @if($wh->address)
            <div style="font-size:12px; color:var(--text-muted); margin-bottom:12px;">
                <i class="fas fa-map-marker-alt" style="margin-right:6px;"></i>{{ $wh->address }}
            </div>
            @endif
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <a href="{{ route('warehouses.show', $wh) }}" class="btn btn-secondary btn-sm" style="flex:1; justify-content:center;">
                    <i class="fas fa-eye"></i> Detail
                </a>
                <a href="{{ route('warehouses.print', $wh) }}" target="_blank" class="btn btn-secondary btn-sm" title="Cetak Cek Stok (PDF)">
                    <i class="fas fa-print"></i>
                </a>
                @if(in_array(auth()->user()->role, ['super_admin','admin_warehouse']))
                <a href="{{ route('racks.create', $wh) }}" class="btn btn-primary btn-sm" title="Tambah Rak">
                    <i class="fas fa-plus"></i> Rak
                </a>
                <a href="{{ route('warehouses.edit', $wh) }}" class="btn btn-secondary btn-sm" title="Edit Gudang">
                    <i class="fas fa-edit"></i>
                </a>
                <form action="{{ route('warehouses.destroy', $wh) }}" method="POST" onsubmit="return confirm('Hapus gudang {{ addslashes($wh->name) }}? Pastikan tidak ada stok tersisa.')">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-sm" title="Hapus Gudang"><i class="fas fa-trash"></i></button>
                </form>
                @endif
            </div>
        </div>
    </div>
    @endforeach
</div>
@endif
@endsection

