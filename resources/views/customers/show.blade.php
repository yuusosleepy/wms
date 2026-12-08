@extends('layouts.app')
@section('title', $customer->name)
@section('page-title', $customer->name)
@section('breadcrumb', 'Master Data / Customer / Detail')

@section('content')
<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-info-circle" style="color: var(--primary-light); margin-right: 8px;"></i>Informasi Customer</span>
            <div style="display: flex; gap: 6px;">
                @if (auth()->user()->isAdmin())
                <a href="{{ route('customers.edit', $customer) }}" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i> Edit</a>
                @endif
                <a href="{{ route('customers.index') }}" class="btn btn-sm btn-secondary"><i class="fas fa-arrow-left"></i></a>
            </div>
        </div>
        <div class="card-body">
            <table style="width: 100%;">
                <tr>
                    <td style="padding: 10px 0; color: var(--text-muted); font-size: 13px; width: 40%;">Kode</td>
                    <td><code style="background: rgba(79,70,229,.15); color: var(--primary-light); padding: 3px 10px; border-radius: 5px;">{{ $customer->code }}</code></td>
                </tr>
                <tr>
                    <td style="padding: 10px 0; color: var(--text-muted); font-size: 13px;">Nama</td>
                    <td><strong>{{ $customer->name }}</strong></td>
                </tr>
                <tr>
                    <td style="padding: 10px 0; color: var(--text-muted); font-size: 13px;">Kontak</td>
                    <td>{{ $customer->contact_person ?? '-' }}</td>
                </tr>
                <tr>
                    <td style="padding: 10px 0; color: var(--text-muted); font-size: 13px;">Telepon</td>
                    <td>{{ $customer->phone ?? '-' }}</td>
                </tr>
                <tr>
                    <td style="padding: 10px 0; color: var(--text-muted); font-size: 13px;">Email</td>
                    <td>{{ $customer->email ?? '-' }}</td>
                </tr>
                <tr>
                    <td style="padding: 10px 0; color: var(--text-muted); font-size: 13px;">Alamat</td>
                    <td>{{ $customer->address ?? '-' }}</td>
                </tr>
                <tr>
                    <td style="padding: 10px 0; color: var(--text-muted); font-size: 13px;">Status</td>
                    <td>
                        @if($customer->is_active)
                            <span class="badge badge-aman">Aktif</span>
                        @else
                            <span class="badge badge-habis">Nonaktif</span>
                        @endif
                    </td>
                </tr>
                <tr>
                    <td style="padding: 10px 0; color: var(--text-muted); font-size: 13px;">Keterangan</td>
                    <td>{{ $customer->notes ?? '-' }}</td>
                </tr>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-history" style="color: var(--primary-light); margin-right: 8px;"></i>Riwayat Penjualan Terakhir</span>
        </div>
        <div class="card-body" style="padding: 0;">
            @if($recentSales->count() > 0)
            <div class="table-wrapper">
                <table>
                    <thead><tr><th>No Transaksi</th><th>Tanggal</th><th>Qty</th><th>Total Nilai</th></tr></thead>
                    <tbody>
                        @foreach($recentSales as $sale)
                        <tr>
                            <td><a href="{{ route('outgoing.show', $sale) }}" style="color: var(--primary-light); text-decoration: none; font-size: 12px;">{{ $sale->transaction_code }}</a></td>
                            <td style="font-size: 12px;">{{ $sale->date->format('d/m/Y') }}</td>
                            <td style="font-size: 12px; font-weight: 600;">{{ $sale->details->sum('quantity') }} item</td>
                            <td style="font-size: 12px; font-weight: 600; color: #a5b4fc;">Rp {{ number_format($sale->details->sum(fn($d) => $d->quantity * ($d->sell_price ?? 0)), 0, ',', '.') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
            <div class="empty-state"><i class="fas fa-shopping-cart"></i><p>Belum ada riwayat penjualan</p></div>
            @endif
        </div>
    </div>
</div>
@endsection
