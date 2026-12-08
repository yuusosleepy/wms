@extends('layouts.app')
@section('title', 'Laporan Stock Opname')
@section('page-title', 'Laporan Stock Opname')
@section('breadcrumb', 'Laporan / Stock Opname')

@section('content')
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-file-invoice" style="color: var(--primary-light); margin-right: 8px;"></i>Laporan Stock Opname</span>
        <div class="no-print" style="display: flex; gap: 8px;">
            <a href="{{ route('reports.opname.export-excel', request()->query()) }}" class="btn btn-secondary btn-sm" title="Download Excel (.xlsx)">
                <i class="fas fa-file-excel" style="color: #10b981;"></i> Export Excel
            </a>
            <button onclick="window.print()" class="btn btn-secondary btn-sm"><i class="fas fa-print"></i> Print</button>
        </div>
    </div>
    <div class="card-body">
        <form method="GET" class="search-bar no-print">
            <select name="warehouse_id" class="form-select" style="width: auto; min-width: 170px;">
                <option value="">Semua Gudang</option>
                @foreach($warehouses as $wh)
                    <option value="{{ $wh->id }}" {{ request('warehouse_id') == $wh->id ? 'selected' : '' }}>{{ $wh->name }}</option>
                @endforeach
            </select>
            <input type="date" name="date_from" class="form-control" style="width: auto;" value="{{ request('date_from') }}">
            <input type="date" name="date_to" class="form-control" style="width: auto;" value="{{ request('date_to') }}">
            <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
            @if(request()->hasAny(['warehouse_id','date_from','date_to']))
                <a href="{{ route('reports.opname') }}" class="btn btn-secondary btn-sm">Reset</a>
            @endif
        </form>

        @forelse($opnames as $opname)
        <div style="margin-bottom: 28px;">
            <div style="padding: 12px 16px; background: rgba(79,70,229,.1); border: 1px solid rgba(79,70,229,.2); border-radius: 10px; margin-bottom: 12px; display: flex; align-items: center; justify-content: space-between;">
                <div>
                    <span style="font-weight: 700; color: var(--primary-light);">{{ $opname->opname_code }}</span>
                    <span style="margin-left: 12px; font-size: 13px; color: var(--text-muted);">{{ $opname->date->format('d F Y') }}</span>
                    @if($opname->warehouse)
                        <span style="margin-left: 10px; font-size: 12px; background: rgba(79,70,229,.2); color: #a5b4fc; padding: 2px 8px; border-radius: 6px;">
                            {{ $opname->warehouse->name }} {{ $opname->rack ? "/ {$opname->rack->code}" : '' }}
                        </span>
                    @endif
                </div>
                <span style="font-size: 13px; color: var(--text-muted);">Petugas: {{ $opname->user->name }}</span>
            </div>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nama Barang</th>
                            <th>Stok Sistem</th>
                            <th>Stok Fisik</th>
                            <th>Selisih</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($opname->details as $i => $detail)
                        @php $diff = $detail->physical_stock - $detail->system_stock; @endphp
                        <tr>
                            <td style="font-size: 12px; color: var(--text-muted);">{{ $i + 1 }}</td>
                            <td style="font-weight: 600;">{{ $detail->product->name }}</td>
                            <td>{{ $detail->system_stock }}</td>
                            <td>{{ $detail->physical_stock }}</td>
                            <td style="font-weight: 700; color: {{ $diff == 0 ? 'var(--text-muted)' : ($diff > 0 ? 'var(--success)' : 'var(--danger)') }}">
                                {{ $diff > 0 ? '+' : '' }}{{ $diff }}
                            </td>
                            <td style="font-size: 12px; color: var(--text-muted);">{{ $detail->notes ?? '-' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @empty
        <div class="empty-state"><i class="fas fa-clipboard-list"></i><p>Tidak ada data opname.</p></div>
        @endforelse
    </div>
</div>
@endsection
