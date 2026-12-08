@extends('layouts.app')
@section('title', $incoming->transaction_code)
@section('page-title', 'Detail Penerimaan Barang')
@section('breadcrumb', 'Transaksi / Penerimaan Barang / Detail')

@section('content')
<div class="card">
    <div class="card-header">
        <div>
            <span class="card-title"><i class="fas fa-file-invoice" style="color: var(--success); margin-right: 8px;"></i>{{ $incoming->transaction_code }}</span>
            <div style="font-size: 12px; color: var(--text-muted); margin-top: 4px;">{{ $incoming->date->format('d F Y') }}</div>
        </div>
        <div style="display: flex; gap: 8px;">
            <a href="{{ route('incoming.print', $incoming) }}" target="_blank" class="btn btn-primary btn-sm no-print">
                <i class="fas fa-file-invoice"></i> Cetak Bukti Penerimaan (PDF)
            </a>
            <a href="{{ route('incoming.index') }}" class="btn btn-secondary btn-sm no-print"><i class="fas fa-arrow-left"></i> Kembali</a>
        </div>
    </div>
    <div class="card-body">
        <div class="grid-3" style="margin-bottom: 24px;">
            <div style="padding: 16px; background: rgba(0,0,0,.2); border-radius: 10px; border: 1px solid var(--border);">
                <div style="font-size: 11px; color: var(--text-muted); margin-bottom: 4px;">Gudang & Rak Tujuan</div>
                <div style="font-weight: 600; color: #a5b4fc;">
                    {{ $incoming->warehouse?->name ?? '-' }}
                    @if($incoming->rack)
                        / <span style="font-size: 12px; background: rgba(79,70,229,.15); padding: 2px 6px; border-radius: 4px;">{{ $incoming->rack->name }} ({{ $incoming->rack->code }})</span>
                    @endif
                </div>
            </div>
            <div style="padding: 16px; background: rgba(0,0,0,.2); border-radius: 10px; border: 1px solid var(--border);">
                <div style="font-size: 11px; color: var(--text-muted); margin-bottom: 4px;">Supplier</div>
                <div style="font-weight: 600;">{{ $incoming->supplier?->name ?? '-' }}</div>
            </div>
            <div style="padding: 16px; background: rgba(0,0,0,.2); border-radius: 10px; border: 1px solid var(--border);">
                <div style="font-size: 11px; color: var(--text-muted); margin-bottom: 4px;">Petugas</div>
                <div style="font-weight: 600;">{{ $incoming->user->name }}</div>
            </div>
        </div>

        @if($incoming->description)
        <div style="margin-bottom: 20px; padding: 12px 16px; background: rgba(0,0,0,.15); border-radius: 8px; font-size: 13px;">
            <span style="color: var(--text-muted);">Keterangan: </span>{{ $incoming->description }}
        </div>
        @endif

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th>Jumlah</th>
                        <th>Harga Satuan</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($incoming->details as $i => $detail)
                    <tr>
                        <td style="color: var(--text-muted); font-size: 12px;">{{ $i + 1 }}</td>
                        <td><code style="background: rgba(79,70,229,.15); color: var(--primary-light); padding: 2px 6px; border-radius: 4px; font-size: 11px;">{{ $detail->product->code }}</code></td>
                        <td style="font-weight: 600;">{{ $detail->product->name }}</td>
                        <td style="font-size: 13px; color: var(--text-muted);">{{ $detail->product->category->name }}</td>
                        <td style="font-weight: 700; color: var(--success);">+{{ $detail->quantity }} {{ $detail->product->unit }}</td>
                        <td>Rp {{ number_format($detail->price, 0, ',', '.') }}</td>
                        <td style="font-weight: 700;">Rp {{ number_format($detail->quantity * $detail->price, 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr style="background: rgba(16,185,129,.08); border-top: 2px solid rgba(16,185,129,.3);">
                        <td colspan="4" style="font-weight: 700; text-align: right; padding: 14px 16px;">TOTAL</td>
                        <td style="font-weight: 800; color: var(--success);">+{{ $incoming->details->sum('quantity') }}</td>
                        <td></td>
                        <td style="font-weight: 800; font-size: 15px;">Rp {{ number_format($incoming->details->sum(fn($d) => $d->quantity * $d->price), 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
