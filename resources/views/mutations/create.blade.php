@extends('layouts.app')
@section('title', 'Catat Mutasi')
@section('page-title', 'Catat Mutasi Barang')
@section('breadcrumb', 'Transaksi / Mutasi / Tambah')

@section('content')
<div style="max-width: 680px; margin: 0 auto;">
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-exchange-alt" style="color: var(--info); margin-right: 8px;"></i>Form Mutasi Barang</span>
            <code style="background: rgba(6,182,212,.15); color: #38bdf8; padding: 4px 12px; border-radius: 6px; font-size: 13px;">{{ $transactionCode }}</code>
        </div>
        <div class="card-body">
            <form action="{{ route('mutations.store') }}" method="POST">
                @csrf
                <div class="form-group">
                    <label class="form-label">Barang <span style="color: var(--danger);">*</span></label>
                    <select name="product_id" class="form-select" required id="productSelect" onchange="updateInfo()">
                        <option value="">-- Pilih Barang --</option>
                        @foreach($products as $p)
                            <option value="{{ $p->id }}" data-unit="{{ $p->unit }}" data-stock="{{ $p->stock }}" data-loc="{{ $p->location }}">
                                [{{ $p->code }}] {{ $p->name }} — Stok: {{ $p->stock }} {{ $p->unit }} | Lokasi: {{ $p->location ?? '-' }}
                            </option>
                        @endforeach
                    </select>
                    @error('product_id')<div class="form-error">{{ $message }}</div>@enderror
                </div>

                <div id="productInfo" style="display: none; padding: 14px; background: rgba(6,182,212,.1); border: 1px solid rgba(6,182,212,.2); border-radius: 10px; margin-bottom: 20px;">
                    <div style="font-size: 13px; color: var(--text-muted);">Stok saat ini: <strong id="infoStock" style="color: #38bdf8;"></strong></div>
                    <div style="font-size: 13px; color: var(--text-muted); margin-top: 4px;">Lokasi saat ini: <strong id="infoLoc" style="color: #38bdf8;"></strong></div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Dari Lokasi <span style="color: var(--danger);">*</span></label>
                        <input type="text" name="from_location" id="fromLoc" class="form-control" placeholder="Rak A1" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Ke Lokasi <span style="color: var(--danger);">*</span></label>
                        <input type="text" name="to_location" class="form-control" placeholder="Rak B2" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jumlah <span style="color: var(--danger);">*</span></label>
                        <input type="number" name="quantity" class="form-control" min="1" value="1" required>
                        @error('quantity')<div class="form-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tanggal <span style="color: var(--danger);">*</span></label>
                        <input type="date" name="date" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Keterangan</label>
                    <textarea name="description" class="form-control" rows="2" placeholder="Alasan mutasi..."></textarea>
                </div>
                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan Mutasi</button>
                    <a href="{{ route('mutations.index') }}" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function updateInfo() {
    const sel = document.getElementById('productSelect');
    const opt = sel.options[sel.selectedIndex];
    if (!opt.value) {
        document.getElementById('productInfo').style.display = 'none';
        return;
    }
    document.getElementById('productInfo').style.display = 'block';
    document.getElementById('infoStock').textContent = opt.dataset.stock + ' ' + opt.dataset.unit;
    document.getElementById('infoLoc').textContent = opt.dataset.loc || '-';
    document.getElementById('fromLoc').value = opt.dataset.loc || '';
}
</script>
@endpush
