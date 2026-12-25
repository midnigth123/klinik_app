<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Resume Medis — <?= esc($visit['no_registrasi']) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/img/favicon.svg?v=2') ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f8fafc; font-family: 'Segoe UI', Arial, sans-serif; padding: 20px; font-size: 13px; color: #0f172a; }
        .doc-sheet { max-width: 820px; margin: 0 auto; background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 28px 34px; }
        .kop { border-bottom: 2px solid #0f766e; padding-bottom: 10px; margin-bottom: 16px; }
        .sec-title { background: #f0fdfa; border-left: 3.5px solid #0f766e; padding: 4px 10px; font-weight: 700; color: #0f766e; font-size: 12px; text-transform: uppercase; margin: 14px 0 8px; }
        .tabular-nums { font-variant-numeric: tabular-nums; }
        @media print {
            body { background: #fff; padding: 0; }
            .doc-sheet { border: none; padding: 8px 12px; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
<?php if (service('request')->getGet('embed') !== '1'): ?>
<div class="text-center mb-3 no-print">
    <button onclick="window.print()" class="btn btn-success btn-sm px-4">Cetak Resume Medis</button>
    <button onclick="window.close()" class="btn btn-secondary btn-sm">Tutup</button>
</div>
<?php endif; ?>

<div class="doc-sheet">
    <div class="kop d-flex justify-content-between align-items-start">
        <div class="d-flex align-items-center gap-3">
            <?php if (! empty($clinicSetting['logo_path'])): ?>
                <img src="<?= base_url($clinicSetting['logo_path']) ?>" alt="Logo" style="height:52px;max-width:90px;object-fit:contain;">
            <?php endif; ?>
            <div>
                <h5 class="fw-bold mb-0 text-success"><?= esc($clinicSetting['clinic_name'] ?? 'Klinik Medika Nusantara') ?></h5>
                <div class="small text-muted"><?= esc($clinicSetting['clinic_address'] ?? '') ?></div>
                <div class="small text-muted">Telp: <?= esc($clinicSetting['clinic_phone'] ?? '-') ?></div>
            </div>
        </div>
        <div class="text-end">
            <h6 class="fw-bold mb-0">RESUME MEDIS KUNJUNGAN</h6>
            <div class="tabular-nums fw-semibold"><?= esc($visit['no_registrasi']) ?></div>
            <div class="small text-muted"><?= format_tgl_indo($visit['visit_datetime'], true) ?></div>
        </div>
    </div>

    <table class="table table-sm table-borderless small mb-2">
        <tr>
            <td width="18%"><strong>No. Rekam Medis</strong></td>
            <td width="32%" class="tabular-nums">: <?= esc($visit['no_rm']) ?></td>
            <td width="18%"><strong>Poli / Unit</strong></td>
            <td width="32%">: <?= esc($visit['poly_name']) ?> (<?= strtoupper(esc($visit['visit_type'])) ?>)</td>
        </tr>
        <tr>
            <td><strong>Nama Pasien</strong></td>
            <td>: <?= esc($visit['patient_name']) ?></td>
            <td><strong>Dokter Pemeriksa</strong></td>
            <td>: <?= esc($visit['doctor_name']) ?></td>
        </tr>
        <tr>
            <td><strong>Umur / Gender</strong></td>
            <td>: <?= esc(hitung_umur($visit['birth_date'])) ?> / <?= $visit['gender'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></td>
            <td><strong>Penjamin</strong></td>
            <td>: <?= strtoupper(esc($visit['guarantor_type'])) ?> <?= $visit['no_bpjs'] ? '(' . esc($visit['no_bpjs']) . ')' : '' ?></td>
        </tr>
        <tr>
            <td><strong>Riwayat Alergi</strong></td>
            <td colspan="3">: <strong class="text-danger"><?= (int) $visit['has_allergy'] === 1 ? esc($visit['allergy_notes'] ?: 'Ada Alergi') : 'Tidak Ada' ?></strong></td>
        </tr>
    </table>

    <div class="sec-title">1. Anamnesis &amp; Tanda Vital (Assessment)</div>
    <?php if (! $assessment): ?>
        <div class="text-muted small fst-italic">Belum ada catatan assessment.</div>
    <?php else: ?>
        <div class="small mb-2">
            <div><strong>Keluhan Utama:</strong> <?= esc($assessment['chief_complaint'] ?: '-') ?></div>
            <div><strong>RPS / RPD:</strong> <?= esc($assessment['history_present_illness'] ?: '-') ?> | <?= esc($assessment['history_past_illness'] ?: '-') ?></div>
            <div class="tabular-nums mt-1">
                <strong>TTV:</strong> TD <?= esc($assessment['bp_systolic'] ?: '-') ?>/<?= esc($assessment['bp_diastolic'] ?: '-') ?> mmHg &bull;
                Nadi <?= esc($assessment['heart_rate'] ?: '-') ?> x/mnt &bull;
                Suhu <?= esc($assessment['temperature'] ?: '-') ?> °C &bull;
                RR <?= esc($assessment['respiratory_rate'] ?: '-') ?> x/mnt &bull;
                SpO2 <?= esc($assessment['spo2'] ?: '-') ?>% &bull;
                BB <?= esc($assessment['weight_kg'] ?: '-') ?> kg / TB <?= esc($assessment['height_cm'] ?: '-') ?> cm (IMT <?= esc($assessment['bmi'] ?: '-') ?>)
            </div>
            <?php if (! empty($assessment['physical_exam'])): ?>
                <div class="mt-1"><strong>Pemeriksaan Fisik:</strong> <?= esc($assessment['physical_exam']) ?></div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="sec-title">2. Catatan Perkembangan (CPPT SOAP), Diagnosa ICD-10 &amp; Tindakan ICD-9-CM</div>
    <?php if ($cpptList === []): ?>
        <div class="text-muted small fst-italic">Belum ada catatan CPPT.</div>
    <?php else: ?>
        <?php foreach ($cpptList as $c): ?>
            <?php
            $diags = json_decode((string) $c['diagnoses_json'], true) ?: [];
            $procs = json_decode((string) $c['procedures_json'], true) ?: [];
            ?>
            <div class="border rounded p-2 mb-2 small">
                <div class="d-flex justify-content-between text-muted mb-1">
                    <strong><?= esc($c['ppa_name'] ?? '-') ?> (<?= esc(role_label($c['ppa_role'] ?? '')) ?>)</strong>
                    <span class="tabular-nums"><?= format_tgl_indo($c['created_at'], true) ?></span>
                </div>
                <div><strong>S:</strong> <?= esc($c['subjective'] ?: '-') ?></div>
                <div><strong>O:</strong> <?= esc($c['objective'] ?: '-') ?></div>
                <div><strong>A:</strong> <?= esc($c['assessment_text'] ?: '-') ?></div>
                <div><strong>P:</strong> <?= esc($c['plan_text'] ?: '-') ?></div>
                <?php if ($diags !== []): ?>
                    <div class="mt-1">
                        <strong>Diagnosa (ICD-10):</strong>
                        <?php foreach ($diags as $d): ?>
                            <span class="badge bg-light text-dark border"><?= esc($d['icd10_code'] ?? $d['code'] ?? '') ?> — <?= esc($d['icd10_name'] ?? $d['name'] ?? '') ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php if ($procs !== []): ?>
                    <div class="mt-1">
                        <strong>Tindakan (ICD-9-CM):</strong>
                        <?php foreach ($procs as $pr): ?>
                            <span class="badge bg-light text-dark border"><?= esc($pr['service_name']) ?> <?= ! empty($pr['icd9_code']) ? '(' . esc($pr['icd9_code']) . ')' : '' ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <div class="sec-title">3. Terapi Obat (E-Resep) &amp; Hasil Laboratorium</div>
    <div class="row g-3 small">
        <div class="col-md-6">
            <strong>Resep Obat:</strong>
            <?php if ($prescriptions === []): ?>
                <div class="text-muted fst-italic">Tidak ada resep.</div>
            <?php else: ?>
                <ul class="ps-3 mb-0">
                    <?php foreach ($prescriptions as $rx): ?>
                        <?php foreach ($rx['items'] ?? [] as $it): ?>
                            <li><?= esc($it['item_name']) ?> (<?= (int) $it['qty_dispensed'] ?> <?= esc($it['unit']) ?>) — <em><?= esc($it['signa']) ?></em></li>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
        <div class="col-md-6">
            <strong>Laboratorium:</strong>
            <?php if ($labOrders === []): ?>
                <div class="text-muted fst-italic">Tidak ada pemeriksaan lab.</div>
            <?php else: ?>
                <ul class="ps-3 mb-0">
                    <?php foreach ($labOrders as $lo): ?>
                        <?php foreach ($lo['items'] ?? [] as $li): ?>
                            <li><?= esc($li['test_name']) ?>: <strong><?= esc($li['result_value'] ?? 'Menunggu') ?></strong> <?= esc($li['unit'] ?? '') ?> <?= $li['flag'] ? '(' . strtoupper(esc($li['flag'])) . ')' : '' ?></li>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

    <div class="row mt-4 pt-3 small">
        <div class="col-6"></div>
        <div class="col-6 text-center">
            <div><?= format_tgl_indo(date('Y-m-d')) ?></div>
            <div class="mb-5">Dokter Penanggung Jawab Pelayanan,</div>
            <div class="fw-bold text-decoration-underline"><?= esc($visit['doctor_name']) ?></div>
        </div>
    </div>
</div>
</body>
</html>
