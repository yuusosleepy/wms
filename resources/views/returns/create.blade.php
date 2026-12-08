@extends('layouts.app')
@section('title', 'Catat Retur Barang')
@section('page-title', 'Retur Barang')
@section('breadcrumb', 'Transaksi / Retur Barang / Tambah')

@section('content')
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-undo-alt" style="color: var(--warning); margin-right: 8px;"></i>Form Retur Barang</span>
        <code style="background: rgba(245,158,11,.15); color: #fbbf24; padding: 4px 12px; border-radius: 6px; font-size: 13px;">{{ $returnCode }}</code>
    </div>
    <div class="card-body">
        <form action="{{ route('returns.store') }}" method="POST" id="returnForm">
            @csrf
            <div class="grid-3" style="margin-bottom: 12px;">
                <div class="form-group">
                    <label class="form-label">Jenis Retur <span style="color: var(--danger);">*</span></label>
                    <select name="type" id="returnType" class="form-select" required onchange="togglePartyFields()">
                        <option value="sales_return" {{ old('type', 'sales_return') === 'sales_return' ? 'selected' : '' }}>
                            Retur Penjualan (Barang kembali dari Customer ➔ Stok +)
                        </option>
                        <option value="purchase_return" {{ old('type') === 'purchase_return' ? 'selected' : '' }}>
                            Retur Supplier (Barang dikembalikan ke Supplier ➔ Stok -)
                        </option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Tanggal Retur <span style="color: var(--danger);">*</span></label>
                    <input type="date" name="date" class="form-control" value="{{ old('date', date('Y-m-d')) }}" required>
                </div>
                <div class="form-group" id="customerWrap">
                    <label class="form-label">Customer</label>
                    <select name="customer_id" id="customerSelect" class="form-select" onchange="syncPartyName(this)">
                        <option value="">-- Pilih Customer (opsional) --</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}" data-name="{{ $c->name }}" {{ old('customer_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group" id="supplierWrap" style="display:none;">
                    <label class="form-label">Supplier</label>
                    <select name="supplier_id" id="supplierSelect" class="form-select" onchange="syncPartyName(this)">
                        <option value="">-- Pilih Supplier (opsional) --</option>
                        @foreach($suppliers as $s)
                            <option value="{{ $s->id }}" data-name="{{ $s->name }}" {{ old('supplier_id') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid-2" style="margin-bottom: 12px;">
                <div class="form-group">
                    <label class="form-label">Gudang Lokasi <span style="color: var(--danger);">*</span></label>
                    <select name="warehouse_id" id="warehouseSelect" class="form-select" required onchange="loadRacks(this.value)">
                        <option value="">-- Pilih Gudang --</option>
                        @foreach($warehouses as $wh)
                            <option value="{{ $wh->id }}" {{ old('warehouse_id') == $wh->id ? 'selected' : '' }}>{{ $wh->code }} — {{ $wh->name }}</option>
                        @endforeach
                    </select>
                    @error('warehouse_id')<div class="form-error">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Rak Lokasi <span style="color: var(--danger);">*</span></label>
                    <select name="rack_id" id="rackSelect" class="form-select" required>
                        <option value="">-- Pilih gudang dulu --</option>
                    </select>
                    @error('rack_id')<div class="form-error">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="grid-2" style="margin-bottom: 16px;">
                <div class="form-group">
                    <label class="form-label">Nama Pihak Terkait (Manual)</label>
                    <input type="text" name="party_name" id="partyNameInput" class="form-control" value="{{ old('party_name') }}" placeholder="Otomatis terisi jika pilih customer/supplier">
                </div>
                <div class="form-group">
                    <label class="form-label">Alasan / Keterangan Retur</label>
                    <input type="text" name="description" class="form-control" value="{{ old('description') }}" placeholder="Contoh: Barang cacat, salah kirim, dll...">
                </div>
            </div>

            <div style="margin-bottom: 16px;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                    <h3 style="font-size: 14px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: .05em;">📦 Detail Barang Diretur</h3>
                    <button type="button" onclick="addRow()" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Tambah Barang</button>
                </div>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th style="width: 45%;">Barang</th>
                                <th style="width: 18%;">Jumlah</th>
                                <th style="width: 30%;">Catatan Item</th>
                                <th style="width: 7%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="detailBody"></tbody>
                    </table>
                </div>
            </div>

            <div style="display: flex; gap: 10px;">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan Retur</button>
                <a href="{{ route('returns.index') }}" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
const products = @json($products->keyBy('id'));
const oldProducts = @json(old('products', []));
let rowCount = 0;

function togglePartyFields() {
    const type = document.getElementById('returnType').value;
    document.getElementById('customerWrap').style.display = type === 'sales_return' ? 'block' : 'none';
    document.getElementById('supplierWrap').style.display = type === 'purchase_return' ? 'block' : 'none';
}

function syncPartyName(sel) {
    const opt = sel.options[sel.selectedIndex];
    if (sel.value && opt && opt.dataset.name) {
        document.getElementById('partyNameInput').value = opt.dataset.name;
    }
}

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

function addRow(preset = null) {
    const idx = rowCount++;
    const selectedProduct = preset ? preset.product_id : '';
    const options = `<option value="">-- Pilih Barang --</option>` +
        Object.values(products).map(p =>
            `<option value="${p.id}" ${selectedProduct == p.id ? 'selected' : ''}>[${p.code}] ${p.name} (${p.unit})</option>`
        ).join('');

    const qtyVal = preset ? (preset.quantity || 1) : 1;
    const noteVal = preset ? (preset.notes || '') : '';

    const row = `<tr id="row-${idx}">
        <td><select name="products[${idx}][product_id]" class="form-select" required>${options}</select></td>
        <td><input type="number" name="products[${idx}][quantity]" class="form-control" min="1" value="${qtyVal}" required></td>
        <td><input type="text" name="products[${idx}][notes]" class="form-control" value="${noteVal}" placeholder="Kondisi barang / alasan..."></td>
        <td><button type="button" onclick="removeRow(${idx})" class="btn btn-sm btn-danger"><i class="fas fa-times"></i></button></td>
    </tr>`;
    document.getElementById('detailBody').insertAdjacentHTML('beforeend', row);
}

function removeRow(idx) {
    const rows = document.getElementById('detailBody').querySelectorAll('tr');
    if (rows.length <= 1) { alert('Minimal 1 barang!'); return; }
    document.getElementById(`row-${idx}`).remove();
}

document.addEventListener('DOMContentLoaded', function () {
    togglePartyFields();
    const whSel = document.getElementById('warehouseSelect');
    const oldRackId = "{{ old('rack_id') }}";
    if (whSel && whSel.value) {
        loadRacks(whSel.value, oldRackId);
    }

    const oldList = Array.isArray(oldProducts) ? oldProducts : Object.values(oldProducts);
    if (oldList.length > 0) {
        oldList.forEach(item => addRow(item));
    } else {
        addRow();
    }
});
</script>
@endpush
