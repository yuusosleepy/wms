@extends('prints.layout')

@section('title', 'Lembar Cek Stok - ' . $warehouse->name)
@section('doc-title', 'LEMBAR CEK STOK GUDANG')
@section('doc-number', $warehouse->code . ' / ' . date('d-m-Y'))

@section('content')
<div class="meta-grid">
    <div>
        <div class="meta-row">
            <span class="meta-label">Nama Gudang:</span>
            <span class="meta-val" style="font-size: 14px; color: #4f46e5;">{{ $warehouse->name }}</span>
        </div>
        <div class="meta-row">
            <span class="meta-label">Kode Gudang:</span>
            <span class="meta-val">{{ $warehouse->code }}</span>
        </div>
        <div class="meta-row">
            <span class="meta-label">Alamat:</span>
            <span class="meta-val">{{ $warehouse->address ?? '-' }}</span>
        </div>
    </div>
    <div>
        <div class="meta-row">
            <span class="meta-label">Tanggal Cetak:</span>
            <span class="meta-val">{{ now()->format('d F Y H:i') }}</span>
        </div>
        <div class="meta-row">
            <span class="meta-label">Jumlah Rak Aktif:</span>
            <span class="meta-val">{{ $warehouse->racks->where('is_active', true)->count() }} rak</span>
        </div>
        <div class="meta-row">
            <span class="meta-label">Total Stok Tersimpan:</span>
            <span class="meta-val">{{ number_format($stockLocations->sum('quantity')) }} unit</span>
        </div>
    </div>
</div>

<table class="doc-table">
    <thead>
        <tr>
            <th style="width: 30px;">#</th>
            <th>Kode Rak</th>
            <th>Kode Barang</th>
            <th>Nama Barang</th>
            <th>Kategori</th>
            <th style="text-align: right;">Stok Sistem</th>
            <th style="text-align: right; width: 100px;">Stok Fisik</th>
            <th style="width: 110px;">Catatan</th>
        </tr>
    </thead>
    <tbody>
        @forelse($stockLocations as $i => $sl)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td style="font-family: monospace; font-weight: 700; color: #4f46e5;">{{ $sl->rack->code ?? '-' }}</td>
            <td style="font-family: monospace;">{{ $sl->product->code ?? '-' }}</td>
            <td style="font-weight: 600;">{{ $sl->product->name ?? '-' }}</td>
            <td>{{ $sl->product->category->name ?? '-' }}</td>
            <td style="text-align: right; font-weight: 700;">{{ number_format($sl->quantity) }} {{ $sl->product->unit ?? '' }}</td>
            <td style="border-bottom: 1px dashed #94a3b8;"></td>
            <td style="border-bottom: 1px dashed #94a3b8;"></td>
        </tr>
        @empty
        <tr>
            <td colspan="8" style="text-align: center; padding: 24px; color: #64748b;">Tidak ada stok barang tersimpan di gudang ini.</td>
        </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            <td colspan="5" style="text-align: right;">TOTAL STOK DI GUDANG INI:</td>
            <td style="text-align: right; color: #4f46e5;">{{ number_format($stockLocations->sum('quantity')) }} unit</td>
            <td colspan="2"></td>
        </tr>
    </tfoot>
</table>

<div class="signatures" style="grid-template-columns: repeat(2, 1fr); max-width: 500px; margin-left: auto; margin-right: auto;">
    <div>
        <div class="sign-title">Petugas Pengecek Lapangan</div>
        <div class="sign-box">( ............................................ )</div>
    </div>
    <div>
        <div class="sign-title">Kepala / Admin Gudang</div>
        <div class="sign-box">{{ auth()->user()->name }}</div>
    </div>
</div>
@endsection
