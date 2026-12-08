@extends('layouts.app')
@section('title', $outgoing->transaction_code)
@section('page-title', 'Detail Penjualan')
@section('breadcrumb', 'Transaksi / Penjualan / Detail')

@section('content')
<div class="card">
    <div class="card-header">
        <div>
            <span class="card-title"><i class="fas fa-file-invoice-dollar" style="color: var(--primary-light); margin-right: 8px;"></i>{{ $outgoing->transaction_code }}</span>
            <div style="font-size: 12px; color: var(--text-muted); margin-top: 4px;">{{ $outgoing->date->format('d F Y') }}</div>
        </div>
        <div style="display: flex; gap: 8px;">
            <a href="{{ route('outgoing.print', $outgoing) }}" target="_blank" class="btn btn-primary btn-sm no-print">
                <i class="fas fa-file-invoice"></i> Cetak Surat Jalan / Faktur (PDF)
            </a>
            <a href="{{ route('outgoing.index') }}" class="btn btn-secondary btn-sm no-print"><i class="fas fa-arrow-left"></i> Kembali</a>
        </div>
    </div>
    <div class="card-body">
        <div class="grid-3" style="margin-bottom: 24px;">
            <div style="padding: 16px; background: rgba(0,0,0,.2); border-radius: 10px; border: 1px solid var(--border);">
                <div style="font-size: 11px; color: var(--text-muted); margin-bottom: 4px;">Customer / Pembeli</div>
                <div style="font-weight: 700; font-size: 15px;">{{ $outgoing->receiver ?? '-' }}</div>
            </div>
            <div style="padding: 16px; background: rgba(0,0,0,.2); border-radius: 10px; border: 1px solid var(--border);">
                <div style="font-size: 11px; color: var(--text-muted); margin-bottom: 4px;">Alamat / Tujuan Pengiriman</div>
                <div style="font-weight: 600;">{{ $outgoing->destination ?? '-' }}</div>
            </div>
            <div style="padding: 16px; background: rgba(0,0,0,.2); border-radius: 10px; border: 1px solid var(--border);">
                <div style="font-size: 11px; color: var(--text-muted); margin-bottom: 4px;">Petugas Kasir / Admin</div>
                <div style="font-weight: 600;">{{ $outgoing->user->name }}</div>
            </div>
        </div>

        @if($outgoing->description)
        <div style="margin-bottom: 20px; padding: 12px 16px; background: rgba(0,0,0,.15); border-radius: 8px; font-size: 13px;">
            <span style="color: var(--text-muted);">Catatan: </span>{{ $outgoing->description }}
        </div>
        @endif

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th>Gudang & Rak Asal</th>
                        <th>Jumlah</th>
                        <th>Harga Jual</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @php $grandTotal = 0; @endphp
                    @foreach($outgoing->details as $i => $detail)
                    @php
                        $subtotal = $detail->quantity * ($detail->sell_price ?? 0);
                        $grandTotal += $subtotal;
                    @endphp
                    <tr>
                        <td style="color: var(--text-muted);">{{ $i + 1 }}</td>
                        <td><code style="background: rgba(79,70,229,.15); color: var(--primary-light); padding: 2px 6px; border-radius: 4px; font-size: 11px;">{{ $detail->product->code }}</code></td>
                        <td style="font-weight: 600;">{{ $detail->product->name }}</td>
                        <td style="font-size: 13px;">
                            @if($detail->warehouse)
                                <span style="font-weight: 600; color: #a5b4fc;">{{ $detail->warehouse->name }}</span>
                                @if($detail->rack)
                                    / <span style="font-size: 11px; background: rgba(79,70,229,.15); padding: 1px 5px; border-radius: 4px;">{{ $detail->rack->code }}</span>
                                @endif
                            @else
                                <span style="color: var(--text-muted);">-</span>
                            @endif
                        </td>
                        <td style="font-weight: 700; color: #a5b4fc;">{{ $detail->quantity }} {{ $detail->product->unit }}</td>
                        <td>Rp {{ number_format($detail->sell_price ?? 0, 0, ',', '.') }}</td>
                        <td style="font-weight: 700; color: var(--primary-light);">Rp {{ number_format($subtotal, 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr style="background: rgba(79,70,229,.1); border-top: 2px solid rgba(79,70,229,.3);">
                        <td colspan="4" style="font-weight: 700; text-align: right; padding: 14px 16px;">TOTAL PENJUALAN</td>
                        <td style="font-weight: 800; color: #a5b4fc;">{{ $outgoing->details->sum('quantity') }}</td>
                        <td></td>
                        <td style="font-weight: 800; font-size: 16px; color: #a5b4fc;">Rp {{ number_format($grandTotal, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
