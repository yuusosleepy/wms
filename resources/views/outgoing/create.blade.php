@extends('layouts.app')
@section('title', 'Catat Barang Keluar')
@section('page-title', 'Catat Barang Keluar')
@section('breadcrumb', 'Transaksi / Barang Keluar / Tambah')

@section('content')
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-arrow-up" style="color: var(--warning); margin-right: 8px;"></i>Form Barang Keluar</span>
        <code style="background: rgba(245,158,11,.15); color: #fbbf24; padding: 4px 12px; border-radius: 6px; font-size: 13px;">{{ $transactionCode }}</code>
    </div>
    <div class="card-body">
        <form action="{{ route('outgoing.store') }}" method="POST" id="outgoingForm">
            @csrf
            <div class="grid-2" style="margin-bottom: 8px;">
                <div class="form-group">
                    <label class="form-label">Tanggal <span style="color: var(--danger);">*</span></label>
                    <input type="date" name="date" class="form-control" value="{{ date('Y-m-d') }}" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Tujuan</label>
                    <input type="text" name="destination" class="form-control" placeholder="Ruang IT, Lantai 2...">
                </div>
                <div class="form-group">
                    <label class="form-label">Penerima</label>
                    <input type="text" name="receiver" class="form-control" placeholder="Nama penerima...">
                </div>
                <div class="form-group">
                    <label class="form-label">Keterangan</label>
                    <input type="text" name="description" class="form-control" placeholder="Catatan...">
                </div>
            </div>

            <div style="margin-bottom: 16px;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                    <h3 style="font-size: 14px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: .05em;">📦 Detail Barang</h3>
                    <button type="button" onclick="addRow()" class="btn btn-warning btn-sm"><i class="fas fa-plus"></i> Tambah Barang</button>
                </div>
                <div class="table-wrapper">
                    <table id="detailTable">
                        <thead>
                            <tr>
                                <th style="width: 50%;">Barang</th>
                                <th style="width: 25%;">Jumlah</th>
                                <th style="width: 15%;">Stok Tersedia</th>
                                <th style="width: 10%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="detailBody">
                            <tr id="row-0">
                                <td>
                                    <select name="products[0][product_id]" class="form-select product-select" required onchange="updateStock(this, 0)">
                                        <option value="">-- Pilih Barang --</option>
                                        @foreach($products as $p)
                                            <option value="{{ $p->id }}" data-stock="{{ $p->stock }}" data-unit="{{ $p->unit }}">
                                                [{{ $p->code }}] {{ $p->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <input type="number" name="products[0][quantity]" id="qty-0" class="form-control" min="1" value="1" required>
                                </td>
                                <td>
                                    <span id="stock-0" style="font-size: 13px; color: var(--text-muted);">-</span>
                                </td>
                                <td>
                                    <button type="button" onclick="removeRow(0)" class="btn btn-sm btn-danger"><i class="fas fa-times"></i></button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div style="display: flex; gap: 10px;">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan Transaksi</button>
                <a href="{{ route('outgoing.index') }}" class="btn btn-secondary">Batal</a>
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
            `<option value="${p.id}" data-stock="${p.stock}" data-unit="${p.unit}">[${p.code}] ${p.name}</option>`
        ).join('');
    const row = `<tr id="row-${idx}">
        <td><select name="products[${idx}][product_id]" class="form-select" required onchange="updateStock(this, ${idx})">${options}</select></td>
        <td><input type="number" name="products[${idx}][quantity]" id="qty-${idx}" class="form-control" min="1" value="1" required></td>
        <td><span id="stock-${idx}" style="font-size: 13px; color: var(--text-muted);">-</span></td>
        <td><button type="button" onclick="removeRow(${idx})" class="btn btn-sm btn-danger"><i class="fas fa-times"></i></button></td>
    </tr>`;
    document.getElementById('detailBody').insertAdjacentHTML('beforeend', row);
}

function removeRow(idx) {
    const rows = document.getElementById('detailBody').querySelectorAll('tr');
    if (rows.length <= 1) { alert('Minimal 1 barang!'); return; }
    document.getElementById('row-' + idx).remove();
}

function updateStock(sel, idx) {
    const opt = sel.options[sel.selectedIndex];
    const stock = opt.dataset.stock || '-';
    const unit = opt.dataset.unit || '';
    const el = document.getElementById('stock-' + idx);
    el.textContent = stock + ' ' + unit;
    el.style.color = parseInt(stock) > 0 ? '#34d399' : '#f87171';
    document.getElementById('qty-' + idx).max = stock;
}
</script>
@endpush
