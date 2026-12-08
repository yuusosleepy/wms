@extends('layouts.app')
@section('title', 'Data Barang')
@section('page-title', 'Data Barang')
@section('breadcrumb', 'Master Data / Barang')

@section('content')
    <div class="card">
        <div class="card-header">
            <span class="card-title">
                <i class="fas fa-boxes-stacked" style="color: var(--primary-light); margin-right: 8px;"></i>
                Data Barang
            </span>

            <div style="display: flex; gap: 8px;">
                <a href="{{ route('products.export-excel', request()->query()) }}" class="btn btn-secondary btn-sm" title="Download Excel">
                    <i class="fas fa-file-excel" style="color: #10b981;"></i> Export Excel
                </a>
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('products.create') }}" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i> Tambah Barang
                    </a>
                @endif
            </div>
        </div>

        <div class="card-body">
            <form method="GET" class="search-bar">
                <div class="search-input-wrap">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" class="form-control" placeholder="Cari nama atau kode..."
                        value="{{ request('search') }}">
                </div>

                <select name="category_id" class="form-select" style="width: auto; min-width: 160px;">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>

                <select name="status" class="form-select" style="width: auto; min-width: 140px;">
                    <option value="">Semua Status</option>
                    <option value="aman" {{ request('status') == 'aman' ? 'selected' : '' }}>🟢 Aman</option>
                    <option value="menipis" {{ request('status') == 'menipis' ? 'selected' : '' }}>🟡 Menipis</option>
                    <option value="habis" {{ request('status') == 'habis' ? 'selected' : '' }}>🔴 Habis</option>
                </select>

                <button type="submit" class="btn btn-secondary btn-sm">Filter</button>

                @if (request()->hasAny(['search', 'category_id', 'status']))
                    <a href="{{ route('products.index') }}" class="btn btn-secondary btn-sm">Reset</a>
                @endif
            </form>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Barang</th>
                            <th>Kategori</th>
                            <th>Stok</th>
                            <th>Satuan</th>
                            <th>Lokasi</th>
                            <th>Harga Beli / Jual</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($products as $product)
                            <tr>
                                <td>
                                    <code
                                        style="background: rgba(79,70,229,.15); color: var(--primary-light); padding: 2px 8px; border-radius: 4px; font-size: 11px;">
                                        {{ $product->code }}
                                    </code>
                                </td>

                                <td>
                                    <a href="{{ route('products.show', $product) }}"
                                        style="color: var(--text); text-decoration: none; font-weight: 600; font-size: 13.5px;">
                                        {{ $product->name }}
                                    </a>

                                    @if ($product->supplier)
                                        <div style="font-size: 11px; color: var(--text-muted);">
                                            {{ $product->supplier->name }}
                                        </div>
                                    @endif
                                </td>

                                <td style="font-size: 13px;">
                                    {{ $product->category->name }}
                                </td>

                                @php $totalStok = $product->totalStock(); @endphp
                                <td>
                                    <span
                                        style="font-size: 15px; font-weight: 700; {{ $totalStok <= 0 ? 'color: #f87171;' : ($totalStok <= $product->minimum_stock ? 'color: #fbbf24;' : 'color: #34d399;') }}">
                                        {{ number_format($totalStok) }}
                                    </span>
                                </td>

                                <td style="font-size: 12px; color: var(--text-muted);">
                                    {{ $product->unit }}
                                </td>

                                <td style="font-size: 12px;">
                                    @php
                                        $activeLocs = $product->stockLocations->where('quantity', '>', 0);
                                    @endphp
                                    @if($activeLocs->count() > 0)
                                        @foreach($activeLocs as $loc)
                                            <div style="margin-bottom: 2px; white-space: nowrap;">
                                                <span style="font-weight: 600; color: #a5b4fc;">{{ $loc->warehouse->name ?? '-' }}</span>
                                                <span style="background: rgba(79,70,229,.15); color: #a5b4fc; padding: 1px 5px; border-radius: 4px; font-size: 11px;">
                                                    {{ $loc->rack->code ?? '-' }}
                                                </span>
                                                <span style="color: var(--text-muted); font-size: 11px;">({{ $loc->quantity }})</span>
                                            </div>
                                        @endforeach
                                    @else
                                        <span style="color: var(--text-muted);">-</span>
                                    @endif
                                </td>

                                <td style="font-size: 12px;">
                                    <div style="color: var(--text-muted);">Beli: Rp {{ number_format($product->price, 0, ',', '.') }}</div>
                                    <div style="font-weight: 600; color: #a5b4fc;">Jual: Rp {{ number_format($product->sell_price ?? $product->price, 0, ',', '.') }}</div>
                                </td>

                                <td>
                                    @if ($totalStok <= 0)
                                        <span class="badge badge-habis">🔴 Habis</span>
                                    @elseif($totalStok <= $product->minimum_stock)
                                        <span class="badge badge-menipis">🟡 Menipis</span>
                                    @else
                                        <span class="badge badge-aman">🟢 Aman</span>
                                    @endif
                                </td>

                                <td>
                                    <div class="dropdown" data-fixed>
                                        <button type="button" class="btn btn-sm btn-secondary" data-dropdown aria-haspopup="true" aria-expanded="false">
                                            <i class="fas fa-ellipsis-v"></i> Aksi
                                        </button>
                                        <div class="dropdown-menu">
                                            <a href="{{ route('products.show', $product) }}" class="dropdown-item"><i class="fas fa-eye"></i> Detail</a>
                                            <button type="button" class="dropdown-item"
                                                onclick="openBarcodeModal(this)"
                                                data-code="{{ $product->code }}"
                                                data-name="{{ $product->name }}"
                                                data-category="{{ $product->category->name ?? 'Umum' }}"
                                                data-unit="{{ $product->unit }}"
                                                data-stock="{{ number_format($totalStok) }}"
                                                data-buy-price="{{ (float) $product->price }}"
                                                data-sell-price="{{ (float) ($product->sell_price ?? $product->price) }}"
                                                data-display-price="{{ (float) ($product->sell_price > 0 ? $product->sell_price : $product->price) }}"
                                                data-barcode-template="barcode-svg-{{ $product->id }}">
                                                <i class="fas fa-barcode"></i> Cetak Barcode
                                            </button>
                                            <template id="barcode-svg-{{ $product->id }}">{!! \App\Support\BarcodeSvg::render($product->code, 56, 2) !!}</template>
                                            @if (auth()->user()->isAdmin())
                                                @if($totalStok > 0)
                                                    <a href="{{ route('mutations.create', ['product_id' => $product->id]) }}" class="dropdown-item"><i class="fas fa-exchange-alt"></i> Transfer Barang</a>
                                                @endif
                                                <a href="{{ route('products.edit', $product) }}" class="dropdown-item"><i class="fas fa-edit"></i> Edit</a>
                                                <div class="dropdown-divider"></div>
                                                <form action="{{ route('products.destroy', $product) }}" method="POST" onsubmit="return confirm('Yakin hapus barang ini?')">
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
                                <td colspan="9">
                                    <div class="empty-state">
                                        <i class="fas fa-boxes-stacked"></i>

                                        <p>
                                            Belum ada barang.

                                            @if (auth()->user()->isAdmin())
                                                <a href="{{ route('products.create') }}"
                                                    style="color: var(--primary-light);">
                                                    Tambah sekarang
                                                </a>
                                            @endif
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $products->links() }}
        </div>
    </div>

    @include('products._barcode-modal')
@endsection
