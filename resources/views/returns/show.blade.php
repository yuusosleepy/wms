@extends('layouts.app')
@section('title', $productReturn->return_code)
@section('page-title', 'Detail Retur Barang')
@section('breadcrumb', 'Transaksi / Retur Barang / Detail')

@section('content')
<div class="card">
    <div class="card-header">
        <div>
            <span class="card-title"><i class="fas fa-undo-alt" style="color: var(--warning); margin-right: 8px;"></i>{{ $productReturn->return_code }}</span>
            <div style="font-size: 12px; color: var(--text-muted); margin-top: 4px;">{{ $productReturn->date->format('d F Y') }}</div>
        </div>
        <div style="display: flex; gap: 8px;">
            <a href="{{ route('returns.print', $productReturn) }}" target="_blank" class="btn btn-primary btn-sm no-print">
                <i class="fas fa-file-invoice"></i> Cetak Bukti Retur (PDF)
            </a>
            <a href="{{ route('returns.index') }}" class="btn btn-secondary btn-sm no-print"><i class="fas fa-arrow-left"></i> Kembali</a>
        </div>
    </div>
    <div class="card-body">
        <div class="grid-3" style="margin-bottom: 24px;">
            <div style="padding: 16px; background: rgba(0,0,0,.2); border-radius: 10px; border: 1px solid var(--border);">
                <div style="font-size: 11px; color: var(--text-muted); margin-bottom: 4px;">Jenis Retur</div>
                <div>
                    @if($productReturn->type === 'sales_return')
                        <span class="badge badge-aman">Retur Penjualan (Stok Masuk +)</span>
                    @else
                        <span class="badge badge-habis">Retur Supplier (Stok Keluar -)</span>
                    @endif
                </div>
            </div>
            <div style="padding: 16px; background: rgba(0,0,0,.2); border-radius: 10px; border: 1px solid var(--border);">
                <div style="font-size: 11px; color: var(--text-muted); margin-bottom: 4px;">Gudang & Rak</div>
                <div style="font-weight: 600; color: #a5b4fc;">
                    {{ $productReturn->warehouse?->name ?? '-' }} / {{ $productReturn->rack?->code ?? '-' }}
                </div>
            </div>
            <div style="padding: 16px; background: rgba(0,0,0,.2); border-radius: 10px; border: 1px solid var(--border);">
                <div style="font-size: 11px; color: var(--text-muted); margin-bottom: 4px;">Pihak Terkait & Petugas</div>
                <div style="font-weight: 600;">{{ $productReturn->party_name ?? $productReturn->customer?->name ?? $productReturn->supplier?->name ?? '-' }}</div>
                <div style="font-size: 12px; color: var(--text-muted); margin-top: 2px;">Petugas: {{ $productReturn->user->name }}</div>
            </div>
        </div>

        @if($productReturn->description)
        <div style="margin-bottom: 20px; padding: 12px 16px; background: rgba(0,0,0,.15); border-radius: 8px; font-size: 13px;">
            <span style="color: var(--text-muted);">Alasan Retur: </span>{{ $productReturn->description }}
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
                        <th>Catatan Item</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($productReturn->details as $i => $detail)
                    <tr>
                        <td style="color: var(--text-muted); font-size: 12px;">{{ $i + 1 }}</td>
                        <td><code style="background: rgba(79,70,229,.15); color: var(--primary-light); padding: 2px 6px; border-radius: 4px; font-size: 11px;">{{ $detail->product->code }}</code></td>
                        <td style="font-weight: 600;">{{ $detail->product->name }}</td>
                        <td style="font-size: 13px; color: var(--text-muted);">{{ $detail->product->category->name ?? '-' }}</td>
                        <td style="font-weight: 700; color: {{ $productReturn->type === 'sales_return' ? 'var(--success)' : 'var(--danger)' }};">
                            {{ $productReturn->type === 'sales_return' ? '+' : '-' }}{{ $detail->quantity }} {{ $detail->product->unit }}
                        </td>
                        <td style="font-size: 13px; color: var(--text-muted);">{{ $detail->notes ?? '-' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
