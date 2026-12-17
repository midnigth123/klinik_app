<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Hasil Lab — <?= esc($order['order_no']) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/img/favicon.svg?v=2') ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f8fafc; font-family: 'Segoe UI', Arial, sans-serif; padding: 20px; font-size: 13px; color: #0f172a; }
        .lab-sheet { max-width: 780px; margin: 0 auto; background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 28px 34px; }
        .tabular-nums { font-variant-numeric: tabular-nums; }
        @media print {
            body { background: #fff; padding: 0; }
            .lab-sheet { border: none; padding: 8px 12px; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
<?php if (service('request')->getGet('embed') !== '1'): ?>
<div class="text-center mb-3 no-print">
    <button onclick="window.print()" class="btn btn-success btn-sm px-4">Cetak Hasil Lab</button>
    <button onclick="window.close()" class="btn btn-secondary btn-sm">Tutup</button>
</div>
<?php endif; ?>

<div class="lab-sheet">
    <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
        <div>
            <h5 class="fw-bold mb-0 text-success"><?= esc($clinicSetting['clinic_name'] ?? 'Klinik Medika Nusantara') ?></h5>
            <div class="small text-muted"><?= esc($clinicSetting['clinic_address'] ?? '') ?></div>
            <div class="small text-muted">Telp: <?= esc($clinicSetting['clinic_phone'] ?? '-') ?></div>
        </div>
        <div class="text-end">
            <h6 class="fw-bold mb-0">HASIL PEMERIKSAAN LABORATORIUM</h6>
            <div class="tabular-nums fw-semibold"><?= esc($order['order_no']) ?></div>
            <div class="small text-muted"><?= format_tgl_indo($order['completed_at'] ?? $order['ordered_at'], true) ?></div>
        </div>
    </div>

    <table class="table table-sm table-borderless small mb-3">
        <tr>
            <td width="18%"><strong>Pasien</strong></td>
            <td width="34%">: <?= esc($order['patient_name']) ?> (<?= esc($order['no_rm']) ?>)</td>
            <td width="18%"><strong>No. Registrasi</strong></td>
            <td width="30%" class="tabular-nums">: <?= esc($order['no_registrasi']) ?></td>
        </tr>
        <tr>
            <td><strong>Umur / Gender</strong></td>
            <td>: <?= esc(hitung_umur($order['birth_date'])) ?> / <?= $order['gender'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></td>
            <td><strong>Dokter Pengirim</strong></td>
            <td>: <?= esc($order['doctor_name']) ?></td>
        </tr>
        <?php if (! empty($order['clinical_notes'])): ?>
            <tr>
                <td><strong>Catatan Klinis</strong></td>
                <td colspan="3">: <?= esc($order['clinical_notes']) ?></td>
            </tr>
        <?php endif; ?>
    </table>

    <table class="table table-sm table-bordered small align-middle">
        <thead class="table-light">
            <tr>
                <th>Pemeriksaan</th>
                <th class="text-center">Hasil</th>
                <th class="text-center">Satuan</th>
                <th class="text-center">Nilai Rujukan</th>
                <th class="text-center">Flag</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $it): ?>
                <tr>
                    <td class="fw-semibold"><?= esc($it['test_name']) ?> <small class="text-muted">(<?= esc($it['test_code']) ?>)</small></td>
                    <td class="text-center fw-bold tabular-nums <?= in_array($it['flag'], ['tinggi', 'rendah', 'kritis'], true) ? 'text-danger' : '' ?>">
                        <?= esc($it['result_value'] ?? '-') ?>
                    </td>
                    <td class="text-center"><?= esc($it['unit'] ?? '-') ?></td>
                    <td class="text-center tabular-nums"><?= esc($it['reference_range'] ?? '-') ?></td>
                    <td class="text-center"><?= strtoupper(esc($it['flag'] ?? '-')) ?></td>
                    <td><?= esc($it['notes'] ?? '-') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="row mt-4 pt-3 small text-center">
        <div class="col-6"></div>
        <div class="col-6">
            <div><?= format_tgl_indo(date('Y-m-d')) ?></div>
            <div class="mb-5">Petugas / Penanggung Jawab Laboratorium,</div>
            <div class="fw-bold text-decoration-underline"><?= esc($order['completer_name'] ?: $order['doctor_name']) ?></div>
        </div>
    </div>
</div>
</body>
</html>
