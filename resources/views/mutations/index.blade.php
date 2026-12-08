@extends('layouts.app')
@section('title', 'Transfer Barang')
@section('page-title', 'Transfer Barang')
@section('breadcrumb', 'Transaksi / Transfer Barang')

@section('content')
    <div class="card">
        <div class="card-header">
            <span class="card-title">
                <i class="fas fa-exchange-alt" style="color: var(--primary-light); margin-right: 8px;"></i>
                Daftar Transfer Barang Antar Gudang / Rak
            </span>

            <div style="display: flex; gap: 8px;">
                <a href="{{ route('mutations.export-excel', request()->query()) }}" class="btn btn-secondary btn-sm" title="Download Excel">
                    <i class="fas fa-file-excel" style="color: #10b981;"></i> Export Excel
                </a>
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('mutations.create') }}" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i> Catat Transfer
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

                <select name="warehouse_id" class="form-select" style="width: auto; min-width: 170px;">
                    <option value="">Semua Gudang</option>
                    @foreach ($warehouses as $wh)
                        <option value="{{ $wh->id }}" {{ request('warehouse_id') == $wh->id ? 'selected' : '' }}>
                            {{ $wh->name }}
                        </option>
                    @endforeach
                </select>

                <input type="date" name="date_from" class="form-control" style="width: auto;"
                    value="{{ request('date_from') }}">

                <input type="date" name="date_to" class="form-control" style="width: auto;"
                    value="{{ request('date_to') }}">

                <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
                @if (request()->hasAny(['search', 'warehouse_id', 'date_from', 'date_to']))
                    <a href="{{ route('mutations.index') }}" class="btn btn-secondary btn-sm">Reset</a>
                @endif
            </form>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>No Transaksi</th>
                            <th>Barang</th>
                            <th>Qty</th>
                            <th>Dari Lokasi</th>
                            <th>Ke Lokasi</th>
                            <th>Tanggal</th>
                            <th>Petugas</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($mutations as $mut)
                            <tr>
                                <td>
                                    <a href="{{ route('mutations.show', $mut) }}"
                                        style="color: var(--primary-light); text-decoration: none; font-size: 13px; font-weight: 600;">
                                        {{ $mut->transaction_code }}
                                    </a>
                                </td>

                                <td style="font-weight: 600; font-size: 13px;">
                                    {{ $mut->product->name }}
                                </td>

                                <td style="font-weight: 700; color: #a5b4fc;">
                                    {{ $mut->quantity }} {{ $mut->product->unit }}
                                </td>

                                <td>
                                    @if($mut->fromWarehouse)
                                        <div style="font-size: 12px; font-weight: 600; color: #f87171;">
                                            {{ $mut->fromWarehouse->name }}
                                        </div>
                                        <div style="font-size: 11px; color: var(--text-muted);">
                                            {{ $mut->fromRack?->name ?? $mut->from_location }}
                                        </div>
                                    @else
                                        <span style="background: rgba(0,0,0,.3); padding: 3px 8px; border-radius: 5px; font-size: 12px;">
                                            {{ $mut->from_location }}
                                        </span>
                                    @endif
                                </td>

                                <td>
                                    @if($mut->toWarehouse)
                                        <div style="font-size: 12px; font-weight: 600; color: #34d399;">
                                            {{ $mut->toWarehouse->name }}
                                        </div>
                                        <div style="font-size: 11px; color: var(--text-muted);">
                                            {{ $mut->toRack?->name ?? $mut->to_location }}
                                        </div>
                                    @else
                                        <span style="background: rgba(79,70,229,.2); padding: 3px 8px; border-radius: 5px; font-size: 12px; color: var(--primary-light);">
                                            {{ $mut->to_location }}
                                        </span>
                                    @endif
                                </td>

                                <td style="font-size: 13px;">
                                    {{ $mut->date->format('d/m/Y') }}
                                </td>

                                <td style="font-size: 13px;">
                                    {{ $mut->user->name }}
                                </td>

                                <td>
                                    <div class="dropdown" data-fixed>
                                        <button type="button" class="btn btn-sm btn-secondary" data-dropdown aria-haspopup="true" aria-expanded="false">
                                            <i class="fas fa-ellipsis-v"></i> Aksi
                                        </button>
                                        <div class="dropdown-menu">
                                            <a href="{{ route('mutations.show', $mut) }}" class="dropdown-item"><i class="fas fa-eye"></i> Detail</a>
                                            <a href="{{ route('mutations.print', $mut) }}" target="_blank" class="dropdown-item"><i class="fas fa-file-invoice"></i> Cetak Surat Jalan</a>
                                            @if (auth()->user()->isAdmin() && $mut->from_warehouse_id && $mut->to_warehouse_id)
                                                <div class="dropdown-divider"></div>
                                                <form action="{{ route('mutations.destroy', $mut) }}" method="POST" onsubmit="return confirm('Batalkan transfer ini? Stok akan dikembalikan ke lokasi asal!')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="dropdown-item danger"><i class="fas fa-undo"></i> Batalkan</button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8">
                                    <div class="empty-state">
                                        <i class="fas fa-exchange-alt"></i>
                                        <p>Belum ada catatan transfer barang.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $mutations->links() }}
        </div>
    </div>
@endsection
