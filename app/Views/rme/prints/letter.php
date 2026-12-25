<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= esc($letterTitle) ?> — <?= esc($letter['letter_no']) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/img/favicon.svg?v=2') ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f8fafc; font-family: 'Segoe UI', Arial, sans-serif; padding: 20px; font-size: 13.5px; color: #0f172a; }
        .doc-sheet { max-width: 760px; margin: 0 auto; background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 34px 40px; }
        .kop { border-bottom: 2.5px double #0f766e; padding-bottom: 10px; margin-bottom: 20px; text-align: center; }
        .tabular-nums { font-variant-numeric: tabular-nums; }
        @media print {
            body { background: #fff; padding: 0; }
            .doc-sheet { border: none; padding: 10px 14px; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
<?php if (service('request')->getGet('embed') !== '1'): ?>
<div class="text-center mb-3 no-print">
    <button onclick="window.print()" class="btn btn-success btn-sm px-4">Cetak Surat</button>
    <button onclick="window.close()" class="btn btn-secondary btn-sm">Tutup</button>
</div>
<?php endif; ?>

<?php $d = json_decode((string) ($letter['data_json'] ?? '{}'), true) ?: []; ?>
<div class="doc-sheet">
    <div class="kop">
        <h5 class="fw-bold mb-0 text-success text-uppercase"><?= esc($clinicSetting['clinic_name'] ?? 'Klinik Medika Nusantara') ?></h5>
        <div class="small text-muted"><?= esc($clinicSetting['clinic_address'] ?? '') ?></div>
        <div class="small text-muted">Telp: <?= esc($clinicSetting['clinic_phone'] ?? '-') ?> &bull; Email: <?= esc($clinicSetting['clinic_email'] ?? '-') ?></div>
    </div>

    <div class="text-center mb-4">
        <h5 class="fw-bold text-decoration-underline mb-1 text-uppercase"><?= esc($letterTitle) ?></h5>
        <div class="small tabular-nums">Nomor: <strong><?= esc($letter['letter_no']) ?></strong></div>
    </div>

    <p>Yang bertanda tangan di bawah ini, Dokter Pemeriksa pada <strong><?= esc($clinicSetting['clinic_name'] ?? 'Klinik') ?></strong>, menerangkan bahwa:</p>

    <table class="table table-sm table-borderless ms-2 mb-3">
        <tr><td width="28%">Nama Pasien</td><td>: <strong><?= esc($letter['patient_name']) ?></strong></td></tr>
        <tr><td>No. Rekam Medis / NIK</td><td class="tabular-nums">: <?= esc($letter['no_rm']) ?> / <?= esc($letter['nik'] ?: '-') ?></td></tr>
        <tr><td>Umur / Jenis Kelamin</td><td>: <?= esc(hitung_umur($letter['birth_date'])) ?> / <?= $letter['gender'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></td></tr>
        <tr><td>Alamat</td><td>: <?= esc($letter['address'] ?: '-') ?></td></tr>
    </table>

    <?php if ($letter['letter_type'] === 'sakit'): ?>
        <p style="line-height:1.7;">
            Berdasarkan hasil pemeriksaan medis pada tanggal <strong><?= format_tgl_indo($letter['letter_date']) ?></strong>, pasien tersebut berada dalam kondisi <strong>kurang sehat / sakit</strong> sehingga memerlukan istirahat selama
            <strong><?= (int) ($d['rest_days'] ?? 1) ?> (<?= (int) ($d['rest_days'] ?? 1) ?>) hari</strong>, terhitung mulai tanggal
            <strong><?= format_tgl_indo($d['start_date'] ?? $letter['letter_date']) ?></strong> sampai dengan <strong><?= format_tgl_indo($d['end_date'] ?? $letter['letter_date']) ?></strong>.
        </p>
        <?php if (! empty($letter['notes'])): ?>
            <p><strong>Catatan Dokter:</strong> <?= esc($letter['notes']) ?></p>
        <?php endif; ?>
    <?php elseif ($letter['letter_type'] === 'sehat'): ?>
        <p style="line-height:1.7;">
            Berdasarkan hasil pemeriksaan fisik dan tanda vital pada tanggal <strong><?= format_tgl_indo($letter['letter_date']) ?></strong>
            (TD: <?= esc($d['bp'] ?? '-') ?>, BB/TB: <?= esc($d['weight_height'] ?? '-') ?>, Buta Warna: <?= esc($d['color_blind'] ?? 'Tidak') ?>),
            pasien dinyatakan dalam keadaan <strong>SEHAT JASMANI</strong> untuk keperluan: <strong><?= esc($d['purpose'] ?? 'Administrasi / Pekerjaan') ?></strong>.
        </p>
        <?php if (! empty($letter['notes'])): ?>
            <p><strong>Catatan:</strong> <?= esc($letter['notes']) ?></p>
        <?php endif; ?>
    <?php elseif ($letter['letter_type'] === 'rujukan'): ?>
        <p style="line-height:1.7;">
            Mohon pemeriksaan dan penanganan lebih lanjut terhadap pasien tersebut di atas kepada:
        </p>
        <table class="table table-sm table-bordered mb-3">
            <tr><td width="32%"><strong>Faskes / RS Tujuan</strong></td><td><?= esc($d['referral_to'] ?? '-') ?></td></tr>
            <tr><td><strong>Poli / Dokter Spesialis</strong></td><td><?= esc($d['referral_poli'] ?? '-') ?></td></tr>
            <tr><td><strong>Diagnosa Kerja / ICD-10</strong></td><td><?= esc($d['diagnosis'] ?? '-') ?></td></tr>
            <tr><td><strong>Alasan Rujukan / Terapi Awal</strong></td><td><?= nl2br(esc($letter['notes'] ?: '-')) ?></td></tr>
        </table>
    <?php else: ?>
        <p style="line-height:1.7;">
            Dengan ini pasien / wali pasien menyatakan telah menerima penjelasan yang jelas dari dokter mengenai tujuan, prosedur, manfaat, serta risiko dari tindakan medis:
        </p>
        <table class="table table-sm table-bordered mb-3">
            <tr><td width="32%"><strong>Tindakan Medis</strong></td><td><strong><?= esc($d['action_name'] ?? '-') ?></strong></td></tr>
            <tr><td><strong>Informasi Risiko &amp; Alternatif</strong></td><td><?= nl2br(esc($d['risk_info'] ?? 'Telah dijelaskan risiko, manfaat, dan alternatif tindakan.')) ?></td></tr>
            <tr><td><strong>Status Persetujuan</strong></td><td><strong><?= esc($d['consent_decision'] ?? 'SETUJU DILAKUKAN TINDAKAN') ?></strong></td></tr>
            <tr><td><strong>Penandatangan (Pasien / Wali)</strong></td><td><?= esc($d['signer_name'] ?? $letter['patient_name']) ?> (<?= esc($d['signer_relation'] ?? 'Pasien Sendiri') ?>)</td></tr>
        </table>
    <?php endif; ?>

    <p class="mt-3">Demikian surat ini dibuat untuk dapat dipergunakan sebagaimana mestinya.</p>

    <div class="row mt-5 text-center">
        <div class="col-6">
            <?php if ($letter['letter_type'] === 'informed_consent'): ?>
                <div class="mb-2">Pasien / Wali yang Menyatakan,</div>
                <?php if (! empty($d['signature_data'])): ?>
                    <div class="my-1"><img src="<?= esc($d['signature_data']) ?>" alt="Tanda Tangan" style="max-height:76px;max-width:190px;object-fit:contain;"></div>
                <?php else: ?>
                    <div class="mb-5"></div>
                <?php endif; ?>
                <div class="fw-bold text-decoration-underline"><?= esc($d['signer_name'] ?? $letter['patient_name']) ?></div>
            <?php endif; ?>
        </div>
        <div class="col-6">
            <div><?= format_tgl_indo($letter['letter_date']) ?></div>
            <div class="mb-5">Dokter Pemeriksa,</div>
            <div class="fw-bold text-decoration-underline"><?= esc($letter['doctor_name']) ?></div>
            <div class="small text-muted">SIP: <?= esc($letter['sip_number'] ?: '-') ?></div>
        </div>
    </div>
</div>
</body>
</html>
