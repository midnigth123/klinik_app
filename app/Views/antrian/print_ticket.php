<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tiket Antrian — <?= esc($visit['queue_number']) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/img/favicon.svg?v=2') ?>">
    <link rel="icon" type="image/png" sizes="64x64" href="<?= base_url('assets/img/favicon.png?v=2') ?>">
    <link rel="shortcut icon" href="<?= base_url('favicon.ico?v=2') ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f8fafc; font-family: 'Segoe UI', Arial, sans-serif; padding: 18px; color: #0f172a; }
        .ticket-box { width: 320px; margin: 0 auto; background: #fff; border: 1.5px dashed #0f766e; border-radius: 10px; padding: 20px; text-align: center; }
        .tabular-nums { font-variant-numeric: tabular-nums; }
        @media print { body { background: #fff; padding: 0; } .ticket-box { border-style: solid; } .no-print { display: none !important; } }
    </style>
</head>
<body>
<?php if (service('request')->getGet('embed') !== '1'): ?>
<div class="text-center mb-3 no-print">
    <button onclick="window.print()" class="btn btn-success btn-sm px-4">Cetak Tiket</button>
    <button onclick="window.close()" class="btn btn-secondary btn-sm">Tutup</button>
</div>
<?php endif; ?>

<div class="ticket-box">
    <div class="fw-bold text-success small text-uppercase"><?= esc($clinicSetting['clinic_name'] ?? 'Klinik Medika Nusantara') ?></div>
    <div class="text-muted" style="font-size:11px;"><?= esc($clinicSetting['clinic_address'] ?? '') ?></div>
    <hr class="my-2">
    <div class="small text-muted text-uppercase fw-semibold">Nomor Antrian</div>
    <div class="fw-bold text-success tabular-nums my-1" style="font-size:3rem;line-height:1;"><?= esc($visit['queue_number']) ?></div>
    <div class="fw-bold small mt-1"><?= esc($visit['poly_name']) ?></div>
    <div class="small text-muted"><?= esc($visit['doctor_name']) ?></div>
    <hr class="my-2">
    <div class="small"><strong><?= esc($visit['patient_name']) ?></strong> (<?= esc($visit['no_rm']) ?>)</div>
    <div class="text-muted tabular-nums" style="font-size:11px;">
        No. Reg: <?= esc($visit['no_registrasi']) ?><br>
        Tgl Kunjungan: <?= format_tgl_indo($visit['visit_date']) ?> &bull; <?= strtoupper(esc($visit['guarantor_type'])) ?>
    </div>
    <div class="mt-2 pt-2 border-top d-flex flex-column align-items-center">
        <div id="ticketQrCode" class="mb-1"></div>
        <div class="text-muted" style="font-size:10px;">Scan QR untuk cek sisa antrian di HP</div>
    </div>
    <div class="text-muted mt-1" style="font-size:10px;">Harap menunggu panggilan di ruang tunggu.</div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    new QRCode(document.getElementById('ticketQrCode'), {
        text: <?= json_encode(base_url('antrian/cek?reg=' . urlencode($visit['no_registrasi']))) ?>,
        width: 84,
        height: 84,
        colorDark: '#0f766e',
        colorLight: '#ffffff'
    });
</script>
</body>
</html>
