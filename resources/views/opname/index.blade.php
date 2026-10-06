@extends('layouts.app')
@section('title', 'Stock Opname')
@section('page-title', 'Stock Opname')
@section('breadcrumb', 'Stok / Stock Opname')

@section('content')
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fas fa-clipboard-list" style="color: var(--primary-light); margin-right: 8px;"></i>Daftar Stock Opname</span>
        <a href="{{ route('opname.create') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Buat Opname</a>
    </div>
    <div class="card-body">
        <form method="GET" class="search-bar">
            <input type="date" name="date_from" class="form-control" style="width: auto;" value="{{ request('date_from') }}" placeholder="Dari tanggal">
            <input type="date" name="date_to" class="form-control" style="width: auto;" value="{{ request('date_to') }}" placeholder="Sampai tanggal">
            <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
            @if(request()->hasAny(['date_from','date_to']))
                <a href="{{ route('opname.index') }}" class="btn btn-secondary btn-sm">Reset</a>
            @endif
        </form>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Kode Opname</th>
                        <th>Tanggal</th>
                        <th>Jumlah Barang</th>
                        <th>Selisih</th>
                        <th>Petugas</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($opnames as $opname)
                    @php
                        $totalDiff = $opname->details->sum(fn($d) => abs($d->physical_stock - $d->system_stock));
                    @endphp
                    <tr>
                        <td>
                            <a href="{{ route('opname.show', $opname) }}" style="color: var(--primary-light); text-decoration: none; font-weight: 600; font-size: 13px;">
                                {{ $opname->opname_code }}
                            </a>
                        </td>
                        <td style="font-size: 13px;">{{ $opname->date->format('d/m/Y') }}</td>
                        <td>
                            <span class="badge badge-success">{{ $opname->details->count() }} barang</span>
                        </td>
                        <td>
                            @if($totalDiff == 0)
                                <span class="badge badge-aman">Tidak ada selisih</span>
                            @else
                                <span class="badge badge-habis">{{ $totalDiff }} perbedaan</span>
                            @endif
                        </td>
                        <td style="font-size: 13px;">{{ $opname->user->name }}</td>
                        <td>
                            <a href="{{ route('opname.show', $opname) }}" class="btn btn-sm btn-secondary"><i class="fas fa-eye"></i></a>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6">
                        <div class="empty-state">
                            <i class="fas fa-clipboard-list"></i>
                            <p>Belum ada stock opname. <a href="{{ route('opname.create') }}" style="color: var(--primary-light);">Buat sekarang</a></p>
                        </div>
                    </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $opnames->links() }}
    </div>
</div>
@endsection
