@extends('layouts.app')
@section('title', 'Catat Barang Masuk')
@section('page-title', 'Catat Barang Masuk')
@section('breadcrumb', 'Transaksi / Barang Masuk / Tambah')

@section('content')
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-arrow-down" style="color: var(--success); margin-right: 8px;"></i>Form Barang Masuk</span>
        <code style="background: rgba(16,185,129,.15); color: #34d399; padding: 4px 12px; border-radius: 6px; font-size: 13px;">{{ $transactionCode }}</code>
    </div>
    <div class="card-body">
        <form action="{{ route('incoming.store') }}" method="POST" id="incomingForm">
            @csrf
            <div class="grid-3" style="margin-bottom: 8px;">
                <div class="form-group">
                    <label class="form-label">Tanggal <span style="color: var(--danger);">*</span></label>
                    <input type="date" name="date" class="form-control" value="{{ date('Y-m-d') }}" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Supplier</label>
                    <select name="supplier_id" class="form-select">
                        <option value="">-- Pilih Supplier --</option>
                        @foreach($suppliers as $sup)
                            <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Keterangan</label>
                    <input type="text" name="description" class="form-control" placeholder="Catatan...">
                </div>
            </div>

            <div style="margin-bottom: 16px;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                    <h3 style="font-size: 14px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: .05em;">📦 Detail Barang</h3>
                    <button type="button" onclick="addRow()" class="btn btn-success btn-sm"><i class="fas fa-plus"></i> Tambah Barang</button>
                </div>
                <div class="table-wrapper">
                    <table id="detailTable">
                        <thead>
                            <tr>
                                <th style="width: 35%;">Barang</th>
                                <th style="width: 15%;">Jumlah</th>
                                <th style="width: 20%;">Harga Beli (Rp)</th>
                                <th style="width: 20%;">Subtotal</th>
                                <th style="width: 10%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="detailBody">
                            <tr id="row-0">
                                <td>
                                    <select name="products[0][product_id]" class="form-select product-select" required onchange="updateUnit(this, 0)">
                                        <option value="">-- Pilih Barang --</option>
                                        @foreach($products as $p)
                                            <option value="{{ $p->id }}" data-unit="{{ $p->unit }}" data-price="{{ $p->price }}">
                                                [{{ $p->code }}] {{ $p->name }} (Stok: {{ $p->stock }} {{ $p->unit }})
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <input type="number" name="products[0][quantity]" class="form-control qty-input" min="1" value="1" required oninput="calcSubtotal(0)">
                                </td>
                                <td>
                                    <input type="number" name="products[0][price]" class="form-control price-input" min="0" value="0" step="100" oninput="calcSubtotal(0)">
                                </td>
                                <td>
                                    <div class="subtotal-0" style="font-weight: 700; color: var(--success); font-size: 14px;">Rp 0</div>
                                </td>
                                <td>
                                    <button type="button" onclick="removeRow(0)" class="btn btn-sm btn-danger"><i class="fas fa-times"></i></button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div style="text-align: right; margin-top: 12px; padding: 16px; background: rgba(16,185,129,.08); border-radius: 10px; border: 1px solid rgba(16,185,129,.2);">
                    <strong style="font-size: 15px;">Total Nilai: </strong>
                    <span id="grandTotal" style="font-size: 20px; font-weight: 800; color: var(--success);">Rp 0</span>
                </div>
            </div>

            <div style="display: flex; gap: 10px;">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan Transaksi</button>
                <a href="{{ route('incoming.index') }}" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
const products = @json($products->keyBy('id'));
let rowCount = 1;

function addRow() {
    const idx = rowCount++;
    const options = `<option value="">-- Pilih Barang --</option>` +
        Object.values(products).map(p =>
            `<option value="${p.id}" data-unit="${p.unit}" data-price="${p.price}">[${p.code}] ${p.name} (Stok: ${p.stock} ${p.unit})</option>`
        ).join('');

    const row = `<tr id="row-${idx}">
        <td>
            <select name="products[${idx}][product_id]" class="form-select product-select" required onchange="updateUnit(this, ${idx})">${options}</select>
        </td>
        <td><input type="number" name="products[${idx}][quantity]" class="form-control qty-input" min="1" value="1" required oninput="calcSubtotal(${idx})"></td>
        <td><input type="number" name="products[${idx}][price]" class="form-control price-input" min="0" value="0" step="100" oninput="calcSubtotal(${idx})"></td>
        <td><div class="subtotal-${idx}" style="font-weight: 700; color: var(--success); font-size: 14px;">Rp 0</div></td>
        <td><button type="button" onclick="removeRow(${idx})" class="btn btn-sm btn-danger"><i class="fas fa-times"></i></button></td>
    </tr>`;
    document.getElementById('detailBody').insertAdjacentHTML('beforeend', row);
}

function removeRow(idx) {
    const rows = document.getElementById('detailBody').querySelectorAll('tr');
    if (rows.length <= 1) { alert('Minimal 1 barang!'); return; }
    document.getElementById('row-' + idx).remove();
    calcGrandTotal();
}

function updateUnit(sel, idx) {
    const opt = sel.options[sel.selectedIndex];
    const price = opt.dataset.price || 0;
    const row = document.getElementById('row-' + idx);
    row.querySelector('.price-input').value = price;
    calcSubtotal(idx);
}

function calcSubtotal(idx) {
    const row = document.getElementById('row-' + idx);
    if (!row) return;
    const qty = parseFloat(row.querySelector('.qty-input').value) || 0;
    const price = parseFloat(row.querySelector('.price-input').value) || 0;
    const sub = qty * price;
    row.querySelector('.subtotal-' + idx).textContent = 'Rp ' + sub.toLocaleString('id-ID');
    calcGrandTotal();
}

function calcGrandTotal() {
    let total = 0;
    document.querySelectorAll('[class^="subtotal-"]').forEach(el => {
        total += parseFloat(el.textContent.replace(/[^0-9]/g, '')) || 0;
    });
    document.getElementById('grandTotal').textContent = 'Rp ' + total.toLocaleString('id-ID');
}
</script>
@endpush
