@extends('layouts.app')
@section('title', 'Data Supplier')
@section('page-title', 'Data Supplier')
@section('breadcrumb', 'Master Data / Supplier')

@section('content')
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-truck" style="color: var(--primary-light); margin-right: 8px;"></i>Data Supplier</span>
        <a href="{{ route('suppliers.create') }}" class="btn btn-primary btn-sm">
            <i class="fas fa-plus"></i> Tambah Supplier
        </a>
    </div>
    <div class="card-body">
        <form method="GET" class="search-bar">
            <div class="search-input-wrap">
                <i class="fas fa-search"></i>
                <input type="text" name="search" class="form-control" placeholder="Cari nama, kode, telepon..." value="{{ request('search') }}">
            </div>
            <button type="submit" class="btn btn-secondary btn-sm">Cari</button>
            @if(request('search'))
                <a href="{{ route('suppliers.index') }}" class="btn btn-secondary btn-sm">Reset</a>
            @endif
        </form>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Supplier</th>
                        <th>Kontak</th>
                        <th>Telepon</th>
                        <th>Barang</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($suppliers as $sup)
                    <tr>
                        <td><code style="background: rgba(79,70,229,.15); color: var(--primary-light); padding: 2px 8px; border-radius: 4px; font-size: 12px;">{{ $sup->code }}</code></td>
                        <td>
                            <a href="{{ route('suppliers.show', $sup) }}" style="color: var(--text); text-decoration: none; font-weight: 600;">{{ $sup->name }}</a>
                        </td>
                        <td style="color: var(--text-muted); font-size: 13px;">{{ $sup->contact_person ?? '-' }}</td>
                        <td style="font-size: 13px;">{{ $sup->phone ?? '-' }}</td>
                        <td><span class="badge badge-success">{{ $sup->products_count }} barang</span></td>
                        <td>
                            @if($sup->is_active)
                                <span class="badge badge-aman">Aktif</span>
                            @else
                                <span class="badge badge-habis">Nonaktif</span>
                            @endif
                        </td>
                        <td>
                            <div style="display: flex; gap: 6px;">
                                <a href="{{ route('suppliers.show', $sup) }}" class="btn btn-sm btn-secondary"><i class="fas fa-eye"></i></a>
                                <a href="{{ route('suppliers.edit', $sup) }}" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></a>
                                <form action="{{ route('suppliers.destroy', $sup) }}" method="POST"
                                    onsubmit="return confirm('Yakin hapus supplier ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="7">
                        <div class="empty-state">
                            <i class="fas fa-truck"></i>
                            <p>Belum ada supplier. <a href="{{ route('suppliers.create') }}" style="color: var(--primary-light);">Tambah sekarang</a></p>
                        </div>
                    </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $suppliers->links() }}
    </div>
</div>
@endsection
