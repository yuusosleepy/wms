@extends('layouts.app')
@section('title', 'Laporan Penjualan')
@section('page-title', 'Laporan Penjualan')
@section('breadcrumb', 'Laporan / Penjualan')

@section('content')
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-file-export" style="color: var(--primary-light); margin-right: 8px;"></i>Laporan Penjualan Barang</span>
        <div class="no-print" style="display: flex; gap: 8px;">
            <a href="{{ route('reports.outgoing.export-excel', request()->query()) }}" class="btn btn-secondary btn-sm" title="Download Excel (.xlsx)">
                <i class="fas fa-file-excel" style="color: #10b981;"></i> Export Excel
            </a>
            <button onclick="window.print()" class="btn btn-secondary btn-sm"><i class="fas fa-print"></i> Print</button>
        </div>
    </div>
    <div class="card-body">
        <form method="GET" class="search-bar no-print">
            <input type="date" name="date_from" class="form-control" style="width: auto;" value="{{ request('date_from') }}">
            <input type="date" name="date_to" class="form-control" style="width: auto;" value="{{ request('date_to') }}">
            <select name="warehouse_id" class="form-select" style="width: auto; min-width: 160px;">
                <option value="">Semua Gudang</option>
                @foreach($warehouses as $wh)
                    <option value="{{ $wh->id }}" {{ request('warehouse_id') == $wh->id ? 'selected' : '' }}>{{ $wh->name }}</option>
                @endforeach
            </select>
            <select name="customer_id" class="form-select" style="width: auto; min-width: 160px;">
                <option value="">Semua Customer</option>
                @foreach($customers as $cust)
                    <option value="{{ $cust->id }}" {{ request('customer_id') == $cust->id ? 'selected' : '' }}>{{ $cust->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
            @if(request()->hasAny(['date_from','date_to','warehouse_id','customer_id']))
                <a href="{{ route('reports.outgoing') }}" class="btn btn-secondary btn-sm">Reset</a>
            @endif
        </form>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px;">
            <div style="padding: 16px; background: rgba(79,70,229,.1); border: 1px solid rgba(79,70,229,.25); border-radius: 12px;">
                <div style="font-size: 11px; color: var(--text-muted); margin-bottom: 4px;">Total Unit Terjual</div>
                <div style="font-size: 24px; font-weight: 800; color: #a5b4fc;">{{ number_format($totalQty) }}</div>
            </div>
            <div style="padding: 16px; background: rgba(16,185,129,.1); border: 1px solid rgba(16,185,129,.25); border-radius: 12px;">
                <div style="font-size: 11px; color: var(--text-muted); margin-bottom: 4px;">Total Omset Penjualan</div>
                <div style="font-size: 24px; font-weight: 800; color: #34d399;">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</div>
            </div>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>No Transaksi</th>
                        <th>Tanggal</th>
                        <th>Customer</th>
                        <th>Gudang &amp; Rak Asal</th>
                        <th>Barang</th>
                        <th>Qty</th>
                        <th>Harga Jual</th>
                        <th>Subtotal</th>
                        <th>Petugas</th>
                    </tr>
                </thead>
                <tbody>
                    @php $no = 1; $filterWh = request('warehouse_id'); @endphp
                    @forelse($outgoings as $out)
                        @foreach($out->details as $detail)
                        @if(!$filterWh || $detail->warehouse_id == $filterWh)
                        @php $sub = $detail->quantity * ($detail->sell_price ?? 0); @endphp
                        <tr>
                            <td style="font-size: 12px; color: var(--text-muted);">{{ $no++ }}</td>
                            <td style="font-size: 12px; color: var(--primary-light); font-weight: 600;">{{ $out->transaction_code }}</td>
                            <td style="font-size: 12px;">{{ $out->date->format('d/m/Y') }}</td>
                            <td style="font-size: 12px; font-weight: 600;">{{ $out->receiver ?? $out->customer?->name ?? '-' }}</td>
                            <td style="font-size: 12px;">
                                <span style="font-weight: 600; color: #a5b4fc;">{{ $detail->warehouse?->name ?? '-' }}</span>
                                @if($detail->rack)
                                    / <span style="font-size: 11px;">{{ $detail->rack->code }}</span>
                                @endif
                            </td>
                            <td style="font-weight: 600; font-size: 13px;">{{ $detail->product->name }}</td>
                            <td style="font-weight: 700; color: #a5b4fc;">{{ $detail->quantity }} {{ $detail->product->unit }}</td>
                            <td style="font-size: 12px;">Rp {{ number_format($detail->sell_price ?? 0, 0, ',', '.') }}</td>
                            <td style="font-weight: 700; color: #34d399;">Rp {{ number_format($sub, 0, ',', '.') }}</td>
                            <td style="font-size: 12px;">{{ $out->user->name }}</td>
                        </tr>
                        @endif
                        @endforeach
                    @empty
                    <tr><td colspan="10"><div class="empty-state"><i class="fas fa-inbox"></i><p>Tidak ada data penjualan.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
