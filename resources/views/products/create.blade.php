@extends('layouts.app')
@section('title', 'Tambah Barang')
@section('page-title', 'Tambah Barang')
@section('breadcrumb', 'Master Data / Barang / Tambah')

@section('content')
<div style="max-width: 800px; margin: 0 auto;">
    <div class="card">
        <div class="card-header">
            <span class="card-title">
                <i class="fas fa-plus-circle" style="color: var(--primary-light); margin-right: 8px;"></i>
                Tambah Barang Baru
            </span>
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
                        @include('products._unit-select')
                        @error('unit')<div class="form-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label">Stok Awal <span style="color: var(--danger);">*</span></label>
                        <input type="number" name="stock" id="initialStock" class="form-control" value="{{ old('stock', 0) }}" min="0" required oninput="toggleLocationRequired()">
                        @error('stock')<div class="form-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label">Gudang Penyimpanan <span id="whReqMark" style="color: var(--danger); display:none;">*</span></label>
                        <select name="warehouse_id" id="warehouseSelect" class="form-select" onchange="loadRacks(this.value)">
                            <option value="">-- Pilih Gudang --</option>
                            @foreach($warehouses as $wh)
                                <option value="{{ $wh->id }}" {{ old('warehouse_id') == $wh->id ? 'selected' : '' }}>
                                    {{ $wh->code }} — {{ $wh->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('warehouse_id')<div class="form-error">{{ $message }}</div>@enderror
                        <div class="form-hint">Wajib dipilih jika Stok Awal &gt; 0.</div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Rak Penyimpanan <span id="rackReqMark" style="color: var(--danger); display:none;">*</span></label>
                        <select name="rack_id" id="rackSelect" class="form-select">
                            <option value="">-- Pilih gudang dulu --</option>
                        </select>
                        @error('rack_id')<div class="form-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label">Stok Minimum <span style="color: var(--danger);">*</span></label>
                        <input type="number" name="minimum_stock" class="form-control" value="{{ old('minimum_stock', 0) }}" min="0" required>
                        <div class="form-hint">Peringatan akan muncul jika stok &le; nilai ini</div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Harga Beli (Rp)</label>
                        <input type="number" name="price" class="form-control" value="{{ old('price', 0) }}" min="0" step="100">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Harga Jual Default (Rp)</label>
                        <input type="number" name="sell_price" class="form-control" value="{{ old('sell_price', 0) }}" min="0" step="100">
                        <div class="form-hint">Otomatis dipakai sebagai harga default saat penjualan</div>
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

@push('scripts')
<script>
function loadRacks(warehouseId, selectedRackId = null) {
    const rackSel = document.getElementById('rackSelect');
    rackSel.innerHTML = '<option value="">Memuat rak...</option>';
    if (!warehouseId) {
        rackSel.innerHTML = '<option value="">-- Pilih gudang dulu --</option>';
        return;
    }
    fetch(`/api/warehouses/${warehouseId}/racks`)
        .then(r => r.json())
        .then(racks => {
            rackSel.innerHTML = '<option value="">-- Pilih Rak --</option>' +
                racks.map(r => `<option value="${r.id}" ${selectedRackId == r.id ? 'selected' : ''}>${r.code} — ${r.name}</option>`).join('');
        });
}

function toggleLocationRequired() {
    const qty = parseInt(document.getElementById('initialStock').value) || 0;
    const whSel = document.getElementById('warehouseSelect');
    const rackSel = document.getElementById('rackSelect');
    const whMark = document.getElementById('whReqMark');
    const rackMark = document.getElementById('rackReqMark');

    if (qty > 0) {
        whSel.setAttribute('required', 'required');
        rackSel.setAttribute('required', 'required');
        whMark.style.display = 'inline';
        rackMark.style.display = 'inline';
    } else {
        whSel.removeAttribute('required');
        rackSel.removeAttribute('required');
        whMark.style.display = 'none';
        rackMark.style.display = 'none';
    }
}

document.addEventListener('DOMContentLoaded', function () {
    toggleLocationRequired();
    const whSel = document.getElementById('warehouseSelect');
    const oldRackId = "{{ old('rack_id') }}";
    if (whSel && whSel.value) {
        loadRacks(whSel.value, oldRackId);
    }
});
</script>
@endpush
