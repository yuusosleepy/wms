@extends('prints.layout')

@section('title', 'Bukti Retur - ' . $productReturn->return_code)
@section('doc-title', $productReturn->type === 'sales_return' ? 'BUKTI RETUR PENJUALAN' : 'BUKTI RETUR SUPPLIER')
@section('doc-number', $productReturn->return_code)

@section('content')
<div class="meta-grid">
    <div>
        <div class="meta-row">
            <span class="meta-label">Jenis Retur:</span>
            <span class="meta-val" style="color: {{ $productReturn->type === 'sales_return' ? '#10b981' : '#ef4444' }};">
                {{ $productReturn->type === 'sales_return' ? 'Retur Penjualan (Masuk Gudang)' : 'Retur ke Supplier (Keluar Gudang)' }}
            </span>
        </div>
        <div class="meta-row">
            <span class="meta-label">Pihak Terkait:</span>
            <span class="meta-val" style="font-size: 14px;">{{ $productReturn->party_name ?? $productReturn->customer?->name ?? $productReturn->supplier?->name ?? '-' }}</span>
        </div>
        <div class="meta-row">
            <span class="meta-label">Alasan / Keterangan:</span>
            <span class="meta-val">{{ $productReturn->description ?? '-' }}</span>
        </div>
    </div>
    <div>
        <div class="meta-row">
            <span class="meta-label">Tanggal Retur:</span>
            <span class="meta-val">{{ $productReturn->date->format('d F Y') }}</span>
        </div>
        <div class="meta-row">
            <span class="meta-label">Gudang & Rak:</span>
            <span class="meta-val">{{ $productReturn->warehouse?->name ?? '-' }} / {{ $productReturn->rack?->code ?? '-' }}</span>
        </div>
        <div class="meta-row">
            <span class="meta-label">Petugas Gudang:</span>
            <span class="meta-val">{{ $productReturn->user->name }}</span>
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
            <th style="text-align: right;">Jumlah Retur</th>
            <th>Catatan Item</th>
        </tr>
    </thead>
    <tbody>
        @foreach($productReturn->details as $i => $item)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td style="font-family: monospace;">{{ $item->product->code ?? '-' }}</td>
            <td style="font-weight: 600;">{{ $item->product->name ?? '-' }}</td>
            <td>{{ $item->product->category->name ?? '-' }}</td>
            <td style="text-align: right; font-weight: 700; color: {{ $productReturn->type === 'sales_return' ? '#10b981' : '#ef4444' }};">
                {{ $productReturn->type === 'sales_return' ? '+' : '-' }}{{ number_format($item->quantity) }} {{ $item->product->unit ?? '' }}
            </td>
            <td>{{ $item->notes ?? '-' }}</td>
        </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <td colspan="4" style="text-align: right;">TOTAL BARANG DIRETUR:</td>
            <td style="text-align: right; color: #4f46e5;">
                {{ number_format($productReturn->details->sum('quantity')) }} unit
            </td>
            <td></td>
        </tr>
    </tfoot>
</table>

<div class="signatures" style="grid-template-columns: repeat(2, 1fr); max-width: 500px; margin-left: auto; margin-right: auto;">
    <div>
        <div class="sign-title">{{ $productReturn->type === 'sales_return' ? 'Customer (Pengembali)' : 'Pihak Supplier / Kurir' }}</div>
        <div class="sign-box">{{ $productReturn->party_name ?? $productReturn->customer?->name ?? $productReturn->supplier?->name ?? '( ............................................ )' }}</div>
    </div>
    <div>
        <div class="sign-title">Petugas Gudang</div>
        <div class="sign-box">{{ $productReturn->user->name }}</div>
    </div>
</div>
@endsection
