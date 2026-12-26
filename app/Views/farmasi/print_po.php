<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Purchase Order — <?= esc($po['po_number']) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/img/favicon.svg?v=2') ?>">
    <link rel="icon" type="image/png" sizes="64x64" href="<?= base_url('assets/img/favicon.png?v=2') ?>">
    <link rel="shortcut icon" href="<?= base_url('favicon.ico?v=2') ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f8fafc; font-family: 'Segoe UI', Arial, sans-serif; padding: 20px; font-size: 13px; color: #0f172a; }
        .doc-sheet { max-width: 780px; margin: 0 auto; background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 28px 34px; }
        .tabular-nums { font-variant-numeric: tabular-nums; }
        @media print { body { background: #fff; padding: 0; } .doc-sheet { border: none; padding: 8px; } .no-print { display: none !important; } }
    </style>
</head>
<body>
<?php if (service('request')->getGet('embed') !== '1'): ?>
<div class="text-center mb-3 no-print">
    <button onclick="window.print()" class="btn btn-success btn-sm px-4">Cetak Purchase Order</button>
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
            <h5 class="fw-bold mb-0">PURCHASE ORDER (PO)</h5>
            <div class="tabular-nums fw-bold text-success"><?= esc($po['po_number']) ?></div>
            <span class="badge bg-secondary"><?= strtoupper(esc($po['status'])) ?></span>
        </div>
    </div>

    <div class="row small mb-3">
        <div class="col-6">
            <div><strong>Kepada Supplier / PBF:</strong></div>
            <div class="fw-bold fs-6"><?= esc($po['supplier_name']) ?></div>
            <div class="text-muted">Telp: <?= esc($po['supplier_phone'] ?: '-') ?></div>
        </div>
        <div class="col-6 text-end">
            <div><strong>Tanggal PO:</strong> <span class="tabular-nums"><?= format_tgl_indo($po['order_date']) ?></span></div>
            <div><strong>Estimasi Tiba:</strong> <span class="tabular-nums"><?= format_tgl_indo($po['expected_date']) ?></span></div>
            <div><strong>Dibuat Oleh:</strong> <?= esc($po['creator_name'] ?: '-') ?></div>
        </div>
    </div>

    <table class="table table-sm table-bordered small align-middle mb-3">
        <thead class="table-light">
            <tr>
                <th style="width:36px;">No</th>
                <th>Kode &amp; Nama Obat</th>
                <th class="text-center">Satuan</th>
                <th class="text-end">Qty Pesan</th>
                <th class="text-end">Harga Satuan</th>
                <th class="text-end">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $idx => $it): ?>
                <tr>
                    <td class="text-center tabular-nums"><?= $idx + 1 ?></td>
                    <td><strong><?= esc($it['medicine_name']) ?></strong> <small class="text-muted">(<?= esc($it['medicine_code']) ?>)</small></td>
                    <td class="text-center"><?= esc($it['unit']) ?></td>
                    <td class="text-end tabular-nums fw-bold"><?= (int) $it['qty_ordered'] ?></td>
                    <td class="text-end tabular-nums"><?= format_rupiah($it['unit_price']) ?></td>
                    <td class="text-end tabular-nums fw-semibold"><?= format_rupiah($it['subtotal']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr class="table-light">
                <th colspan="5" class="text-end">TOTAL ESTIMASI PO</th>
                <th class="text-end tabular-nums fs-6 text-success"><?= format_rupiah($po['total_amount']) ?></th>
            </tr>
        </tfoot>
    </table>

    <?php if (! empty($po['notes'])): ?>
        <div class="small text-muted mb-3"><strong>Catatan:</strong> <?= esc($po['notes']) ?></div>
    <?php endif; ?>

    <div class="row mt-4 pt-3 small text-center">
        <div class="col-6">
            <div class="mb-5">Disetujui / Apoteker Penanggung Jawab,</div>
            <div class="fw-bold text-decoration-underline"><?= esc($po['approver_name'] ?: $po['creator_name'] ?: 'Apoteker Klinik') ?></div>
        </div>
        <div class="col-6">
            <div class="mb-5">Penerima Order (Supplier / PBF),</div>
            <div class="text-muted">( ___________________________ )</div>
        </div>
    </div>
</div>
</body>
</html>
