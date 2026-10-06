@extends('layouts.app')
@section('title', 'Laporan Barang Keluar')
@section('page-title', 'Laporan Barang Keluar')
@section('breadcrumb', 'Laporan / Barang Keluar')

@section('content')
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-file-export" style="color: var(--warning); margin-right: 8px;"></i>Laporan Barang Keluar</span>
        <button onclick="window.print()" class="btn btn-secondary btn-sm no-print"><i class="fas fa-print"></i> Print</button>
    </div>
    <div class="card-body">
        <form method="GET" class="search-bar no-print">
            <input type="date" name="date_from" class="form-control" style="width: auto;" value="{{ request('date_from') }}">
            <input type="date" name="date_to" class="form-control" style="width: auto;" value="{{ request('date_to') }}">
            <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
            @if(request()->hasAny(['date_from','date_to']))
                <a href="{{ route('reports.outgoing') }}" class="btn btn-secondary btn-sm">Reset</a>
            @endif
        </form>

        <div style="padding: 16px; background: rgba(245,158,11,.1); border: 1px solid rgba(245,158,11,.2); border-radius: 12px; margin-bottom: 20px; display: inline-block;">
            <div style="font-size: 11px; color: var(--text-muted); margin-bottom: 4px;">Total Qty Keluar</div>
            <div style="font-size: 24px; font-weight: 800; color: var(--warning);">{{ number_format($totalQty) }}</div>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>No Transaksi</th>
                        <th>Tanggal</th>
                        <th>Tujuan</th>
                        <th>Penerima</th>
                        <th>Barang</th>
                        <th>Qty</th>
                        <th>Petugas</th>
                    </tr>
                </thead>
                <tbody>
                    @php $no = 1; @endphp
                    @forelse($outgoings as $out)
                        @foreach($out->details as $detail)
                        <tr>
                            <td style="font-size: 12px; color: var(--text-muted);">{{ $no++ }}</td>
                            <td style="font-size: 12px; color: var(--primary-light);">{{ $out->transaction_code }}</td>
                            <td style="font-size: 12px;">{{ $out->date->format('d/m/Y') }}</td>
                            <td style="font-size: 12px;">{{ $out->destination ?? '-' }}</td>
                            <td style="font-size: 12px;">{{ $out->receiver ?? '-' }}</td>
                            <td style="font-weight: 600; font-size: 13px;">{{ $detail->product->name }}</td>
                            <td style="font-weight: 700; color: var(--warning);">-{{ $detail->quantity }}</td>
                            <td style="font-size: 12px;">{{ $out->user->name }}</td>
                        </tr>
                        @endforeach
                    @empty
                    <tr><td colspan="8"><div class="empty-state"><i class="fas fa-inbox"></i><p>Tidak ada data.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
