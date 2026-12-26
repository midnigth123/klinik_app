<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Shift Kasir #<?= (int) $shift['id'] ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/img/favicon.svg?v=2') ?>">
    <link rel="icon" type="image/png" sizes="64x64" href="<?= base_url('assets/img/favicon.png?v=2') ?>">
    <link rel="shortcut icon" href="<?= base_url('favicon.ico?v=2') ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f8fafc; font-family: 'Segoe UI', Arial, sans-serif; padding: 20px; font-size: 13px; color: #0f172a; }
        .doc-sheet { max-width: 720px; margin: 0 auto; background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 28px 34px; }
        .tabular-nums { font-variant-numeric: tabular-nums; }
        @media print { body { background: #fff; padding: 0; } .doc-sheet { border: none; padding: 8px; } .no-print { display: none !important; } }
    </style>
</head>
<body>
<?php if (service('request')->getGet('embed') !== '1'): ?>
<div class="text-center mb-3 no-print">
    <button onclick="window.print()" class="btn btn-success btn-sm px-4">Cetak Rekap Shift</button>
    <button onclick="window.close()" class="btn btn-secondary btn-sm">Tutup</button>
</div>
<?php endif; ?>

<div class="doc-sheet">
    <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
        <div>
            <h5 class="fw-bold mb-0 text-success"><?= esc($clinicSetting['clinic_name'] ?? 'Klinik Medika Nusantara') ?></h5>
            <div class="small text-muted"><?= esc($clinicSetting['clinic_address'] ?? '') ?></div>
        </div>
        <div class="text-end">
            <h6 class="fw-bold mb-0">BERITA ACARA TUTUP SHIFT KASIR</h6>
            <div class="small text-muted">Shift #<?= (int) $shift['id'] ?> &bull; <?= strtoupper(esc($shift['status'])) ?></div>
        </div>
    </div>

    <table class="table table-sm table-borderless small mb-3">
        <tr><td width="28%"><strong>Petugas Kasir</strong></td><td>: <?= esc($shift['cashier_name']) ?></td></tr>
        <tr><td><strong>Waktu Buka Shift</strong></td><td class="tabular-nums">: <?= format_tgl_indo($shift['opened_at'], true) ?></td></tr>
        <tr><td><strong>Waktu Tutup Shift</strong></td><td class="tabular-nums">: <?= $shift['closed_at'] ? format_tgl_indo($shift['closed_at'], true) : '-' ?></td></tr>
    </table>

    <h6 class="fw-bold small text-uppercase text-success mb-2">Rincian Transaksi per Metode Pembayaran</h6>
    <table class="table table-sm table-bordered small mb-3">
        <thead class="table-light">
            <tr><th>Metode Pembayaran</th><th class="text-center">Jumlah Transaksi</th><th class="text-end">Total Nominal</th></tr>
        </thead>
        <tbody>
            <?php if ($methodBreakdown === []): ?>
                <tr><td colspan="3" class="text-center text-muted py-2">Tidak ada transaksi lunas pada shift ini.</td></tr>
            <?php else: foreach ($methodBreakdown as $method => $row): ?>
                <tr>
                    <td class="fw-semibold"><?= esc($method) ?></td>
                    <td class="text-center tabular-nums"><?= (int) $row['count'] ?></td>
                    <td class="text-end tabular-nums fw-bold"><?= format_rupiah($row['total']) ?></td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>

    <h6 class="fw-bold small text-uppercase text-success mb-2">Rekonsiliasi Uang Tunai Laci Kas</h6>
    <table class="table table-sm table-bordered small mb-3">
        <tr><td width="55%">Modal Awal Shift</td><td class="text-end tabular-nums"><?= format_rupiah($shift['opening_cash']) ?></td></tr>
        <tr><td>Penerimaan Tunai Shift</td><td class="text-end tabular-nums"><?= format_rupiah($cashTotal) ?></td></tr>
        <tr class="table-light"><th>Total Ekspektasi Uang Tunai</th><th class="text-end tabular-nums"><?= format_rupiah($shift['expected_cash']) ?></th></tr>
        <tr><td>Uang Tunai Aktual Dihitung</td><td class="text-end tabular-nums fw-bold"><?= $shift['actual_cash'] !== null ? format_rupiah($shift['actual_cash']) : '-' ?></td></tr>
        <tr>
            <th>Selisih Kas (Aktual - Ekspektasi)</th>
            <th class="text-end tabular-nums <?= (float) ($shift['diff_cash'] ?? 0) < 0 ? 'text-danger' : 'text-success' ?>">
                <?= $shift['diff_cash'] !== null ? format_rupiah($shift['diff_cash']) : '-' ?>
            </th>
        </tr>
    </table>

    <?php if (! empty($shift['notes'])): ?>
        <div class="small text-muted mb-3"><strong>Catatan:</strong> <?= esc($shift['notes']) ?></div>
    <?php endif; ?>

    <div class="row mt-4 pt-3 small text-center">
        <div class="col-6"><div class="mb-5">Kasir Bertugas,</div><div class="fw-bold text-decoration-underline"><?= esc($shift['cashier_name']) ?></div></div>
        <div class="col-6"><div class="mb-5">Mengetahui / Kepala Klinik,</div><div class="text-muted">( ___________________________ )</div></div>
    </div>
</div>
</body>
</html>
