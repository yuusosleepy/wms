@extends('layouts.app')
@section('title', $supplier->name)
@section('page-title', $supplier->name)
@section('breadcrumb', 'Master Data / Supplier / Detail')

@section('content')
<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-info-circle" style="color: var(--primary-light); margin-right: 8px;"></i>Informasi Supplier</span>
            <div style="display: flex; gap: 6px;">
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('suppliers.edit', $supplier) }}" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i> Edit</a>
                @endif
                <a href="{{ route('suppliers.index') }}" class="btn btn-sm btn-secondary"><i class="fas fa-arrow-left"></i></a>
            </div>
        </div>
        <div class="card-body">
            <table style="width: 100%;">
                <tr>
                    <td style="padding: 10px 0; color: var(--text-muted); font-size: 13px; width: 40%;">Kode</td>
                    <td><code style="background: rgba(79,70,229,.15); color: var(--primary-light); padding: 3px 10px; border-radius: 5px;">{{ $supplier->code }}</code></td>
                </tr>
                <tr>
                    <td style="padding: 10px 0; color: var(--text-muted); font-size: 13px;">Nama</td>
                    <td><strong>{{ $supplier->name }}</strong></td>
                </tr>
                <tr>
                    <td style="padding: 10px 0; color: var(--text-muted); font-size: 13px;">Kontak</td>
                    <td>{{ $supplier->contact_person ?? '-' }}</td>
                </tr>
                <tr>
                    <td style="padding: 10px 0; color: var(--text-muted); font-size: 13px;">Telepon</td>
                    <td>{{ $supplier->phone ?? '-' }}</td>
                </tr>
                <tr>
                    <td style="padding: 10px 0; color: var(--text-muted); font-size: 13px;">Email</td>
                    <td>{{ $supplier->email ?? '-' }}</td>
                </tr>
                <tr>
                    <td style="padding: 10px 0; color: var(--text-muted); font-size: 13px;">Alamat</td>
                    <td>{{ $supplier->address ?? '-' }}</td>
                </tr>
                <tr>
                    <td style="padding: 10px 0; color: var(--text-muted); font-size: 13px;">Status</td>
                    <td>
                        @if($supplier->is_active)
                            <span class="badge badge-aman">Aktif</span>
                        @else
                            <span class="badge badge-habis">Nonaktif</span>
                        @endif
                    </td>
                </tr>
                <tr>
                    <td style="padding: 10px 0; color: var(--text-muted); font-size: 13px;">Keterangan</td>
                    <td>{{ $supplier->notes ?? '-' }}</td>
                </tr>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-history" style="color: var(--success); margin-right: 8px;"></i>Transaksi Masuk Terakhir</span>
        </div>
        <div class="card-body" style="padding: 0;">
            @if($recentIncoming->count() > 0)
            <div class="table-wrapper">
                <table>
                    <thead><tr><th>No Transaksi</th><th>Tanggal</th><th>Qty</th></tr></thead>
                    <tbody>
                        @foreach($recentIncoming as $inc)
                        <tr>
                            <td><a href="{{ route('incoming.show', $inc) }}" style="color: var(--primary-light); text-decoration: none; font-size: 12px;">{{ $inc->transaction_code }}</a></td>
                            <td style="font-size: 12px;">{{ $inc->date->format('d/m/Y') }}</td>
                            <td style="font-size: 12px; font-weight: 600; color: var(--success);">+{{ $inc->details->sum('quantity') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
            <div class="empty-state"><i class="fas fa-inbox"></i><p>Belum ada transaksi</p></div>
            @endif
        </div>
    </div>
</div>
@endsection
