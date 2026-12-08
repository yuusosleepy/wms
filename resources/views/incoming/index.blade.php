@extends('layouts.app')
@section('title', 'Penerimaan Barang')
@section('page-title', 'Penerimaan Barang')
@section('breadcrumb', 'Transaksi / Penerimaan Barang')

@section('content')
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-arrow-circle-down"
                    style="color: var(--success); margin-right: 8px;"></i>Daftar Penerimaan Barang</span>
            <div style="display: flex; gap: 8px;">
                <a href="{{ route('incoming.export-excel', request()->query()) }}" class="btn btn-secondary btn-sm" title="Download Excel">
                    <i class="fas fa-file-excel" style="color: #10b981;"></i> Export Excel
                </a>
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('incoming.create') }}" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i> Catat Penerimaan
                    </a>
                @endif
            </div>
        </div>
        <div class="card-body">
            <form method="GET" class="search-bar">
                <div class="search-input-wrap">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" class="form-control" placeholder="Cari no transaksi..."
                        value="{{ request('search') }}">
                </div>
                <select name="supplier_id" class="form-select" style="width: auto; min-width: 160px;">
                    <option value="">Semua Supplier</option>
                    @foreach ($suppliers as $sup)
                        <option value="{{ $sup->id }}" {{ request('supplier_id') == $sup->id ? 'selected' : '' }}>
                            {{ $sup->name }}</option>
                    @endforeach
                </select>
                <select name="warehouse_id" class="form-select" style="width: auto; min-width: 160px;">
                    <option value="">Semua Gudang</option>
                    @foreach ($warehouses as $wh)
                        <option value="{{ $wh->id }}" {{ request('warehouse_id') == $wh->id ? 'selected' : '' }}>
                            {{ $wh->name }}</option>
                    @endforeach
                </select>
                <input type="date" name="date_from" class="form-control" style="width: auto;"
                    value="{{ request('date_from') }}" placeholder="Dari tanggal">
                <input type="date" name="date_to" class="form-control" style="width: auto;"
                    value="{{ request('date_to') }}" placeholder="Sampai tanggal">
                <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
                @if (request()->hasAny(['search', 'supplier_id', 'warehouse_id', 'date_from', 'date_to']))
                    <a href="{{ route('incoming.index') }}" class="btn btn-secondary btn-sm">Reset</a>
                @endif
            </form>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>No Transaksi</th>
                            <th>Tanggal</th>
                            <th>Gudang / Lokasi</th>
                            <th>Supplier</th>
                            <th>Total Qty</th>
                            <th>Petugas</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($incomings as $inc)
                            <tr>
                                <td>
                                    <a href="{{ route('incoming.show', $inc) }}"
                                        style="color: var(--primary-light); text-decoration: none; font-weight: 600; font-size: 13px;">
                                        {{ $inc->transaction_code }}
                                    </a>
                                </td>
                                <td style="font-size: 13px;">{{ $inc->date->format('d/m/Y') }}</td>
                                <td style="font-size: 13px;">
                                    @if($inc->warehouse)
                                        <span style="font-weight: 600; color: #a5b4fc;">{{ $inc->warehouse->name }}</span>
                                        @if($inc->rack)
                                            <span style="font-size: 11px; background: rgba(79,70,229,.15); color: #a5b4fc; padding: 1px 6px; border-radius: 4px; margin-left: 4px;">{{ $inc->rack->code }}</span>
                                        @endif
                                    @else
                                        <span style="color: var(--text-muted);">-</span>
                                    @endif
                                </td>
                                <td style="font-size: 13px;">{{ $inc->supplier?->name ?? '-' }}</td>
                                <td>
                                    <span
                                        style="font-weight: 700; color: var(--success);">+{{ $inc->details->sum('quantity') }}</span>
                                </td>
                                <td style="font-size: 13px;">{{ $inc->user->name }}</td>
                                <td>
                                    <div class="dropdown" data-fixed>
                                        <button type="button" class="btn btn-sm btn-secondary" data-dropdown aria-haspopup="true" aria-expanded="false">
                                            <i class="fas fa-ellipsis-v"></i> Aksi
                                        </button>
                                        <div class="dropdown-menu">
                                            <a href="{{ route('incoming.show', $inc) }}" class="dropdown-item"><i class="fas fa-eye"></i> Detail</a>
                                            <a href="{{ route('incoming.print', $inc) }}" target="_blank" class="dropdown-item"><i class="fas fa-file-invoice"></i> Cetak Bukti</a>
                                            @if (auth()->user()->isAdmin())
                                                <form action="{{ route('incoming.destroy', $inc) }}" method="POST" onsubmit="return confirm('Yakin hapus transaksi ini? Stok di gudang akan dikembalikan!')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="dropdown-item danger"><i class="fas fa-trash"></i> Hapus</button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">
                                    <div class="empty-state">
                                        <i class="fas fa-inbox"></i>
                                        <p>Belum ada transaksi penerimaan barang.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $incomings->links() }}
        </div>
    </div>
@endsection
