@extends('layouts.app')
@section('title', 'Barang Masuk')
@section('page-title', 'Barang Masuk')
@section('breadcrumb', 'Transaksi / Barang Masuk')

@section('content')
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-arrow-circle-down" style="color: var(--success); margin-right: 8px;"></i>Daftar Barang Masuk</span>
        <a href="{{ route('incoming.create') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Catat Masuk</a>
    </div>
    <div class="card-body">
        <form method="GET" class="search-bar">
            <div class="search-input-wrap">
                <i class="fas fa-search"></i>
                <input type="text" name="search" class="form-control" placeholder="Cari no transaksi..." value="{{ request('search') }}">
            </div>
            <select name="supplier_id" class="form-select" style="width: auto; min-width: 160px;">
                <option value="">Semua Supplier</option>
                @foreach($suppliers as $sup)
                    <option value="{{ $sup->id }}" {{ request('supplier_id') == $sup->id ? 'selected' : '' }}>{{ $sup->name }}</option>
                @endforeach
            </select>
            <input type="date" name="date_from" class="form-control" style="width: auto;" value="{{ request('date_from') }}" placeholder="Dari tanggal">
            <input type="date" name="date_to" class="form-control" style="width: auto;" value="{{ request('date_to') }}" placeholder="Sampai tanggal">
            <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
            @if(request()->hasAny(['search','supplier_id','date_from','date_to']))
                <a href="{{ route('incoming.index') }}" class="btn btn-secondary btn-sm">Reset</a>
            @endif
        </form>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No Transaksi</th>
                        <th>Tanggal</th>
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
                            <a href="{{ route('incoming.show', $inc) }}" style="color: var(--primary-light); text-decoration: none; font-weight: 600; font-size: 13px;">
                                {{ $inc->transaction_code }}
                            </a>
                        </td>
                        <td style="font-size: 13px;">{{ $inc->date->format('d/m/Y') }}</td>
                        <td style="font-size: 13px;">{{ $inc->supplier?->name ?? '-' }}</td>
                        <td>
                            <span style="font-weight: 700; color: var(--success);">+{{ $inc->details->sum('quantity') }}</span>
                        </td>
                        <td style="font-size: 13px;">{{ $inc->user->name }}</td>
                        <td>
                            <div style="display: flex; gap: 6px;">
                                <a href="{{ route('incoming.show', $inc) }}" class="btn btn-sm btn-secondary"><i class="fas fa-eye"></i></a>
                                <form action="{{ route('incoming.destroy', $inc) }}" method="POST"
                                    onsubmit="return confirm('Yakin hapus transaksi ini? Stok akan dikembalikan!')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6">
                        <div class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <p>Belum ada transaksi barang masuk.</p>
                        </div>
                    </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $incomings->links() }}
    </div>
</div>
@endsection
