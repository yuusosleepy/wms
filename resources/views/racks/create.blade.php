@extends('layouts.app')

@section('title', 'Tambah Rak')
@section('page-title', 'Tambah Rak')
@section('breadcrumb', 'Gudang / ' . $warehouse->name . ' / Tambah Rak')

@section('content')
<div style="max-width:600px;">
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-th-large" style="margin-right:8px; color:var(--primary-light);"></i>Tambah Rak ke {{ $warehouse->name }}</span>
        </div>
        <div class="card-body">
            <form action="{{ route('racks.store', $warehouse) }}" method="POST">
                @csrf
                <div class="form-group">
                    <label class="form-label">Kode Rak <span style="color:#f87171;">*</span></label>
                    <input type="text" name="code" class="form-control @error('code') border-danger @enderror"
                        value="{{ old('code') }}" placeholder="Contoh: RAK-B1" required style="text-transform:uppercase;">
                    @error('code')<div class="form-error">{{ $message }}</div>@enderror
                    <div class="form-hint">Kode unik dalam gudang ini.</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Nama Rak <span style="color:#f87171;">*</span></label>
                    <input type="text" name="name" class="form-control @error('name') border-danger @enderror"
                        value="{{ old('name') }}" placeholder="Contoh: Rak B Baris 1" required>
                    @error('name')<div class="form-error">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Keterangan</label>
                    <textarea name="description" class="form-control" rows="2" placeholder="Opsional">{{ old('description') }}</textarea>
                </div>
                <div style="display:flex; gap:10px; justify-content:flex-end;">
                    <a href="{{ route('warehouses.show', $warehouse) }}" class="btn btn-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan Rak</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

