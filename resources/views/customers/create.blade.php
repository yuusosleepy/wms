@extends('layouts.app')
@section('title', 'Tambah Customer')
@section('page-title', 'Tambah Customer')
@section('breadcrumb', 'Master Data / Customer / Tambah')

@section('content')
<div style="max-width: 700px; margin: 0 auto;">
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-plus-circle" style="color: var(--primary-light); margin-right: 8px;"></i>Tambah Customer Baru</span>
        </div>
        <div class="card-body">
            <form action="{{ route('customers.store') }}" method="POST">
                @csrf
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Kode Customer <span style="color: var(--danger);">*</span></label>
                        <input type="text" name="code" class="form-control" value="{{ old('code') }}" placeholder="CUST001" required style="text-transform:uppercase;">
                        @error('code')<div class="form-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nama Customer / Pembeli <span style="color: var(--danger);">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ old('name') }}" placeholder="PT Maju Jaya / Toko Sejahtera" required>
                        @error('name')<div class="form-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nama Kontak</label>
                        <input type="text" name="contact_person" class="form-control" value="{{ old('contact_person') }}" placeholder="Nama PIC">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nomor Telepon</label>
                        <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" placeholder="0812-xxxx-xxxx">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="{{ old('email') }}" placeholder="customer@email.com">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Alamat Pengiriman</label>
                    <textarea name="address" class="form-control" rows="3" placeholder="Alamat lengkap pengiriman customer...">{{ old('address') }}</textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Keterangan</label>
                    <textarea name="notes" class="form-control" rows="2" placeholder="Catatan tambahan...">{{ old('notes') }}</textarea>
                </div>
                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
                    <a href="{{ route('customers.index') }}" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
