@extends('prints.layout')

@section('title', 'Surat Jalan Transfer - ' . $mutation->transaction_code)
@section('doc-title', 'SURAT JALAN TRANSFER GUDANG')
@section('doc-number', $mutation->transaction_code)

@section('content')
<div class="meta-grid">
    <div>
        <div class="meta-row">
            <span class="meta-label">Lokasi Asal:</span>
            <span class="meta-val" style="color: #ef4444;">
                {{ $mutation->fromWarehouse?->name ?? $mutation->from_location }}
                @if($mutation->fromRack) / {{ $mutation->fromRack->name }} ({{ $mutation->fromRack->code }}) @endif
            </span>
        </div>
        <div class="meta-row">
            <span class="meta-label">Lokasi Tujuan:</span>
            <span class="meta-val" style="color: #10b981;">
                {{ $mutation->toWarehouse?->name ?? $mutation->to_location }}
                @if($mutation->toRack) / {{ $mutation->toRack->name }} ({{ $mutation->toRack->code }}) @endif
            </span>
        </div>
        <div class="meta-row">
            <span class="meta-label">Keterangan / Alasan:</span>
            <span class="meta-val">{{ $mutation->description ?? '-' }}</span>
        </div>
    </div>
    <div>
        <div class="meta-row">
            <span class="meta-label">Tanggal Transfer:</span>
            <span class="meta-val">{{ $mutation->date->format('d F Y') }}</span>
        </div>
        <div class="meta-row">
            <span class="meta-label">Petugas Pencatat:</span>
            <span class="meta-val">{{ $mutation->user->name }}</span>
        </div>
        <div class="meta-row">
            <span class="meta-label">Jenis Pemindahan:</span>
            <span class="meta-val">
                @if($mutation->from_warehouse_id == $mutation->to_warehouse_id)
                    Pindah Rak Internal
                @else
                    Mutasi Antar Gudang Cabang
                @endif
            </span>
        </div>
    </div>
</div>

<table class="doc-table">
    <thead>
        <tr>
            <th style="width: 30px;">#</th>
            <th>Kode Barang</th>
            <th>Nama Barang</th>
            <th>Kategori</th>
            <th>Lokasi Asal</th>
            <th>Lokasi Tujuan</th>
            <th style="text-align: right;">Jumlah Transfer</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>1</td>
            <td style="font-family: monospace;">{{ $mutation->product->code }}</td>
            <td style="font-weight: 700;">{{ $mutation->product->name }}</td>
            <td>{{ $mutation->product->category->name ?? '-' }}</td>
            <td>{{ $mutation->fromWarehouse?->code ?? '' }} / {{ $mutation->fromRack?->code ?? $mutation->from_location }}</td>
            <td>{{ $mutation->toWarehouse?->code ?? '' }} / {{ $mutation->toRack?->code ?? $mutation->to_location }}</td>
            <td style="text-align: right; font-weight: 800; font-size: 14px; color: #4f46e5;">
                {{ number_format($mutation->quantity) }} {{ $mutation->product->unit }}
            </td>
        </tr>
    </tbody>
</table>

<div class="signatures">
    <div>
        <div class="sign-title">Petugas Gudang Asal</div>
        <div class="sign-box">{{ $mutation->user->name }}</div>
    </div>
    <div>
        <div class="sign-title">Kurir / Sopir Pemindah</div>
        <div class="sign-box">( ............................................ )</div>
    </div>
    <div>
        <div class="sign-title">Petugas Gudang Tujuan (Penerima)</div>
        <div class="sign-box">( ............................................ )</div>
    </div>
</div>
@endsection

