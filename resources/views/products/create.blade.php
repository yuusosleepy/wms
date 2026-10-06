@extends('layouts.app')
@section('title', 'Tambah Barang')
@section('page-title', 'Tambah Barang')
@section('breadcrumb', 'Master Data / Barang / Tambah')

@section('content')
<div style="max-width: 800px; margin: 0 auto;">
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-plus-circle" style="color: var(--primary-light); margin-right: 8px;"></i>Tambah Barang Baru</span>
        </div>
        <div class="card-body">
            <form action="{{ route('products.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Kode Barang <span style="color: var(--danger);">*</span></label>
                        <input type="text" name="code" class="form-control" value="{{ old('code') }}" placeholder="BRG001" required>
                        @error('code')<div class="form-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nama Barang <span style="color: var(--danger);">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ old('name') }}" placeholder="Laptop Dell Inspiron" required>
                        @error('name')<div class="form-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label">Kategori <span style="color: var(--danger);">*</span></label>
                        <select name="category_id" class="form-select" required>
                            <option value="">-- Pilih Kategori --</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                        @error('category_id')<div class="form-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label">Supplier</label>
                        <select name="supplier_id" class="form-select">
                            <option value="">-- Pilih Supplier --</option>
                            @foreach($suppliers as $sup)
                                <option value="{{ $sup->id }}" {{ old('supplier_id') == $sup->id ? 'selected' : '' }}>{{ $sup->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Satuan <span style="color: var(--danger);">*</span></label>
                        <input type="text" name="unit" class="form-control" value="{{ old('unit') }}" placeholder="pcs / unit / rim / kg" required>
                        @error('unit')<div class="form-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label">Lokasi/Rak</label>
                        <input type="text" name="location" class="form-control" value="{{ old('location') }}" placeholder="Rak A1">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Stok Awal <span style="color: var(--danger);">*</span></label>
                        <input type="number" name="stock" class="form-control" value="{{ old('stock', 0) }}" min="0" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Stok Minimum <span style="color: var(--danger);">*</span></label>
                        <input type="number" name="minimum_stock" class="form-control" value="{{ old('minimum_stock', 0) }}" min="0" required>
                        <div class="form-hint">Peringatan akan muncul jika stok ≤ nilai ini</div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Harga Beli (Rp)</label>
                        <input type="number" name="price" class="form-control" value="{{ old('price', 0) }}" min="0" step="100">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Foto Barang</label>
                        <input type="file" name="image" class="form-control" accept="image/*">
                        @error('image')<div class="form-error">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Keterangan</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="Keterangan tambahan tentang barang...">{{ old('description') }}</textarea>
                </div>
                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan Barang</button>
                    <a href="{{ route('products.index') }}" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
