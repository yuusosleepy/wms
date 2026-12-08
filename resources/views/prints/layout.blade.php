<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dokumen') — WMS Gudang</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
            padding: 24px;
            font-size: 13px;
        }
        .paper {
            background: #ffffff;
            max-width: 800px;
            margin: 0 auto;
            padding: 40px;
            box-shadow: 0 4px 20px rgba(0,0,0,.08);
            border-radius: 8px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 16px;
            margin-bottom: 24px;
        }
        .company-title {
            font-size: 20px;
            font-weight: 800;
            color: #1e293b;
            text-transform: uppercase;
            letter-spacing: .05em;
        }
        .company-subtitle {
            font-size: 11px;
            color: #64748b;
            margin-top: 3px;
        }
        .doc-title {
            text-align: right;
        }
        .doc-title h2 {
            font-size: 18px;
            font-weight: 800;
            color: #4f46e5;
            text-transform: uppercase;
        }
        .doc-title .doc-num {
            font-size: 12px;
            font-family: monospace;
            font-weight: 600;
            color: #334155;
            margin-top: 2px;
        }
        .meta-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 24px;
            background: #f8fafc;
            padding: 16px;
            border-radius: 6px;
            border: 1px solid #e2e8f0;
        }
        .meta-row {
            display: flex;
            font-size: 12px;
            margin-bottom: 6px;
        }
        .meta-row:last-child { margin-bottom: 0; }
        .meta-label {
            width: 130px;
            color: #64748b;
            font-weight: 600;
        }
        .meta-val {
            flex: 1;
            font-weight: 600;
            color: #0f172a;
        }
        table.doc-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
        }
        table.doc-table th {
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            padding: 10px 12px;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .05em;
            color: #334155;
            font-weight: 700;
            text-align: left;
        }
        table.doc-table td {
            border: 1px solid #e2e8f0;
            padding: 10px 12px;
            font-size: 12px;
        }
        table.doc-table tfoot td {
            background: #f8fafc;
            font-weight: 700;
            border-top: 2px solid #cbd5e1;
        }
        .signatures {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-top: 40px;
            text-align: center;
        }
        .sign-box {
            border-top: 1px dashed #94a3b8;
            padding-top: 6px;
            font-size: 12px;
            font-weight: 600;
        }
        .sign-title {
            font-size: 11px;
            color: #64748b;
            margin-bottom: 60px;
        }
        .action-bar {
            max-width: 800px;
            margin: 0 auto 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .btn-act {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
        }
        .btn-act.primary {
            background: #4f46e5;
            color: #ffffff;
            border-color: #4f46e5;
        }
        @media print {
            body { background: #ffffff; padding: 0; }
            .paper { box-shadow: none; padding: 0; max-width: 100%; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>

<div class="action-bar no-print">
    <a href="javascript:history.back()" class="btn-act">&larr; Kembali</a>
    <button onclick="window.print()" class="btn-act primary">&#128424; Cetak / Simpan PDF</button>
</div>

<div class="paper">
    <div class="header">
        <div>
            <div class="company-title">🏭 WMS GUDANG</div>
            <div class="company-subtitle">Warehouse Management System &bull; Dokumen Resmi</div>
        </div>
        <div class="doc-title">
            <h2>@yield('doc-title', 'DOKUMEN')</h2>
            <div class="doc-num">No: @yield('doc-number', '-')</div>
        </div>
    </div>

    @yield('content')
</div>

</body>
</html>

