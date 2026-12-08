@extends('prints.layout')

@section('title', 'Surat Jalan Penjualan - ' . $outgoing->transaction_code)
@section('doc-title', 'SURAT JALAN & FAKTUR')
@section('doc-number', $outgoing->transaction_code)

@section('content')
<div class="meta-grid">
    <div>
        <div class="meta-row">
            <span class="meta-label">Customer / Pembeli:</span>
            <span class="meta-val" style="font-size: 14px; color: #4f46e5;">{{ $outgoing->receiver ?? '-' }}</span>
        </div>
        <div class="meta-row">
            <span class="meta-label">Alamat Pengiriman:</span>
            <span class="meta-val">{{ $outgoing->destination ?? '-' }}</span>
        </div>
        <div class="meta-row">
            <span class="meta-label">Catatan:</span>
            <span class="meta-val">{{ $outgoing->description ?? '-' }}</span>
        </div>
    </div>
    <div>
        <div class="meta-row">
            <span class="meta-label">Tanggal Transaksi:</span>
            <span class="meta-val">{{ $outgoing->date->format('d F Y') }}</span>
        </div>
        <div class="meta-row">
            <span class="meta-label">Petugas Kasir/Admin:</span>
            <span class="meta-val">{{ $outgoing->user->name }}</span>
        </div>
        <div class="meta-row">
            <span class="meta-label">Status:</span>
            <span class="meta-val" style="color: #10b981;">SELESAI (TERKONFIRMASI)</span>
        </div>
    </div>
</div>

<table class="doc-table">
    <thead>
        <tr>
            <th style="width: 30px;">#</th>
            <th>Kode Barang</th>
            <th>Nama Barang</th>
            <th>Gudang & Rak Asal</th>
            <th style="text-align: right;">Jumlah</th>
            <th style="text-align: right;">Harga Jual</th>
            <th style="text-align: right;">Subtotal</th>
        </tr>
    </thead>
    <tbody>
        @php $grandTotal = 0; @endphp
        @foreach($outgoing->details as $i => $item)
        @php
            $subtotal = $item->quantity * ($item->sell_price ?? 0);
            $grandTotal += $subtotal;
        @endphp
        <tr>
            <td>{{ $i + 1 }}</td>
            <td style="font-family: monospace;">{{ $item->product->code }}</td>
            <td style="font-weight: 600;">{{ $item->product->name }}</td>
            <td>
                {{ $item->warehouse->name ?? '-' }}
                @if($item->rack)
                    / {{ $item->rack->code }}
                @endif
            </td>
            <td style="text-align: right; font-weight: 700;">{{ number_format($item->quantity) }} {{ $item->product->unit }}</td>
            <td style="text-align: right;">Rp {{ number_format($item->sell_price ?? 0, 0, ',', '.') }}</td>
            <td style="text-align: right; font-weight: 600;">Rp {{ number_format($subtotal, 0, ',', '.') }}</td>
        </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <td colspan="4" style="text-align: right;">TOTAL BARANG & NILAI:</td>
            <td style="text-align: right; color: #4f46e5;">{{ number_format($outgoing->details->sum('quantity')) }} unit</td>
            <td></td>
            <td style="text-align: right; font-size: 14px; color: #4f46e5;">Rp {{ number_format($grandTotal, 0, ',', '.') }}</td>
        </tr>
    </tfoot>
</table>

<div class="signatures">
    <div>
        <div class="sign-title">Petugas Gudang (Pengirim)</div>
        <div class="sign-box">{{ $outgoing->user->name }}</div>
    </div>
    <div>
        <div class="sign-title">Sopir / Kurir Pengantar</div>
        <div class="sign-box">( ............................................ )</div>
    </div>
    <div>
        <div class="sign-title">Customer (Penerima)</div>
        <div class="sign-box">{{ $outgoing->receiver ?? '( ............................................ )' }}</div>
    </div>
</div>
@endsection

