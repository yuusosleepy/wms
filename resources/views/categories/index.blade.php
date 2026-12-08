@extends('layouts.app')
@section('title', 'Kategori Barang')
@section('page-title', 'Kategori Barang')
@section('breadcrumb', 'Master Data / Kategori')

@section('content')
    <div class="card">
        <div class="card-header">
            <span class="card-title">
                <i class="fas fa-tags" style="color: var(--primary-light); margin-right: 8px;"></i>
                Data Kategori
            </span>

            <div style="display: flex; gap: 8px;">
                <a href="{{ route('categories.export-excel', request()->query()) }}" class="btn btn-secondary btn-sm" title="Download Excel (.xlsx)">
                    <i class="fas fa-file-excel" style="color: #10b981;"></i> Export Excel
                </a>
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('categories.create') }}" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i> Tambah Kategori
                    </a>
                @endif
            </div>
        </div>

        <div class="card-body">
            <form method="GET" class="search-bar">
                <div class="search-input-wrap">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" class="form-control" placeholder="Cari kategori..."
                        value="{{ request('search') }}">
                </div>

                <button type="submit" class="btn btn-secondary btn-sm">Cari</button>

                @if (request('search'))
                    <a href="{{ route('categories.index') }}" class="btn btn-secondary btn-sm">Reset</a>
                @endif
            </form>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nama Kategori</th>
                            <th>Deskripsi</th>
                            <th>Jumlah Barang</th>
                            @if (auth()->user()->isAdmin())
                                <th>Aksi</th>
                            @endif
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($categories as $i => $cat)
                            <tr>
                                <td style="color: var(--text-muted); font-size: 12px;">
                                    {{ $categories->firstItem() + $i }}
                                </td>

                                <td>
                                    <strong>{{ $cat->name }}</strong>
                                </td>

                                <td style="color: var(--text-muted);">
                                    {{ $cat->description ?? '-' }}
                                </td>

                                <td>
                                    <span class="badge badge-success">
                                        {{ $cat->products_count }} barang
                                    </span>
                                </td>

                                @if (auth()->user()->isAdmin())
                                    <td>
                                        <div class="dropdown" data-fixed>
                                            <button type="button" class="btn btn-sm btn-secondary" data-dropdown aria-haspopup="true" aria-expanded="false">
                                                <i class="fas fa-ellipsis-v"></i> Aksi
                                            </button>
                                            <div class="dropdown-menu">
                                                <a href="{{ route('categories.edit', $cat) }}" class="dropdown-item"><i class="fas fa-edit"></i> Edit</a>
                                                <div class="dropdown-divider"></div>
                                                <form action="{{ route('categories.destroy', $cat) }}" method="POST" onsubmit="return confirm('Yakin hapus kategori ini?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="dropdown-item danger"><i class="fas fa-trash"></i> Hapus</button>
                                                </form>
                                            </div>
                                        </div>
                                    </td>
                                @endif
                            </tr>

                        @empty
                            <tr>
                                <td colspan="{{ auth()->user()->isAdmin() ? 5 : 4 }}">
                                    <div class="empty-state">
                                        <i class="fas fa-tags"></i>

                                        <p>
                                            Belum ada kategori.

                                            @if (auth()->user()->isAdmin())
                                                <a href="{{ route('categories.create') }}"
                                                    style="color: var(--primary-light);">
                                                    Tambah sekarang
                                                </a>
                                            @endif
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $categories->links() }}
        </div>
    </div>
@endsection
