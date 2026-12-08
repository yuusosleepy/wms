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
                @php $detailTotalStock = $product->totalStock(); @endphp
                <button type="button" class="btn btn-sm btn-primary" title="Cetak Label Barcode"
                    onclick="openBarcodeModal(this)"
                    data-code="{{ $product->code }}"
                    data-name="{{ $product->name }}"
                    data-category="{{ $product->category->name ?? 'Umum' }}"
                    data-unit="{{ $product->unit }}"
                    data-stock="{{ number_format($detailTotalStock) }}"
                    data-buy-price="{{ (float) $product->price }}"
                    data-sell-price="{{ (float) ($product->sell_price ?? $product->price) }}"
                    data-display-price="{{ (float) ($product->sell_price > 0 ? $product->sell_price : $product->price) }}"
                    data-barcode-template="barcode-svg-{{ $product->id }}">
                    <i class="fas fa-barcode"></i> Cetak Barcode
                </button>
                <template id="barcode-svg-{{ $product->id }}">{!! \App\Support\BarcodeSvg::render($product->code, 56, 2) !!}</template>
                @if (auth()->user()->isAdmin())
                <a href="{{ route('products.edit', $product) }}" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i> Edit</a>
                @endif
                <a href="{{ route('products.index') }}" class="btn btn-sm btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>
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
                    <td style="padding: 9px 0; color: var(--text-muted); font-size: 12px; width: 35%;">Kode Barang</td>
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
                    <td style="padding: 9px 0; color: var(--text-muted); font-size: 12px;">Total Stok</td>
                    <td>
                        <span style="font-size: 20px; font-weight: 800; {{ $product->totalStock() <= 0 ? 'color: #f87171;' : ($product->totalStock() <= $product->minimum_stock ? 'color: #fbbf24;' : 'color: #34d399;') }}">
                            {{ number_format($product->totalStock()) }} {{ $product->unit }}
                        </span>
                    </td>
                </tr>
                <tr>
                    <td style="padding: 9px 0; color: var(--text-muted); font-size: 12px;">Stok Min</td>
                    <td>{{ $product->minimum_stock }} {{ $product->unit }}</td>
                </tr>
                <tr>
                    <td style="padding: 9px 0; color: var(--text-muted); font-size: 12px;">Harga Beli</td>
                    <td>Rp {{ number_format($product->price, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td style="padding: 9px 0; color: var(--text-muted); font-size: 12px;">Harga Jual Default</td>
                    <td style="font-weight: 600; color: #a5b4fc;">Rp {{ number_format($product->sell_price ?? $product->price, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td style="padding: 9px 0; color: var(--text-muted); font-size: 12px;">Status</td>
                    <td>
                        @if($product->totalStock() <= 0)
                            <span class="badge badge-habis">🔴 Stok Habis</span>
                        @elseif($product->totalStock() <= $product->minimum_stock)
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
        {{-- Tabel Lokasi Stok per Gudang & Rak --}}
        <div class="card" style="margin-bottom: 20px;">
            <div class="card-header">
                <span class="card-title"><i class="fas fa-warehouse" style="color: var(--primary-light); margin-right: 8px;"></i>Posisi Stok di Gudang & Rak</span>
                @if($product->totalStock() > 0)
                    <a href="{{ route('mutations.create') }}" class="btn btn-sm btn-primary"><i class="fas fa-exchange-alt"></i> Transfer</a>
                @endif
            </div>
            <div class="card-body" style="padding: 0;">
                @if($product->stockLocations->where('quantity', '>', 0)->count() > 0)
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Gudang</th>
                                <th>Rak</th>
                                <th>Stok Tersedia</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($product->stockLocations->where('quantity', '>', 0) as $loc)
                            <tr>
                                <td style="font-weight: 600; color: #a5b4fc;">
                                    <i class="fas fa-warehouse" style="margin-right: 6px;"></i>{{ $loc->warehouse->name ?? '-' }}
                                </td>
                                <td>
                                    <span style="background: rgba(79,70,229,.15); color: #a5b4fc; padding: 3px 8px; border-radius: 6px; font-size: 12px; font-weight: 600;">
                                        {{ $loc->rack->code ?? '-' }} &bull; {{ $loc->rack->name ?? '' }}
                                    </span>
                                </td>
                                <td>
                                    <strong style="color: #34d399; font-size: 14px;">{{ number_format($loc->quantity) }}</strong> {{ $product->unit }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <div class="empty-state" style="padding: 24px;">
                    <i class="fas fa-box-open"></i>
                    <p>Barang ini belum tersimpan di rak manapun.</p>
                </div>
                @endif
            </div>
        </div>

        {{-- Riwayat Masuk Terakhir --}}
        <div class="card" style="margin-bottom: 20px;">
            <div class="card-header">
                <span class="card-title" style="color: var(--success);"><i class="fas fa-arrow-down" style="margin-right: 6px;"></i>Riwayat Penerimaan Terakhir</span>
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
                <div class="empty-state" style="padding: 20px;"><p style="font-size: 12px;">Belum ada riwayat penerimaan</p></div>
                @endif
            </div>
        </div>

        {{-- Riwayat Transfer Antar Gudang / Rak --}}
        <div class="card" style="margin-bottom: 20px;">
            <div class="card-header">
                <span class="card-title" style="color: #a5b4fc;"><i class="fas fa-exchange-alt" style="margin-right: 6px;"></i>Riwayat Transfer / Pindah Lokasi</span>
            </div>
            <div class="card-body" style="padding: 0;">
                @if($product->mutations->count() > 0)
                <div class="table-wrapper">
                    <table>
                        <thead><tr><th>Tanggal</th><th>Qty</th><th>Dari</th><th>Ke</th></tr></thead>
                        <tbody>
                            @foreach($product->mutations->take(5) as $m)
                            <tr>
                                <td style="font-size: 12px;">{{ $m->date->format('d/m/Y') }}</td>
                                <td style="font-size: 12px; font-weight: 700; color: #a5b4fc;">{{ $m->quantity }} {{ $product->unit }}</td>
                                <td style="font-size: 12px;">
                                    <span style="color: #f87171; font-weight: 600;">{{ $m->fromWarehouse->name ?? $m->from_location }}</span>
                                    @if($m->fromRack)<span style="font-size: 11px; color: var(--text-muted);">/ {{ $m->fromRack->code }}</span>@endif
                                </td>
                                <td style="font-size: 12px;">
                                    <span style="color: #34d399; font-weight: 600;">{{ $m->toWarehouse->name ?? $m->to_location }}</span>
                                    @if($m->toRack)<span style="font-size: 11px; color: var(--text-muted);">/ {{ $m->toRack->code }}</span>@endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <div class="empty-state" style="padding: 20px;"><p style="font-size: 12px;">Belum pernah ditransfer</p></div>
                @endif
            </div>
        </div>

        {{-- Riwayat Keluar / Penjualan Terakhir --}}
        <div class="card" style="margin-bottom: 20px;">
            <div class="card-header">
                <span class="card-title" style="color: var(--primary-light);"><i class="fas fa-shopping-cart" style="margin-right: 6px;"></i>Riwayat Penjualan Terakhir</span>
            </div>
            <div class="card-body" style="padding: 0;">
                @if($product->outgoingDetails->count() > 0)
                <div class="table-wrapper">
                    <table>
                        <thead><tr><th>Tanggal</th><th>Qty</th><th>Penerima</th></tr></thead>
                        <tbody>
                            @foreach($product->outgoingDetails->take(5) as $d)
                            <tr>
                                <td style="font-size: 12px;">{{ $d->outgoing->date->format('d/m/Y') }}</td>
                                <td style="font-size: 12px; font-weight: 600; color: #a5b4fc;">{{ $d->quantity }}</td>
                                <td style="font-size: 12px;">{{ $d->outgoing->receiver ?? '-' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <div class="empty-state" style="padding: 20px;"><p style="font-size: 12px;">Belum ada riwayat penjualan</p></div>
                @endif
            </div>
        </div>

        {{-- Riwayat Retur Terakhir --}}
        <div class="card">
            <div class="card-header">
                <span class="card-title" style="color: var(--warning);"><i class="fas fa-undo-alt" style="margin-right: 6px;"></i>Riwayat Retur Terakhir</span>
            </div>
            <div class="card-body" style="padding: 0;">
                @if($product->returnDetails->count() > 0)
                <div class="table-wrapper">
                    <table>
                        <thead><tr><th>Tanggal</th><th>Jenis</th><th>Qty</th><th>Lokasi</th></tr></thead>
                        <tbody>
                            @foreach($product->returnDetails->take(5) as $r)
                            <tr>
                                <td style="font-size: 12px;">{{ $r->productReturn->date->format('d/m/Y') }}</td>
                                <td style="font-size: 12px;">
                                    @if($r->productReturn->type === 'sales_return')
                                        <span class="badge badge-aman">Retur Jual (+)</span>
                                    @else
                                        <span class="badge badge-habis">Retur Supplier (-)</span>
                                    @endif
                                </td>
                                <td style="font-size: 12px; font-weight: 600;">{{ $r->quantity }} {{ $product->unit }}</td>
                                <td style="font-size: 12px;">{{ $r->productReturn->warehouse->name ?? '-' }} / {{ $r->productReturn->rack->code ?? '-' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <div class="empty-state" style="padding: 20px;"><p style="font-size: 12px;">Belum ada riwayat retur</p></div>
                @endif
            </div>
        </div>
    </div>
</div>

@include('products._barcode-modal')
@endsection
