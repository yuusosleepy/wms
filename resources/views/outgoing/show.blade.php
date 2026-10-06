@extends('layouts.app')
@section('title', $outgoing->transaction_code)
@section('page-title', 'Detail Barang Keluar')
@section('breadcrumb', 'Transaksi / Barang Keluar / Detail')

@section('content')
<div class="card">
    <div class="card-header">
        <div>
            <span class="card-title"><i class="fas fa-file-invoice" style="color: var(--warning); margin-right: 8px;"></i>{{ $outgoing->transaction_code }}</span>
            <div style="font-size: 12px; color: var(--text-muted); margin-top: 4px;">{{ $outgoing->date->format('d F Y') }}</div>
        </div>
        <div style="display: flex; gap: 8px;">
            <button onclick="window.print()" class="btn btn-secondary btn-sm no-print"><i class="fas fa-print"></i> Print</button>
            <a href="{{ route('outgoing.index') }}" class="btn btn-secondary btn-sm no-print"><i class="fas fa-arrow-left"></i></a>
        </div>
    </div>
    <div class="card-body">
        <div class="grid-3" style="margin-bottom: 24px;">
            <div style="padding: 16px; background: rgba(0,0,0,.2); border-radius: 10px; border: 1px solid var(--border);">
                <div style="font-size: 11px; color: var(--text-muted); margin-bottom: 4px;">Tujuan</div>
                <div style="font-weight: 600;">{{ $outgoing->destination ?? '-' }}</div>
            </div>
            <div style="padding: 16px; background: rgba(0,0,0,.2); border-radius: 10px; border: 1px solid var(--border);">
                <div style="font-size: 11px; color: var(--text-muted); margin-bottom: 4px;">Penerima</div>
                <div style="font-weight: 600;">{{ $outgoing->receiver ?? '-' }}</div>
            </div>
            <div style="padding: 16px; background: rgba(0,0,0,.2); border-radius: 10px; border: 1px solid var(--border);">
                <div style="font-size: 11px; color: var(--text-muted); margin-bottom: 4px;">Petugas</div>
                <div style="font-weight: 600;">{{ $outgoing->user->name }}</div>
            </div>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr><th>#</th><th>Kode</th><th>Nama Barang</th><th>Kategori</th><th>Jumlah</th></tr>
                </thead>
                <tbody>
                    @foreach($outgoing->details as $i => $detail)
                    <tr>
                        <td style="color: var(--text-muted);">{{ $i + 1 }}</td>
                        <td><code style="background: rgba(79,70,229,.15); color: var(--primary-light); padding: 2px 6px; border-radius: 4px; font-size: 11px;">{{ $detail->product->code }}</code></td>
                        <td style="font-weight: 600;">{{ $detail->product->name }}</td>
                        <td style="font-size: 13px; color: var(--text-muted);">{{ $detail->product->category->name }}</td>
                        <td style="font-weight: 700; color: var(--warning);">-{{ $detail->quantity }} {{ $detail->product->unit }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr style="background: rgba(245,158,11,.08); border-top: 2px solid rgba(245,158,11,.3);">
                        <td colspan="4" style="font-weight: 700; text-align: right; padding: 14px 16px;">TOTAL KELUAR</td>
                        <td style="font-weight: 800; color: var(--warning);">-{{ $outgoing->details->sum('quantity') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
