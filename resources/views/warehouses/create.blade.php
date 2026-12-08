@extends('layouts.app')

@section('title', 'Tambah Gudang')
@section('page-title', 'Tambah Gudang')
@section('breadcrumb', 'Master Data / Gudang / Tambah')

@section('content')
<div style="max-width:600px;">
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-warehouse" style="margin-right:8px; color:var(--primary-light);"></i>Form Gudang Baru</span>
        </div>
        <div class="card-body">
            <form action="{{ route('warehouses.store') }}" method="POST">
                @csrf
                <div class="form-group">
                    <label class="form-label">Kode Gudang <span style="color:#f87171;">*</span></label>
                    <input type="text" name="code" class="form-control @error('code') border-danger @enderror"
                        value="{{ old('code') }}" placeholder="Contoh: GDG-002" required style="text-transform:uppercase;">
                    @error('code')<div class="form-error">{{ $message }}</div>@enderror
                    <div class="form-hint">Kode unik untuk identifikasi gudang.</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Nama Gudang <span style="color:#f87171;">*</span></label>
                    <input type="text" name="name" class="form-control @error('name') border-danger @enderror"
                        value="{{ old('name') }}" placeholder="Contoh: Gudang Cabang Selatan" required>
                    @error('name')<div class="form-error">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Alamat</label>
                    <textarea name="address" class="form-control" rows="2" placeholder="Alamat gudang (opsional)">{{ old('address') }}</textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Keterangan</label>
                    <textarea name="description" class="form-control" rows="2" placeholder="Keterangan tambahan (opsional)">{{ old('description') }}</textarea>
                </div>
                <div style="display:flex; gap:10px; justify-content:flex-end;">
                    <a href="{{ route('warehouses.index') }}" class="btn btn-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan Gudang</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

