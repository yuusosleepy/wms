@extends('layouts.app')
@section('title', 'Edit Barang')
@section('page-title', 'Edit Barang')
@section('breadcrumb', 'Master Data / Barang / Edit')

@section('content')
<div style="max-width: 800px; margin: 0 auto;">
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-edit" style="color: var(--warning); margin-right: 8px;"></i>Edit Barang — {{ $product->name }}</span>
        </div>
        <div class="card-body">
            <form action="{{ route('products.update', $product) }}" method="POST" enctype="multipart/form-data">
                @csrf @method('PUT')
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Kode Barang <span style="color: var(--danger);">*</span></label>
                        <input type="text" name="code" class="form-control" value="{{ old('code', $product->code) }}" required>
                        @error('code')<div class="form-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nama Barang <span style="color: var(--danger);">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $product->name) }}" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Kategori <span style="color: var(--danger);">*</span></label>
                        <select name="category_id" class="form-select" required>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id', $product->category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Supplier</label>
                        <select name="supplier_id" class="form-select">
                            <option value="">-- Pilih Supplier --</option>
                            @foreach($suppliers as $sup)
                                <option value="{{ $sup->id }}" {{ old('supplier_id', $product->supplier_id) == $sup->id ? 'selected' : '' }}>{{ $sup->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Satuan <span style="color: var(--danger);">*</span></label>
                        @include('products._unit-select', ['selected' => $product->unit])
                    </div>
                    <div class="form-group">
                        <label class="form-label">Total Stok Saat Ini</label>
                        <input type="text" class="form-control" value="{{ number_format($product->totalStock()) }} {{ $product->unit }}" disabled style="opacity: .7;">
                        <div class="form-hint">Stok & posisi rak dikelola lewat Penerimaan, Transfer, Penjualan, atau Retur.</div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Stok Minimum <span style="color: var(--danger);">*</span></label>
                        <input type="number" name="minimum_stock" class="form-control" value="{{ old('minimum_stock', $product->minimum_stock) }}" min="0" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Harga Beli (Rp)</label>
                        <input type="number" name="price" class="form-control" value="{{ old('price', $product->price) }}" min="0" step="100">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Harga Jual Default (Rp)</label>
                        <input type="number" name="sell_price" class="form-control" value="{{ old('sell_price', $product->sell_price) }}" min="0" step="100">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Foto Barang</label>
                        @if($product->image)
                            <div style="margin-bottom: 8px;">
                                <img src="{{ Storage::url($product->image) }}" alt="Foto" style="height: 80px; border-radius: 8px; border: 1px solid var(--border);">
                            </div>
                        @endif
                        <input type="file" name="image" class="form-control" accept="image/*">
                    </div>
                </div>

                {{-- Info Lokasi Saat Ini --}}
                @php $activeLocs = $product->stockLocations->where('quantity', '>', 0); @endphp
                <div class="form-group">
                    <label class="form-label">Posisi Gudang & Rak Saat Ini</label>
                    <div style="padding: 12px 14px; background: rgba(0,0,0,.2); border: 1px solid var(--border); border-radius: 9px; font-size: 13px;">
                        @if($activeLocs->count() > 0)
                            <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                                @foreach($activeLocs as $loc)
                                    <span style="background: rgba(79,70,229,.15); color: #a5b4fc; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 600;">
                                        {{ $loc->warehouse->name ?? '-' }} ({{ $loc->rack->code ?? '-' }}): {{ $loc->quantity }} {{ $product->unit }}
                                    </span>
                                @endforeach
                            </div>
                        @else
                            <span style="color: var(--text-muted);">Belum ada stok di rak manapun.</span>
                        @endif
                        <div class="form-hint" style="margin-top: 8px;">Untuk memindahkan lokasi rak/gudang, gunakan menu <a href="{{ route('mutations.create') }}" style="color: var(--primary-light);">Transfer Barang</a>.</div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Keterangan</label>
                    <textarea name="description" class="form-control" rows="3">{{ old('description', $product->description) }}</textarea>
                </div>
                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Perbarui Barang</button>
                    <a href="{{ route('products.index') }}" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
