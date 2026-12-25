<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kwitansi <?= esc($invoice['invoice_no']) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/img/favicon.svg?v=2') ?>">
    <link rel="icon" type="image/png" sizes="64x64" href="<?= base_url('assets/img/favicon.png?v=2') ?>">
    <link rel="shortcut icon" href="<?= base_url('favicon.ico?v=2') ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f8fafc; font-family: 'Segoe UI', Arial, sans-serif; padding: 24px; }
        .receipt-box { max-width: 760px; margin: 0 auto; background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 28px; }
        .tabular-nums { font-variant-numeric: tabular-nums; }
        @media print {
            body { background: #fff; padding: 0; }
            .receipt-box { border: none; padding: 10px; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
<?php if (service('request')->getGet('embed') !== '1'): ?>
<div class="text-center mb-3 no-print">
    <button onclick="window.print()" class="btn btn-success btn-sm px-4">Cetak Kwitansi</button>
    <button onclick="window.close()" class="btn btn-secondary btn-sm">Tutup</button>
</div>
<?php endif; ?>

<div class="receipt-box">
    <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
        <div class="d-flex align-items-center gap-3">
            <?php if (! empty($clinicSetting['logo_path'])): ?>
                <img src="<?= base_url($clinicSetting['logo_path']) ?>" alt="Logo" style="height:52px;max-width:90px;object-fit:contain;">
            <?php endif; ?>
            <div>
                <h4 class="fw-bold mb-0 text-success"><?= esc($clinicSetting['clinic_name'] ?? 'Klinik Medika Nusantara') ?></h4>
                <div class="small text-muted"><?= esc($clinicSetting['clinic_address'] ?? '') ?></div>
                <div class="small text-muted">Telp: <?= esc($clinicSetting['clinic_phone'] ?? '-') ?></div>
            </div>
        </div>
        <div class="text-end">
            <h5 class="fw-bold mb-0">KWITANSI PEMBAYARAN</h5>
            <div class="tabular-nums fw-semibold"><?= esc($invoice['invoice_no']) ?></div>
            <span class="badge bg-success"><?= strtoupper(str_replace('_', ' ', esc($invoice['status']))) ?></span>
        </div>
    </div>

    <div class="row small mb-3">
        <div class="col-6">
            <div><strong>Pasien:</strong> <?= esc($invoice['patient_name']) ?> (<?= esc($invoice['no_rm']) ?>)</div>
            <div><strong>Penjamin:</strong> <?= strtoupper(esc($invoice['guarantor_type'])) ?> <?= $invoice['no_bpjs'] ? '(' . esc($invoice['no_bpjs']) . ')' : '' ?></div>
        </div>
        <div class="col-6 text-end">
            <div><strong>No. Registrasi:</strong> <?= esc($invoice['no_registrasi']) ?></div>
            <div><strong>Poli / Dokter:</strong> <?= esc($invoice['poly_name']) ?> — <?= esc($invoice['doctor_name']) ?></div>
            <div><strong>Tanggal Bayar:</strong> <?= format_tgl_indo($invoice['paid_at'] ?? $invoice['created_at'], true) ?></div>
        </div>
    </div>

    <table class="table table-sm table-bordered small mb-3">
        <thead class="table-light">
            <tr>
                <th>Kategori</th>
                <th>Uraian Layanan / Obat</th>
                <th class="text-center">Qty</th>
                <th class="text-end">Harga</th>
                <th class="text-end">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $it): ?>
                <tr>
                    <td class="text-uppercase"><?= esc($it['item_type']) ?></td>
                    <td>
                        <?= esc($it['item_name']) ?>
                        <?php if ($invoice['guarantor_type'] === 'bpjs' && (int) $it['bpjs_covered'] === 1): ?>
                            <span class="badge bg-info text-dark">BPJS</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center tabular-nums"><?= (int) $it['qty'] ?></td>
                    <td class="text-end tabular-nums"><?= format_rupiah($it['unit_price']) ?></td>
                    <td class="text-end tabular-nums"><?= format_rupiah($it['subtotal']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="row justify-content-end small">
        <div class="col-md-5">
            <table class="table table-sm table-borderless mb-0">
                <tr><td>Total Tagihan</td><td class="text-end tabular-nums"><?= format_rupiah($invoice['subtotal']) ?></td></tr>
                <?php if ($invoice['guarantor_type'] === 'bpjs'): ?>
                    <tr><td>Ditanggung BPJS</td><td class="text-end tabular-nums">- <?= format_rupiah($invoice['bpjs_covered_total']) ?></td></tr>
                <?php endif; ?>
                <tr><td>Diskon</td><td class="text-end tabular-nums">- <?= format_rupiah($invoice['discount_amount']) ?></td></tr>
                <tr class="border-top fw-bold fs-6"><td>Total Bayar Pasien</td><td class="text-end tabular-nums"><?= format_rupiah($invoice['patient_payable_total']) ?></td></tr>
                <tr><td>Dibayar (<?= strtoupper(esc($invoice['payment_method'] ?: '-')) ?>)</td><td class="text-end tabular-nums"><?= format_rupiah($invoice['paid_amount']) ?></td></tr>
                <tr><td>Kembalian</td><td class="text-end tabular-nums"><?= format_rupiah($invoice['change_amount']) ?></td></tr>
            </table>
        </div>
    </div>

    <div class="d-flex justify-content-between mt-4 pt-3 border-top small">
        <div class="text-muted">Terima kasih atas kepercayaan Anda.</div>
        <div class="text-center">
            <div>Petugas Kasir</div>
            <div class="mt-4 fw-bold"><?= esc($invoice['cashier_name'] ?: 'Kasir Klinik') ?></div>
        </div>
    </div>
</div>
</body>
</html>
