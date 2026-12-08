@extends('layouts.app')
@section('title', 'Laporan Penerimaan Barang')
@section('page-title', 'Laporan Penerimaan Barang')
@section('breadcrumb', 'Laporan / Penerimaan Barang')

@section('content')
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-file-import" style="color: var(--success); margin-right: 8px;"></i>Laporan Penerimaan Barang</span>
        <div class="no-print" style="display: flex; gap: 8px;">
            <a href="{{ route('reports.incoming.export-excel', request()->query()) }}" class="btn btn-secondary btn-sm" title="Download Excel (.xlsx)">
                <i class="fas fa-file-excel" style="color: #10b981;"></i> Export Excel
            </a>
            <button onclick="window.print()" class="btn btn-secondary btn-sm"><i class="fas fa-print"></i> Print</button>
        </div>
    </div>
    <div class="card-body">
        <form method="GET" class="search-bar no-print">
            <input type="date" name="date_from" class="form-control" style="width: auto;" value="{{ request('date_from') }}" placeholder="Dari tanggal">
            <input type="date" name="date_to" class="form-control" style="width: auto;" value="{{ request('date_to') }}" placeholder="Sampai tanggal">
            <select name="warehouse_id" class="form-select" style="width: auto; min-width: 160px;">
                <option value="">Semua Gudang</option>
                @foreach($warehouses as $wh)
                    <option value="{{ $wh->id }}" {{ request('warehouse_id') == $wh->id ? 'selected' : '' }}>{{ $wh->name }}</option>
                @endforeach
            </select>
            <select name="supplier_id" class="form-select" style="width: auto; min-width: 160px;">
                <option value="">Semua Supplier</option>
                @foreach($suppliers as $sup)
                    <option value="{{ $sup->id }}" {{ request('supplier_id') == $sup->id ? 'selected' : '' }}>{{ $sup->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
            @if(request()->hasAny(['date_from','date_to','supplier_id','warehouse_id']))
                <a href="{{ route('reports.incoming') }}" class="btn btn-secondary btn-sm">Reset</a>
            @endif
        </form>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px;">
            <div style="padding: 16px; background: rgba(16,185,129,.1); border: 1px solid rgba(16,185,129,.2); border-radius: 12px;">
                <div style="font-size: 11px; color: var(--text-muted); margin-bottom: 4px;">Total Qty Diterima</div>
                <div style="font-size: 24px; font-weight: 800; color: var(--success);">{{ number_format($totalQty) }}</div>
            </div>
            <div style="padding: 16px; background: rgba(245,158,11,.1); border: 1px solid rgba(245,158,11,.2); border-radius: 12px;">
                <div style="font-size: 11px; color: var(--text-muted); margin-bottom: 4px;">Total Nilai Pembelian</div>
                <div style="font-size: 24px; font-weight: 800; color: var(--warning);">Rp {{ number_format($totalValue, 0, ',', '.') }}</div>
            </div>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>No Transaksi</th>
                        <th>Tanggal</th>
                        <th>Gudang &amp; Rak</th>
                        <th>Supplier</th>
                        <th>Barang</th>
                        <th>Qty</th>
                        <th>Harga Beli</th>
                        <th>Subtotal</th>
                        <th>Petugas</th>
                    </tr>
                </thead>
                <tbody>
                    @php $no = 1; @endphp
                    @forelse($incomings as $inc)
                        @foreach($inc->details as $detail)
                        <tr>
                            <td style="font-size: 12px; color: var(--text-muted);">{{ $no++ }}</td>
                            <td style="font-size: 12px; color: var(--primary-light); font-weight: 600;">{{ $inc->transaction_code }}</td>
                            <td style="font-size: 12px;">{{ $inc->date->format('d/m/Y') }}</td>
                            <td style="font-size: 12px;">
                                <span style="font-weight: 600; color: #a5b4fc;">{{ $inc->warehouse?->name ?? '-' }}</span>
                                @if($inc->rack)
                                    / <span style="font-size: 11px;">{{ $inc->rack->code }}</span>
                                @endif
                            </td>
                            <td style="font-size: 12px;">{{ $inc->supplier?->name ?? '-' }}</td>
                            <td style="font-weight: 600; font-size: 13px;">{{ $detail->product->name }}</td>
                            <td style="font-weight: 700; color: var(--success);">+{{ $detail->quantity }}</td>
                            <td style="font-size: 12px;">Rp {{ number_format($detail->price, 0, ',', '.') }}</td>
                            <td style="font-weight: 600;">Rp {{ number_format($detail->quantity * $detail->price, 0, ',', '.') }}</td>
                            <td style="font-size: 12px;">{{ $inc->user->name }}</td>
                        </tr>
                        @endforeach
                    @empty
                    <tr><td colspan="10"><div class="empty-state"><i class="fas fa-inbox"></i><p>Tidak ada data penerimaan.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
