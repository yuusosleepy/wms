@extends('layouts.app')

@section('title', 'Buat Stock Opname')
@section('page-title', 'Buat Stock Opname')
@section('breadcrumb', 'Stok / Stock Opname / Buat Baru')

@section('content')
    <div class="card">
        <div class="card-header">
            <span class="card-title">
                <i class="fas fa-clipboard-check" style="color: var(--primary-light); margin-right: 8px;"></i>
                Form Stock Opname per Gudang &amp; Rak
            </span>

            <code style="background: rgba(79,70,229,.15); color: var(--primary-light); padding: 4px 12px; border-radius: 6px; font-size: 13px;">
                {{ $opnameCode }}
            </code>
        </div>

        <div class="card-body">
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i>
                <div>
                    <strong>Perhatian!</strong>
                    Setelah disimpan, stok sistem pada <strong>Gudang &amp; Rak yang dipilih</strong> akan disesuaikan langsung dengan stok fisik yang diinput.
                </div>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <div>
                        <strong>Periksa kembali input Anda.</strong>
                        <ul style="margin: 8px 0 0 18px;">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <form action="{{ route('opname.store') }}" method="POST">
                @csrf

                <div class="grid-3" style="margin-bottom: 16px;">
                    <div class="form-group">
                        <label class="form-label">Tanggal Opname <span style="color: var(--danger);">*</span></label>
                        <input type="date" name="date" class="form-control"
                            value="{{ old('date', date('Y-m-d')) }}" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Gudang yang Diopname <span style="color: var(--danger);">*</span></label>
                        <select name="warehouse_id" id="opnameWarehouse" class="form-select" required onchange="onWarehouseChange(this.value)">
                            <option value="">-- Pilih Gudang --</option>
                            @foreach($warehouses as $wh)
                                <option value="{{ $wh->id }}" {{ old('warehouse_id') == $wh->id ? 'selected' : '' }}>
                                    {{ $wh->code }} — {{ $wh->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('warehouse_id')<div class="form-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label">Rak yang Diopname <span style="color: var(--danger);">*</span></label>
                        <select name="rack_id" id="opnameRack" class="form-select" required onchange="refreshLocationStocks()">
                            <option value="">-- Pilih gudang dulu --</option>
                        </select>
                        @error('rack_id')<div class="form-error">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label class="form-label">Keterangan</label>
                    <input type="text" name="description" class="form-control"
                        placeholder="Keterangan opname (misal: Opname Bulanan Rak A1)..."
                        value="{{ old('description') }}">
                </div>

                <div style="margin-bottom: 12px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
                    <h3 style="font-size: 14px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: .05em;">
                        <i class="fas fa-boxes"></i> Daftar Barang
                    </h3>
                    <div style="font-size: 12px; color: var(--text-muted);">
                        Stok Sistem otomatis menyesuaikan gudang &amp; rak yang dipilih
                    </div>
                </div>

                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Kode</th>
                                <th>Nama Barang</th>
                                <th>Kategori</th>
                                <th>Stok Sistem (Lokasi Ini)</th>
                                <th>Stok Fisik <span style="color: var(--danger);">*</span></th>
                                <th>Selisih</th>
                                <th>Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($products as $i => $product)
                                <tr data-product-id="{{ $product->id }}">
                                    <td>{{ $i + 1 }}</td>

                                    <td>
                                        <code style="background: rgba(79,70,229,.15); color: var(--primary-light); padding: 2px 6px; border-radius: 4px; font-size: 11px;">
                                            {{ $product->code }}
                                        </code>
                                    </td>

                                    <td style="font-weight: 600;">{{ $product->name }}</td>
                                    <td>{{ $product->category->name ?? '-' }}</td>

                                    <td>
                                        <strong class="system-stock-display">0</strong>
                                        <small style="color: var(--text-muted);">{{ $product->unit }}</small>
                                    </td>

                                    <td>
                                        <input type="hidden"
                                            name="products[{{ $i }}][product_id]"
                                            value="{{ $product->id }}">

                                        <input type="number"
                                            name="products[{{ $i }}][physical_stock]"
                                            class="form-control physical-input"
                                            data-system="0"
                                            min="0"
                                            step="1"
                                            value="{{ old('products.' . $i . '.physical_stock', 0) }}"
                                            data-has-old="{{ old('products.' . $i . '.physical_stock') !== null ? '1' : '0' }}"
                                            required
                                            style="width: 100px;">
                                    </td>

                                    <td>
                                        <strong class="difference">0</strong>
                                    </td>

                                    <td>
                                        <input type="text"
                                            name="products[{{ $i }}][notes]"
                                            class="form-control"
                                            placeholder="Catatan (opsional)"
                                            value="{{ old('products.' . $i . '.notes') }}"
                                            style="min-width: 150px;">
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" style="text-align: center; padding: 24px;">
                                        Belum ada barang aktif yang bisa diopname.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($products->isNotEmpty())
                    <div style="margin-top: 20px; display: flex; gap: 10px; flex-wrap: wrap;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Simpan Opname
                        </button>
                        <a href="{{ route('opname.index') }}" class="btn btn-secondary">Batal</a>
                    </div>
                @else
                    <div style="margin-top: 20px;">
                        <a href="{{ route('opname.index') }}" class="btn btn-secondary">Kembali</a>
                    </div>
                @endif
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
const stockMap = @json($stockMap);
const warehousesData = @json($warehouses->keyBy('id'));

function onWarehouseChange(warehouseId, presetRackId = null) {
    const rackSel = document.getElementById('opnameRack');
    rackSel.innerHTML = '<option value="">-- Pilih Rak --</option>';

    if (warehouseId && warehousesData[warehouseId] && warehousesData[warehouseId].racks) {
        const racks = warehousesData[warehouseId].racks;
        rackSel.innerHTML = '<option value="">-- Pilih Rak --</option>' +
            racks.map(r => `<option value="${r.id}" ${presetRackId == r.id ? 'selected' : ''}>${r.code} — ${r.name}</option>`).join('');
    }
    refreshLocationStocks();
}

function refreshLocationStocks() {
    const whId = document.getElementById('opnameWarehouse').value;
    const rackId = document.getElementById('opnameRack').value;

    document.querySelectorAll('tbody tr[data-product-id]').forEach(row => {
        const prodId = row.dataset.productId;
        const key = `${prodId}:${whId}:${rackId}`;
        const sysQty = (whId && rackId && stockMap[key] !== undefined) ? Number(stockMap[key]) : 0;

        row.querySelector('.system-stock-display').textContent = sysQty;
        const input = row.querySelector('.physical-input');
        input.dataset.system = sysQty;
        if (input.dataset.hasOld !== '1') {
            input.value = sysQty;
        }
        updateDifference(input);
    });
}

function updateDifference(input) {
    const systemStock = Number(input.dataset.system || 0);
    const physicalStock = input.value === '' ? 0 : Number(input.value);
    const difference = physicalStock - systemStock;
    const row = input.closest('tr');
    const output = row.querySelector('.difference');

    output.textContent = difference > 0 ? '+' + difference : difference;
    if (difference > 0) {
        output.style.color = 'var(--success)';
    } else if (difference < 0) {
        output.style.color = 'var(--danger)';
    } else {
        output.style.color = 'var(--text-muted)';
    }
}

document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.physical-input').forEach(input => {
        input.addEventListener('input', function () {
            input.dataset.hasOld = '1';
            updateDifference(input);
        });
    });

    const whSel = document.getElementById('opnameWarehouse');
    const oldRack = "{{ old('rack_id') }}";
    if (whSel.value) {
        onWarehouseChange(whSel.value, oldRack);
    }
});
</script>
@endpush
