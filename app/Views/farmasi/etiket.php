<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Etiket Obat — <?= esc($rx['prescription_no']) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/img/favicon.svg?v=2') ?>">
    <link rel="icon" type="image/png" sizes="64x64" href="<?= base_url('assets/img/favicon.png?v=2') ?>">
    <link rel="shortcut icon" href="<?= base_url('favicon.ico?v=2') ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f1f5f9; font-family: Arial, sans-serif; padding: 20px; }
        .etiket-card {
            width: 340px;
            background: #fff;
            border: 1.5px solid #0f766e;
            border-radius: 6px;
            padding: 12px;
            margin: 0 auto 16px;
            page-break-inside: avoid;
        }
        .etiket-header {
            border-bottom: 1.5px solid #0f766e;
            padding-bottom: 6px;
            margin-bottom: 8px;
            text-align: center;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
<?php if (service('request')->getGet('embed') !== '1'): ?>
<div class="text-center mb-3 no-print">
    <button onclick="window.print()" class="btn btn-success btn-sm px-4">Cetak Etiket Obat</button>
    <button onclick="window.close()" class="btn btn-secondary btn-sm">Tutup</button>
</div>
<?php endif; ?>

<?php foreach ($items as $it): ?>
    <div class="etiket-card">
        <div class="etiket-header">
            <div style="font-weight:700; font-size:13px; color:#0f766e;"><?= esc($clinicSetting['clinic_name'] ?? 'KLINIK MEDIKA NUSANTARA') ?></div>
            <div style="font-size:10px; color:#475569;"><?= esc($clinicSetting['clinic_address'] ?? '') ?></div>
        </div>
        <div style="font-size:11px; display:flex; justify-content:space-between; margin-bottom:4px;">
            <span>No: <strong><?= esc($rx['prescription_no']) ?></strong></span>
            <span>Tgl: <?= date('d/m/Y', strtotime($rx['created_at'])) ?></span>
        </div>
        <div style="font-size:12px; margin-bottom:6px;">
            Pasien: <strong><?= esc($rx['patient_name']) ?></strong> (<?= esc($rx['no_rm']) ?>)
        </div>
        <div style="background:#f0fdfa; border:1px solid #99f6e4; padding:6px 8px; border-radius:4px; margin-bottom:6px;">
            <div style="font-weight:700; font-size:13px;"><?= esc($it['item_name']) ?></div>
            <div style="font-size:12px;">Jumlah: <strong><?= (int) $it['qty_dispensed'] ?> <?= esc($it['unit']) ?></strong></div>
            <div style="font-size:13px; font-weight:700; color:#0f766e; margin-top:2px;">Aturan Pakai: <?= esc($it['signa']) ?></div>
        </div>
        <div style="font-size:10px; color:#64748b; text-align:center;">
            Semoga Lekas Sembuh &bull; Simpan di tempat sejuk &amp; kering
        </div>
    </div>
<?php endforeach; ?>
</body>
</html>
