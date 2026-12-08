@extends('layouts.app')
@section('title', 'Penjualan')
@section('page-title', 'Penjualan Barang')
@section('breadcrumb', 'Transaksi / Penjualan')

@section('content')
    <div class="card">
        <div class="card-header">
            <span class="card-title">
                <i class="fas fa-shopping-cart" style="color: var(--primary-light); margin-right: 8px;"></i>
                Daftar Penjualan Barang
            </span>

            <div style="display: flex; gap: 8px;">
                <a href="{{ route('outgoing.export-excel', request()->query()) }}" class="btn btn-secondary btn-sm" title="Download Excel">
                    <i class="fas fa-file-excel" style="color: #10b981;"></i> Export Excel
                </a>
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('outgoing.create') }}" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i> Catat Penjualan
                    </a>
                @endif
            </div>
        </div>

        <div class="card-body">
            <form method="GET" class="search-bar">
                <div class="search-input-wrap">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" class="form-control" placeholder="Cari no transaksi, customer, alamat..."
                        value="{{ request('search') }}">
                </div>

                <select name="customer_id" class="form-select" style="width: auto; min-width: 170px;">
                    <option value="">Semua Customer</option>
                    @foreach ($customers as $cust)
                        <option value="{{ $cust->id }}" {{ request('customer_id') == $cust->id ? 'selected' : '' }}>
                            {{ $cust->name }}
                        </option>
                    @endforeach
                </select>

                <input type="date" name="date_from" class="form-control" style="width: auto;"
                    value="{{ request('date_from') }}">

                <input type="date" name="date_to" class="form-control" style="width: auto;"
                    value="{{ request('date_to') }}">

                <button type="submit" class="btn btn-secondary btn-sm">Filter</button>

                @if (request()->hasAny(['search', 'customer_id', 'date_from', 'date_to']))
                    <a href="{{ route('outgoing.index') }}" class="btn btn-secondary btn-sm">
                        Reset
                    </a>
                @endif
            </form>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>No Transaksi</th>
                            <th>Tanggal</th>
                            <th>Customer / Pembeli</th>
                            <th>Alamat / Tujuan</th>
                            <th>Total Qty</th>
                            <th>Total Penjualan</th>
                            <th>Petugas</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($outgoings as $out)
                            <tr>
                                <td>
                                    <a href="{{ route('outgoing.show', $out) }}"
                                        style="color: var(--primary-light); text-decoration: none; font-weight: 600; font-size: 13px;">
                                        {{ $out->transaction_code }}
                                    </a>
                                </td>

                                <td style="font-size: 13px;">
                                    {{ $out->date->format('d/m/Y') }}
                                </td>

                                <td style="font-size: 13px; font-weight: 600;">
                                    {{ $out->receiver ?? '-' }}
                                </td>

                                <td style="font-size: 13px;">
                                    {{ $out->destination ?? '-' }}
                                </td>

                                <td>
                                    <span style="font-weight: 700; color: #a5b4fc;">
                                        {{ $out->details->sum('quantity') }} item
                                    </span>
                                </td>

                                <td style="font-size: 13px; font-weight: 700; color: #34d399;">
                                    Rp {{ number_format($out->details->sum(fn($d) => $d->quantity * ($d->sell_price ?? 0)), 0, ',', '.') }}
                                </td>

                                <td style="font-size: 13px;">
                                    {{ $out->user->name }}
                                </td>

                                <td>
                                    <div class="dropdown" data-fixed>
                                        <button type="button" class="btn btn-sm btn-secondary" data-dropdown aria-haspopup="true" aria-expanded="false">
                                            <i class="fas fa-ellipsis-v"></i> Aksi
                                        </button>
                                        <div class="dropdown-menu">
                                            <a href="{{ route('outgoing.show', $out) }}" class="dropdown-item"><i class="fas fa-eye"></i> Detail</a>
                                            <a href="{{ route('outgoing.print', $out) }}" target="_blank" class="dropdown-item"><i class="fas fa-file-invoice"></i> Cetak Surat Jalan</a>
                                            @if (auth()->user()->isAdmin())
                                                <form action="{{ route('outgoing.destroy', $out) }}" method="POST" onsubmit="return confirm('Yakin hapus transaksi penjualan ini? Stok di gudang asal akan dikembalikan!')">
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
                                        <i class="fas fa-shopping-cart"></i>
                                        <p>Belum ada transaksi penjualan.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $outgoings->links() }}
        </div>
    </div>
@endsection
