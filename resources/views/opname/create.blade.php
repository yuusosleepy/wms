@extends('layouts.app')
@section('title', 'Buat Stock Opname')
@section('page-title', 'Buat Stock Opname')
@section('breadcrumb', 'Stok / Stock Opname / Buat Baru')

@section('content')
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-clipboard-check" style="color: var(--primary-light); margin-right: 8px;"></i>Form Stock Opname</span>
        <code style="background: rgba(79,70,229,.15); color: var(--primary-light); padding: 4px 12px; border-radius: 6px; font-size: 13px;">{{ $opnameCode }}</code>
    </div>
    <div class="card-body">
        <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle"></i>
            <div>
                <strong>Perhatian!</strong> Setelah opname disimpan, stok sistem akan disesuaikan mengikuti stok fisik yang Anda input.
            </div>
        </div>

        <form action="{{ route('opname.store') }}" method="POST">
            @csrf
            <div class="grid-2" style="margin-bottom: 20px;">
                <div class="form-group">
                    <label class="form-label">Tanggal Opname <span style="color: var(--danger);">*</span></label>
                    <input type="date" name="date" class="form-control" value="{{ date('Y-m-d') }}" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Keterangan</label>
                    <input type="text" name="description" class="form-control" placeholder="Keterangan opname...">
                </div>
            </div>

            <div style="margin-bottom: 12px; display: flex; align-items: center; justify-content: space-between;">
                <h3 style="font-size: 14px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: .05em;">📦 Daftar Barang</h3>
                <div style="font-size: 12px; color: var(--text-muted);">Input stok fisik yang dihitung di gudang</div>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Kode</th>
                            <th>Nama Barang</th>
                            <th>Kategori</th>
                            <th>Stok Sistem</th>
                            <th>Stok Fisik <span style="color: var(--danger);">*</span></th>
                            <th>Selisih</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($products as $i => $product)
                        <input type="hidden" name="products[{{ $i }}][product_id]" value="{{ $product->id }}">
                        <tr>
                            <td style="color: var(--text-muted); font-size: 12px;">{{ $i + 1 }}</td>
                            <td><code style="background: rgba(79,70,229,.15); color: var(--primary-light); padding: 2px 6px; border-radius: 4px; font-size: 11px;">{{ $product->code }}</code></td>
                            <td style="font-weight: 600; font-size: 13px;">{{ $product->name }}</td>
                            <td style="font-size: 12px; color: var(--text-muted);">{{ $product->category->name }}</td>
                            <td>
                                <span style="font-weight: 700; font-size: 15px;">{{ $product->stock }}</span>
                                <span style="font-size: 11px; color: var(--text-muted);"> {{ $product->unit }}</span>
                            </td>
                            <td>
                                <input type="number"
                                    name="products[{{ $i }}][physical_stock]"
                                    class="form-control physical-input"
                                    data-system="{{ $product->stock }}"
                                    data-idx="{{ $i }}"
                                    min="0"
                                    value="{{ $product->stock }}"
                                    required
                                    oninput="calcDiff({{ $i }})"
                                    style="width: 100px;">
                            </td>
                            <td>
                                <span id="diff-{{ $i }}" style="font-weight: 700; font-size: 15px; color: var(--text-muted);">0</span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="margin-top: 20px; display: flex; gap: 10px;">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan Opname</button>
                <a href="{{ route('opname.index') }}" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function calcDiff(idx) {
    const input = document.querySelector(`[data-idx="${idx}"]`);
    const system = parseInt(input.dataset.system) || 0;
    const physical = parseInt(input.value) || 0;
    const diff = physical - system;
    const el = document.getElementById('diff-' + idx);
    el.textContent = (diff > 0 ? '+' : '') + diff;
    el.style.color = diff === 0 ? 'var(--text-muted)' : (diff > 0 ? 'var(--success)' : 'var(--danger)');
}
// Init all diffs
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.physical-input').forEach(el => {
        calcDiff(parseInt(el.dataset.idx));
    });
});
</script>
@endpush
