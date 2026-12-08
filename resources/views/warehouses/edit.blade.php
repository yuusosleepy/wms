@extends('layouts.app')

@section('title', 'Edit Gudang')
@section('page-title', 'Edit Gudang')
@section('breadcrumb', 'Master Data / Gudang / Edit')

@section('content')
<div style="max-width:600px;">
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-edit" style="margin-right:8px; color:var(--primary-light);"></i>Edit Gudang — {{ $warehouse->name }}</span>
        </div>
        <div class="card-body">
            <form action="{{ route('warehouses.update', $warehouse) }}" method="POST">
                @csrf @method('PUT')
                <div class="form-group">
                    <label class="form-label">Kode Gudang <span style="color:#f87171;">*</span></label>
                    <input type="text" name="code" class="form-control @error('code') border-danger @enderror"
                        value="{{ old('code', $warehouse->code) }}" required style="text-transform:uppercase;">
                    @error('code')<div class="form-error">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Nama Gudang <span style="color:#f87171;">*</span></label>
                    <input type="text" name="name" class="form-control @error('name') border-danger @enderror"
                        value="{{ old('name', $warehouse->name) }}" required>
                    @error('name')<div class="form-error">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Alamat</label>
                    <textarea name="address" class="form-control" rows="2">{{ old('address', $warehouse->address) }}</textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Keterangan</label>
                    <textarea name="description" class="form-control" rows="2">{{ old('description', $warehouse->description) }}</textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="is_active" class="form-select">
                        <option value="1" {{ old('is_active', $warehouse->is_active) ? 'selected' : '' }}>Aktif</option>
                        <option value="0" {{ !old('is_active', $warehouse->is_active) ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>
                <div style="display:flex; gap:10px; justify-content:flex-end;">
                    <a href="{{ route('warehouses.show', $warehouse) }}" class="btn btn-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Perbarui</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

