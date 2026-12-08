@extends('layouts.app')

@section('title', 'Stock Opname')
@section('page-title', 'Stock Opname')
@section('breadcrumb', 'Stok / Stock Opname')

@section('content')
    <div class="card">
        <div class="card-header">
            <span class="card-title">
                <i class="fas fa-clipboard-list" style="color: var(--primary-light); margin-right: 8px;"></i>
                Daftar Stock Opname
            </span>

            <div style="display: flex; gap: 8px;">
                <a href="{{ route('opname.export-excel', request()->query()) }}" class="btn btn-secondary btn-sm" title="Download Excel (.xlsx)">
                    <i class="fas fa-file-excel" style="color: #10b981;"></i> Export Excel
                </a>
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('opname.create') }}" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i> Buat Opname
                    </a>
                @endif
            </div>
        </div>

        <div class="card-body">
            <form method="GET" action="{{ route('opname.index') }}" class="search-bar">
                <select name="warehouse_id" class="form-select" style="width: auto; min-width: 170px;">
                    <option value="">Semua Gudang</option>
                    @foreach($warehouses as $wh)
                        <option value="{{ $wh->id }}" {{ request('warehouse_id') == $wh->id ? 'selected' : '' }}>{{ $wh->name }}</option>
                    @endforeach
                </select>

                <input type="date" name="date_from" class="form-control" style="width: auto;"
                    value="{{ request('date_from') }}" aria-label="Tanggal awal">

                <input type="date" name="date_to" class="form-control" style="width: auto;"
                    value="{{ request('date_to') }}" aria-label="Tanggal akhir">

                <button type="submit" class="btn btn-secondary btn-sm">Filter</button>

                @if (request()->filled('warehouse_id') || request()->filled('date_from') || request()->filled('date_to'))
                    <a href="{{ route('opname.index') }}" class="btn btn-secondary btn-sm">Reset</a>
                @endif
            </form>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Kode Opname</th>
                            <th>Tanggal</th>
                            <th>Gudang &amp; Rak</th>
                            <th>Jumlah Barang</th>
                            <th>Total Selisih</th>
                            <th>Petugas</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($opnames as $opname)
                            @php
                                $totalDiff = $opname->details->sum(
                                    fn ($detail) => abs($detail->difference)
                                );
                            @endphp

                            <tr>
                                <td>
                                    <a href="{{ route('opname.show', $opname) }}"
                                        style="color: var(--primary-light); text-decoration: none; font-weight: 600; font-size: 13px;">
                                        {{ $opname->opname_code }}
                                    </a>
                                </td>

                                <td style="font-size: 13px;">{{ $opname->date?->format('d/m/Y') ?? '-' }}</td>

                                <td style="font-size: 13px;">
                                    @if($opname->warehouse)
                                        <span style="font-weight: 600; color: #a5b4fc;">{{ $opname->warehouse->name }}</span>
                                        @if($opname->rack)
                                            <span style="font-size: 11px; background: rgba(79,70,229,.15); color: #a5b4fc; padding: 1px 6px; border-radius: 4px; margin-left: 4px;">{{ $opname->rack->code }}</span>
                                        @endif
                                    @else
                                        <span style="color: var(--text-muted);">-</span>
                                    @endif
                                </td>

                                <td>
                                    <span class="badge badge-success">{{ $opname->details->count() }} barang</span>
                                </td>

                                <td>
                                    @if ($totalDiff === 0)
                                        <span class="badge badge-aman">Tidak ada selisih</span>
                                    @else
                                        <span class="badge badge-habis">{{ $totalDiff }} unit</span>
                                    @endif
                                </td>

                                <td style="font-size: 13px;">
                                    {{ $opname->user?->name ?? 'Pengguna tidak tersedia' }}
                                </td>

                                <td>
                                    <a href="{{ route('opname.show', $opname) }}"
                                        class="btn btn-sm btn-secondary"
                                        title="Lihat detail"
                                        aria-label="Lihat detail opname {{ $opname->opname_code }}">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">
                                    <div class="empty-state">
                                        <i class="fas fa-clipboard-list"></i>
                                        <p>
                                            Belum ada stock opname.
                                            @if (auth()->user()->isAdmin())
                                                <a href="{{ route('opname.create') }}" style="color: var(--primary-light);">Buat sekarang</a>
                                            @endif
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $opnames->links() }}
        </div>
    </div>
@endsection
