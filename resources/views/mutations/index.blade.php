@extends('layouts.app')
@section('title', 'Mutasi Barang')
@section('page-title', 'Mutasi Barang')
@section('breadcrumb', 'Transaksi / Mutasi Barang')

@section('content')
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-exchange-alt" style="color: var(--info); margin-right: 8px;"></i>Daftar Mutasi Barang</span>
        <a href="{{ route('mutations.create') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Catat Mutasi</a>
    </div>
    <div class="card-body">
        <form method="GET" class="search-bar">
            <div class="search-input-wrap">
                <i class="fas fa-search"></i>
                <input type="text" name="search" class="form-control" placeholder="Cari no transaksi..." value="{{ request('search') }}">
            </div>
            <input type="date" name="date_from" class="form-control" style="width: auto;" value="{{ request('date_from') }}">
            <input type="date" name="date_to" class="form-control" style="width: auto;" value="{{ request('date_to') }}">
            <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
        </form>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr><th>No Transaksi</th><th>Barang</th><th>Qty</th><th>Dari</th><th>Ke</th><th>Tanggal</th><th>Petugas</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse($mutations as $mut)
                    <tr>
                        <td><a href="{{ route('mutations.show', $mut) }}" style="color: var(--primary-light); text-decoration: none; font-size: 12px; font-weight: 600;">{{ $mut->transaction_code }}</a></td>
                        <td style="font-weight: 600; font-size: 13px;">{{ $mut->product->name }}</td>
                        <td style="font-weight: 700; color: var(--info);">{{ $mut->quantity }} {{ $mut->product->unit }}</td>
                        <td>
                            <span style="background: rgba(0,0,0,.3); padding: 3px 8px; border-radius: 5px; font-size: 12px;">{{ $mut->from_location }}</span>
                        </td>
                        <td>
                            <span style="background: rgba(79,70,229,.2); padding: 3px 8px; border-radius: 5px; font-size: 12px; color: var(--primary-light);">{{ $mut->to_location }}</span>
                        </td>
                        <td style="font-size: 13px;">{{ $mut->date->format('d/m/Y') }}</td>
                        <td style="font-size: 13px;">{{ $mut->user->name }}</td>
                        <td><a href="{{ route('mutations.show', $mut) }}" class="btn btn-sm btn-secondary"><i class="fas fa-eye"></i></a></td>
                    </tr>
                    @empty
                    <tr><td colspan="8"><div class="empty-state"><i class="fas fa-exchange-alt"></i><p>Belum ada mutasi.</p></div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $mutations->links() }}
    </div>
</div>
@endsection
