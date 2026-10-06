@extends('layouts.app')
@section('title', 'Barang Keluar')
@section('page-title', 'Barang Keluar')
@section('breadcrumb', 'Transaksi / Barang Keluar')

@section('content')
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-arrow-circle-up" style="color: var(--warning); margin-right: 8px;"></i>Daftar Barang Keluar</span>
        <a href="{{ route('outgoing.create') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Catat Keluar</a>
    </div>
    <div class="card-body">
        <form method="GET" class="search-bar">
            <div class="search-input-wrap">
                <i class="fas fa-search"></i>
                <input type="text" name="search" class="form-control" placeholder="Cari no transaksi, penerima..." value="{{ request('search') }}">
            </div>
            <input type="date" name="date_from" class="form-control" style="width: auto;" value="{{ request('date_from') }}">
            <input type="date" name="date_to" class="form-control" style="width: auto;" value="{{ request('date_to') }}">
            <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
            @if(request()->hasAny(['search','date_from','date_to']))
                <a href="{{ route('outgoing.index') }}" class="btn btn-secondary btn-sm">Reset</a>
            @endif
        </form>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No Transaksi</th>
                        <th>Tanggal</th>
                        <th>Tujuan</th>
                        <th>Penerima</th>
                        <th>Total Qty</th>
                        <th>Petugas</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($outgoings as $out)
                    <tr>
                        <td>
                            <a href="{{ route('outgoing.show', $out) }}" style="color: var(--primary-light); text-decoration: none; font-weight: 600; font-size: 13px;">
                                {{ $out->transaction_code }}
                            </a>
                        </td>
                        <td style="font-size: 13px;">{{ $out->date->format('d/m/Y') }}</td>
                        <td style="font-size: 13px;">{{ $out->destination ?? '-' }}</td>
                        <td style="font-size: 13px;">{{ $out->receiver ?? '-' }}</td>
                        <td><span style="font-weight: 700; color: var(--warning);">-{{ $out->details->sum('quantity') }}</span></td>
                        <td style="font-size: 13px;">{{ $out->user->name }}</td>
                        <td>
                            <div style="display: flex; gap: 6px;">
                                <a href="{{ route('outgoing.show', $out) }}" class="btn btn-sm btn-secondary"><i class="fas fa-eye"></i></a>
                                <form action="{{ route('outgoing.destroy', $out) }}" method="POST"
                                    onsubmit="return confirm('Yakin hapus? Stok akan dikembalikan!')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="7">
                        <div class="empty-state"><i class="fas fa-inbox"></i><p>Belum ada transaksi barang keluar.</p></div>
                    </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $outgoings->links() }}
    </div>
</div>
@endsection
