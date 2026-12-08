@extends('layouts.app')
@section('title', 'Edit User')
@section('page-title', 'Edit User')
@section('breadcrumb', 'Admin / Kelola User / Edit')

@section('content')
<div style="max-width: 560px; margin: 0 auto;">
    <div class="card">
        <div class="card-header">
            <span class="card-title">
                <i class="fas fa-user-edit" style="color: var(--warning); margin-right: 8px;"></i>
                Edit User — {{ $user->name }}
            </span>
        </div>

        <div class="card-body">
            <form action="{{ route('users.update', $user) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label class="form-label">
                        Nama Lengkap <span style="color: var(--danger);">*</span>
                    </label>

                    <input
                        type="text"
                        name="name"
                        class="form-control"
                        value="{{ old('name', $user->name) }}"
                        required
                    >

                    @error('name')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-label">
                        Email <span style="color: var(--danger);">*</span>
                    </label>

                    <input
                        type="email"
                        name="email"
                        class="form-control"
                        value="{{ old('email', $user->email) }}"
                        required
                    >

                    @error('email')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-label">
                        Nomor Telepon
                    </label>

                    <input
                        type="text"
                        name="phone"
                        class="form-control"
                        value="{{ old('phone', $user->phone) }}"
                    >
                </div>

                <div class="form-group">
                    <label class="form-label">
                        Role <span style="color: var(--danger);">*</span>
                    </label>

                    <select name="role" class="form-select" required>
                        <option
                            value="super_admin"
                            {{ old('role', $user->role) === 'super_admin' ? 'selected' : '' }}
                        >
                            👑 Super Admin
                        </option>

                        <option
                            value="admin_warehouse"
                            {{ old('role', $user->role) === 'admin_warehouse' ? 'selected' : '' }}
                        >
                            📦 Admin Warehouse
                        </option>

                        <option
                            value="supervisor"
                            {{ old('role', $user->role) === 'supervisor' ? 'selected' : '' }}
                        >
                            👤 Supervisor
                        </option>
                    </select>

                    @error('role')
                        <div class="form-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-label">
                        Status
                    </label>

                    <select name="is_active" class="form-select">
                        <option
                            value="1"
                            {{ old('is_active', $user->is_active) ? 'selected' : '' }}
                        >
                            Aktif
                        </option>

                        <option
                            value="0"
                            {{ !old('is_active', $user->is_active) ? 'selected' : '' }}
                        >
                            Nonaktif
                        </option>
                    </select>
                </div>

                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Perbarui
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