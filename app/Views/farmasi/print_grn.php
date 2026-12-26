<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Bukti Penerimaan — <?= esc($grn['receipt_number']) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/img/favicon.svg?v=2') ?>">
    <link rel="icon" type="image/png" sizes="64x64" href="<?= base_url('assets/img/favicon.png?v=2') ?>">
    <link rel="shortcut icon" href="<?= base_url('favicon.ico?v=2') ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f8fafc; font-family: 'Segoe UI', Arial, sans-serif; padding: 20px; font-size: 13px; color: #0f172a; }
        .doc-sheet { max-width: 800px; margin: 0 auto; background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 28px 34px; }
        .tabular-nums { font-variant-numeric: tabular-nums; }
        @media print { body { background: #fff; padding: 0; } .doc-sheet { border: none; padding: 8px; } .no-print { display: none !important; } }
    </style>
</head>
<body>
<?php if (service('request')->getGet('embed') !== '1'): ?>
<div class="text-center mb-3 no-print">
    <button onclick="window.print()" class="btn btn-success btn-sm px-4">Cetak Bukti Penerimaan</button>
    <button onclick="window.close()" class="btn btn-secondary btn-sm">Tutup</button>
</div>
<?php endif; ?>

<div class="doc-sheet">
    <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
        <div>
            <h5 class="fw-bold mb-0 text-success"><?= esc($clinicSetting['clinic_name'] ?? 'Klinik Medika Nusantara') ?></h5>
            <div class="small text-muted"><?= esc($clinicSetting['clinic_address'] ?? '') ?></div>
            <div class="small text-muted">Telp: <?= esc($clinicSetting['clinic_phone'] ?? '-') ?></div>
        </div>
        <div class="text-end">
            <h5 class="fw-bold mb-0">BUKTI PENERIMAAN BARANG (GRN)</h5>
            <div class="tabular-nums fw-bold text-success"><?= esc($grn['receipt_number']) ?></div>
            <div class="small text-muted"><?= format_tgl_indo($grn['received_date']) ?></div>
        </div>
    </div>

    <div class="row small mb-3">
        <div class="col-6">
            <div><strong>Supplier / PBF:</strong> <?= esc($grn['supplier_name']) ?></div>
            <div><strong>Ref. Purchase Order:</strong> <?= esc($grn['po_number'] ?: 'Tanpa PO') ?></div>
        </div>
        <div class="col-6 text-end">
            <div><strong>No. Faktur Supplier:</strong> <span class="tabular-nums"><?= esc($grn['invoice_supplier_no'] ?: '-') ?></span></div>
            <div><strong>Petugas Penerima:</strong> <?= esc($grn['receiver_name'] ?: '-') ?></div>
        </div>
    </div>

    <table class="table table-sm table-bordered small align-middle mb-3">
        <thead class="table-light">
            <tr>
                <th style="width:36px;">No</th>
                <th>Nama Obat</th>
                <th>No. Batch</th>
                <th>Expired Date</th>
                <th class="text-end">Qty</th>
                <th class="text-end">Harga Beli</th>
                <th class="text-end">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $idx => $it): ?>
                <tr>
                    <td class="text-center tabular-nums"><?= $idx + 1 ?></td>
                    <td><strong><?= esc($it['medicine_name']) ?></strong> <small class="text-muted">(<?= esc($it['medicine_code']) ?>)</small></td>
                    <td class="tabular-nums"><code><?= esc($it['batch_no']) ?></code></td>
                    <td class="tabular-nums"><?= format_tgl_indo($it['expired_date']) ?></td>
                    <td class="text-end tabular-nums fw-bold"><?= (int) $it['qty_received'] ?> <?= esc($it['unit']) ?></td>
                    <td class="text-end tabular-nums"><?= format_rupiah($it['buy_price']) ?></td>
                    <td class="text-end tabular-nums fw-semibold"><?= format_rupiah($it['subtotal']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr class="table-light">
                <th colspan="6" class="text-end">TOTAL NILAI PENERIMAAN</th>
                <th class="text-end tabular-nums fs-6 text-success"><?= format_rupiah($grn['total_amount']) ?></th>
            </tr>
        </tfoot>
    </table>

    <?php if (! empty($grn['notes'])): ?>
        <div class="small text-muted mb-3"><strong>Catatan:</strong> <?= esc($grn['notes']) ?></div>
    <?php endif; ?>

    <div class="row mt-4 pt-3 small text-center">
        <div class="col-6">
            <div class="mb-5">Pengirim / Kurir PBF,</div>
            <div class="text-muted">( ___________________________ )</div>
        </div>
        <div class="col-6">
            <div class="mb-5">Petugas Farmasi Penerima,</div>
            <div class="fw-bold text-decoration-underline"><?= esc($grn['receiver_name'] ?: 'Petugas Farmasi') ?></div>
        </div>
    </div>
</div>
</body>
</html>
