@extends('layouts.app')

@section('title', $opname->opname_code)
@section('page-title', 'Detail Stock Opname')
@section('breadcrumb', 'Stok / Stock Opname / Detail')

@section('content')
    <div class="card">
        <div class="card-header">
            <div>
                <span class="card-title">
                    <i class="fas fa-clipboard-check" style="color: var(--primary-light); margin-right: 8px;"></i>
                    {{ $opname->opname_code }}
                </span>

                <div style="font-size: 12px; color: var(--text-muted); margin-top: 4px;">
                    {{ $opname->date?->translatedFormat('d F Y') ?? '-' }}
                    | Petugas: {{ $opname->user?->name ?? 'Pengguna tidak tersedia' }}
                    @if($opname->warehouse)
                        | Lokasi: <strong style="color: #a5b4fc;">{{ $opname->warehouse->name }}</strong>
                        @if($opname->rack)
                            ({{ $opname->rack->code }} — {{ $opname->rack->name }})
                        @endif
                    @endif
                </div>
            </div>

            <div style="display: flex; gap: 8px;">
                <button onclick="window.print()" class="btn btn-secondary btn-sm no-print">
                    <i class="fas fa-print"></i> Print
                </button>

                <a href="{{ route('opname.index') }}" class="btn btn-secondary btn-sm no-print">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </div>
        </div>

        <div class="card-body">
            @if ($opname->description)
                <div class="alert alert-warning" style="margin-bottom: 20px;">
                    <i class="fas fa-info-circle"></i>
                    {{ $opname->description }}
                </div>
            @endif

            @php
                $details = $opname->details;
                $totalSystem = $details->sum('system_stock');
                $totalPhysical = $details->sum('physical_stock');
                $totalDifference = $details->sum('difference');
                $totalAbsoluteDifference = $details->sum(fn($detail) => abs($detail->difference));
            @endphp

            <div class="grid-3" style="margin-bottom: 20px;">
                <div class="card">
                    <div class="card-body">
                        <div style="color: var(--text-muted); font-size: 12px;">Lokasi Opname</div>
                        <div style="font-size: 16px; font-weight: 700; color: #a5b4fc; margin-top: 4px;">
                            {{ $opname->warehouse?->name ?? '-' }}
                        </div>
                        <div style="font-size: 12px; color: var(--text-muted);">
                            {{ $opname->rack ? "{$opname->rack->code} — {$opname->rack->name}" : '-' }}
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <div style="color: var(--text-muted); font-size: 12px;">Jumlah jenis barang</div>
                        <div style="font-size: 24px; font-weight: 800;">{{ $details->count() }}</div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <div style="color: var(--text-muted); font-size: 12px;">Total selisih bersih</div>
                        <div style="font-size: 24px; font-weight: 800; color: {{ $totalDifference > 0 ? 'var(--success)' : ($totalDifference < 0 ? 'var(--danger)' : 'var(--text-muted)') }};">
                            {{ $totalDifference > 0 ? '+' : '' }}{{ $totalDifference }}
                        </div>
                        <small style="color: var(--text-muted);">
                            Total selisih absolut: {{ $totalAbsoluteDifference }} unit.
                        </small>
                    </div>
                </div>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Kode</th>
                            <th>Nama Barang</th>
                            <th>Kategori</th>
                            <th>Stok Sistem</th>
                            <th>Stok Fisik</th>
                            <th>Selisih</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($details as $i => $detail)
                            @php
                                $difference = $detail->difference;
                                $product = $detail->product;
                            @endphp

                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>
                                    <code style="background: rgba(79,70,229,.15); color: var(--primary-light); padding: 2px 6px; border-radius: 4px; font-size: 11px;">
                                        {{ $product?->code ?? '-' }}
                                    </code>
                                </td>
                                <td style="font-weight: 600;">{{ $product?->name ?? 'Barang tidak tersedia' }}</td>
                                <td>{{ $product?->category?->name ?? '-' }}</td>
                                <td>{{ $detail->system_stock }} {{ $product?->unit ?? '' }}</td>
                                <td>{{ $detail->physical_stock }} {{ $product?->unit ?? '' }}</td>
                                <td>
                                    @if ($difference > 0)
                                        <span style="color: var(--success); font-weight: 700;">+{{ $difference }}</span>
                                    @elseif ($difference < 0)
                                        <span style="color: var(--danger); font-weight: 700;">{{ $difference }}</span>
                                    @else
                                        <span style="color: var(--text-muted); font-weight: 600;">0</span>
                                    @endif
                                </td>
                                <td>{{ $detail->notes ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 24px;">
                                    Tidak ada detail barang pada opname ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                    <tfoot>
                        <tr style="background: rgba(0,0,0,.15); border-top: 2px solid var(--border);">
                            <td colspan="4" style="font-weight: 700; text-align: right; padding: 14px 16px;">TOTAL</td>
                            <td style="font-weight: 700;">{{ $totalSystem }}</td>
                            <td style="font-weight: 700;">{{ $totalPhysical }}</td>
                            <td style="font-weight: 800; color: {{ $totalDifference > 0 ? 'var(--success)' : ($totalDifference < 0 ? 'var(--danger)' : 'var(--text-muted)') }};">
                                {{ $totalDifference > 0 ? '+' : '' }}{{ $totalDifference }}
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <style>
        @media print {
            .no-print { display: none !important; }
            .card { box-shadow: none !important; border: none !important; }
            body { background: #fff !important; color: #000 !important; }
            .table-wrapper { overflow: visible !important; }
            table { width: 100% !important; border-collapse: collapse !important; }
            th, td { color: #000 !important; border: 1px solid #ccc !important; }
        }
    </style>
@endsection
