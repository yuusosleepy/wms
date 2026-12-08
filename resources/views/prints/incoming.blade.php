@extends('prints.layout')

@section('title', 'Bukti Penerimaan Barang - ' . $incoming->transaction_code)
@section('doc-title', 'BUKTI PENERIMAAN BARANG')
@section('doc-number', $incoming->transaction_code)

@section('content')
<div class="meta-grid">
    <div>
        <div class="meta-row">
            <span class="meta-label">Supplier / Pengirim:</span>
            <span class="meta-val" style="font-size: 14px; color: #10b981;">{{ $incoming->supplier?->name ?? '-' }}</span>
        </div>
        <div class="meta-row">
            <span class="meta-label">Gudang Tujuan:</span>
            <span class="meta-val">{{ $incoming->warehouse?->name ?? '-' }}</span>
        </div>
        <div class="meta-row">
            <span class="meta-label">Rak Penyimpanan:</span>
            <span class="meta-val">{{ $incoming->rack?->name ?? '-' }} ({{ $incoming->rack?->code ?? '-' }})</span>
        </div>
    </div>
    <div>
        <div class="meta-row">
            <span class="meta-label">Tanggal Masuk:</span>
            <span class="meta-val">{{ $incoming->date->format('d F Y') }}</span>
        </div>
        <div class="meta-row">
            <span class="meta-label">Petugas Penerima:</span>
            <span class="meta-val">{{ $incoming->user->name }}</span>
        </div>
        <div class="meta-row">
            <span class="meta-label">Keterangan:</span>
            <span class="meta-val">{{ $incoming->description ?? '-' }}</span>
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
            <th style="text-align: right;">Jumlah</th>
            <th style="text-align: right;">Harga Satuan</th>
            <th style="text-align: right;">Subtotal</th>
        </tr>
    </thead>
    <tbody>
        @php $totalNilai = 0; @endphp
        @foreach($incoming->details as $i => $item)
        @php
            $sub = $item->quantity * $item->price;
            $totalNilai += $sub;
        @endphp
        <tr>
            <td>{{ $i + 1 }}</td>
            <td style="font-family: monospace;">{{ $item->product->code }}</td>
            <td style="font-weight: 600;">{{ $item->product->name }}</td>
            <td>{{ $item->product->category->name ?? '-' }}</td>
            <td style="text-align: right; font-weight: 700; color: #10b981;">+{{ number_format($item->quantity) }} {{ $item->product->unit }}</td>
            <td style="text-align: right;">Rp {{ number_format($item->price, 0, ',', '.') }}</td>
            <td style="text-align: right; font-weight: 600;">Rp {{ number_format($sub, 0, ',', '.') }}</td>
        </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <td colspan="4" style="text-align: right;">TOTAL BARANG & NILAI:</td>
            <td style="text-align: right; color: #10b981;">+{{ number_format($incoming->details->sum('quantity')) }} unit</td>
            <td></td>
            <td style="text-align: right; font-size: 14px; color: #10b981;">Rp {{ number_format($totalNilai, 0, ',', '.') }}</td>
        </tr>
    </tfoot>
</table>

<div class="signatures" style="grid-template-columns: repeat(2, 1fr); max-width: 500px; margin-left: auto; margin-right: auto;">
    <div>
        <div class="sign-title">Pihak Pengantar / Supplier</div>
        <div class="sign-box">{{ $incoming->supplier?->name ?? '( ............................................ )' }}</div>
    </div>
    <div>
        <div class="sign-title">Petugas Gudang (Penerima)</div>
        <div class="sign-box">{{ $incoming->user->name }}</div>
    </div>
</div>
@endsection

