<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kartu Pasien — <?= esc($patient['no_rm']) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/img/favicon.svg?v=2') ?>">
    <link rel="icon" type="image/png" sizes="64x64" href="<?= base_url('assets/img/favicon.png?v=2') ?>">
    <link rel="shortcut icon" href="<?= base_url('favicon.ico?v=2') ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f8fafc; font-family: 'Segoe UI', Arial, sans-serif; padding: 20px; color: #0f172a; }
        .id-card {
            width: 390px;
            margin: 0 auto;
            background: #ffffff;
            border: 1.5px solid #0f766e;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.08);
        }
        .id-card-head {
            background: linear-gradient(135deg, #0f766e 0%, #0d9488 100%);
            color: #fff;
            padding: 12px 16px;
        }
        .tabular-nums { font-variant-numeric: tabular-nums; }
        @media print { body { background: #fff; padding: 0; } .id-card { box-shadow: none; } .no-print { display: none !important; } }
    </style>
</head>
<body>
<?php if (service('request')->getGet('embed') !== '1'): ?>
<div class="text-center mb-3 no-print">
    <button onclick="window.print()" class="btn btn-success btn-sm px-4">Cetak Kartu Pasien</button>
    <button onclick="window.close()" class="btn btn-secondary btn-sm">Tutup</button>
</div>
<?php endif; ?>

<div class="id-card">
    <div class="id-card-head d-flex justify-content-between align-items-center">
        <div>
            <div class="fw-bold" style="font-size:14px;"><?= esc($clinicSetting['clinic_name'] ?? 'Klinik Medika Nusantara') ?></div>
            <div style="font-size:10px;opacity:0.85;">KARTU IDENTITAS BEROBAT PASIEN</div>
        </div>
        <span class="badge bg-white text-dark tabular-nums"><?= esc($patient['no_rm']) ?></span>
    </div>
    <div class="p-3 small">
        <div class="fw-bold fs-6 text-dark mb-2"><?= esc($patient['full_name']) ?></div>
        <table class="table table-sm table-borderless mb-0" style="font-size:12px;">
            <tr><td width="34%" class="text-muted py-0">Tgl Lahir</td><td class="py-0 tabular-nums">: <?= format_tgl_indo($patient['birth_date']) ?> (<?= $patient['gender'] === 'L' ? 'L' : 'P' ?>)</td></tr>
            <tr><td class="text-muted py-0">Gol. Darah</td><td class="py-0">: <?= esc($patient['blood_type'] ?: '-') ?></td></tr>
            <tr><td class="text-muted py-0">NIK</td><td class="py-0 tabular-nums">: <?= esc($patient['nik'] ?: '-') ?></td></tr>
            <tr><td class="text-muted py-0">No. HP</td><td class="py-0 tabular-nums">: <?= esc($patient['phone'] ?: '-') ?></td></tr>
            <tr><td class="text-muted py-0">Alamat</td><td class="py-0">: <?= esc($patient['address'] ?: '-') ?></td></tr>
        </table>
        <?php if ((int) $patient['has_allergy'] === 1): ?>
            <div class="mt-2 p-1 px-2 rounded bg-danger-subtle text-danger fw-semibold" style="font-size:11px;">
                ALERGI: <?= esc($patient['allergy_notes'] ?: 'Ada riwayat alergi') ?>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
