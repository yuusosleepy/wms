@extends('layouts.app')
@section('title', 'Dashboard')
@section('page-title', 'Dashboard')
@section('breadcrumb', 'Ringkasan kondisi gudang hari ini')

@section('content')
<!-- Stat Cards -->
<div class="stat-grid">
    <div class="stat-card indigo">
        <div class="stat-icon indigo"><i class="fas fa-boxes-stacked"></i></div>
        <div class="stat-value">{{ number_format($totalProducts) }}</div>
        <div class="stat-label">Jenis Barang</div>
    </div>
    <div class="stat-card cyan">
        <div class="stat-icon cyan"><i class="fas fa-layer-group"></i></div>
        <div class="stat-value">{{ number_format($totalStock) }}</div>
        <div class="stat-label">Total Stok</div>
    </div>
    <div class="stat-card emerald">
        <div class="stat-icon emerald"><i class="fas fa-arrow-down"></i></div>
        <div class="stat-value">{{ number_format($incomingTodayQty) }}</div>
        <div class="stat-label">Masuk Hari Ini</div>
    </div>
    <div class="stat-card amber">
        <div class="stat-icon amber"><i class="fas fa-arrow-up"></i></div>
        <div class="stat-value">{{ number_format($outgoingTodayQty) }}</div>
        <div class="stat-label">Keluar Hari Ini</div>
    </div>
    <div class="stat-card rose">
        <div class="stat-icon rose"><i class="fas fa-exclamation-triangle"></i></div>
        <div class="stat-value">{{ $lowStock->count() }}</div>
        <div class="stat-label">Stok Menipis</div>
    </div>
    <div class="stat-card violet">
        <div class="stat-icon violet"><i class="fas fa-ban"></i></div>
        <div class="stat-value">{{ $outOfStock }}</div>
        <div class="stat-label">Stok Habis</div>
    </div>
    <div class="stat-card indigo">
        <div class="stat-icon indigo"><i class="fas fa-tags"></i></div>
        <div class="stat-value">{{ $totalCategories }}</div>
        <div class="stat-label">Kategori</div>
    </div>
    <div class="stat-card cyan">
        <div class="stat-icon cyan"><i class="fas fa-truck"></i></div>
        <div class="stat-value">{{ $totalSuppliers }}</div>
        <div class="stat-label">Supplier</div>
    </div>
</div>

<div class="grid-2" style="margin-bottom: 24px;">
    <!-- Chart -->
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-chart-line" style="color: var(--primary-light); margin-right: 8px;"></i>Grafik Barang Masuk & Keluar (7 Hari)</span>
        </div>
        <div class="card-body">
            <canvas id="transactionChart" height="200"></canvas>
        </div>
    </div>

    <!-- Low Stock Alert -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">⚠️ Stok Menipis & Habis</span>
            <a href="{{ route('stock.index') }}?status=menipis" class="btn btn-sm btn-secondary">Lihat Semua</a>
        </div>
        <div class="card-body" style="padding: 0;">
            @if($lowStock->count() > 0 || $outOfStock > 0)
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th>Stok</th>
                            <th>Min</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($lowStock as $product)
                        <tr>
                            <td>
                                <div style="font-weight: 600; font-size: 13px;">{{ $product->name }}</div>
                                <div style="font-size: 11px; color: var(--text-muted);">{{ $product->category->name }}</div>
                            </td>
                            <td><strong>{{ $product->stock }}</strong> {{ $product->unit }}</td>
                            <td>{{ $product->minimum_stock }}</td>
                            <td>
                                @if($product->stock <= 0)
                                    <span class="badge badge-habis">🔴 Habis</span>
                                @else
                                    <span class="badge badge-menipis">🟡 Menipis</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
            <div class="empty-state">
                <i class="fas fa-check-circle" style="color: var(--success);"></i>
                <p>Semua stok dalam kondisi aman ✅</p>
            </div>
            @endif
        </div>
    </div>
</div>

<div class="grid-2">
    <!-- Recent Incoming -->
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-arrow-down" style="color: var(--success); margin-right: 8px;"></i>Barang Masuk Terbaru</span>
            <a href="{{ route('incoming.index') }}" class="btn btn-sm btn-secondary">Semua</a>
        </div>
        <div class="card-body" style="padding: 0;">
            @if($recentIncoming->count() > 0)
            <div class="table-wrapper">
                <table>
                    <thead><tr><th>No Transaksi</th><th>Supplier</th><th>Tgl</th><th>Qty</th></tr></thead>
                    <tbody>
                        @foreach($recentIncoming as $inc)
                        <tr>
                            <td>
                                <a href="{{ route('incoming.show', $inc) }}" style="color: var(--primary-light); text-decoration: none; font-size: 12px;">
                                    {{ $inc->transaction_code }}
                                </a>
                            </td>
                            <td style="font-size: 12px;">{{ $inc->supplier?->name ?? '-' }}</td>
                            <td style="font-size: 12px;">{{ $inc->date->format('d/m/Y') }}</td>
                            <td style="font-size: 12px; font-weight: 600; color: var(--success);">+{{ $inc->details->sum('quantity') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
            <div class="empty-state"><i class="fas fa-inbox"></i><p>Belum ada transaksi</p></div>
            @endif
        </div>
    </div>

    <!-- Recent Outgoing -->
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fas fa-arrow-up" style="color: var(--warning); margin-right: 8px;"></i>Barang Keluar Terbaru</span>
            <a href="{{ route('outgoing.index') }}" class="btn btn-sm btn-secondary">Semua</a>
        </div>
        <div class="card-body" style="padding: 0;">
            @if($recentOutgoing->count() > 0)
            <div class="table-wrapper">
                <table>
                    <thead><tr><th>No Transaksi</th><th>Tujuan</th><th>Tgl</th><th>Qty</th></tr></thead>
                    <tbody>
                        @foreach($recentOutgoing as $out)
                        <tr>
                            <td>
                                <a href="{{ route('outgoing.show', $out) }}" style="color: var(--primary-light); text-decoration: none; font-size: 12px;">
                                    {{ $out->transaction_code }}
                                </a>
                            </td>
                            <td style="font-size: 12px;">{{ $out->destination ?? '-' }}</td>
                            <td style="font-size: 12px;">{{ $out->date->format('d/m/Y') }}</td>
                            <td style="font-size: 12px; font-weight: 600; color: var(--warning);">-{{ $out->details->sum('quantity') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
            <div class="empty-state"><i class="fas fa-inbox"></i><p>Belum ada transaksi</p></div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const ctx = document.getElementById('transactionChart').getContext('2d');
const chart = new Chart(ctx, {
    type: 'bar',
    data: {
        labels: {!! json_encode($chartLabels) !!},
        datasets: [
            {
                label: 'Barang Masuk',
                data: {!! json_encode($chartIncoming) !!},
                backgroundColor: 'rgba(16,185,129,.7)',
                borderColor: '#10b981',
                borderWidth: 2,
                borderRadius: 6,
            },
            {
                label: 'Barang Keluar',
                data: {!! json_encode($chartOutgoing) !!},
                backgroundColor: 'rgba(245,158,11,.7)',
                borderColor: '#f59e0b',
                borderWidth: 2,
                borderRadius: 6,
            }
        ]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { labels: { color: '#94a3b8', font: { family: 'Inter', size: 12 } } }
        },
        scales: {
            x: {
                ticks: { color: '#64748b', font: { family: 'Inter' } },
                grid: { color: 'rgba(51,65,85,.5)' }
            },
            y: {
                ticks: { color: '#64748b', font: { family: 'Inter' } },
                grid: { color: 'rgba(51,65,85,.5)' },
                beginAtZero: true
            }
        }
    }
});
</script>
@endpush
