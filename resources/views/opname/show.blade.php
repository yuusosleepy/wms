@extends('layouts.app')
@section('title', $opname->opname_code)
@section('page-title', 'Detail Stock Opname')
@section('breadcrumb', 'Stok / Stock Opname / Detail')

@section('content')
<div class="card">
    <div class="card-header">
        <div>
            <span class="card-title"><i class="fas fa-clipboard-check" style="color: var(--primary-light); margin-right: 8px;"></i>{{ $opname->opname_code }}</span>
            <div style="font-size: 12px; color: var(--text-muted); margin-top: 4px;">{{ $opname->date->format('d F Y') }} — Petugas: {{ $opname->user->name }}</div>
        </div>
        <div style="display: flex; gap: 8px;">
            <button onclick="window.print()" class="btn btn-secondary btn-sm no-print"><i class="fas fa-print"></i> Print</button>
            <a href="{{ route('opname.index') }}" class="btn btn-secondary btn-sm no-print"><i class="fas fa-arrow-left"></i></a>
        </div>
    </div>
    <div class="card-body">
        @if($opname->description)
        <div class="alert alert-warning" style="margin-bottom: 20px;">
            <i class="fas fa-info-circle"></i> {{ $opname->description }}
        </div>
        @endif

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
                    @foreach($opname->details as $i => $detail)
                    @php $diff = $detail->physical_stock - $detail->system_stock; @endphp
                    <tr>
                        <td style="color: var(--text-muted); font-size: 12px;">{{ $i + 1 }}</td>
                        <td><code style="background: rgba(79,70,229,.15); color: var(--primary-light); padding: 2px 6px; border-radius: 4px; font-size: 11px;">{{ $detail->product->code }}</code></td>
                        <td style="font-weight: 600;">{{ $detail->product->name }}</td>
                        <td style="font-size: 12px; color: var(--text-muted);">{{ $detail->product->category->name }}</td>
                        <td style="font-weight: 600;">{{ $detail->system_stock }} {{ $detail->product->unit }}</td>
                        <td style="font-weight: 600;">{{ $detail->physical_stock }} {{ $detail->product->unit }}</td>
                        <td>
                            @if($diff == 0)
                                <span style="color: var(--text-muted); font-weight: 600;">0</span>
                            @elseif($diff > 0)
                                <span style="color: var(--success); font-weight: 700;">+{{ $diff }}</span>
                            @else
                                <span style="color: var(--danger); font-weight: 700;">{{ $diff }}</span>
                            @endif
                        </td>
                        <td style="font-size: 12px; color: var(--text-muted);">{{ $detail->notes ?? '-' }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr style="background: rgba(0,0,0,.15); border-top: 2px solid var(--border);">
                        <td colspan="4" style="font-weight: 700; text-align: right; padding: 14px 16px;">TOTAL</td>
                        <td style="font-weight: 700;">{{ $opname->details->sum('system_stock') }}</td>
                        <td style="font-weight: 700;">{{ $opname->details->sum('physical_stock') }}</td>
                        <td style="font-weight: 800;">
                            @php $totalDiff = $opname->details->sum('physical_stock') - $opname->details->sum('system_stock'); @endphp
                            <span style="color: {{ $totalDiff == 0 ? 'var(--text-muted)' : ($totalDiff > 0 ? 'var(--success)' : 'var(--danger)') }}">
                                {{ $totalDiff > 0 ? '+' : '' }}{{ $totalDiff }}
                            </span>
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
