@extends('layouts.app')
@section('title', 'Retur Barang')
@section('page-title', 'Retur Barang')
@section('breadcrumb', 'Transaksi / Retur Barang')

@section('content')
    <div class="card">
        <div class="card-header">
            <span class="card-title">
                <i class="fas fa-undo-alt" style="color: var(--warning); margin-right: 8px;"></i>
                Daftar Retur Barang
            </span>

            <div style="display: flex; gap: 8px;">
                <a href="{{ route('returns.export-excel', request()->query()) }}" class="btn btn-secondary btn-sm" title="Download Excel (.xlsx)">
                    <i class="fas fa-file-excel" style="color: #10b981;"></i> Export Excel
                </a>
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('returns.create') }}" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i> Catat Retur
                    </a>
                @endif
            </div>
        </div>

        <div class="card-body">
            <form method="GET" class="search-bar">
                <div class="search-input-wrap">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" class="form-control" placeholder="Cari no retur, customer/supplier..."
                        value="{{ request('search') }}">
                </div>

                <select name="type" class="form-select" style="width: auto; min-width: 170px;">
                    <option value="">Semua Jenis Retur</option>
                    <option value="sales_return" {{ request('type') === 'sales_return' ? 'selected' : '' }}>Retur Penjualan (Masuk)</option>
                    <option value="purchase_return" {{ request('type') === 'purchase_return' ? 'selected' : '' }}>Retur Supplier (Keluar)</option>
                </select>

                <input type="date" name="date_from" class="form-control" style="width: auto;" value="{{ request('date_from') }}">
                <input type="date" name="date_to" class="form-control" style="width: auto;" value="{{ request('date_to') }}">

                <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
                @if (request()->hasAny(['search', 'type', 'date_from', 'date_to']))
                    <a href="{{ route('returns.index') }}" class="btn btn-secondary btn-sm">Reset</a>
                @endif
            </form>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>No Retur</th>
                            <th>Tanggal</th>
                            <th>Jenis Retur</th>
                            <th>Pihak Terkait</th>
                            <th>Gudang & Rak</th>
                            <th>Total Qty</th>
                            <th>Petugas</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($returns as $ret)
                            <tr>
                                <td>
                                    <a href="{{ route('returns.show', $ret) }}"
                                        style="color: var(--primary-light); text-decoration: none; font-weight: 600; font-size: 13px;">
                                        {{ $ret->return_code }}
                                    </a>
                                </td>
                                <td style="font-size: 13px;">{{ $ret->date->format('d/m/Y') }}</td>
                                <td>
                                    @if($ret->type === 'sales_return')
                                        <span class="badge badge-aman">Retur Penjualan (+)</span>
                                    @else
                                        <span class="badge badge-habis">Retur Supplier (-)</span>
                                    @endif
                                </td>
                                <td style="font-size: 13px; font-weight: 600;">
                                    {{ $ret->party_name ?? $ret->customer?->name ?? $ret->supplier?->name ?? '-' }}
                                </td>
                                <td style="font-size: 13px;">
                                    <span style="font-weight: 600; color: #a5b4fc;">{{ $ret->warehouse->name ?? '-' }}</span>
                                    @if($ret->rack)
                                        <span style="font-size: 11px; background: rgba(79,70,229,.15); color: #a5b4fc; padding: 1px 6px; border-radius: 4px; margin-left: 4px;">{{ $ret->rack->code }}</span>
                                    @endif
                                </td>
                                <td>
                                    <span style="font-weight: 700; color: {{ $ret->type === 'sales_return' ? 'var(--success)' : 'var(--danger)' }};">
                                        {{ $ret->type === 'sales_return' ? '+' : '-' }}{{ $ret->details->sum('quantity') }}
                                    </span>
                                </td>
                                <td style="font-size: 13px;">{{ $ret->user->name }}</td>
                                <td>
                                    <div class="dropdown" data-fixed>
                                        <button type="button" class="btn btn-sm btn-secondary" data-dropdown aria-haspopup="true" aria-expanded="false">
                                            <i class="fas fa-ellipsis-v"></i> Aksi
                                        </button>
                                        <div class="dropdown-menu">
                                            <a href="{{ route('returns.show', $ret) }}" class="dropdown-item"><i class="fas fa-eye"></i> Detail</a>
                                            <a href="{{ route('returns.print', $ret) }}" target="_blank" class="dropdown-item"><i class="fas fa-file-invoice"></i> Cetak Bukti</a>
                                            @if (auth()->user()->isAdmin())
                                                <form action="{{ route('returns.destroy', $ret) }}" method="POST" onsubmit="return confirm('Hapus transaksi retur ini? Stok di gudang akan dikembalikan!')">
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
                                <td colspan="8">
                                    <div class="empty-state">
                                        <i class="fas fa-undo-alt"></i>
                                        <p>Belum ada catatan retur barang.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $returns->links() }}
        </div>
    </div>
@endsection
