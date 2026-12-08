<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Label Barang {{ $product->code }} — {{ $product->name }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
            padding: 24px;
        }
        .action-bar {
            max-width: 420px;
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
            max-width: 420px;
            margin: 0 auto;
            padding: 20px;
            border: 2px solid #0f172a;
            border-radius: 10px;
            text-align: center;
        }
        .product-name {
            font-size: 18px;
            font-weight: 800;
            margin-bottom: 4px;
        }
        .product-meta {
            font-size: 12px;
            color: #475569;
            margin-bottom: 14px;
        }
        .barcode-box {
            padding: 12px 8px;
            border-top: 1px dashed #cbd5e1;
            border-bottom: 1px dashed #cbd5e1;
            margin-bottom: 10px;
        }
        .barcode-text {
            font-family: monospace;
            font-size: 14px;
            font-weight: 700;
            letter-spacing: 2px;
            margin-top: 6px;
        }
        .price-tag {
            font-size: 16px;
            font-weight: 800;
            color: #4f46e5;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .no-print { display: none !important; }
            .label-card { border: 2px solid #000; box-shadow: none; }
        }
    </style>
</head>
<body>
<div class="action-bar no-print">
    <a href="javascript:history.back()" class="btn-act">&larr; Kembali</a>
    <button onclick="window.print()" class="btn-act primary">&#128424; Cetak Label Barang</button>
</div>

<div class="label-card">
    <div class="product-name">{{ $product->name }}</div>
    <div class="product-meta">
        {{ $product->category->name ?? 'Umum' }} &bull; Satuan: {{ $product->unit }}
    </div>
    <div class="barcode-box">
        {!! \App\Support\BarcodeSvg::render($product->code, 56, 2) !!}
        <div class="barcode-text">{{ $product->code }}</div>
    </div>
    <div class="price-tag">
        Rp {{ number_format($product->sell_price > 0 ? $product->sell_price : $product->price, 0, ',', '.') }} / {{ $product->unit }}
    </div>
</div>
</body>
</html>
