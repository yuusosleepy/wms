@extends('layouts.app')
@section('title', $mutation->transaction_code)
@section('page-title', 'Detail Mutasi')
@section('breadcrumb', 'Transaksi / Mutasi / Detail')

@section('content')
<div style="max-width: 600px; margin: 0 auto;">
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-exchange-alt" style="color: var(--info); margin-right: 8px;"></i>{{ $mutation->transaction_code }}</span>
            <a href="{{ route('mutations.index') }}" class="btn btn-sm btn-secondary"><i class="fas fa-arrow-left"></i></a>
        </div>
        <div class="card-body">
            <table style="width: 100%;">
                <tr>
                    <td style="padding: 10px 0; color: var(--text-muted); font-size: 13px; width: 35%;">Barang</td>
                    <td><strong>{{ $mutation->product->name }}</strong></td>
                </tr>
                <tr>
                    <td style="padding: 10px 0; color: var(--text-muted); font-size: 13px;">Jumlah</td>
                    <td><strong style="color: var(--info);">{{ $mutation->quantity }} {{ $mutation->product->unit }}</strong></td>
                </tr>
                <tr>
                    <td style="padding: 10px 0; color: var(--text-muted); font-size: 13px;">Dari Lokasi</td>
                    <td><span style="background: rgba(0,0,0,.3); padding: 4px 10px; border-radius: 6px;">{{ $mutation->from_location }}</span></td>
                </tr>
                <tr>
                    <td style="padding: 10px 0; color: var(--text-muted); font-size: 13px;">Ke Lokasi</td>
                    <td><span style="background: rgba(79,70,229,.2); color: var(--primary-light); padding: 4px 10px; border-radius: 6px;">{{ $mutation->to_location }}</span></td>
                </tr>
                <tr>
                    <td style="padding: 10px 0; color: var(--text-muted); font-size: 13px;">Tanggal</td>
                    <td>{{ $mutation->date->format('d F Y') }}</td>
                </tr>
                <tr>
                    <td style="padding: 10px 0; color: var(--text-muted); font-size: 13px;">Petugas</td>
                    <td>{{ $mutation->user->name }}</td>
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
