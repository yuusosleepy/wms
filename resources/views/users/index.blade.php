@extends('layouts.app')
@section('title', 'Kelola User')
@section('page-title', 'Manajemen User')
@section('breadcrumb', 'Admin / Kelola User')

@section('content')
    <div class="card">
        <div class="card-header">
            <span class="card-title">
                <i class="fas fa-users-cog" style="color: var(--primary-light); margin-right: 8px;"></i>
                Daftar User
            </span>

            <a href="{{ route('users.create') }}" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> Tambah User
            </a>
        </div>

        <div class="card-body">
            <form method="GET" class="search-bar">
                <div class="search-input-wrap">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" class="form-control" placeholder="Cari nama atau email..."
                        value="{{ request('search') }}">
                </div>

                <button type="submit" class="btn btn-secondary btn-sm">
                    Cari
                </button>

                @if (request('search'))
                    <a href="{{ route('users.index') }}" class="btn btn-secondary btn-sm">
                        Reset
                    </a>
                @endif
            </form>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>Telepon</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($users as $i => $user)
                            <tr>
                                <td style="color: var(--text-muted); font-size: 12px;">
                                    {{ $users->firstItem() + $i }}
                                </td>

                                <td>
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <div
                                            style="
                                    width: 36px;
                                    height: 36px;
                                    border-radius: 50%;
                                    background: linear-gradient(135deg, #4f46e5, #0ea5e9);
                                    display: flex;
                                    align-items: center;
                                    justify-content: center;
                                    font-weight: 700;
                                    font-size: 14px;
                                    flex-shrink: 0;
                                ">
                                            {{ strtoupper(substr($user->name, 0, 1)) }}
                                        </div>

                                        <div>
                                            <div style="font-weight: 600; font-size: 13.5px;">
                                                {{ $user->name }}
                                            </div>

                                            @if ($user->id === auth()->id())
                                                <div style="font-size: 11px; color: var(--primary-light);">
                                                    (Anda)
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                <td style="font-size: 13px;">
                                    {{ $user->email }}
                                </td>

                                <td style="font-size: 13px;">
                                    {{ $user->phone ?? '-' }}
                                </td>

                                <td>
                                    @if ($user->role === 'super_admin')
                                        <span class="badge badge-admin">👑 Super Admin</span>
                                    @elseif($user->role === 'admin_warehouse')
                                        <span class="badge badge-admin">📦 Admin Warehouse</span>
                                    @elseif($user->role === 'supervisor')
                                        <span class="badge badge-petugas">👤 Supervisor</span>
                                    @else
                                        <span class="badge badge-petugas">{{ $user->role }}</span>
                                    @endif
                                </td>

                                <td>
                                    @if ($user->is_active)
                                        <span class="badge badge-aman">Aktif</span>
                                    @else
                                        <span class="badge badge-habis">Nonaktif</span>
                                    @endif
                                </td>

                                <td>
                                    <div style="display: flex; gap: 5px; flex-wrap: wrap;">
                                        <a href="{{ route('users.edit', $user) }}" class="btn btn-sm btn-warning"
                                            title="Edit User">
                                            <i class="fas fa-edit"></i>
                                        </a>

                                        <button type="button" class="btn btn-sm btn-secondary" title="Reset Password"
                                            onclick="document.getElementById('resetModal{{ $user->id }}').style.display='flex'">
                                            <i class="fas fa-key"></i>
                                        </button>

                                        @if ($user->id !== auth()->id())
                                            <form action="{{ route('users.destroy', $user) }}" method="POST"
                                                onsubmit="return confirm('Yakin hapus user ini?')">
                                                @csrf
                                                @method('DELETE')

                                                <button type="submit" class="btn btn-sm btn-danger" title="Hapus User">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>

                            <!-- Reset Password Modal -->
                            <div id="resetModal{{ $user->id }}"
                                style="
                            display: none;
                            position: fixed;
                            inset: 0;
                            background: rgba(0,0,0,.6);
                            z-index: 9999;
                            align-items: center;
                            justify-content: center;
                        ">
                                <div
                                    style="
                            background: var(--bg-card);
                            border: 1px solid var(--border);
                            border-radius: 16px;
                            padding: 28px;
                            width: 400px;
                            max-width: 90vw;
                        ">
                                    <h3
                                        style="
                                font-size: 16px;
                                font-weight: 700;
                                margin-bottom: 20px;
                            ">
                                        🔑 Reset Password — {{ $user->name }}
                                    </h3>

                                    <form action="{{ route('users.reset-password', $user) }}" method="POST">
                                        @csrf

                                        <div class="form-group">
                                            <label class="form-label">
                                                Password Baru
                                            </label>

                                            <input type="password" name="password" class="form-control" required
                                                minlength="8" placeholder="Min 8 karakter">
                                        </div>

                                        <div class="form-group">
                                            <label class="form-label">
                                                Konfirmasi Password
                                            </label>

                                            <input type="password" name="password_confirmation" class="form-control"
                                                required>
                                        </div>

                                        <div style="display: flex; gap: 10px;">
                                            <button type="submit" class="btn btn-primary">
                                                Reset Password
                                            </button>

                                            <button type="button" class="btn btn-secondary"
                                                onclick="document.getElementById('resetModal{{ $user->id }}').style.display='none'">
                                                Batal
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>

                        @empty
                            <tr>
                                <td colspan="7">
                                    <div class="empty-state">
                                        <i class="fas fa-users"></i>
                                        <p>Belum ada user.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $users->links() }}
        </div>
    </div>
@endsection
