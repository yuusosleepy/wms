@extends('layouts.app')
@section('title', 'Catat Penjualan')
@section('page-title', 'Penjualan Barang')
@section('breadcrumb', 'Transaksi / Penjualan / Tambah')

@section('content')
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-shopping-cart" style="color: var(--primary-light); margin-right: 8px;"></i>Form Penjualan Barang</span>
        <code style="background: rgba(79,70,229,.2); color: #a5b4fc; padding: 4px 12px; border-radius: 6px; font-size: 13px;">{{ $transactionCode }}</code>
    </div>
    <div class="card-body">
        <form action="{{ route('outgoing.store') }}" method="POST" id="salesForm">
            @csrf
            <div class="grid-2" style="margin-bottom: 12px;">
                <div class="form-group">
                    <label class="form-label">Tanggal Penjualan <span style="color: var(--danger);">*</span></label>
                    <input type="date" name="date" class="form-control" value="{{ old('date', date('Y-m-d')) }}" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Pilih Customer (Master Data)</label>
                    <select name="customer_id" id="customerSelect" class="form-select" onchange="fillCustomerInfo(this)">
                        <option value="">-- Customer Baru / Input Manual --</option>
                        @foreach($customers as $cust)
                            <option value="{{ $cust->id }}"
                                data-name="{{ $cust->name }}"
                                data-address="{{ $cust->address }}"
                                {{ old('customer_id') == $cust->id ? 'selected' : '' }}>
                                [{{ $cust->code }}] {{ $cust->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('customer_id')<div class="form-error">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="grid-3" style="margin-bottom: 16px;">
                <div class="form-group">
                    <label class="form-label">Nama Customer / Pembeli <span style="color: var(--danger);">*</span></label>
                    <input type="text" name="receiver" id="receiverInput" class="form-control" value="{{ old('receiver') }}" placeholder="Contoh: PT Sumber Makmur, John Doe" required>
                    @error('receiver')<div class="form-error">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Alamat / Tujuan Pengiriman</label>
                    <input type="text" name="destination" id="destinationInput" class="form-control" value="{{ old('destination') }}" placeholder="Alamat kirim (opsional)">
                </div>
                <div class="form-group">
                    <label class="form-label">Catatan Transaksi</label>
                    <input type="text" name="description" class="form-control" value="{{ old('description') }}" placeholder="Catatan tambahan (opsional)...">
                </div>
            </div>

            <div style="margin-bottom: 16px;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; gap: 10px; flex-wrap: wrap;">
                    <div>
                        <h3 style="font-size: 14px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: .05em;">📦 Item Penjualan</h3>
                        <div style="font-size: 12px; color: var(--text-muted); margin-top: 2px;">Barang yang sama boleh diambil dari beberapa gudang / rak berbeda dalam 1 faktur.</div>
                    </div>
                    <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                        <input type="text" id="barcodeScanInput" class="form-control" style="padding: 6px 12px; font-size: 12.5px; width: 240px;"
                            placeholder="Scan barcode / kode + Enter..." onkeydown="handleBarcodeScan(event)">
                        <button type="button" onclick="addRow()" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Tambah Item</button>
                    </div>
                </div>
                <div class="table-wrapper">
                    <table id="detailTable">
                        <thead>
                            <tr>
                                <th style="width: 25%;">Barang</th>
                                <th style="width: 20%;">Gudang Asal</th>
                                <th style="width: 15%;">Rak Asal</th>
                                <th style="width: 10%;">Jumlah</th>
                                <th style="width: 15%;">Harga Jual (Rp)</th>
                                <th style="width: 15%;">Subtotal</th>
                                <th style="width: 5%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="detailBody"></tbody>
                    </table>
                </div>
                <div style="text-align: right; margin-top: 12px; padding: 16px; background: rgba(79,70,229,.08); border-radius: 10px; border: 1px solid rgba(79,70,229,.2);">
                    <strong style="font-size: 15px;">Total Penjualan: </strong>
                    <span id="grandTotal" style="font-size: 20px; font-weight: 800; color: var(--primary-light);">Rp 0</span>
                </div>
            </div>

            <div style="display: flex; gap: 10px;">
                <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Selesaikan Penjualan</button>
                <a href="{{ route('outgoing.index') }}" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
const products = @json($products->keyBy('id'));
const oldProducts = @json(old('products', []));
let rowLocations = {}; // idx => locations array
let rowCount = 0;

function fillCustomerInfo(sel) {
    const opt = sel.options[sel.selectedIndex];
    const receiverInput = document.getElementById('receiverInput');
    const destinationInput = document.getElementById('destinationInput');
    if (sel.value && opt) {
        receiverInput.value = opt.dataset.name || '';
        if (opt.dataset.address) {
            destinationInput.value = opt.dataset.address;
        }
    }
}

function handleProductChange(sel, idx, presetWh = null, presetRack = null, presetPrice = null) {
    const productId = sel.value;
    const whSel = document.querySelector(`.warehouse-select-${idx}`);
    const rackSel = document.querySelector(`.rack-select-${idx}`);
    const row = document.getElementById(`row-${idx}`);

    // Auto isi harga jual default dari master barang (fallback ke harga beli)
    const opt = sel.options[sel.selectedIndex];
    if (presetPrice !== null && presetPrice !== undefined) {
        row.querySelector('.price-input').value = presetPrice;
    } else if (opt && opt.dataset.sellPrice) {
        row.querySelector('.price-input').value = opt.dataset.sellPrice;
    }

    whSel.innerHTML = '<option value="">Memuat gudang...</option>';
    rackSel.innerHTML = '<option value="">-- Pilih gudang dulu --</option>';
    row.querySelector(`.stock-hint-${idx}`).textContent = '';

    if (!productId) {
        whSel.innerHTML = '<option value="">-- Pilih barang dulu --</option>';
        calcSubtotal(idx);
        return;
    }

    fetch(`/api/stock-locations?product_id=${productId}`)
        .then(r => r.json())
        .then(locations => {
            rowLocations[idx] = locations;
            if (locations.length === 0) {
                whSel.innerHTML = '<option value="">Stok kosong di semua lokasi</option>';
                return;
            }

            const whMap = {};
            locations.forEach(loc => {
                if (loc.warehouse) whMap[loc.warehouse_id] = loc.warehouse;
            });

            whSel.innerHTML = '<option value="">-- Pilih Gudang --</option>' +
                Object.values(whMap).map(w => `<option value="${w.id}" ${presetWh == w.id ? 'selected' : ''}>${w.code} — ${w.name}</option>`).join('');

            if (presetWh) {
                handleWarehouseChange(whSel, idx, presetRack);
            }
            calcSubtotal(idx);
        });
}

function handleWarehouseChange(sel, idx, presetRack = null) {
    const warehouseId = sel.value;
    const rackSel = document.querySelector(`.rack-select-${idx}`);
    const locations = rowLocations[idx] || [];

    if (!warehouseId) {
        rackSel.innerHTML = '<option value="">-- Pilih gudang dulu --</option>';
        return;
    }

    const racks = locations.filter(loc => loc.warehouse_id == warehouseId);
    rackSel.innerHTML = '<option value="">-- Pilih Rak --</option>' +
        racks.map(loc => `<option value="${loc.rack_id}" data-qty="${loc.quantity}" ${presetRack == loc.rack_id ? 'selected' : ''}>${loc.rack.code} — ${loc.rack.name} (Stok: ${loc.quantity})</option>`).join('');

    if (presetRack) {
        handleRackChange(rackSel, idx);
    }
}

function handleRackChange(sel, idx) {
    const opt = sel.options[sel.selectedIndex];
    const qty = opt ? parseInt(opt.dataset.qty) : 0;
    const row = document.getElementById(`row-${idx}`);
    const hint = row.querySelector(`.stock-hint-${idx}`);
    const qtyInput = row.querySelector('.qty-input');

    if (qty > 0) {
        hint.textContent = `Tersedia: ${qty}`;
        qtyInput.max = qty;
    } else {
        hint.textContent = '';
        qtyInput.removeAttribute('max');
    }
    calcSubtotal(idx);
}

function addRow(preset = null) {
    const idx = rowCount++;
    const selectedProduct = preset ? preset.product_id : '';
    const options = `<option value="">-- Pilih Barang --</option>` +
        Object.values(products).map(p => {
            const defaultSell = (p.sell_price && parseFloat(p.sell_price) > 0) ? p.sell_price : p.price;
            const selAttr = selectedProduct == p.id ? 'selected' : '';
            return `<option value="${p.id}" data-sell-price="${defaultSell}" data-unit="${p.unit}" ${selAttr}>[${p.code}] ${p.name}</option>`;
        }).join('');

    const qtyVal = preset ? (preset.quantity || 1) : 1;
    const priceVal = preset ? (preset.sell_price || 0) : 0;

    const row = `<tr id="row-${idx}">
        <td><select name="products[${idx}][product_id]" class="form-select product-select" required onchange="handleProductChange(this, ${idx})">${options}</select></td>
        <td><select name="products[${idx}][warehouse_id]" class="form-select warehouse-select-${idx}" required onchange="handleWarehouseChange(this, ${idx})"><option value="">-- Pilih barang dulu --</option></select></td>
        <td><select name="products[${idx}][rack_id]" class="form-select rack-select-${idx}" required onchange="handleRackChange(this, ${idx})"><option value="">-- Pilih gudang dulu --</option></select></td>
        <td><input type="number" name="products[${idx}][quantity]" class="form-control qty-input" min="1" value="${qtyVal}" required oninput="calcSubtotal(${idx})"><div class="stock-hint-${idx}" style="font-size:11px; color:var(--text-muted); margin-top:2px;"></div></td>
        <td><input type="number" name="products[${idx}][sell_price]" class="form-control price-input" min="0" value="${priceVal}" step="100" oninput="calcSubtotal(${idx})"></td>
        <td><div class="subtotal-${idx}" style="font-weight: 700; color: var(--primary-light); font-size: 14px;">Rp 0</div></td>
        <td><button type="button" onclick="removeRow(${idx})" class="btn btn-sm btn-danger"><i class="fas fa-times"></i></button></td>
    </tr>`;
    document.getElementById('detailBody').insertAdjacentHTML('beforeend', row);

    if (preset && preset.product_id) {
        const prodSel = document.querySelector(`#row-${idx} .product-select`);
        handleProductChange(prodSel, idx, preset.warehouse_id || null, preset.rack_id || null, preset.sell_price ?? null);
    }
}

function removeRow(idx) {
    const rows = document.getElementById('detailBody').querySelectorAll('tr');
    if (rows.length <= 1) { alert('Minimal 1 item!'); return; }
    document.getElementById(`row-${idx}`).remove();
    delete rowLocations[idx];
    calcGrandTotal();
}

function calcSubtotal(idx) {
    const row = document.getElementById(`row-${idx}`);
    if (!row) return;
    const qty = parseFloat(row.querySelector('.qty-input').value) || 0;
    const price = parseFloat(row.querySelector('.price-input').value) || 0;
    const sub = qty * price;
    row.querySelector(`.subtotal-${idx}`).textContent = 'Rp ' + sub.toLocaleString('id-ID');
    calcGrandTotal();
}

function calcGrandTotal() {
    let total = 0;
    document.querySelectorAll('[class^="subtotal-"]').forEach(el => {
        total += parseFloat(el.textContent.replace(/[^0-9]/g, '')) || 0;
    });
    document.getElementById('grandTotal').textContent = 'Rp ' + total.toLocaleString('id-ID');
}

function handleBarcodeScan(e) {
    if (e.key !== 'Enter') return;
    e.preventDefault();
    const input = e.target;
    const code = input.value.trim().toLowerCase();
    if (!code) return;

    const matched = Object.values(products).find(p => p.code.toLowerCase() === code);
    if (!matched) {
        alert('Barang aktif dengan stok tersedia untuk kode "' + input.value.trim() + '" tidak ditemukan.');
        input.select();
        return;
    }

    let targetSelect = Array.from(document.querySelectorAll('#detailBody .product-select'))
        .find(sel => !sel.value);
    if (!targetSelect) {
        addRow();
        const selects = document.querySelectorAll('#detailBody .product-select');
        targetSelect = selects[selects.length - 1];
    }

    targetSelect.value = matched.id;
    const rowIdx = targetSelect.closest('tr').id.replace('row-', '');
    handleProductChange(targetSelect, rowIdx);
    input.value = '';
}

document.addEventListener('DOMContentLoaded', function () {
    const oldList = Array.isArray(oldProducts) ? oldProducts : Object.values(oldProducts);
    if (oldList.length > 0) {
        oldList.forEach(item => addRow(item));
    } else {
        addRow();
    }
});
</script>
@endpush
