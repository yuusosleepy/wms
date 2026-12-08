<div id="barcodeModal" class="barcode-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="barcodeModalTitle" hidden>
    <div class="barcode-modal-dialog">
        <div class="barcode-modal-header">
            <div style="display: flex; align-items: center; gap: 10px;">
                <span class="barcode-modal-icon">
                    <i class="fas fa-barcode"></i>
                </span>
                <div>
                    <h3 id="barcodeModalTitle" style="font-size: 15px; font-weight: 700; margin: 0;">Label Barcode Barang</h3>
                    <p style="font-size: 11.5px; color: var(--text-muted); margin: 2px 0 0;">Pratinjau &amp; cetak label Code 39</p>
                </div>
            </div>
            <button type="button" class="barcode-close-x" onclick="closeBarcodeModal()" title="Tutup" aria-label="Tutup">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div class="barcode-modal-body">
            <div class="barcode-label-card" id="barcodePrintableCard">
                <div class="barcode-label-name" id="bmProductName">-</div>
                <div class="barcode-label-meta" id="bmProductMeta">-</div>
                <div class="barcode-label-box">
                    <div id="bmBarcodeSvg"></div>
                    <div class="barcode-label-code" id="bmProductCode">-</div>
                </div>
                <div class="barcode-label-price" id="bmProductPrice">Rp 0</div>
            </div>

            <div class="barcode-info-note">
                <div class="barcode-info-grid">
                    <div>
                        <span class="barcode-info-lbl">Kode Barang</span>
                        <strong id="bmInfoCode">-</strong>
                    </div>
                    <div>
                        <span class="barcode-info-lbl">Stok Tersedia</span>
                        <strong id="bmInfoStock">-</strong>
                    </div>
                    <div>
                        <span class="barcode-info-lbl">Harga Beli</span>
                        <strong id="bmInfoBuyPrice">-</strong>
                    </div>
                    <div>
                        <span class="barcode-info-lbl">Harga Jual</span>
                        <strong id="bmInfoSellPrice">-</strong>
                    </div>
                </div>
                <p class="barcode-info-desc">
                    <i class="fas fa-info-circle" style="color: var(--primary-light); margin-right: 6px;"></i>
                    Label barcode berformat <strong>Code 39</strong> siap dipindai scanner gudang. Klik <strong>Cetak Label Barang</strong> untuk mencetak atau <strong>Tutup</strong> untuk kembali.
                </p>
            </div>
        </div>

        <div class="barcode-modal-footer">
            <button type="button" class="btn btn-secondary btn-sm" onclick="closeBarcodeModal()">
                <i class="fas fa-times"></i> Tutup
            </button>
            <button type="button" class="btn btn-primary btn-sm" onclick="printBarcodeModal()">
                <i class="fas fa-print"></i> Cetak Label Barang
            </button>
        </div>
    </div>
</div>

@push('styles')
<style>
    .barcode-modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.78);
        backdrop-filter: blur(4px);
        z-index: 3000;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
        overflow-y: auto;
    }
    .barcode-modal-backdrop[hidden] {
        display: none;
    }
    .barcode-modal-dialog {
        width: 100%;
        max-width: 480px;
        margin: auto;
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: 16px;
        box-shadow: 0 24px 60px rgba(0, 0, 0, 0.55);
        overflow: hidden;
        animation: barcodeModalIn .18s ease-out;
    }
    @keyframes barcodeModalIn {
        from { opacity: 0; transform: scale(0.96) translateY(8px); }
        to   { opacity: 1; transform: scale(1) translateY(0); }
    }
    .barcode-modal-header {
        padding: 16px 20px;
        border-bottom: 1px solid var(--border);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        background: rgba(15, 23, 42, 0.45);
    }
    .barcode-modal-icon {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: rgba(79, 70, 229, 0.2);
        color: var(--primary-light);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
    }
    .barcode-close-x {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        border: 1px solid var(--border);
        background: rgba(148, 163, 184, 0.1);
        color: var(--text-muted);
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: all .15s;
    }
    .barcode-close-x:hover {
        background: rgba(239, 68, 68, 0.18);
        border-color: rgba(239, 68, 68, 0.4);
        color: #f87171;
    }
    .barcode-modal-body {
        padding: 20px;
    }
    .barcode-label-card {
        background: #ffffff;
        color: #0f172a;
        padding: 20px;
        border: 2px solid #0f172a;
        border-radius: 10px;
        text-align: center;
    }
    .barcode-label-name {
        font-size: 18px;
        font-weight: 800;
        margin-bottom: 4px;
        color: #0f172a;
    }
    .barcode-label-meta {
        font-size: 12px;
        color: #475569;
        margin-bottom: 14px;
    }
    .barcode-label-box {
        padding: 12px 8px;
        border-top: 1px dashed #cbd5e1;
        border-bottom: 1px dashed #cbd5e1;
        margin-bottom: 10px;
    }
    .barcode-label-code {
        font-family: monospace;
        font-size: 14px;
        font-weight: 700;
        letter-spacing: 2px;
        margin-top: 6px;
        color: #0f172a;
    }
    .barcode-label-price {
        font-size: 16px;
        font-weight: 800;
        color: #4f46e5;
    }
    .barcode-info-note {
        margin-top: 16px;
        padding: 14px;
        border-radius: 10px;
        background: rgba(15, 23, 42, 0.55);
        border: 1px solid var(--border);
    }
    .barcode-info-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px 14px;
        margin-bottom: 10px;
        padding-bottom: 10px;
        border-bottom: 1px solid rgba(51, 65, 85, 0.7);
    }
    .barcode-info-lbl {
        display: block;
        font-size: 11px;
        color: var(--text-muted);
        margin-bottom: 2px;
    }
    .barcode-info-grid strong {
        font-size: 12.5px;
        color: var(--text);
    }
    .barcode-info-desc {
        font-size: 12px;
        color: var(--text-muted);
        line-height: 1.5;
        margin: 0;
    }
    .barcode-modal-footer {
        padding: 14px 20px;
        border-top: 1px solid var(--border);
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        background: rgba(15, 23, 42, 0.35);
    }
    @media print {
        body.printing-barcode > :not(#barcodeModal) {
            display: none !important;
        }
        body.printing-barcode {
            background: #ffffff !important;
            display: block !important;
        }
        body.printing-barcode #barcodeModal {
            position: static !important;
            background: transparent !important;
            backdrop-filter: none !important;
            padding: 0 !important;
            display: block !important;
        }
        body.printing-barcode #barcodeModal .barcode-modal-dialog {
            max-width: 420px !important;
            margin: 24px auto !important;
            border: none !important;
            box-shadow: none !important;
            background: transparent !important;
        }
        body.printing-barcode #barcodeModal .barcode-modal-body {
            padding: 0 !important;
        }
        body.printing-barcode #barcodeModal .barcode-modal-header,
        body.printing-barcode #barcodeModal .barcode-modal-footer,
        body.printing-barcode #barcodeModal .barcode-info-note {
            display: none !important;
        }
        body.printing-barcode #barcodeModal .barcode-label-card {
            border: 2px solid #000000 !important;
        }
    }
</style>
@endpush

@push('scripts')
<script>
(function () {
    const modal = document.getElementById('barcodeModal');
    if (!modal) return;

    // Move modal directly under <body> so z-index & print isolation work cleanly
    if (modal.parentElement !== document.body) {
        document.body.appendChild(modal);
    }

    function formatRupiah(amount) {
        return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
    }

    window.openBarcodeModal = function (trigger) {
        const data = trigger.dataset;
        const tplId = data.barcodeTemplate;
        const tpl = tplId ? document.getElementById(tplId) : null;

        document.getElementById('bmProductName').textContent = data.name || '-';
        document.getElementById('bmProductMeta').textContent = (data.category || 'Umum') + ' • Satuan: ' + (data.unit || '-');
        document.getElementById('bmProductCode').textContent = data.code || '-';
        document.getElementById('bmProductPrice').textContent = formatRupiah(data.displayPrice) + ' / ' + (data.unit || '-');

        document.getElementById('bmInfoCode').textContent = data.code || '-';
        document.getElementById('bmInfoStock').textContent = (data.stock || '0') + ' ' + (data.unit || '');
        document.getElementById('bmInfoBuyPrice').textContent = formatRupiah(data.buyPrice);
        document.getElementById('bmInfoSellPrice').textContent = formatRupiah(data.sellPrice);

        const svgHost = document.getElementById('bmBarcodeSvg');
        svgHost.innerHTML = tpl ? tpl.innerHTML : '';

        modal.hidden = false;
        document.body.style.overflow = 'hidden';

        // Close any open row action dropdown
        document.querySelectorAll('.dropdown.open').forEach(d => {
            d.classList.remove('open');
            const toggle = d.querySelector('[data-dropdown]');
            if (toggle) toggle.setAttribute('aria-expanded', 'false');
        });
    };

    window.closeBarcodeModal = function () {
        modal.hidden = true;
        document.body.style.overflow = '';
    };

    window.printBarcodeModal = function () {
        document.body.classList.add('printing-barcode');
        window.print();
        setTimeout(() => document.body.classList.remove('printing-barcode'), 300);
    };

    window.addEventListener('afterprint', () => {
        document.body.classList.remove('printing-barcode');
    });

    modal.addEventListener('click', function (e) {
        if (e.target === modal) {
            closeBarcodeModal();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.hidden) {
            closeBarcodeModal();
        }
    });
})();
</script>
@endpush
