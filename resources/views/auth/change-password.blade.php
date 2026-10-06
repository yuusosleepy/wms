@extends('layouts.app')
@section('title', 'Ganti Password')
@section('page-title', 'Ganti Password')
@section('breadcrumb', 'Akun / Ganti Password')

@section('content')
<div style="max-width: 480px; margin: 0 auto;">
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-key" style="color: var(--primary-light); margin-right: 8px;"></i>Ganti Password</span>
        </div>
        <div class="card-body">
            <form action="{{ route('change-password') }}" method="POST">
                @csrf
                <div class="form-group">
                    <label class="form-label">Password Saat Ini</label>
                    <input type="password" name="current_password" class="form-control" required>
                    @error('current_password')<div class="form-error">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Password Baru</label>
                    <input type="password" name="password" class="form-control" required minlength="8">
                    <div class="form-hint">Minimal 8 karakter</div>
                    @error('password')<div class="form-error">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Konfirmasi Password Baru</label>
                    <input type="password" name="password_confirmation" class="form-control" required>
                </div>
                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan Password
                    </button>
                    <a href="{{ route('dashboard') }}" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
