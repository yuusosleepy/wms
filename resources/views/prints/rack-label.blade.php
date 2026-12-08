<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Label Rak {{ $rack->code }} — {{ $warehouse->name }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
            padding: 24px;
        }
        .action-bar {
            max-width: 480px;
            margin: 0 auto 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .btn-act {
            padding: 8px 14px;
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
        .label-card {
            background: #ffffff;
            max-width: 480px;
            margin: 0 auto;
            padding: 24px;
            border: 2px solid #0f172a;
            border-radius: 10px;
            text-align: center;
        }
        .wh-badge {
            display: inline-block;
            background: #eef2ff;
            color: #4f46e5;
            border: 1px solid #c7d2fe;
            padding: 4px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            margin-bottom: 10px;
        }
        .rack-code {
            font-size: 32px;
            font-weight: 900;
            font-family: monospace;
            letter-spacing: 2px;
            color: #0f172a;
        }
        .rack-name {
            font-size: 15px;
            color: #475569;
            margin: 4px 0 18px;
            font-weight: 600;
        }
        .barcode-box {
            padding: 12px;
            border-top: 1px dashed #cbd5e1;
            border-bottom: 1px dashed #cbd5e1;
            margin-bottom: 10px;
        }
        .barcode-text {
            font-family: monospace;
            font-size: 12px;
            letter-spacing: 2px;
            margin-top: 6px;
            color: #334155;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .no-print { display: none !important; }
            .label-card { border: 2px solid #000; box-shadow: none; }
        }
    </style>
</head>
<body>
@php
    $barcodeValue = $warehouse->code . '-' . $rack->code;
@endphp
<div class="action-bar no-print">
    <a href="javascript:history.back()" class="btn-act">&larr; Kembali</a>
    <button onclick="window.print()" class="btn-act primary">&#128424; Cetak Stiker Rak</button>
</div>

<div class="label-card">
    <div class="wh-badge">🏭 {{ $warehouse->code }} — {{ $warehouse->name }}</div>
    <div class="rack-code">{{ $rack->code }}</div>
    <div class="rack-name">{{ $rack->name }}</div>
    <div class="barcode-box">
        {!! \App\Support\BarcodeSvg::render($barcodeValue, 64, 2) !!}
        <div class="barcode-text">*{{ $barcodeValue }}*</div>
    </div>
    <div style="font-size: 11px; color: #64748b;">Tempel label ini pada tiang / slot rak penyimpanan</div>
</div>
</body>
</html>
