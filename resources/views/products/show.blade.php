@extends('layouts.app')
@section('title', $product->name)
@section('page-title', $product->name)
@section('breadcrumb', 'Master Data / Barang / Detail')

@section('content')
<div class="grid-2" style="margin-bottom: 24px;">
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-info-circle" style="color: var(--primary-light); margin-right: 8px;"></i>Detail Barang</span>
            <div style="display: flex; gap: 6px;">
                <a href="{{ route('products.edit', $product) }}" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></a>
                <a href="{{ route('products.index') }}" class="btn btn-sm btn-secondary"><i class="fas fa-arrow-left"></i></a>
            </div>
        </div>
        <div class="card-body">
            @if($product->image)
            <div style="margin-bottom: 20px; text-align: center;">
                <img src="{{ Storage::url($product->image) }}" alt="{{ $product->name }}"
                    style="max-height: 160px; border-radius: 12px; border: 1px solid var(--border);">
            </div>
            @endif
            <table style="width: 100%;">
                <tr>
                    <td style="padding: 9px 0; color: var(--text-muted); font-size: 12px; width: 35%;">Kode</td>
                    <td><code style="background: rgba(79,70,229,.15); color: var(--primary-light); padding: 2px 8px; border-radius: 4px; font-size: 12px;">{{ $product->code }}</code></td>
                </tr>
                <tr>
                    <td style="padding: 9px 0; color: var(--text-muted); font-size: 12px;">Nama</td>
                    <td><strong>{{ $product->name }}</strong></td>
                </tr>
                <tr>
                    <td style="padding: 9px 0; color: var(--text-muted); font-size: 12px;">Kategori</td>
                    <td>{{ $product->category->name }}</td>
                </tr>
                <tr>
                    <td style="padding: 9px 0; color: var(--text-muted); font-size: 12px;">Supplier</td>
                    <td>{{ $product->supplier?->name ?? '-' }}</td>
                </tr>
                <tr>
                    <td style="padding: 9px 0; color: var(--text-muted); font-size: 12px;">Stok</td>
                    <td>
                        <span style="font-size: 20px; font-weight: 800; {{ $product->stock <= 0 ? 'color: #f87171;' : ($product->stock <= $product->minimum_stock ? 'color: #fbbf24;' : 'color: #34d399;') }}">
                            {{ number_format($product->stock) }} {{ $product->unit }}
                        </span>
                    </td>
                </tr>
                <tr>
                    <td style="padding: 9px 0; color: var(--text-muted); font-size: 12px;">Stok Min</td>
                    <td>{{ $product->minimum_stock }} {{ $product->unit }}</td>
                </tr>
                <tr>
                    <td style="padding: 9px 0; color: var(--text-muted); font-size: 12px;">Lokasi</td>
                    <td>{{ $product->location ?? '-' }}</td>
                </tr>
                <tr>
                    <td style="padding: 9px 0; color: var(--text-muted); font-size: 12px;">Harga Beli</td>
                    <td>Rp {{ number_format($product->price, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td style="padding: 9px 0; color: var(--text-muted); font-size: 12px;">Status</td>
                    <td>
                        @if($product->stock <= 0)
                            <span class="badge badge-habis">🔴 Stok Habis</span>
                        @elseif($product->stock <= $product->minimum_stock)
                            <span class="badge badge-menipis">🟡 Stok Menipis</span>
                        @else
                            <span class="badge badge-aman">🟢 Aman</span>
                        @endif
                    </td>
                </tr>
                @if($product->description)
                <tr>
                    <td style="padding: 9px 0; color: var(--text-muted); font-size: 12px;">Keterangan</td>
                    <td style="font-size: 13px;">{{ $product->description }}</td>
                </tr>
                @endif
            </table>
        </div>
    </div>

    <div>
        <div class="card" style="margin-bottom: 20px;">
            <div class="card-header">
                <span class="card-title" style="color: var(--success);">📥 Riwayat Masuk Terakhir</span>
            </div>
            <div class="card-body" style="padding: 0;">
                @if($product->incomingDetails->count() > 0)
                <div class="table-wrapper">
                    <table>
                        <thead><tr><th>Tanggal</th><th>Qty</th><th>Harga</th></tr></thead>
                        <tbody>
                            @foreach($product->incomingDetails->take(5) as $d)
                            <tr>
                                <td style="font-size: 12px;">{{ $d->incoming->date->format('d/m/Y') }}</td>
                                <td style="font-size: 12px; font-weight: 600; color: var(--success);">+{{ $d->quantity }}</td>
                                <td style="font-size: 12px;">Rp {{ number_format($d->price, 0, ',', '.') }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <div class="empty-state"><i class="fas fa-inbox"></i><p>Belum ada riwayat</p></div>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <span class="card-title" style="color: var(--warning);">📤 Riwayat Keluar Terakhir</span>
            </div>
            <div class="card-body" style="padding: 0;">
                @if($product->outgoingDetails->count() > 0)
                <div class="table-wrapper">
                    <table>
                        <thead><tr><th>Tanggal</th><th>Qty</th><th>Tujuan</th></tr></thead>
                        <tbody>
                            @foreach($product->outgoingDetails->take(5) as $d)
                            <tr>
                                <td style="font-size: 12px;">{{ $d->outgoing->date->format('d/m/Y') }}</td>
                                <td style="font-size: 12px; font-weight: 600; color: var(--warning);">-{{ $d->quantity }}</td>
                                <td style="font-size: 12px;">{{ $d->outgoing->destination ?? '-' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <div class="empty-state"><i class="fas fa-inbox"></i><p>Belum ada riwayat</p></div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
