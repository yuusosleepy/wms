<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Sistem Manajemen Gudang - Kelola barang masuk, keluar, dan stok gudang secara efisien">
    <title>@yield('title', 'Dashboard') — WMS Gudang</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary: #4f46e5;
            --primary-dark: #3730a3;
            --primary-light: #818cf8;
            --secondary: #0ea5e9;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --info: #06b6d4;
            --bg: #0f172a;
            --bg-card: #1e293b;
            --bg-sidebar: #0f172a;
            --text: #e2e8f0;
            --text-muted: #94a3b8;
            --border: #334155;
            --sidebar-w: 260px;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
        }
        /* Sidebar */
        .sidebar {
            width: var(--sidebar-w);
            background: var(--bg-sidebar);
            border-right: 1px solid var(--border);
            position: fixed;
            top: 0; left: 0;
            height: 100vh;
            overflow-y: auto;
            scrollbar-width: none;
            -ms-overflow-style: none;
            z-index: 1000;
            transition: transform .3s ease;
            display: flex;
            flex-direction: column;
        }
        .sidebar::-webkit-scrollbar {
            display: none;
        }
        .sidebar-brand {
            padding: 24px 20px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .sidebar-brand-icon {
            width: 40px; height: 40px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 18px;
        }
        .sidebar-brand-text h1 {
            font-size: 16px; font-weight: 700;
            background: linear-gradient(135deg, #a5b4fc, #38bdf8);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        }
        .sidebar-brand-text p { font-size: 11px; color: var(--text-muted); margin-top: 1px; }
        .sidebar-nav { flex: 1; padding: 16px 0; }
        .nav-group { margin-bottom: 8px; }
        .nav-group-label {
            font-size: 10px; font-weight: 600; letter-spacing: .08em;
            color: var(--text-muted); text-transform: uppercase;
            padding: 8px 20px 4px;
        }
        .nav-link {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 20px;
            color: var(--text-muted);
            text-decoration: none;
            font-size: 13.5px; font-weight: 500;
            border-radius: 8px;
            margin: 2px 10px;
            transition: all .2s;
            position: relative;
        }
        .nav-link:hover { background: rgba(79,70,229,.15); color: var(--text); }
        .nav-link.active {
            background: linear-gradient(135deg, rgba(79,70,229,.3), rgba(14,165,233,.2));
            color: #a5b4fc;
            border: 1px solid rgba(79,70,229,.3);
        }
        .nav-link.active::before {
            content: '';
            position: absolute; left: -10px; top: 50%; transform: translateY(-50%);
            width: 3px; height: 60%; border-radius: 0 4px 4px 0;
            background: var(--primary-light);
        }
        .nav-link i { width: 18px; text-align: center; font-size: 14px; }
        /* Main */
        .main-wrapper {
            margin-left: var(--sidebar-w);
            flex: 1;
            display: flex; flex-direction: column;
            min-height: 100vh;
        }
        /* Topbar */
        .topbar {
            background: rgba(30,41,59,.95);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--border);
            padding: 0 28px;
            height: 64px;
            display: flex; align-items: center; gap: 16px;
            position: sticky; top: 0; z-index: 100;
        }
        .topbar-title { flex: 1; }
        .topbar-title h2 { font-size: 18px; font-weight: 700; }
        .topbar-title .breadcrumb { font-size: 12px; color: var(--text-muted); margin-top: 1px; }
        .topbar-actions { display: flex; align-items: center; gap: 12px; }
        .btn-topbar {
            display: flex; align-items: center; gap: 7px;
            padding: 8px 16px;
            background: rgba(79,70,229,.2);
            border: 1px solid rgba(79,70,229,.4);
            color: var(--primary-light);
            border-radius: 8px; font-size: 13px; font-weight: 500;
            text-decoration: none; cursor: pointer;
            transition: all .2s;
        }
        .btn-topbar:hover { background: rgba(79,70,229,.35); }
        /* Dropdown (akun & aksi tabel) */
        .dropdown { position: relative; display: inline-block; }
        .dropdown-menu {
            display: none; position: absolute; top: calc(100% + 8px); right: 0;
            min-width: 190px; padding: 6px;
            background: var(--bg-card); border: 1px solid var(--border);
            border-radius: 12px; box-shadow: 0 12px 32px rgba(0,0,0,.45);
            z-index: 2000; text-align: left;
        }
        .dropdown.open > .dropdown-menu { display: block; }
        .dropdown-menu.is-fixed { position: fixed; top: auto; right: auto; }
        .dropdown-menu form { margin: 0; }
        .dropdown-item {
            display: flex; align-items: center; gap: 10px; width: 100%;
            padding: 9px 12px; border: none; background: transparent;
            border-radius: 8px; color: var(--text); font-size: 13px; font-weight: 500;
            font-family: 'Inter', sans-serif; text-decoration: none;
            cursor: pointer; text-align: left; transition: background .15s;
        }
        .dropdown-item i { width: 16px; text-align: center; font-size: 13px; color: var(--text-muted); }
        .dropdown-item:hover { background: rgba(79,70,229,.18); }
        .dropdown-item.danger, .dropdown-item.danger i { color: #f87171; }
        .dropdown-item.danger:hover { background: rgba(239,68,68,.15); }
        .dropdown-divider { height: 1px; background: var(--border); margin: 6px 4px; }
        .dropdown-header { padding: 10px 12px 12px; border-bottom: 1px solid var(--border); margin-bottom: 6px; }
        .dropdown-header-label { font-size: 10px; text-transform: uppercase; letter-spacing: .08em; color: var(--text-muted); }
        .dropdown-header-name { font-size: 14px; font-weight: 700; margin-top: 4px; }
        .dropdown-header-email { font-size: 12px; color: var(--text-muted); margin-top: 1px; word-break: break-all; }
        .dropdown-menu-account { min-width: 240px; }
        .account-toggle {
            display: flex; align-items: center; gap: 10px;
            padding: 5px 12px 5px 6px; background: rgba(79,70,229,.15);
            border: 1px solid rgba(79,70,229,.35); border-radius: 999px;
            color: var(--text); cursor: pointer; font-family: 'Inter', sans-serif;
            transition: background .2s;
        }
        .account-toggle:hover, .dropdown.open > .account-toggle { background: rgba(79,70,229,.3); }
        .account-avatar {
            width: 32px; height: 32px; border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: 13px; flex-shrink: 0;
        }
        .account-meta { display: flex; flex-direction: column; align-items: flex-start; line-height: 1.2; }
        .account-name { font-size: 13px; font-weight: 600; max-width: 140px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .account-role { font-size: 11px; color: var(--text-muted); }
        .account-caret { font-size: 10px; color: var(--text-muted); transition: transform .2s; }
        .dropdown.open > .account-toggle .account-caret { transform: rotate(180deg); }
        @media (max-width: 600px) { .account-meta, .account-caret { display: none; } .account-toggle { padding: 4px; } }
        /* Content */
        .content { padding: 28px; flex: 1; }
        /* Cards */
        .card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 16px;
            overflow: hidden;
        }
        .card-header {
            padding: 18px 24px;
            border-bottom: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between;
        }
        .card-title { font-size: 15px; font-weight: 700; }
        .card-body { padding: 24px; }
        /* Stat cards */
        .stat-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 24px; }
        .stat-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 20px;
            position: relative;
            overflow: hidden;
            transition: transform .2s, box-shadow .2s;
        }
        .stat-card:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(0,0,0,.3); }
        .stat-card::before {
            content: '';
            position: absolute; top: 0; left: 0; right: 0; height: 3px;
        }
        .stat-card.indigo::before { background: linear-gradient(90deg, #4f46e5, #818cf8); }
        .stat-card.cyan::before { background: linear-gradient(90deg, #06b6d4, #38bdf8); }
        .stat-card.emerald::before { background: linear-gradient(90deg, #10b981, #34d399); }
        .stat-card.amber::before { background: linear-gradient(90deg, #f59e0b, #fbbf24); }
        .stat-card.rose::before { background: linear-gradient(90deg, #f43f5e, #fb7185); }
        .stat-card.violet::before { background: linear-gradient(90deg, #8b5cf6, #a78bfa); }
        .stat-icon {
            width: 48px; height: 48px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 20px; margin-bottom: 16px;
        }
        .stat-icon.indigo { background: rgba(79,70,229,.2); color: #818cf8; }
        .stat-icon.cyan { background: rgba(6,182,212,.2); color: #38bdf8; }
        .stat-icon.emerald { background: rgba(16,185,129,.2); color: #34d399; }
        .stat-icon.amber { background: rgba(245,158,11,.2); color: #fbbf24; }
        .stat-icon.rose { background: rgba(244,63,94,.2); color: #fb7185; }
        .stat-icon.violet { background: rgba(139,92,246,.2); color: #a78bfa; }
        .stat-value { font-size: 28px; font-weight: 800; line-height: 1; margin-bottom: 4px; }
        .stat-label { font-size: 12px; color: var(--text-muted); font-weight: 500; }
        /* Tables */
        .table-wrapper { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        thead th {
            padding: 12px 16px;
            font-size: 11px; font-weight: 600; letter-spacing: .05em;
            text-transform: uppercase; color: var(--text-muted);
            border-bottom: 1px solid var(--border);
            text-align: left; white-space: nowrap;
            background: rgba(0,0,0,.15);
        }
        tbody td {
            padding: 14px 16px;
            font-size: 13.5px;
            border-bottom: 1px solid rgba(51,65,85,.5);
            vertical-align: middle;
        }
        tbody tr:hover { background: rgba(79,70,229,.05); }
        tbody tr:last-child td { border-bottom: none; }
        /* Badges */
        .badge {
            display: inline-flex; align-items: center; gap: 4px;
            padding: 3px 10px; border-radius: 999px;
            font-size: 11px; font-weight: 600;
        }
        .badge-aman { background: rgba(16,185,129,.15); color: #34d399; border: 1px solid rgba(16,185,129,.3); }
        .badge-menipis { background: rgba(245,158,11,.15); color: #fbbf24; border: 1px solid rgba(245,158,11,.3); }
        .badge-habis { background: rgba(239,68,68,.15); color: #f87171; border: 1px solid rgba(239,68,68,.3); }
        .badge-admin { background: rgba(79,70,229,.15); color: #a5b4fc; border: 1px solid rgba(79,70,229,.3); }
        .badge-petugas { background: rgba(6,182,212,.15); color: #38bdf8; border: 1px solid rgba(6,182,212,.3); }
        .badge-success { background: rgba(16,185,129,.15); color: #34d399; border: 1px solid rgba(16,185,129,.3); }
        /* Buttons */
        .btn {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 9px 18px; border-radius: 9px;
            font-size: 13px; font-weight: 600;
            text-decoration: none; border: none; cursor: pointer;
            transition: all .2s; white-space: nowrap;
        }
        .btn-primary { background: var(--primary); color: #fff; }
        .btn-primary:hover { background: var(--primary-dark); transform: translateY(-1px); box-shadow: 0 4px 16px rgba(79,70,229,.4); }
        .btn-danger { background: var(--danger); color: #fff; }
        .btn-danger:hover { background: #dc2626; }
        .btn-secondary { background: rgba(148,163,184,.15); color: var(--text); border: 1px solid var(--border); }
        .btn-secondary:hover { background: rgba(148,163,184,.25); }
        .btn-success { background: var(--success); color: #fff; }
        .btn-success:hover { background: #059669; }
        .btn-warning { background: var(--warning); color: #000; }
        .btn-warning:hover { background: #d97706; }
        .btn-sm { padding: 6px 12px; font-size: 12px; border-radius: 7px; }
        .btn-icon { width: 34px; height: 34px; padding: 0; justify-content: center; }
        /* Forms */
        .form-group { margin-bottom: 20px; }
        .form-label {
            display: block; font-size: 13px; font-weight: 600;
            margin-bottom: 7px; color: var(--text);
        }
        .form-control, .form-select {
            width: 100%; padding: 10px 14px;
            background: rgba(0,0,0,.3);
            border: 1px solid var(--border);
            border-radius: 9px; color: var(--text);
            font-size: 14px; font-family: 'Inter', sans-serif;
            transition: border-color .2s, box-shadow .2s;
            outline: none;
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(79,70,229,.2);
        }
        .form-control::placeholder { color: var(--text-muted); }
        textarea.form-control { resize: vertical; min-height: 80px; }
        .form-select option { background: var(--bg-card); }
        .form-error { font-size: 12px; color: #f87171; margin-top: 5px; }
        .form-hint { font-size: 12px; color: var(--text-muted); margin-top: 5px; }
        /* Alerts */
        .alert {
            padding: 14px 18px; border-radius: 10px;
            font-size: 13.5px; font-weight: 500;
            display: flex; align-items: flex-start; gap: 10px;
            margin-bottom: 20px;
        }
        .alert-success { background: rgba(16,185,129,.12); border: 1px solid rgba(16,185,129,.3); color: #6ee7b7; }
        .alert-danger { background: rgba(239,68,68,.12); border: 1px solid rgba(239,68,68,.3); color: #fca5a5; }
        .alert-warning { background: rgba(245,158,11,.12); border: 1px solid rgba(245,158,11,.3); color: #fcd34d; }
        /* Pagination */
        .pagination { display: flex; gap: 6px; justify-content: center; margin-top: 20px; }
        .pagination a, .pagination span {
            display: inline-flex; align-items: center; justify-content: center;
            width: 36px; height: 36px; border-radius: 8px;
            font-size: 13px; font-weight: 500; text-decoration: none;
            border: 1px solid var(--border); color: var(--text-muted);
            transition: all .2s;
        }
        .pagination a:hover { border-color: var(--primary); color: var(--primary-light); }
        .pagination .active span { background: var(--primary); color: #fff; border-color: var(--primary); }
        /* Grid */
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; }
        /* Search bar */
        .search-bar { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; margin-bottom: 20px; }
        .search-input-wrap { position: relative; flex: 1; min-width: 200px; }
        .search-input-wrap i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--text-muted); }
        .search-input-wrap .form-control { padding-left: 38px; }
        /* Empty state */
        .empty-state {
            text-align: center; padding: 60px 20px;
            color: var(--text-muted);
        }
        .empty-state i { font-size: 48px; margin-bottom: 16px; opacity: .4; }
        .empty-state p { font-size: 14px; }
        /* Overlay for mobile */
        .overlay {
            display: none; position: fixed; inset: 0;
            background: rgba(0,0,0,.5); z-index: 999;
        }
        .mobile-menu-btn {
            display: none; width: 40px; height: 40px;
            background: rgba(255,255,255,.05); border: 1px solid var(--border);
            border-radius: 8px; align-items: center; justify-content: center;
            cursor: pointer; color: var(--text);
        }
        @media (max-width: 1024px) {
            .stat-grid { grid-template-columns: repeat(2, 1fr); }
            .grid-2, .grid-3 { grid-template-columns: 1fr; }
        }
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.open { transform: translateX(0); }
            .overlay.show { display: block; }
            .main-wrapper { margin-left: 0; }
            .mobile-menu-btn { display: flex; }
            .stat-grid { grid-template-columns: 1fr 1fr; }
            .content { padding: 16px; }
        }
        @media (max-width: 480px) {
            .stat-grid { grid-template-columns: 1fr; }
        }
        /* Print */
        @media print {
            .sidebar, .topbar, .no-print { display: none !important; }
            .main-wrapper { margin-left: 0; }
            body { background: #fff; color: #000; }
            .card { border: 1px solid #ccc; }
            table { font-size: 12px; }
        }
    </style>
    @stack('styles')
</head>
<body>
<div class="overlay" id="overlay" onclick="closeSidebar()"></div>

<!-- Sidebar -->
<nav class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="sidebar-brand-icon">🏭</div>
        <div class="sidebar-brand-text">
            <h1>WMS Gudang</h1>
            <p>Warehouse Management</p>
        </div>
    </div>

    <div class="sidebar-nav">
        <div class="nav-group">
            <div class="nav-group-label">Utama</div>
            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="fas fa-chart-pie"></i> Dashboard
            </a>
        </div>

        <div class="nav-group">
            <div class="nav-group-label">Master Data</div>
            <a href="{{ route('warehouses.index') }}" class="nav-link {{ request()->routeIs('warehouses.*') || request()->routeIs('racks.*') ? 'active' : '' }}">
                <i class="fas fa-warehouse"></i> Gudang & Rak
            </a>
            <a href="{{ route('products.index') }}" class="nav-link {{ request()->routeIs('products.*') ? 'active' : '' }}">
                <i class="fas fa-boxes-stacked"></i> Data Barang
            </a>
            <a href="{{ route('categories.index') }}" class="nav-link {{ request()->routeIs('categories.*') ? 'active' : '' }}">
                <i class="fas fa-tags"></i> Kategori
            </a>
            <a href="{{ route('suppliers.index') }}" class="nav-link {{ request()->routeIs('suppliers.*') ? 'active' : '' }}">
                <i class="fas fa-truck"></i> Supplier
            </a>
            <a href="{{ route('customers.index') }}" class="nav-link {{ request()->routeIs('customers.*') ? 'active' : '' }}">
                <i class="fas fa-users"></i> Customer
            </a>
        </div>

        <div class="nav-group">
            <div class="nav-group-label">Transaksi</div>
            <a href="{{ route('incoming.index') }}" class="nav-link {{ request()->routeIs('incoming.*') ? 'active' : '' }}">
                <i class="fas fa-arrow-circle-down"></i> Penerimaan Barang
            </a>
            <a href="{{ route('mutations.index') }}" class="nav-link {{ request()->routeIs('mutations.*') ? 'active' : '' }}">
                <i class="fas fa-exchange-alt"></i> Transfer Barang
            </a>
            <a href="{{ route('outgoing.index') }}" class="nav-link {{ request()->routeIs('outgoing.*') ? 'active' : '' }}">
                <i class="fas fa-shopping-cart"></i> Penjualan
            </a>
            <a href="{{ route('returns.index') }}" class="nav-link {{ request()->routeIs('returns.*') ? 'active' : '' }}">
                <i class="fas fa-undo-alt"></i> Retur Barang
            </a>
        </div>

        <div class="nav-group">
            <div class="nav-group-label">Stok</div>
            <a href="{{ route('stock.index') }}" class="nav-link {{ request()->routeIs('stock.*') ? 'active' : '' }}">
                <i class="fas fa-layer-group"></i> Stok per Lokasi
            </a>
            <a href="{{ route('opname.index') }}" class="nav-link {{ request()->routeIs('opname.*') ? 'active' : '' }}">
                <i class="fas fa-clipboard-check"></i> Stock Opname
            </a>
        </div>

        <div class="nav-group">
            <div class="nav-group-label">Laporan</div>
            <a href="{{ route('reports.stock') }}" class="nav-link {{ request()->routeIs('reports.stock') ? 'active' : '' }}">
                <i class="fas fa-chart-bar"></i> Lap. Stok
            </a>
            <a href="{{ route('reports.incoming') }}" class="nav-link {{ request()->routeIs('reports.incoming') ? 'active' : '' }}">
                <i class="fas fa-file-download"></i> Lap. Penerimaan
            </a>
            <a href="{{ route('reports.outgoing') }}" class="nav-link {{ request()->routeIs('reports.outgoing') ? 'active' : '' }}">
                <i class="fas fa-file-upload"></i> Lap. Penjualan
            </a>
            <a href="{{ route('reports.products') }}" class="nav-link {{ request()->routeIs('reports.products') ? 'active' : '' }}">
                <i class="fas fa-file-alt"></i> Lap. Data Barang
            </a>
            <a href="{{ route('reports.opname') }}" class="nav-link {{ request()->routeIs('reports.opname') ? 'active' : '' }}">
                <i class="fas fa-file-invoice"></i> Lap. Opname
            </a>
        </div>

        @if(auth()->user()->isSuperAdmin())
        <div class="nav-group">
            <div class="nav-group-label">Sistem</div>
            <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                <i class="fas fa-users-cog"></i> Kelola User
            </a>
        </div>
        @endif
    </div>
</nav>

<!-- Main -->
<div class="main-wrapper">
    <header class="topbar">
        <button class="mobile-menu-btn" onclick="openSidebar()">
            <i class="fas fa-bars"></i>
        </button>
        <div class="topbar-title">
            <h2>@yield('page-title', 'Dashboard')</h2>
            <div class="breadcrumb">@yield('breadcrumb', 'WMS Gudang')</div>
        </div>
        <div class="topbar-actions no-print">
            @php
                $authUser = auth()->user();
                $roleLabels = ['super_admin' => 'Super Admin', 'admin_warehouse' => 'Admin Warehouse', 'supervisor' => 'Supervisor'];
                $roleLabel = $roleLabels[$authUser->role] ?? ucfirst($authUser->role);
            @endphp
            <div class="dropdown">
                <button type="button" class="account-toggle" data-dropdown aria-haspopup="true" aria-expanded="false">
                    <span class="account-avatar">{{ strtoupper(substr($authUser->name, 0, 1)) }}</span>
                    <span class="account-meta">
                        <span class="account-name">{{ $authUser->name }}</span>
                        <span class="account-role">{{ $roleLabel }}</span>
                    </span>
                    <i class="fas fa-chevron-down account-caret"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-account">
                    <div class="dropdown-header">
                        <div class="dropdown-header-label">Login sebagai</div>
                        <div class="dropdown-header-name">{{ $authUser->name }}</div>
                        <div class="dropdown-header-email">{{ $authUser->email }}</div>
                        <span class="badge badge-admin" style="margin-top: 8px;">{{ $roleLabel }}</span>
                    </div>
                    <a href="{{ route('change-password') }}" class="dropdown-item">
                        <i class="fas fa-key"></i> Ganti Password
                    </a>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="dropdown-item danger">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </header>

    <main class="content">
        @if(session('success'))
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                {{ session('error') }}
            </div>
        @endif

        @yield('content')
    </main>
</div>

<script>
function openSidebar() {
    document.getElementById('sidebar').classList.add('open');
    document.getElementById('overlay').classList.add('show');
}
function closeSidebar() {
    document.getElementById('sidebar').classList.remove('open');
    document.getElementById('overlay').classList.remove('show');
}
// Dropdown (akun & aksi tabel)
(function () {
    function closeAll(except) {
        document.querySelectorAll('.dropdown.open').forEach(d => {
            if (d === except) return;
            d.classList.remove('open');
            const t = d.querySelector('[data-dropdown]');
            if (t) t.setAttribute('aria-expanded', 'false');
        });
    }
    function placeFixed(toggle, menu) {
        menu.classList.add('is-fixed');
        const r = toggle.getBoundingClientRect();
        const mw = menu.offsetWidth, mh = menu.offsetHeight;
        let left = Math.max(8, Math.min(r.right - mw, window.innerWidth - mw - 8));
        let top = r.bottom + 6;
        if (top + mh > window.innerHeight - 8) top = Math.max(8, r.top - mh - 6);
        menu.style.left = left + 'px';
        menu.style.top = top + 'px';
    }
    document.addEventListener('click', function (e) {
        const toggle = e.target.closest('[data-dropdown]');
        if (toggle) {
            e.preventDefault();
            const dd = toggle.closest('.dropdown');
            const willOpen = !dd.classList.contains('open');
            closeAll(willOpen ? dd : null);
            dd.classList.toggle('open', willOpen);
            toggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            if (willOpen && dd.hasAttribute('data-fixed')) placeFixed(toggle, dd.querySelector('.dropdown-menu'));
            return;
        }
        if (!e.target.closest('.dropdown-menu')) closeAll(null);
    });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeAll(null); });
    window.addEventListener('resize', () => closeAll(null));
    window.addEventListener('scroll', () => closeAll(null), true);
})();
// Auto-close alerts
setTimeout(() => {
    document.querySelectorAll('.alert').forEach(el => {
        el.style.transition = 'opacity .5s';
        el.style.opacity = '0';
        setTimeout(() => el.remove(), 500);
    });
}, 4000);
</script>
@stack('scripts')
</body>
</html>
