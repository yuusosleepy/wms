@extends('layouts.app')
@section('title', 'Transfer Barang')
@section('page-title', 'Transfer Barang Antar Gudang / Rak')
@section('breadcrumb', 'Transaksi / Transfer Barang / Tambah')

@section('content')
<div style="max-width: 800px;">
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-exchange-alt" style="color: var(--primary-light); margin-right: 8px;"></i>Form Transfer Barang</span>
            <code style="background: rgba(79,70,229,.2); color: #a5b4fc; padding: 4px 12px; border-radius: 6px; font-size: 13px;">{{ $transactionCode }}</code>
        </div>
        <div class="card-body">
            <form action="{{ route('mutations.store') }}" method="POST">
                @csrf
                <div class="grid-2" style="margin-bottom:16px;">
                    <div class="form-group">
                        <label class="form-label">Tanggal Transfer <span style="color: var(--danger);">*</span></label>
                        <input type="date" name="date" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Pilih Barang <span style="color: var(--danger);">*</span></label>
                        <select name="product_id" id="productSelect" class="form-select" required onchange="loadProductLocations(this.value)">
                            <option value="">-- Pilih Barang yang Akan Ditransfer --</option>
                            @foreach($products as $p)
                                <option value="{{ $p->id }}" data-unit="{{ $p->unit }}"
                                    {{ old('product_id', request('product_id')) == $p->id ? 'selected' : '' }}>
                                    [{{ $p->code }}] {{ $p->name }} (Total Stok: {{ $p->totalStock() }} {{ $p->unit }})
                                </option>
                            @endforeach
                        </select>
                        @error('product_id')<div class="form-error">{{ $message }}</div>@enderror
                    </div>
                </div>

                {{-- Box Asal & Tujuan --}}
                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px; margin-bottom:20px;">
                    {{-- Lokasi Asal --}}
                    <div style="padding:16px; background:rgba(239,68,68,.05); border:1px solid rgba(239,68,68,.2); border-radius:12px;">
                        <div style="font-size:13px; font-weight:700; color:#f87171; margin-bottom:12px; text-transform:uppercase; letter-spacing:.05em;">
                            <i class="fas fa-sign-out-alt"></i> Lokasi Asal
                        </div>
                        <div class="form-group">
                            <label class="form-label">Gudang Asal <span style="color: var(--danger);">*</span></label>
                            <select name="from_warehouse_id" id="fromWarehouseSelect" class="form-select" required onchange="updateFromRacks(this.value)">
                                <option value="">-- Pilih barang dulu --</option>
                            </select>
                            @error('from_warehouse_id')<div class="form-error">{{ $message }}</div>@enderror
                        </div>
                        <div class="form-group">
                            <label class="form-label">Rak Asal <span style="color: var(--danger);">*</span></label>
                            <select name="from_rack_id" id="fromRackSelect" class="form-select" required onchange="updateAvailableStock()">
                                <option value="">-- Pilih gudang asal dulu --</option>
                            </select>
                            @error('from_rack_id')<div class="form-error">{{ $message }}</div>@enderror
                        </div>
                        <div style="padding:8px 12px; background:rgba(0,0,0,.2); border-radius:8px; font-size:12px; color:var(--text-muted);">
                            Stok tersedia di lokasi ini: <strong id="availableStock" style="color:var(--text);">-</strong>
                        </div>
                    </div>

                    {{-- Lokasi Tujuan --}}
                    <div style="padding:16px; background:rgba(16,185,129,.05); border:1px solid rgba(16,185,129,.2); border-radius:12px;">
                        <div style="font-size:13px; font-weight:700; color:#34d399; margin-bottom:12px; text-transform:uppercase; letter-spacing:.05em;">
                            <i class="fas fa-sign-in-alt"></i> Lokasi Tujuan
                        </div>
                        <div class="form-group">
                            <label class="form-label">Gudang Tujuan <span style="color: var(--danger);">*</span></label>
                            <select name="to_warehouse_id" id="toWarehouseSelect" class="form-select" required onchange="loadToRacks(this.value)">
                                <option value="">-- Pilih Gudang Tujuan --</option>
                                @foreach($warehouses as $wh)
                                    <option value="{{ $wh->id }}">{{ $wh->code }} — {{ $wh->name }}</option>
                                @endforeach
                            </select>
                            @error('to_warehouse_id')<div class="form-error">{{ $message }}</div>@enderror
                        </div>
                        <div class="form-group">
                            <label class="form-label">Rak Tujuan <span style="color: var(--danger);">*</span></label>
                            <select name="to_rack_id" id="toRackSelect" class="form-select" required>
                                <option value="">-- Pilih gudang tujuan dulu --</option>
                            </select>
                            @error('to_rack_id')<div class="form-error">{{ $message }}</div>@enderror
                        </div>
                        <div style="padding:8px 12px; background:rgba(0,0,0,.2); border-radius:8px; font-size:12px; color:var(--text-muted);">
                            Bisa pindah ke rak lain dalam gudang sama, atau ke gudang lain.
                        </div>
                    </div>
                </div>

                <div class="grid-2" style="margin-bottom:16px;">
                    <div class="form-group">
                        <label class="form-label">Jumlah yang Dipindahkan <span style="color: var(--danger);">*</span></label>
                        <input type="number" name="quantity" id="quantityInput" class="form-control" min="1" value="1" required>
                        @error('quantity')<div class="form-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label">Keterangan / Alasan Transfer</label>
                        <input type="text" name="description" class="form-control" placeholder="Contoh: Reorganisasi rak, mutasi ke cabang...">
                    </div>
                </div>

                <div style="display:flex; gap:10px;">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Proses Transfer</button>
                    <a href="{{ route('mutations.index') }}" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let currentProductLocations = [];

function loadProductLocations(productId, selectedWh = null, selectedRack = null) {
    const fromWhSel = document.getElementById('fromWarehouseSelect');
    const fromRackSel = document.getElementById('fromRackSelect');
    fromWhSel.innerHTML = '<option value="">Memuat lokasi...</option>';
    fromRackSel.innerHTML = '<option value="">-- Pilih gudang asal dulu --</option>';
    document.getElementById('availableStock').textContent = '-';

    if (!productId) {
        fromWhSel.innerHTML = '<option value="">-- Pilih barang dulu --</option>';
        return;
    }

    fetch(`/api/stock-locations?product_id=${productId}`)
        .then(r => r.json())
        .then(locations => {
            currentProductLocations = locations;
            if (locations.length === 0) {
                fromWhSel.innerHTML = '<option value="">Barang ini tidak punya stok di manapun</option>';
                return;
            }

            // Unikkan warehouse
            const whMap = {};
            locations.forEach(loc => {
                if (loc.warehouse) whMap[loc.warehouse_id] = loc.warehouse;
            });

            fromWhSel.innerHTML = '<option value="">-- Pilih Gudang Asal --</option>' +
                Object.values(whMap).map(w => `<option value="${w.id}" ${selectedWh == w.id ? 'selected' : ''}>${w.code} — ${w.name}</option>`).join('');

            if (selectedWh) {
                updateFromRacks(selectedWh, selectedRack);
            }
        });
}

function updateFromRacks(warehouseId, selectedRack = null) {
    const fromRackSel = document.getElementById('fromRackSelect');
    document.getElementById('availableStock').textContent = '-';

    if (!warehouseId) {
        fromRackSel.innerHTML = '<option value="">-- Pilih gudang asal dulu --</option>';
        return;
    }

    const racks = currentProductLocations.filter(loc => loc.warehouse_id == warehouseId);
    fromRackSel.innerHTML = '<option value="">-- Pilih Rak Asal --</option>' +
        racks.map(loc => `<option value="${loc.rack_id}" data-qty="${loc.quantity}" ${selectedRack == loc.rack_id ? 'selected' : ''}>${loc.rack.code} — ${loc.rack.name} (Stok: ${loc.quantity})</option>`).join('');

    if (selectedRack) {
        updateAvailableStock();
    }
}

function updateAvailableStock() {
    const fromRackSel = document.getElementById('fromRackSelect');
    const opt = fromRackSel.options[fromRackSel.selectedIndex];
    const qty = opt ? opt.dataset.qty : '-';
    document.getElementById('availableStock').textContent = qty ? `${qty} unit` : '-';
    if (qty && qty !== '-') {
        document.getElementById('quantityInput').max = qty;
    }
}

function loadToRacks(warehouseId, selectedRack = null) {
    const toRackSel = document.getElementById('toRackSelect');
    toRackSel.innerHTML = '<option value="">Memuat rak...</option>';
    if (!warehouseId) {
        toRackSel.innerHTML = '<option value="">-- Pilih gudang tujuan dulu --</option>';
        return;
    }
    fetch(`/api/warehouses/${warehouseId}/racks`)
        .then(r => r.json())
        .then(racks => {
            toRackSel.innerHTML = '<option value="">-- Pilih Rak Tujuan --</option>' +
                racks.map(r => `<option value="${r.id}" ${selectedRack == r.id ? 'selected' : ''}>${r.code} — ${r.name}</option>`).join('');
        });
}

document.addEventListener('DOMContentLoaded', function () {
    const oldProductId = "{{ old('product_id', request('product_id')) }}";
    const oldFromWh = "{{ old('from_warehouse_id', request('from_warehouse_id')) }}";
    const oldFromRack = "{{ old('from_rack_id', request('from_rack_id')) }}";
    const oldToWh = "{{ old('to_warehouse_id') }}";
    const oldToRack = "{{ old('to_rack_id') }}";

    if (oldProductId) {
        loadProductLocations(oldProductId, oldFromWh, oldFromRack);
    }
    if (oldToWh) {
        loadToRacks(oldToWh, oldToRack);
    }
});
</script>
@endpush
