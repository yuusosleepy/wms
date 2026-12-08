@extends('layouts.app')
@section('title', 'Tambah User')
@section('page-title', 'Tambah User')
@section('breadcrumb', 'Admin / Kelola User / Tambah')

@section('content')
    <div style="max-width: 560px; margin: 0 auto;">
        <div class="card">
            <div class="card-header">
                <span class="card-title">
                    <i class="fas fa-user-plus" style="color: var(--primary-light); margin-right: 8px;"></i>
                    Tambah User Baru
                </span>
            </div>

            <div class="card-body">
                <form action="{{ route('users.store') }}" method="POST">
                    @csrf

                    <div class="form-group">
                        <label class="form-label">
                            Nama Lengkap <span style="color: var(--danger);">*</span>
                        </label>

                        <input type="text" name="name" class="form-control" value="{{ old('name') }}"
                            placeholder="Ahmad Fauzi" required>

                        @error('name')
                            <div class="form-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            Email <span style="color: var(--danger);">*</span>
                        </label>

                        <input type="email" name="email" class="form-control" value="{{ old('email') }}"
                            placeholder="user@wms.com" required>

                        @error('email')
                            <div class="form-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            Nomor Telepon
                        </label>

                        <input type="text" name="phone" class="form-control" value="{{ old('phone') }}"
                            placeholder="08123456789">
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            Role <span style="color: var(--danger);">*</span>
                        </label>

                        <select name="role" class="form-select" required>
                            <option value="">-- Pilih Role --</option>

                            <option value="super_admin" {{ old('role') === 'super_admin' ? 'selected' : '' }}>
                                👑 Super Admin
                            </option>

                            <option value="admin_warehouse" {{ old('role') === 'admin_warehouse' ? 'selected' : '' }}>
                                📦 Admin Warehouse
                            </option>

                            <option value="supervisor" {{ old('role') === 'supervisor' ? 'selected' : '' }}>
                                👤 Supervisor
                            </option>
                        </select>

                        @error('role')
                            <div class="form-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            Password <span style="color: var(--danger);">*</span>
                        </label>

                        <input type="password" name="password" class="form-control" required minlength="8">

                        <div class="form-hint">
                            Minimal 8 karakter
                        </div>

                        @error('password')
                            <div class="form-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label">
                            Konfirmasi Password <span style="color: var(--danger);">*</span>
                        </label>

                        <input type="password" name="password_confirmation" class="form-control" required>
                    </div>

                    <div style="display: flex; gap: 10px;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Tambah User
                        </button>

                        <a href="{{ route('users.index') }}" class="btn btn-secondary">
                            Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
