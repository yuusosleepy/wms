@extends('layouts.app')
@section('title', $mutation->transaction_code)
@section('page-title', 'Detail Transfer Barang')
@section('breadcrumb', 'Transaksi / Transfer Barang / Detail')

@section('content')
<div style="max-width: 650px; margin: 0 auto;">
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-exchange-alt" style="color: var(--primary-light); margin-right: 8px;"></i>{{ $mutation->transaction_code }}</span>
            <div style="display: flex; gap: 8px;">
                <a href="{{ route('mutations.print', $mutation) }}" target="_blank" class="btn btn-primary btn-sm no-print">
                    <i class="fas fa-file-invoice"></i> Cetak Surat Jalan Transfer (PDF)
                </a>
                <a href="{{ route('mutations.index') }}" class="btn btn-sm btn-secondary no-print"><i class="fas fa-arrow-left"></i> Kembali</a>
            </div>
        </div>
        <div class="card-body">
            <div style="display: flex; align-items: center; justify-content: space-between; padding: 16px; background: rgba(79,70,229,.1); border-radius: 12px; margin-bottom: 20px;">
                <div>
                    <div style="font-size: 12px; color: var(--text-muted);">Barang yang Ditransfer</div>
                    <div style="font-size: 16px; font-weight: 700; margin-top: 2px;">{{ $mutation->product->name }}</div>
                    <div style="font-size: 12px; color: var(--text-muted); font-family: monospace;">{{ $mutation->product->code }}</div>
                </div>
                <div style="text-align: right;">
                    <div style="font-size: 12px; color: var(--text-muted);">Jumlah</div>
                    <div style="font-size: 22px; font-weight: 800; color: #a5b4fc;">{{ $mutation->quantity }} <span style="font-size: 14px; font-weight: 500;">{{ $mutation->product->unit }}</span></div>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px;">
                <div style="padding: 16px; background: rgba(239,68,68,.06); border: 1px solid rgba(239,68,68,.2); border-radius: 10px;">
                    <div style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: #f87171; margin-bottom: 6px;">Dari Lokasi Asal</div>
                    <div style="font-size: 14px; font-weight: 700;">{{ $mutation->fromWarehouse?->name ?? $mutation->from_location }}</div>
                    <div style="font-size: 12px; color: var(--text-muted); margin-top: 2px;">{{ $mutation->fromRack?->name ?? '' }} {{ $mutation->fromRack ? "({$mutation->fromRack->code})" : '' }}</div>
                </div>
                <div style="padding: 16px; background: rgba(16,185,129,.06); border: 1px solid rgba(16,185,129,.2); border-radius: 10px;">
                    <div style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: #34d399; margin-bottom: 6px;">Ke Lokasi Tujuan</div>
                    <div style="font-size: 14px; font-weight: 700;">{{ $mutation->toWarehouse?->name ?? $mutation->to_location }}</div>
                    <div style="font-size: 12px; color: var(--text-muted); margin-top: 2px;">{{ $mutation->toRack?->name ?? '' }} {{ $mutation->toRack ? "({$mutation->toRack->code})" : '' }}</div>
                </div>
            </div>

            <table style="width: 100%;">
                <tr>
                    <td style="padding: 10px 0; color: var(--text-muted); font-size: 13px; width: 35%;">Tanggal</td>
                    <td style="font-weight: 600;">{{ $mutation->date->format('d F Y') }}</td>
                </tr>
                <tr>
                    <td style="padding: 10px 0; color: var(--text-muted); font-size: 13px;">Petugas</td>
                    <td style="font-weight: 600;">{{ $mutation->user->name }}</td>
                </tr>
                <tr>
                    <td style="padding: 10px 0; color: var(--text-muted); font-size: 13px;">Keterangan</td>
                    <td>{{ $mutation->description ?? '-' }}</td>
                </tr>
            </table>
        </div>
    </div>
</div>
@endsection
