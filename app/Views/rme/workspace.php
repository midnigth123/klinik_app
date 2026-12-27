<?= $this->extend('layouts/main') ?>

<?php
$specType = $visit['specialist_type'] ?? 'umum';
$assessFinal = ($assessment['status'] ?? '') === 'final';
$specData = ! empty($assessment['specialist_data_json']) ? (json_decode($assessment['specialist_data_json'], true) ?: []) : [];
?>

<?= $this->section('content') ?>
<!-- STICKY PATIENT CONTEXT BAR -->
<div class="kl-patient-bar">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex flex-wrap align-items-center gap-3">
            <div class="d-flex align-items-center gap-3">
                <span class="rounded-circle bg-teal-soft text-teal border border-teal-subtle d-none d-sm-inline-flex align-items-center justify-content-center fw-bold fs-5 flex-shrink-0" style="width:46px;height:46px;">
                    <?= strtoupper(substr($visit['patient_name'], 0, 1)) ?>
                </span>
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge badge-teal fs-6 tabular-nums"><?= esc($visit['queue_number']) ?></span>
                        <h5 class="mb-0 fw-bold text-dark"><?= esc($visit['patient_name']) ?></h5>
                        <span class="badge bg-light text-dark border tabular-nums"><?= esc($visit['no_rm']) ?></span>
                    </div>
                <div class="small text-muted mt-1">
                    <?= $visit['gender'] === 'L' ? 'Laki-laki' : 'Perempuan' ?> &bull;
                    <strong><?= esc(hitung_umur($visit['birth_date'])) ?></strong> &bull;
                    Poli: <strong class="text-teal"><?= esc($visit['poly_name']) ?></strong> &bull;
                    Dokter: <strong><?= esc($visit['doctor_name']) ?></strong> &bull;
                    Penjamin: <span class="badge <?= $visit['guarantor_type'] === 'bpjs' ? 'badge-teal' : 'bg-secondary-subtle text-dark' ?>"><?= strtoupper(esc($visit['guarantor_type'])) ?></span>
                    <?php if ($visit['visit_type'] === 'igd'): ?>
                        <?= triage_badge($visit['triage_level']) ?>
                    <?php endif; ?>
                </div>
                </div>
            </div>

            <?php if ((int) $visit['has_allergy'] === 1): ?>
                <div class="kl-allergy-banner">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    ALERGI: <?= esc($visit['allergy_notes'] ?: 'Pasien memiliki riwayat alergi') ?>
                </div>
            <?php else: ?>
                <span class="badge badge-emerald"><i class="bi bi-shield-check me-1"></i>Tidak Ada Riwayat Alergi</span>
            <?php endif; ?>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-outline-teal btn-sm js-open-rme-print"
                data-title="Resume Medis — <?= esc($visit['no_registrasi']) ?>"
                data-url="<?= base_url('rme/visit/' . (int) $visit['id'] . '/resume?embed=1') ?>">
                <i class="bi bi-file-earmark-medical me-1"></i>Resume Medis
            </button>
            <button type="button" class="btn btn-outline-teal btn-sm" data-bs-toggle="modal" data-bs-target="#modalHistory">
                <i class="bi bi-clock-history me-1"></i>Riwayat Kunjungan (<?= count($historyVisits) ?>)
            </button>
            <?php if (! empty($isReadOnly)): ?>
                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle py-2 px-3">
                    <i class="bi bi-eye me-1"></i>Mode Baca-Saja (Dokter Lain)
                </span>
                <a href="<?= base_url('antrian?type=' . ($visit['visit_type'] === 'igd' ? 'igd' : 'rawat_jalan')) ?>" class="btn btn-outline-teal btn-sm">
                    <i class="bi bi-arrow-left me-1"></i>Kembali ke Antrian
                </a>
            <?php elseif ($visit['queue_status'] !== 'selesai'): ?>
                <button type="button" class="btn btn-success btn-sm" id="btnFinishVisit">
                    <i class="bi bi-check2-circle me-1"></i>Selesai Periksa
                </button>
            <?php else: ?>
                <span class="badge badge-emerald py-2 px-3"><i class="bi bi-check-all me-1"></i>Pemeriksaan Selesai</span>
                <a href="<?= base_url('antrian?type=' . ($visit['visit_type'] === 'igd' ? 'igd' : 'rawat_jalan')) ?>" class="btn btn-outline-teal btn-sm">
                    <i class="bi bi-arrow-left me-1"></i>Kembali ke Antrian
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (! empty($isReadOnly)): ?>
<div class="alert alert-warning border-warning-subtle small py-2 mb-3 d-flex align-items-center gap-2">
    <i class="bi bi-shield-lock-fill fs-6"></i>
    <div>
        <strong>Mode Baca-Saja (Read-Only):</strong> Pasien ini ditangani oleh <strong><?= esc($visit['doctor_name']) ?></strong>. Anda hanya dapat melihat riwayat dan catatan RME tanpa mengubah data atau menyelesaikan pemeriksaan.
    </div>
</div>
<?php endif; ?>

<!-- RME NAVIGATION TABS -->
<ul class="nav kl-rme-tabs" id="rmeTabs" role="tablist">
    <li class="nav-item">
        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabAssessment" type="button">
            <i class="bi bi-clipboard2-heart me-1"></i>1. Assessment &amp; TTV
            <?php if ($assessFinal): ?>
                <span class="badge badge-emerald ms-1">Final</span>
            <?php elseif ($assessment): ?>
                <span class="badge badge-amber ms-1">Draft</span>
            <?php endif; ?>
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabCppt" type="button">
            <i class="bi bi-journal-medical me-1"></i>2. CPPT (SOAP &amp; ICD)
            <span class="badge badge-teal ms-1 tabular-nums"><?= count($cpptList) ?></span>
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabResep" type="button">
            <i class="bi bi-capsule me-1"></i>3. E-Resep
            <span class="badge bg-primary-subtle text-primary ms-1 tabular-nums"><?= count($prescriptions) ?></span>
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabLab" type="button">
            <i class="bi bi-droplet-half me-1"></i>4. Order Lab
            <span class="badge bg-info-subtle text-info-emphasis ms-1 tabular-nums"><?= count($labOrders) ?></span>
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabLetters" type="button">
            <i class="bi bi-envelope-paper me-1"></i>5. Surat &amp; Consent
            <span class="badge bg-secondary-subtle text-dark ms-1 tabular-nums"><?= count($letters ?? []) ?></span>
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabMedia" type="button">
            <i class="bi bi-images me-1"></i>6. Foto &amp; Radiologi
            <span class="badge bg-teal-soft text-teal ms-1 tabular-nums"><?= count($mediaList ?? []) ?></span>
        </button>
    </li>
</ul>

<div class="tab-content kl-card kl-rme-tab-content">
    <!-- ===================================================================== -->
    <!-- TAB 1: ASSESSMENT                                                     -->
    <!-- ===================================================================== -->
    <div class="tab-pane fade show active kl-card-body" id="tabAssessment">
        <?php if ($assessFinal): ?>
            <div class="kl-locked-banner mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <i class="bi bi-lock-fill me-1"></i>
                    <strong>Assessment Terkunci (FINAL)</strong> pada <?= format_tgl_indo($assessment['finalized_at'], true) ?>.
                    Sesuai standar RME, catatan final tidak dapat diubah langsung.
                </div>
                <button type="button" class="btn btn-outline-success btn-sm js-open-addendum"
                    data-table="rme_assessments" data-id="<?= (int) $assessment['id'] ?>" data-title="Assessment Awal">
                    <i class="bi bi-plus-square me-1"></i>Tambah Addendum / Revisi Terlog
                </button>
            </div>
        <?php endif; ?>

        <?php if (! empty($previousAssessments)): ?>
            <?php $latestPa = $previousAssessments[0]; ?>
            <div class="mb-3 border rounded-3 overflow-hidden" style="border-color:#99f6e4 !important; background:#f0fdfa;">
                <div class="px-3 py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="small d-flex flex-wrap align-items-center gap-2">
                        <span class="fw-bold text-teal"><i class="bi bi-clock-history me-1"></i>Assessment Terakhir:</span>
                        <?php if ($latestPa['visit_type'] === 'igd'): ?>
                            <span class="badge bg-danger">IGD</span>
                        <?php else: ?>
                            <span class="badge badge-teal">RAWAT JALAN</span>
                        <?php endif; ?>
                        <span class="fw-semibold text-dark"><?= format_tgl_indo($latestPa['visit_datetime']) ?> (<?= esc($latestPa['poly_name']) ?>)</span>
                        <span class="text-muted">
                            &bull; Keluhan: <strong><?= esc($latestPa['assess_complaint'] ?: '-') ?></strong>
                            <?php if (! empty($latestPa['bp_systolic']) || ! empty($latestPa['temperature'])): ?>
                                &bull; TTV: <span class="tabular-nums">TD <?= esc($latestPa['bp_systolic'] ?: '-') ?>/<?= esc($latestPa['bp_diastolic'] ?: '-') ?>, S <?= esc($latestPa['temperature'] ?: '-') ?>°C</span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <?php if (! $assessFinal): ?>
                            <button type="button" class="btn btn-outline-teal btn-sm py-0 js-copy-prev-assess"
                                data-assess='<?= esc(json_encode($latestPa), 'attr') ?>'>
                                <i class="bi bi-clipboard-check me-1"></i>Salin ke Form
                            </button>
                        <?php endif; ?>
                        <button class="btn btn-light btn-sm border py-0 fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#collapsePrevAssess">
                            <i class="bi bi-chevron-down me-1"></i>Lihat Semua (<?= count($previousAssessments) ?>)
                        </button>
                    </div>
                </div>

                <div class="collapse border-top bg-white" id="collapsePrevAssess" style="border-color:#ccfbf1 !important;">
                    <div class="p-2 px-3 bg-light border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="btn-group btn-group-sm" role="group">
                            <button type="button" class="btn btn-teal js-prev-assess-filter active" data-type="all">Semua (<?= count($previousAssessments) ?>)</button>
                            <button type="button" class="btn btn-light border js-prev-assess-filter" data-type="rawat_jalan">Rawat Jalan</button>
                            <button type="button" class="btn btn-light border js-prev-assess-filter" data-type="igd">IGD</button>
                        </div>
                        <div style="min-width:220px;">
                            <input type="text" id="prevAssessSearch" class="form-control form-control-sm" placeholder="Cari keluhan, dokter, atau poli...">
                        </div>
                    </div>

                    <div class="p-3" style="max-height: 290px; overflow-y: auto;" id="prevAssessList">
                        <?php foreach ($previousAssessments as $idx => $pa): ?>
                            <?php $searchHaystack = strtolower(($pa['poly_name'] ?? '') . ' ' . ($pa['doctor_name'] ?? '') . ' ' . ($pa['assess_complaint'] ?? '') . ' ' . ($pa['history_past_illness'] ?? '')); ?>
                            <div class="p-2 px-3 rounded border <?= $idx > 0 ? 'mt-2' : '' ?> bg-light small js-prev-assess-item"
                                 data-type="<?= esc($pa['visit_type']) ?>"
                                 data-search="<?= esc($searchHaystack, 'attr') ?>">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                                    <div class="d-flex flex-wrap align-items-center gap-1">
                                        <?php if ($pa['visit_type'] === 'igd'): ?>
                                            <span class="badge bg-danger">IGD</span>
                                            <?= triage_badge($pa['triage_level']) ?>
                                        <?php else: ?>
                                            <span class="badge badge-teal">RAWAT JALAN</span>
                                        <?php endif; ?>
                                        <strong class="text-dark ms-1"><?= format_tgl_indo($pa['visit_datetime'], true) ?></strong>
                                        <span class="text-muted">&bull; <?= esc($pa['poly_name']) ?> &bull; <?= esc($pa['doctor_name']) ?></span>
                                        <span class="badge <?= ($pa['assess_status'] ?? '') === 'final' ? 'badge-emerald' : 'badge-amber' ?> ms-1">
                                            <?= strtoupper(esc($pa['assess_status'] ?? 'draft')) ?>
                                        </span>
                                    </div>
                                    <?php if (! $assessFinal): ?>
                                        <button type="button" class="btn btn-outline-teal btn-sm py-0 js-copy-prev-assess"
                                            data-assess='<?= esc(json_encode($pa), 'attr') ?>'>
                                            <i class="bi bi-clipboard-check me-1"></i>Salin ke Form
                                        </button>
                                    <?php endif; ?>
                                </div>
                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <div><strong>Keluhan:</strong> <?= esc($pa['assess_complaint'] ?: '-') ?>
                                            <?php if (! empty($pa['history_present_illness'])): ?>
                                                &bull; <strong>RPS:</strong> <?= esc($pa['history_present_illness']) ?>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (! empty($pa['history_past_illness']) || ! empty($pa['allergy_history']) || ! empty($pa['medication_history'])): ?>
                                            <div class="text-muted">
                                                <?= ! empty($pa['history_past_illness']) ? '<strong>RPD:</strong> ' . esc($pa['history_past_illness']) . ' ' : '' ?>
                                                <?= ! empty($pa['allergy_history']) ? '<span class="text-rose"><strong>Alergi:</strong> ' . esc($pa['allergy_history']) . '</span> ' : '' ?>
                                                <?= ! empty($pa['medication_history']) ? '<strong>Obat:</strong> ' . esc($pa['medication_history']) : '' ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="tabular-nums">
                                            <strong>TTV:</strong>
                                            TD <?= esc($pa['bp_systolic'] ?: '-') ?>/<?= esc($pa['bp_diastolic'] ?: '-') ?>,
                                            N <?= esc($pa['heart_rate'] ?: '-') ?>,
                                            S <?= esc($pa['temperature'] ?: '-') ?>°C,
                                            RR <?= esc($pa['respiratory_rate'] ?: '-') ?>,
                                            SpO2 <?= esc($pa['spo2'] ?: '-') ?>%,
                                            BB/TB <?= esc($pa['weight_kg'] ?: '-') ?>/<?= esc($pa['height_cm'] ?: '-') ?>
                                        </div>
                                        <?php if (! empty($pa['physical_exam'])): ?>
                                            <div class="text-muted text-truncate"><strong>Fisik:</strong> <?= esc($pa['physical_exam']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <div id="prevAssessEmpty" class="text-center text-muted py-3 small d-none">
                            Tidak ada riwayat assessment yang cocok dengan filter.
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <form id="formAssessment" enctype="multipart/form-data">
            <fieldset <?= $assessFinal ? 'disabled' : '' ?>>
                <div class="row g-3">
                    <!-- Anamnesis -->
                    <div class="col-lg-6">
                        <h6 class="fw-bold text-teal border-bottom pb-2 mb-3"><i class="bi bi-chat-left-text me-1"></i>Anamnesis &amp; Riwayat</h6>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Keluhan Utama <span class="text-danger">*</span></label>
                            <textarea name="chief_complaint" class="form-control form-control-sm" rows="2" required><?= esc($assessment['chief_complaint'] ?? $visit['chief_complaint']) ?></textarea>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Riwayat Penyakit Sekarang (RPS)</label>
                            <textarea name="history_present_illness" class="form-control form-control-sm" rows="2"><?= esc($assessment['history_present_illness'] ?? '') ?></textarea>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Riwayat Penyakit Dahulu</label>
                                <input type="text" name="history_past_illness" class="form-control form-control-sm" value="<?= esc($assessment['history_past_illness'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Riwayat Penyakit Keluarga</label>
                                <input type="text" name="family_history" class="form-control form-control-sm" value="<?= esc($assessment['family_history'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-rose">Riwayat Alergi</label>
                                <input type="text" name="allergy_history" class="form-control form-control-sm" value="<?= esc($assessment['allergy_history'] ?? $visit['allergy_notes']) ?>" placeholder="Kosongkan jika tidak ada">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Riwayat Penggunaan Obat</label>
                                <input type="text" name="medication_history" class="form-control form-control-sm" value="<?= esc($assessment['medication_history'] ?? '') ?>">
                            </div>
                        </div>
                    </div>

                    <!-- Tanda-Tanda Vital (TTV) -->
                    <div class="col-lg-6">
                        <h6 class="fw-bold text-teal border-bottom pb-2 mb-3"><i class="bi bi-activity me-1"></i>Tanda-Tanda Vital (TTV) &amp; Antropometri</h6>
                        <div class="row g-2">
                            <div class="col-4">
                                <label class="form-label small fw-semibold">TD Sistolik (mmHg)</label>
                                <input type="number" name="bp_systolic" class="form-control form-control-sm tabular-nums" value="<?= esc($assessment['bp_systolic'] ?? '') ?>" placeholder="120">
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-semibold">TD Diastolik (mmHg)</label>
                                <input type="number" name="bp_diastolic" class="form-control form-control-sm tabular-nums" value="<?= esc($assessment['bp_diastolic'] ?? '') ?>" placeholder="80">
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-semibold">Nadi (x/mnt)</label>
                                <input type="number" name="heart_rate" class="form-control form-control-sm tabular-nums" value="<?= esc($assessment['heart_rate'] ?? '') ?>" placeholder="80">
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-semibold">Suhu (°C)</label>
                                <input type="number" step="0.1" name="temperature" class="form-control form-control-sm tabular-nums" value="<?= esc($assessment['temperature'] ?? '') ?>" placeholder="36.5">
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-semibold">RR (x/mnt)</label>
                                <input type="number" name="respiratory_rate" class="form-control form-control-sm tabular-nums" value="<?= esc($assessment['respiratory_rate'] ?? '') ?>" placeholder="20">
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-semibold">SpO2 (%)</label>
                                <input type="number" name="spo2" class="form-control form-control-sm tabular-nums" value="<?= esc($assessment['spo2'] ?? '') ?>" placeholder="98">
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-semibold">Berat Badan (kg)</label>
                                <input type="number" step="0.1" name="weight_kg" id="assessWeight" class="form-control form-control-sm tabular-nums" value="<?= esc($assessment['weight_kg'] ?? '') ?>" placeholder="60">
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-semibold">Tinggi Badan (cm)</label>
                                <input type="number" step="0.1" name="height_cm" id="assessHeight" class="form-control form-control-sm tabular-nums" value="<?= esc($assessment['height_cm'] ?? '') ?>" placeholder="165">
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-semibold">IMT Otomatis</label>
                                <input type="text" id="assessBmi" class="form-control form-control-sm bg-light fw-bold tabular-nums" value="<?= esc($assessment['bmi'] ?? '') ?>" readonly placeholder="Auto">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">GCS</label>
                                <input type="text" name="gcs" class="form-control form-control-sm" value="<?= esc($assessment['gcs'] ?? 'E4V5M6 (15)') ?>">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Skala Nyeri (0-10)</label>
                                <input type="number" min="0" max="10" name="pain_scale" class="form-control form-control-sm tabular-nums" value="<?= esc($assessment['pain_scale'] ?? '0') ?>">
                            </div>
                        </div>
                    </div>

                    <!-- Pemeriksaan Fisik Umum -->
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Pemeriksaan Fisik Umum</label>
                        <textarea name="physical_exam" class="form-control form-control-sm" rows="2" placeholder="Kepala/Leher, Thoraks/Paru/Jantung, Abdomen, Ekstremitas..."><?= esc($assessment['physical_exam'] ?? '') ?></textarea>
                    </div>

                    <!-- Field Dinamis Multi-Spesialis -->
                    <div class="col-12">
                        <div class="p-3 rounded border bg-teal-soft">
                            <h6 class="fw-bold text-teal mb-2">
                                <i class="bi bi-stars me-1"></i>Field Khusus Spesialis: <?= strtoupper(esc($specType)) ?>
                            </h6>
                            <?php if ($specType === 'gigi'): ?>
                                <?= view('rme/partials/_specialist_gigi', [
                                    'specData'            => $specData,
                                    'assessFinal'         => $assessFinal,
                                    'previousAssessments' => $previousAssessments,
                                ]) ?>
                            <?php elseif ($specType === 'anak'): ?>
                                <div class="row g-2">
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">Status Imunisasi</label>
                                        <input type="text" name="specialist[anak_imunisasi]" class="form-control form-control-sm" value="<?= esc($specData['anak_imunisasi'] ?? '') ?>" placeholder="Lengkap sesuai usia / Kejar">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">Status Gizi / Z-Score</label>
                                        <input type="text" name="specialist[anak_gizi]" class="form-control form-control-sm" value="<?= esc($specData['anak_gizi'] ?? '') ?>" placeholder="Gizi Baik / Kurang">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">Tumbuh Kembang &amp; Catatan Dosis</label>
                                        <input type="text" name="specialist[anak_tumbuh_kembang]" class="form-control form-control-sm" value="<?= esc($specData['anak_tumbuh_kembang'] ?? '') ?>" placeholder="Perkembangan sesuai usia">
                                    </div>
                                </div>
                            <?php elseif ($specType === 'kandungan'): ?>
                                <?= view('rme/partials/_specialist_kandungan', [
                                    'visit'               => $visit,
                                    'specData'            => $specData,
                                    'assessFinal'         => $assessFinal,
                                    'previousAssessments' => $previousAssessments,
                                ]) ?>
                            <?php elseif ($specType === 'penyakit_dalam'): ?>
                                <div class="row g-2">
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">Komorbid Utama</label>
                                        <input type="text" name="specialist[interna_komorbid]" class="form-control form-control-sm" value="<?= esc($specData['interna_komorbid'] ?? '') ?>" placeholder="DM Tipe 2 / Hipertensi / CKD">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">Target Kontrol / HbA1c / TD</label>
                                        <input type="text" name="specialist[interna_target]" class="form-control form-control-sm" value="<?= esc($specData['interna_target'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">Kepatuhan Obat Rutin</label>
                                        <input type="text" name="specialist[interna_kepatuhan]" class="form-control form-control-sm" value="<?= esc($specData['interna_kepatuhan'] ?? '') ?>">
                                    </div>
                                </div>
                            <?php elseif ($specType === 'igd'): ?>
                                <div class="row g-2">
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">Airway &amp; Breathing</label>
                                        <input type="text" name="specialist[igd_ab]" class="form-control form-control-sm" value="<?= esc($specData['igd_ab'] ?? 'Patensi baik, napas spontan') ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">Circulation &amp; Disability</label>
                                        <input type="text" name="specialist[igd_cd]" class="form-control form-control-sm" value="<?= esc($specData['igd_cd'] ?? 'Akral hangat, CRT < 2 dtk') ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label small fw-semibold">Mekanisme Trauma / Kejadian</label>
                                        <input type="text" name="specialist[igd_mekanisme]" class="form-control form-control-sm" value="<?= esc($specData['igd_mekanisme'] ?? '') ?>">
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="row g-2">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Pemeriksaan Sistemik Terfokus</label>
                                        <input type="text" name="specialist[umum_terfokus]" class="form-control form-control-sm" value="<?= esc($specData['umum_terfokus'] ?? '') ?>" placeholder="Telinga/Hidung/Tenggorokan/Kulit">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Edukasi Gaya Hidup</label>
                                        <input type="text" name="specialist[umum_edukasi]" class="form-control form-control-sm" value="<?= esc($specData['umum_edukasi'] ?? '') ?>" placeholder="Istirahat cukup, hidrasi, diet">
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </fieldset>

            <?php if (! $assessFinal): ?>
                <div class="d-flex justify-content-end gap-2 mt-3 pt-3 border-top">
                    <button type="button" class="btn btn-outline-teal js-save-assessment" data-mode="draft">
                        <i class="bi bi-save me-1"></i>Simpan Draft Assessment
                    </button>
                    <button type="button" class="btn btn-teal js-save-assessment" data-mode="final">
                        <i class="bi bi-lock-fill me-1"></i>Finalisasi &amp; Kunci Assessment
                    </button>
                </div>
            <?php endif; ?>
        </form>

        <!-- Addendum List for Assessment -->
        <?php if ($assessmentAddendums !== []): ?>
            <div class="mt-4 pt-3 border-top">
                <h6 class="fw-bold text-dark small text-uppercase mb-2"><i class="bi bi-journal-plus text-teal me-1"></i>Riwayat Addendum Assessment</h6>
                <?php foreach ($assessmentAddendums as $ad): ?>
                    <div class="p-2 px-3 rounded border bg-light mb-2 small">
                        <div class="d-flex justify-content-between">
                            <strong><?= esc($ad['author_name']) ?> (<?= esc(role_label($ad['author_role'])) ?>)</strong>
                            <span class="text-muted tabular-nums"><?= format_tgl_indo($ad['created_at'], true) ?></span>
                        </div>
                        <div class="text-teal fw-semibold">Alasan: <?= esc($ad['reason']) ?></div>
                        <div class="mt-1"><?= nl2br(esc($ad['addendum_note'])) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- ===================================================================== -->
    <!-- TAB 2: CPPT (SOAP + ICD-10 + ICD-9-CM + ADDENDUM)                     -->
    <!-- ===================================================================== -->
    <div class="tab-pane fade kl-card-body" id="tabCppt">
        <div class="row g-4">
            <!-- Form Input CPPT -->
            <div class="col-lg-6">
                <div class="p-3 rounded border bg-light">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold mb-0 text-teal" id="cpptFormTitle"><i class="bi bi-plus-circle me-1"></i>Tulis CPPT Baru (SOAP)</h6>
                        <button type="button" class="btn btn-link btn-sm text-secondary d-none" id="btnResetCpptForm">Reset Form</button>
                    </div>
                    <form id="formCppt">
                        <input type="hidden" name="cppt_id" id="cppt_id" value="0">
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">S — Subjective (Keluhan Pasien)</label>
                            <textarea name="subjective" id="cppt_s" class="form-control form-control-sm" rows="2" required placeholder="Pasien mengeluhkan..."></textarea>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">O — Objective (Temuan Klinis &amp; TTV)</label>
                            <textarea name="objective" id="cppt_o" class="form-control form-control-sm" rows="2" required placeholder="KU baik, TTV stabil, pemeriksaan fisik..."></textarea>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">A — Assessment (Ringkasan Diagnosa Klinis)</label>
                            <textarea name="assessment_text" id="cppt_a" class="form-control form-control-sm" rows="2" required></textarea>
                        </div>

                        <!-- Diagnosa ICD-10 -->
                        <div class="mb-3 p-2 bg-white rounded border">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label small fw-bold mb-0">Diagnosa ICD-10</label>
                                <button type="button" class="btn btn-outline-teal btn-sm py-0" id="btnAddDiag">+ Diagnosa</button>
                            </div>
                            <div id="diagRowsContainer"></div>
                        </div>

                        <div class="mb-2">
                            <label class="form-label small fw-semibold">P — Plan (Rencana Terapi &amp; Edukasi)</label>
                            <textarea name="plan_text" id="cppt_p" class="form-control form-control-sm" rows="2" required></textarea>
                        </div>

                        <!-- Tindakan / Layanan + ICD-9-CM (Otomatis ke Kasir) -->
                        <div class="mb-3 p-2 bg-white rounded border">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label small fw-bold mb-0">Tindakan / Layanan &amp; ICD-9-CM <span class="badge badge-emerald ms-1">Auto Tagihan</span></label>
                                <button type="button" class="btn btn-outline-teal btn-sm py-0" id="btnAddProc">+ Tindakan</button>
                            </div>
                            <div id="procRowsContainer"></div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Instruksi PPA / Follow-up</label>
                            <input type="text" name="instruction_text" id="cppt_instr" class="form-control form-control-sm" placeholder="Kontrol 3 hari lagi jika demam belum turun">
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <button type="button" class="btn btn-outline-teal btn-sm js-save-cppt" data-mode="draft">
                                <i class="bi bi-save me-1"></i>Simpan Draft
                            </button>
                            <button type="button" class="btn btn-teal btn-sm js-save-cppt" data-mode="final">
                                <i class="bi bi-lock-fill me-1"></i>Finalisasi &amp; Kunci CPPT
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Daftar Riwayat CPPT Kunjungan Ini -->
            <div class="col-lg-6">
                <h6 class="fw-bold text-dark mb-3"><i class="bi bi-list-ul text-teal me-1"></i>Catatan CPPT Kunjungan Ini</h6>
                <?php if ($cpptList === []): ?>
                    <div class="kl-empty-state border rounded">
                        <i class="bi bi-journal-text"></i>
                        <div class="fw-semibold">Belum ada catatan CPPT</div>
                        <small>Isi form SOAP di sebelah kiri untuk mencatat perkembangan pasien.</small>
                    </div>
                <?php else: ?>
                    <?php foreach ($cpptList as $c): ?>
                        <?php
                        $cFinal = $c['status'] === 'final';
                        $cDiags = json_decode($c['diagnoses_json'] ?? '[]', true) ?: [];
                        $cProcs = json_decode($c['procedures_json'] ?? '[]', true) ?: [];
                        $cAdds  = $cpptAddendums[(int) $c['id']] ?? [];
                        ?>
                        <div class="p-3 rounded border bg-white mb-3">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <span class="fw-bold"><?= esc($c['ppa_name']) ?></span>
                                    <span class="badge bg-light text-dark border ms-1"><?= esc(role_label($c['ppa_role'])) ?></span>
                                    <div class="small text-muted tabular-nums"><?= format_tgl_indo($c['created_at'], true) ?></div>
                                </div>
                                <div class="d-flex align-items-center gap-1">
                                    <?php if ($cFinal): ?>
                                        <span class="badge badge-emerald"><i class="bi bi-lock-fill me-1"></i>Final</span>
                                        <button type="button" class="btn btn-outline-success btn-sm py-0 js-open-addendum"
                                            data-table="rme_cppt" data-id="<?= (int) $c['id'] ?>" data-title="CPPT <?= esc($c['ppa_name']) ?>">
                                            + Addendum
                                        </button>
                                    <?php else: ?>
                                        <span class="badge badge-amber">Draft</span>
                                        <button type="button" class="btn btn-light btn-sm border py-0 js-edit-cppt"
                                            data-cppt='<?= esc(json_encode($c), 'attr') ?>'>Edit</button>
                                        <button type="button" class="btn btn-outline-danger btn-sm py-0 js-delete-cppt"
                                            data-id="<?= (int) $c['id'] ?>"><i class="bi bi-trash"></i></button>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="small">
                                <div><strong>S:</strong> <?= nl2br(esc($c['subjective'])) ?></div>
                                <div><strong>O:</strong> <?= nl2br(esc($c['objective'])) ?></div>
                                <div><strong>A:</strong> <?= nl2br(esc($c['assessment_text'])) ?></div>
                                <?php if ($cDiags !== []): ?>
                                    <div class="mt-1">
                                        <?php foreach ($cDiags as $dg): ?>
                                            <span class="badge badge-teal me-1"><?= esc($dg['icd10_code']) ?> — <?= esc($dg['icd10_name']) ?> (<?= esc($dg['type']) ?>)</span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                                <div class="mt-1"><strong>P:</strong> <?= nl2br(esc($c['plan_text'])) ?></div>
                                <?php if ($cProcs !== []): ?>
                                    <div class="mt-1">
                                        <strong>Tindakan:</strong>
                                        <?php foreach ($cProcs as $pr): ?>
                                            <span class="badge bg-light text-dark border me-1">
                                                <?= esc($pr['service_name']) ?> (x<?= (int) $pr['qty'] ?>)
                                                <?= !empty($pr['icd9_code']) ? '[' . esc($pr['icd9_code']) . ']' : '' ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <?php if ($cAdds !== []): ?>
                                <div class="mt-2 pt-2 border-top">
                                    <?php foreach ($cAdds as $ad): ?>
                                        <div class="p-2 rounded bg-light border small mb-1">
                                            <span class="badge badge-teal">Addendum</span>
                                            <strong><?= esc($ad['author_name']) ?></strong> (<?= format_tgl_indo($ad['created_at'], true) ?>)
                                            — <em><?= esc($ad['reason']) ?></em>
                                            <div><?= nl2br(esc($ad['addendum_note'])) ?></div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- TAB 3: E-RESEP                                                        -->
    <!-- ===================================================================== -->
    <div class="tab-pane fade kl-card-body" id="tabResep">
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="p-3 rounded border bg-light">
                    <h6 class="fw-bold text-teal mb-3"><i class="bi bi-prescription2 me-1"></i>Buat E-Resep Baru</h6>
                    <?php if ((int) $visit['has_allergy'] === 1): ?>
                        <div class="alert alert-danger py-2 small">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>
                            <strong>Peringatan Alergi Pasien:</strong> <?= esc($visit['allergy_notes']) ?>. Pastikan obat yang diresepkan aman!
                        </div>
                    <?php endif; ?>

                    <div class="d-flex gap-2 mb-3">
                        <button type="button" class="btn btn-outline-teal btn-sm" id="btnAddRxNonRacikan">
                            <i class="bi bi-plus-lg me-1"></i>Tambah Obat Non-Racikan
                        </button>
                        <button type="button" class="btn btn-outline-primary btn-sm" id="btnAddRxRacikan">
                            <i class="bi bi-mortarboard me-1"></i>Tambah Obat Racikan
                        </button>
                    </div>

                    <div id="rxItemsContainer" class="mb-3"></div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Catatan untuk Apoteker</label>
                        <input type="text" id="rxNotes" class="form-control form-control-sm" placeholder="Contoh: Beri informasi efek samping kantuk">
                    </div>

                    <?php if ((int) $visit['has_allergy'] === 1): ?>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="rxAllergyAck">
                            <label class="form-check-label small fw-semibold text-rose" for="rxAllergyAck">
                                Saya telah memeriksa riwayat alergi pasien dan memastikan resep ini aman.
                            </label>
                        </div>
                    <?php endif; ?>

                    <button type="button" class="btn btn-teal w-100 fw-semibold" id="btnSubmitRx">
                        <i class="bi bi-send-check me-1"></i>Kirim E-Resep ke Farmasi
                    </button>
                </div>
            </div>

            <div class="col-lg-5">
                <h6 class="fw-bold text-dark mb-3"><i class="bi bi-bag-check text-teal me-1"></i>Riwayat E-Resep Kunjungan Ini</h6>
                <?php if ($prescriptions === []): ?>
                    <div class="kl-empty-state border rounded">
                        <i class="bi bi-capsule"></i>
                        <div class="fw-semibold">Belum ada E-Resep dikirim</div>
                    </div>
                <?php else: ?>
                    <?php foreach ($prescriptions as $rx): ?>
                        <div class="p-3 rounded border bg-white mb-2">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bold tabular-nums text-teal"><?= esc($rx['prescription_no']) ?></span>
                                <span class="badge badge-amber text-uppercase"><?= esc(str_replace('_', ' ', $rx['status'])) ?></span>
                            </div>
                            <ul class="list-unstyled small mb-0">
                                <?php foreach ($rx['items'] as $ri): ?>
                                    <li class="py-1 border-top">
                                        <strong><?= esc($ri['item_name']) ?></strong> — <?= (int) $ri['qty_dispensed'] ?> <?= esc($ri['unit']) ?>
                                        <div class="text-muted">Signa: <?= esc($ri['signa']) ?></div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- TAB 4: ORDER LABORATORIUM                                             -->
    <!-- ===================================================================== -->
    <div class="tab-pane fade kl-card-body" id="tabLab">
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="p-3 rounded border bg-light">
                    <h6 class="fw-bold text-teal mb-3"><i class="bi bi-eyedropper me-1"></i>Kirim Order Pemeriksaan Laboratorium</h6>
                    <form id="formLabOrder">
                        <div class="mb-3" style="max-height: 290px; overflow-y: auto;">
                            <?php foreach ($labTests as $lt): ?>
                                <label class="d-flex justify-content-between align-items-center p-2 mb-1 bg-white rounded border" style="cursor:pointer;">
                                    <span class="form-check mb-0">
                                        <input class="form-check-input" type="checkbox" name="lab_test_ids[]" value="<?= (int) $lt['id'] ?>">
                                        <span class="form-check-label small fw-semibold"><?= esc($lt['name']) ?></span>
                                        <small class="text-muted d-block ms-4"><?= esc($lt['category']) ?> &bull; Rujukan: <?= esc($lt['reference_range'] ?: '-') ?></small>
                                    </span>
                                    <span class="badge badge-teal tabular-nums"><?= format_rupiah($lt['price']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Catatan Klinis / Indikasi Lab</label>
                            <input type="text" name="clinical_notes" class="form-control form-control-sm" placeholder="Contoh: Suspek demam dengue / kontrol gula darah">
                        </div>
                        <button type="button" class="btn btn-teal w-100 fw-semibold" id="btnSubmitLab">
                            <i class="bi bi-send me-1"></i>Kirim Order Lab &amp; Sinkron Tagihan
                        </button>
                    </form>
                </div>
            </div>

            <div class="col-lg-6">
                <h6 class="fw-bold text-dark mb-3"><i class="bi bi-file-medical text-teal me-1"></i>Hasil &amp; Status Order Lab Kunjungan Ini</h6>
                <?php if ($labOrders === []): ?>
                    <div class="kl-empty-state border rounded">
                        <i class="bi bi-droplet"></i>
                        <div class="fw-semibold">Belum ada order laboratorium</div>
                    </div>
                <?php else: ?>
                    <?php foreach ($labOrders as $lo): ?>
                        <div class="p-3 rounded border bg-white mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bold tabular-nums text-teal"><?= esc($lo['order_no']) ?></span>
                                <span class="badge <?= $lo['status'] === 'completed' ? 'badge-emerald' : 'badge-amber' ?>">
                                    <?= strtoupper(esc($lo['status'])) ?>
                                </span>
                            </div>
                            <table class="table table-sm small mb-0">
                                <thead>
                                    <tr>
                                        <th>Pemeriksaan</th>
                                        <th>Hasil</th>
                                        <th>Rujukan</th>
                                        <th>Flag</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($lo['items'] as $li): ?>
                                        <tr>
                                            <td class="fw-semibold"><?= esc($li['test_name']) ?></td>
                                            <td class="tabular-nums fw-bold"><?= esc($li['result_value'] ?: 'Menunggu') ?> <?= esc($li['unit'] ?: '') ?></td>
                                            <td class="text-muted"><?= esc($li['reference_range'] ?: '-') ?></td>
                                            <td>
                                                <?php if ($li['flag'] === 'kritis' || $li['flag'] === 'tinggi' || $li['flag'] === 'rendah'): ?>
                                                    <span class="badge badge-rose"><?= strtoupper(esc($li['flag'])) ?></span>
                                                <?php elseif ($li['flag'] === 'normal'): ?>
                                                    <span class="badge badge-emerald">NORMAL</span>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- TAB 5: SURAT MEDIS & INFORMED CONSENT                                 -->
    <!-- ===================================================================== -->
    <div class="tab-pane fade kl-card-body" id="tabLetters">
        <div class="row g-4">
            <div class="col-lg-5">
                <h6 class="fw-bold text-teal border-bottom pb-2 mb-3"><i class="bi bi-file-earmark-plus me-1"></i>Buat Surat Keterangan / Rujukan / Consent</h6>
                <form id="formClinicLetter">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Jenis Dokumen <span class="text-danger">*</span></label>
                        <select name="letter_type" id="letterTypeSelect" class="form-select form-select-sm" required>
                            <option value="sakit">Surat Keterangan Sakit</option>
                            <option value="sehat">Surat Keterangan Sehat</option>
                            <option value="rujukan">Surat Rujukan Pasien (FKTP / Spesialis)</option>
                            <option value="informed_consent">Informed Consent Tindakan Medis</option>
                        </select>
                    </div>

                    <div id="letterFieldsSakit" class="js-letter-fields row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Lama Istirahat (Hari)</label>
                            <input type="number" name="rest_days" class="form-control form-control-sm" value="2" min="1" max="30">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Mulai Tanggal</label>
                            <input type="date" name="start_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>">
                        </div>
                    </div>

                    <div id="letterFieldsSehat" class="js-letter-fields row g-2 mb-2 d-none">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Tekanan Darah</label>
                            <input type="text" name="bp" class="form-control form-control-sm" value="<?= ($assessment['bp_systolic'] ?? '') ? esc($assessment['bp_systolic'] . '/' . $assessment['bp_diastolic'] . ' mmHg') : '120/80 mmHg' ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">BB / TB</label>
                            <input type="text" name="weight_height" class="form-control form-control-sm" value="<?= ($assessment['weight_kg'] ?? '') ? esc($assessment['weight_kg'] . ' kg / ' . $assessment['height_cm'] . ' cm') : '-' ?>">
                        </div>
                        <div class="col-5">
                            <label class="form-label small fw-semibold">Buta Warna</label>
                            <select name="color_blind" class="form-select form-select-sm">
                                <option value="Tidak">Tidak Buta Warna</option>
                                <option value="Parsial">Parsial</option>
                                <option value="Total">Total</option>
                            </select>
                        </div>
                        <div class="col-7">
                            <label class="form-label small fw-semibold">Keperluan Surat</label>
                            <input type="text" name="purpose" class="form-control form-control-sm" placeholder="Melamar Kerja / Pendidikan / SIM">
                        </div>
                    </div>

                    <div id="letterFieldsRujukan" class="js-letter-fields row g-2 mb-2 d-none">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">RS / Faskes Tujuan</label>
                            <input type="text" name="referral_to" class="form-control form-control-sm" placeholder="RSUD / RS Rujukan">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Poli Tujuan</label>
                            <input type="text" name="referral_poli" class="form-control form-control-sm" placeholder="Poli Penyakit Dalam / Bedah">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Diagnosa Kerja / ICD-10</label>
                            <input type="text" name="diagnosis" class="form-control form-control-sm" placeholder="Diagnosa sementara & kode ICD-10">
                        </div>
                    </div>

                    <div id="letterFieldsConsent" class="js-letter-fields row g-2 mb-2 d-none">
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Nama Tindakan Medis</label>
                            <input type="text" name="action_name" class="form-control form-control-sm" placeholder="mis: Hecting Luka / Ekstraksi Gigi / Nebulizer">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Penjelasan Risiko &amp; Manfaat</label>
                            <input type="text" name="risk_info" class="form-control form-control-sm" value="Telah dijelaskan tujuan, manfaat, risiko, dan alternatif tindakan kepada pasien/wali.">
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Keputusan</label>
                            <select name="consent_decision" class="form-select form-select-sm">
                                <option value="SETUJU DILAKUKAN TINDAKAN">SETUJU</option>
                                <option value="MENOLAK TINDAKAN">MENOLAK</option>
                            </select>
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Nama Penandatangan</label>
                            <input type="text" name="signer_name" class="form-control form-control-sm" value="<?= esc($visit['patient_name']) ?>">
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Hubungan</label>
                            <input type="text" name="signer_relation" class="form-control form-control-sm" value="Pasien Sendiri">
                        </div>
                        <div class="col-12 mt-2">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label small fw-semibold mb-0"><i class="bi bi-pen text-teal me-1"></i>Tanda Tangan Digital Pasien / Wali</label>
                                <button type="button" class="btn btn-light btn-sm border py-0 px-2" id="btnClearSig" style="font-size:0.74rem;">Hapus TTD</button>
                            </div>
                            <canvas id="consentSigPad" width="380" height="125" role="img" aria-label="Area tanda tangan digital pasien atau wali" style="width:100%;height:125px;border:1.5px dashed #94a3b8;border-radius:10px;background:#f8fafc;touch-action:none;cursor:crosshair;"></canvas>
                            <input type="hidden" name="signature_data" id="consentSigInput">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Catatan / Keterangan Tambahan</label>
                        <textarea name="notes" class="form-control form-control-sm" rows="2" placeholder="Opsional..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-teal btn-sm w-100" id="btnSaveLetter">
                        <i class="bi bi-check2-circle me-1"></i>Terbitkan Surat / Dokumen Medis
                    </button>
                </form>
            </div>

            <div class="col-lg-7">
                <h6 class="fw-bold text-teal border-bottom pb-2 mb-3"><i class="bi bi-archive me-1"></i>Daftar Surat &amp; Consent Kunjungan Ini</h6>
                <?php if (($letters ?? []) === []): ?>
                    <div class="kl-empty-state py-4">
                        <i class="bi bi-envelope-open"></i>
                        <div class="fw-semibold">Belum ada surat medis diterbitkan</div>
                    </div>
                <?php else: ?>
                    <?php
                    $lLabels = ['sakit' => 'Surat Sakit', 'sehat' => 'Surat Sehat', 'rujukan' => 'Surat Rujukan', 'informed_consent' => 'Informed Consent'];
                    ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($letters as $lt): ?>
                            <div class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="badge badge-teal me-1"><?= esc($lLabels[$lt['letter_type']] ?? $lt['letter_type']) ?></span>
                                    <strong class="tabular-nums small"><?= esc($lt['letter_no']) ?></strong>
                                    <div class="text-muted small"><?= format_tgl_indo($lt['letter_date']) ?> &bull; <?= esc($lt['doctor_name']) ?></div>
                                </div>
                                <button type="button" class="btn btn-outline-teal btn-sm js-open-rme-print"
                                    data-title="<?= esc(($lLabels[$lt['letter_type']] ?? 'Surat') . ' — ' . $lt['letter_no']) ?>"
                                    data-url="<?= base_url('rme/letter/' . (int) $lt['id'] . '/print?embed=1') ?>">
                                    <i class="bi bi-printer me-1"></i>Preview &amp; Cetak
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- TAB 6: GALERI FOTO KLINIS & RADIOLOGI (RONTGEN)                       -->
    <!-- ===================================================================== -->
    <div class="tab-pane fade kl-card-body" id="tabMedia">
        <div class="row g-4">
            <div class="col-lg-4">
                <h6 class="fw-bold text-teal border-bottom pb-2 mb-3">
                    <i class="bi bi-cloud-arrow-up me-1"></i>Unggah Foto Klinis / Rontgen
                </h6>
                <form id="formRmeMedia" enctype="multipart/form-data">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Kategori Berkas <span class="text-danger">*</span></label>
                        <select name="category" class="form-select form-select-sm" required>
                            <option value="before">Foto Sebelum Perawatan (Before)</option>
                            <option value="after">Foto Sesudah Perawatan (After)</option>
                            <option value="panoramic">Rontgen Panoramic</option>
                            <option value="periapical">Rontgen Periapical</option>
                            <option value="penunjang">Hasil Penunjang / USG Lainnya</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Judul / Nama Foto <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control form-control-sm" placeholder="Misal: Foto Gigi 16 Sebelum Tambal" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Pilih File / Paste <kbd>Ctrl+V</kbd> (JPG, PNG, WEBP, PDF &bull; Maks 8 MB) <span class="text-danger">*</span></label>
                        <div class="js-media-dropzone border border-2 border-dashed rounded-3 p-2 text-center bg-light mb-2" style="border-color:#94a3b8 !important;cursor:pointer;transition:all .15s;">
                            <div class="small text-muted"><i class="bi bi-clipboard-plus text-teal me-1"></i>Seret file ke sini atau tekan <strong>Ctrl+V</strong> untuk tempel foto ronsen</div>
                            <div class="js-media-preview d-none mt-2"></div>
                        </div>
                        <input type="file" name="media_file" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp,.pdf" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Catatan Klinis</label>
                        <textarea name="notes" class="form-control form-control-sm" rows="2" placeholder="Keterangan posisi gigi, hasil bacaan rontgen, dll."></textarea>
                    </div>
                    <button type="submit" class="btn btn-teal btn-sm w-100" id="btnUploadMedia">
                        <i class="bi bi-upload me-1"></i>Unggah ke Galeri Pasien
                    </button>
                </form>
            </div>

            <div class="col-lg-8">
                <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-images text-teal me-1"></i>Galeri Foto &amp; Radiologi Pasien</h6>
                    <span class="badge badge-teal tabular-nums"><?= count($mediaList ?? []) ?> Berkas</span>
                </div>

                <?php if (empty($mediaList)): ?>
                    <div class="kl-empty-state">
                        <i class="bi bi-camera"></i>
                        <div class="fw-semibold">Belum ada foto klinis atau hasil rontgen</div>
                        <small>Unggah foto Before/After atau hasil rontgen gigi di formulir sebelah kiri.</small>
                    </div>
                <?php else: ?>
                    <?php
                    $catLabels = [
                        'before'     => ['Before', 'badge-amber'],
                        'after'      => ['After', 'badge-emerald'],
                        'panoramic'  => ['Panoramic', 'badge-teal'],
                        'periapical' => ['Periapical', 'badge-teal'],
                        'penunjang'  => ['Penunjang', 'bg-light text-dark border'],
                    ];
                    ?>
                    <div class="row g-3">
                        <?php foreach ($mediaList as $m): ?>
                            <?php
                            [$catLabel, $catClass] = $catLabels[$m['category']] ?? ['Penunjang', 'bg-light text-dark border'];
                            $isPdf    = str_contains((string) $m['mime_type'], 'pdf');
                            $mediaUrl = base_url('rme/media/' . (int) $m['id']);
                            ?>
                            <div class="col-sm-6 col-md-4">
                                <div class="border rounded-3 overflow-hidden bg-white h-100 d-flex flex-column shadow-sm">
                                    <div class="bg-light d-flex align-items-center justify-content-center position-relative" style="height:155px;cursor:pointer;"
                                         onclick="<?= $isPdf ? "window.open('" . esc($mediaUrl) . "', '_blank')" : "openMediaPreview('" . esc($mediaUrl) . "', '" . esc($m['title'], 'js') . "')" ?>">
                                        <?php if ($isPdf): ?>
                                            <div class="text-center text-danger">
                                                <i class="bi bi-file-earmark-pdf fs-1"></i>
                                                <div class="small fw-semibold">Dokumen PDF</div>
                                            </div>
                                        <?php else: ?>
                                            <img src="<?= esc($mediaUrl) ?>" alt="<?= esc($m['title']) ?>" style="width:100%;height:100%;object-fit:cover;">
                                        <?php endif; ?>
                                        <span class="badge <?= $catClass ?> position-absolute top-0 start-0 m-2"><?= esc($catLabel) ?></span>
                                    </div>
                                    <div class="p-2 flex-grow-1 d-flex flex-column justify-content-between">
                                        <div>
                                            <div class="fw-semibold small text-dark text-truncate" title="<?= esc($m['title']) ?>"><?= esc($m['title']) ?></div>
                                            <div class="text-muted" style="font-size:0.72rem;">
                                                <?= ! empty($m['visit_date']) ? format_tgl_indo($m['visit_date']) : '-' ?>
                                                <?php if (! empty($m['notes'])): ?>
                                                    &bull; <?= esc($m['notes']) ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top">
                                            <a href="<?= esc($mediaUrl) ?>" target="_blank" class="btn btn-light btn-sm border py-0 px-2" style="font-size:0.74rem;">
                                                <i class="bi bi-arrows-fullscreen me-1"></i>Buka
                                            </a>
                                            <button type="button" class="btn btn-light btn-sm border text-danger py-0 px-2 js-delete-media" data-id="<?= (int) $m['id'] ?>" style="font-size:0.74rem;">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- MODAL RIWAYAT KUNJUNGAN PASIEN -->
<div class="modal fade" id="modalHistory" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-clock-history text-teal me-2"></i>Riwayat Kunjungan: <?= esc($visit['patient_name']) ?></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <?php if ($historyVisits === []): ?>
                    <div class="kl-empty-state">
                        <i class="bi bi-journal-x"></i>
                        <div class="fw-semibold">Belum ada riwayat kunjungan sebelumnya</div>
                    </div>
                <?php else: ?>
                    <?php foreach ($historyVisits as $hv): ?>
                        <div class="p-3 rounded border mb-3 bg-light">
                            <div class="d-flex flex-wrap justify-content-between align-items-center mb-1 gap-1">
                                <div>
                                    <?php if ($hv['visit_type'] === 'igd'): ?>
                                        <span class="badge bg-danger me-1">IGD</span>
                                        <?= triage_badge($hv['triage_level']) ?>
                                    <?php else: ?>
                                        <span class="badge badge-teal me-1">RAWAT JALAN</span>
                                    <?php endif; ?>
                                    <span class="fw-bold text-teal"><?= format_tgl_indo($hv['visit_datetime'], true) ?> — <?= esc($hv['poly_name']) ?></span>
                                </div>
                                <span class="small text-muted"><?= esc($hv['doctor_name']) ?></span>
                            </div>
                            <div class="small mb-2">
                                <div><strong>Keluhan:</strong> <?= esc($hv['assess_complaint'] ?? $hv['chief_complaint'] ?? '-') ?></div>
                                <?php if (! empty($hv['history_present_illness'])): ?>
                                    <div><strong>RPS:</strong> <?= esc($hv['history_present_illness']) ?></div>
                                <?php endif; ?>
                                <?php if (! empty($hv['history_past_illness'])): ?>
                                    <div><strong>RPD:</strong> <?= esc($hv['history_past_illness']) ?></div>
                                <?php endif; ?>
                                <?php if (! empty($hv['bp_systolic']) || ! empty($hv['temperature'])): ?>
                                    <div class="tabular-nums">
                                        <strong>TTV:</strong>
                                        TD <?= esc($hv['bp_systolic'] ?: '-') ?>/<?= esc($hv['bp_diastolic'] ?: '-') ?> mmHg,
                                        Nadi <?= esc($hv['heart_rate'] ?: '-') ?>,
                                        Suhu <?= esc($hv['temperature'] ?: '-') ?>°C,
                                        RR <?= esc($hv['respiratory_rate'] ?: '-') ?>,
                                        SpO2 <?= esc($hv['spo2'] ?: '-') ?>%
                                    </div>
                                <?php endif; ?>
                                <?php if (! empty($hv['physical_exam'])): ?>
                                    <div><strong>Fisik:</strong> <?= esc($hv['physical_exam']) ?></div>
                                <?php endif; ?>
                            </div>
                            <?php foreach ($hv['cppts'] as $hcp): ?>
                                <div class="p-2 bg-white rounded border small mb-1">
                                    <strong>SOAP:</strong> <?= esc($hcp['assessment_text']) ?> | <strong>Plan:</strong> <?= esc($hcp['plan_text']) ?>
                                </div>
                            <?php endforeach; ?>
                            <?php if ($hv['labs'] !== []): ?>
                                <div class="small mt-1">
                                    <strong>Lab:</strong>
                                    <?php foreach ($hv['labs'] as $hl): ?>
                                        <span class="badge bg-white text-dark border me-1"><?= esc($hl['test_name']) ?>: <?= esc($hl['result_value'] ?: '-') ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- TAB 5: SURAT MEDIS & INFORMED CONSENT                                 -->
    <!-- ===================================================================== -->
    <div class="tab-pane fade kl-card-body" id="tabLetters">
        <div class="row g-4">
            <div class="col-lg-5">
                <h6 class="fw-bold text-teal border-bottom pb-2 mb-3"><i class="bi bi-file-earmark-plus me-1"></i>Buat Surat Keterangan / Rujukan / Consent</h6>
                <form id="formClinicLetter">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Jenis Dokumen <span class="text-danger">*</span></label>
                        <select name="letter_type" id="letterTypeSelect" class="form-select form-select-sm" required>
                            <option value="sakit">Surat Keterangan Sakit</option>
                            <option value="sehat">Surat Keterangan Sehat</option>
                            <option value="rujukan">Surat Rujukan Pasien (FKTP / Spesialis)</option>
                            <option value="informed_consent">Informed Consent Tindakan Medis</option>
                        </select>
                    </div>

                    <div id="letterFieldsSakit" class="js-letter-fields row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Lama Istirahat (Hari)</label>
                            <input type="number" name="rest_days" class="form-control form-control-sm" value="2" min="1" max="30">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Mulai Tanggal</label>
                            <input type="date" name="start_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>">
                        </div>
                    </div>

                    <div id="letterFieldsSehat" class="js-letter-fields row g-2 mb-2 d-none">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Tekanan Darah</label>
                            <input type="text" name="bp" class="form-control form-control-sm" value="<?= ($assessment['bp_systolic'] ?? '') ? esc($assessment['bp_systolic'] . '/' . $assessment['bp_diastolic'] . ' mmHg') : '120/80 mmHg' ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">BB / TB</label>
                            <input type="text" name="weight_height" class="form-control form-control-sm" value="<?= ($assessment['weight_kg'] ?? '') ? esc($assessment['weight_kg'] . ' kg / ' . $assessment['height_cm'] . ' cm') : '-' ?>">
                        </div>
                        <div class="col-5">
                            <label class="form-label small fw-semibold">Buta Warna</label>
                            <select name="color_blind" class="form-select form-select-sm">
                                <option value="Tidak">Tidak Buta Warna</option>
                                <option value="Parsial">Parsial</option>
                                <option value="Total">Total</option>
                            </select>
                        </div>
                        <div class="col-7">
                            <label class="form-label small fw-semibold">Keperluan Surat</label>
                            <input type="text" name="purpose" class="form-control form-control-sm" placeholder="Melamar Kerja / Pendidikan / SIM">
                        </div>
                    </div>

                    <div id="letterFieldsRujukan" class="js-letter-fields row g-2 mb-2 d-none">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">RS / Faskes Tujuan</label>
                            <input type="text" name="referral_to" class="form-control form-control-sm" placeholder="RSUD / RS Rujukan">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Poli Tujuan</label>
                            <input type="text" name="referral_poli" class="form-control form-control-sm" placeholder="Poli Penyakit Dalam / Bedah">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Diagnosa Kerja / ICD-10</label>
                            <input type="text" name="diagnosis" class="form-control form-control-sm" placeholder="Diagnosa sementara & kode ICD-10">
                        </div>
                    </div>

                    <div id="letterFieldsConsent" class="js-letter-fields row g-2 mb-2 d-none">
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Nama Tindakan Medis</label>
                            <input type="text" name="action_name" class="form-control form-control-sm" placeholder="mis: Hecting Luka / Ekstraksi Gigi / Nebulizer">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Penjelasan Risiko &amp; Manfaat</label>
                            <input type="text" name="risk_info" class="form-control form-control-sm" value="Telah dijelaskan tujuan, manfaat, risiko, dan alternatif tindakan kepada pasien/wali.">
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Keputusan</label>
                            <select name="consent_decision" class="form-select form-select-sm">
                                <option value="SETUJU DILAKUKAN TINDAKAN">SETUJU</option>
                                <option value="MENOLAK TINDAKAN">MENOLAK</option>
                            </select>
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Nama Penandatangan</label>
                            <input type="text" name="signer_name" class="form-control form-control-sm" value="<?= esc($visit['patient_name']) ?>">
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Hubungan</label>
                            <input type="text" name="signer_relation" class="form-control form-control-sm" value="Pasien Sendiri">
                        </div>
                        <div class="col-12 mt-2">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label small fw-semibold mb-0"><i class="bi bi-pen text-teal me-1"></i>Tanda Tangan Digital Pasien / Wali</label>
                                <button type="button" class="btn btn-light btn-sm border py-0 px-2" id="btnClearSig" style="font-size:0.74rem;">Hapus TTD</button>
                            </div>
                            <canvas id="consentSigPad" width="380" height="125" role="img" aria-label="Area tanda tangan digital pasien atau wali" style="width:100%;height:125px;border:1.5px dashed #94a3b8;border-radius:10px;background:#f8fafc;touch-action:none;cursor:crosshair;"></canvas>
                            <input type="hidden" name="signature_data" id="consentSigInput">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Catatan / Keterangan Tambahan</label>
                        <textarea name="notes" class="form-control form-control-sm" rows="2" placeholder="Opsional..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-teal btn-sm w-100" id="btnSaveLetter">
                        <i class="bi bi-check2-circle me-1"></i>Terbitkan Surat / Dokumen Medis
                    </button>
                </form>
            </div>

            <div class="col-lg-7">
                <h6 class="fw-bold text-teal border-bottom pb-2 mb-3"><i class="bi bi-archive me-1"></i>Daftar Surat &amp; Consent Kunjungan Ini</h6>
                <?php if (($letters ?? []) === []): ?>
                    <div class="kl-empty-state py-4">
                        <i class="bi bi-envelope-open"></i>
                        <div class="fw-semibold">Belum ada surat medis diterbitkan</div>
                    </div>
                <?php else: ?>
                    <?php
                    $lLabels = ['sakit' => 'Surat Sakit', 'sehat' => 'Surat Sehat', 'rujukan' => 'Surat Rujukan', 'informed_consent' => 'Informed Consent'];
                    ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($letters as $lt): ?>
                            <div class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="badge badge-teal me-1"><?= esc($lLabels[$lt['letter_type']] ?? $lt['letter_type']) ?></span>
                                    <strong class="tabular-nums small"><?= esc($lt['letter_no']) ?></strong>
                                    <div class="text-muted small"><?= format_tgl_indo($lt['letter_date']) ?> &bull; <?= esc($lt['doctor_name']) ?></div>
                                </div>
                                <button type="button" class="btn btn-outline-teal btn-sm js-open-rme-print"
                                    data-title="<?= esc(($lLabels[$lt['letter_type']] ?? 'Surat') . ' — ' . $lt['letter_no']) ?>"
                                    data-url="<?= base_url('rme/letter/' . (int) $lt['id'] . '/print?embed=1') ?>">
                                    <i class="bi bi-printer me-1"></i>Preview &amp; Cetak
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- TAB 6: GALERI FOTO KLINIS & RADIOLOGI (RONTGEN)                       -->
    <!-- ===================================================================== -->
    <div class="tab-pane fade kl-card-body" id="tabMedia">
        <div class="row g-4">
            <div class="col-lg-4">
                <h6 class="fw-bold text-teal border-bottom pb-2 mb-3">
                    <i class="bi bi-cloud-arrow-up me-1"></i>Unggah Foto Klinis / Rontgen
                </h6>
                <form id="formRmeMedia" enctype="multipart/form-data">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Kategori Berkas <span class="text-danger">*</span></label>
                        <select name="category" class="form-select form-select-sm" required>
                            <option value="before">Foto Sebelum Perawatan (Before)</option>
                            <option value="after">Foto Sesudah Perawatan (After)</option>
                            <option value="panoramic">Rontgen Panoramic</option>
                            <option value="periapical">Rontgen Periapical</option>
                            <option value="penunjang">Hasil Penunjang / USG Lainnya</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Judul / Nama Foto <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control form-control-sm" placeholder="Misal: Foto Gigi 16 Sebelum Tambal" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Pilih File / Paste <kbd>Ctrl+V</kbd> (JPG, PNG, WEBP, PDF &bull; Maks 8 MB) <span class="text-danger">*</span></label>
                        <div class="js-media-dropzone border border-2 border-dashed rounded-3 p-2 text-center bg-light mb-2" style="border-color:#94a3b8 !important;cursor:pointer;transition:all .15s;">
                            <div class="small text-muted"><i class="bi bi-clipboard-plus text-teal me-1"></i>Seret file ke sini atau tekan <strong>Ctrl+V</strong> untuk tempel foto ronsen</div>
                            <div class="js-media-preview d-none mt-2"></div>
                        </div>
                        <input type="file" name="media_file" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp,.pdf" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Catatan Klinis</label>
                        <textarea name="notes" class="form-control form-control-sm" rows="2" placeholder="Keterangan posisi gigi, hasil bacaan rontgen, dll."></textarea>
                    </div>
                    <button type="submit" class="btn btn-teal btn-sm w-100" id="btnUploadMedia">
                        <i class="bi bi-upload me-1"></i>Unggah ke Galeri Pasien
                    </button>
                </form>
            </div>

            <div class="col-lg-8">
                <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-images text-teal me-1"></i>Galeri Foto &amp; Radiologi Pasien</h6>
                    <span class="badge badge-teal tabular-nums"><?= count($mediaList ?? []) ?> Berkas</span>
                </div>

                <?php if (empty($mediaList)): ?>
                    <div class="kl-empty-state">
                        <i class="bi bi-camera"></i>
                        <div class="fw-semibold">Belum ada foto klinis atau hasil rontgen</div>
                        <small>Unggah foto Before/After atau hasil rontgen gigi di formulir sebelah kiri.</small>
                    </div>
                <?php else: ?>
                    <?php
                    $catLabels = [
                        'before'     => ['Before', 'badge-amber'],
                        'after'      => ['After', 'badge-emerald'],
                        'panoramic'  => ['Panoramic', 'badge-teal'],
                        'periapical' => ['Periapical', 'badge-teal'],
                        'penunjang'  => ['Penunjang', 'bg-light text-dark border'],
                    ];
                    ?>
                    <div class="row g-3">
                        <?php foreach ($mediaList as $m): ?>
                            <?php
                            [$catLabel, $catClass] = $catLabels[$m['category']] ?? ['Penunjang', 'bg-light text-dark border'];
                            $isPdf    = str_contains((string) $m['mime_type'], 'pdf');
                            $mediaUrl = base_url('rme/media/' . (int) $m['id']);
                            ?>
                            <div class="col-sm-6 col-md-4">
                                <div class="border rounded-3 overflow-hidden bg-white h-100 d-flex flex-column shadow-sm">
                                    <div class="bg-light d-flex align-items-center justify-content-center position-relative" style="height:155px;cursor:pointer;"
                                         onclick="<?= $isPdf ? "window.open('" . esc($mediaUrl) . "', '_blank')" : "openMediaPreview('" . esc($mediaUrl) . "', '" . esc($m['title'], 'js') . "')" ?>">
                                        <?php if ($isPdf): ?>
                                            <div class="text-center text-danger">
                                                <i class="bi bi-file-earmark-pdf fs-1"></i>
                                                <div class="small fw-semibold">Dokumen PDF</div>
                                            </div>
                                        <?php else: ?>
                                            <img src="<?= esc($mediaUrl) ?>" alt="<?= esc($m['title']) ?>" style="width:100%;height:100%;object-fit:cover;">
                                        <?php endif; ?>
                                        <span class="badge <?= $catClass ?> position-absolute top-0 start-0 m-2"><?= esc($catLabel) ?></span>
                                    </div>
                                    <div class="p-2 flex-grow-1 d-flex flex-column justify-content-between">
                                        <div>
                                            <div class="fw-semibold small text-dark text-truncate" title="<?= esc($m['title']) ?>"><?= esc($m['title']) ?></div>
                                            <div class="text-muted" style="font-size:0.72rem;">
                                                <?= ! empty($m['visit_date']) ? format_tgl_indo($m['visit_date']) : '-' ?>
                                                <?php if (! empty($m['notes'])): ?>
                                                    &bull; <?= esc($m['notes']) ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top">
                                            <a href="<?= esc($mediaUrl) ?>" target="_blank" class="btn btn-light btn-sm border py-0 px-2" style="font-size:0.74rem;">
                                                <i class="bi bi-arrows-fullscreen me-1"></i>Buka
                                            </a>
                                            <button type="button" class="btn btn-light btn-sm border text-danger py-0 px-2 js-delete-media" data-id="<?= (int) $m['id'] ?>" style="font-size:0.74rem;">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- MODAL ADDENDUM / REVISI TERLOG -->
<div class="modal fade" id="modalAddendum" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="formAddendum" class="modal-content">
            <input type="hidden" name="target_table" id="ad_target_table">
            <input type="hidden" name="target_id" id="ad_target_id">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-journal-plus text-teal me-2"></i>Addendum Terlog: <span id="adTitle"></span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info py-2 small">
                    Catatan asli berstatus FINAL tidak diubah/dihapus. Addendum ini akan tersimpan permanen beserta identitas &amp; timestamp Anda.
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Alasan Perubahan / Klarifikasi <span class="text-danger">*</span></label>
                    <input type="text" name="reason" id="ad_reason" class="form-control" required placeholder="Contoh: Koreksi hasil anamnesis / tambahan diagnosa sekunder">
                </div>
                <div>
                    <label class="form-label small fw-semibold">Isi Catatan Addendum <span class="text-danger">*</span></label>
                    <textarea name="addendum_note" id="ad_note" class="form-control" rows="4" required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal" id="btnSaveAddendum"><i class="bi bi-save me-1"></i>Simpan Addendum</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL PREVIEW HASIL USG / LAMPIRAN RME -->
<div class="modal fade" id="modalUsgPreview" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-image text-teal me-2"></i><span id="usgPreviewTitle">Lampiran USG</span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center bg-light" id="usgPreviewBody"></div>
            <div class="modal-footer">
                <a href="#" id="usgPreviewOpenTab" target="_blank" class="btn btn-outline-teal btn-sm">
                    <i class="bi bi-box-arrow-up-right me-1"></i>Buka Ukuran Penuh
                </a>
                <button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL PREVIEW & CETAK DOKUMEN RME (RESUME / SURAT) -->
<div class="modal fade" id="modalRmePrint" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-printer text-teal me-2"></i><span id="rmePrintTitle">Preview Dokumen</span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-2 bg-light">
                <iframe id="rmePrintFrame" style="width:100%;height:580px;border:0;border-radius:8px;background:#fff;"></iframe>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-teal" id="btnPrintRmeFrame"><i class="bi bi-printer me-1"></i>Cetak Dokumen</button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const VISIT_ID = <?= (int) $visit['id'] ?>;
const SERVICES_CATALOG = <?= json_encode($services) ?>;
const MEDICINES_CATALOG = <?= json_encode($medicines) ?>;

// Soft sliding indicator for RME tabs + persist active tab per visit
$(function () {
    const $tabs = $('#rmeTabs');
    if ($tabs.length) {
        const $indicator = $('<span class="kl-rme-tab-indicator"></span>');
        $tabs.prepend($indicator).addClass('has-indicator');

        function moveTabIndicator($btn, instant) {
            if (!$btn || !$btn.length) return;
            const el = $btn[0];
            const tabsEl = $tabs[0];
            const btnRect = el.getBoundingClientRect();
            const tabsRect = tabsEl.getBoundingClientRect();
            const left = btnRect.left - tabsRect.left - tabsEl.clientLeft;
            const top  = btnRect.top  - tabsRect.top  - tabsEl.clientTop;

            if (instant) $indicator.css('transition', 'none');
            $indicator.css({
                width: btnRect.width + 'px',
                height: btnRect.height + 'px',
                transform: `translate3d(${left}px, ${top}px, 0)`
            });
            if (instant) {
                $indicator[0].offsetHeight;
                $indicator.css('transition', '');
            }
        }

        const storageKey = 'rme_active_tab_' + VISIT_ID;

        $tabs.on('show.bs.tab', '.nav-link', function (e) {
            const $target = $(e.target);
            moveTabIndicator($target, false);
            sessionStorage.setItem(storageKey, $target.data('bs-target'));
        });

        $tabs.on('shown.bs.tab', '.nav-link', function (e) {
            moveTabIndicator($(e.target), false);
        });

        const savedTarget = sessionStorage.getItem(storageKey);
        const $savedBtn = savedTarget ? $tabs.find(`.nav-link[data-bs-target="${savedTarget}"]`) : $();
        if ($savedBtn.length) {
            bootstrap.Tab.getOrCreateInstance($savedBtn[0]).show();
            requestAnimationFrame(() => moveTabIndicator($savedBtn, true));
        } else {
            moveTabIndicator($tabs.find('.nav-link.active').first(), true);
        }

        $(window).on('resize', function () {
            moveTabIndicator($tabs.find('.nav-link.active').first(), true);
        });
        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(() => moveTabIndicator($tabs.find('.nav-link.active').first(), true));
        }
    }
});

// Auto BMI
function calcBmi() {
    const w = parseFloat($('#assessWeight').val());
    const h = parseFloat($('#assessHeight').val());
    if (w > 0 && h > 0) {
        const hm = h / 100;
        $('#assessBmi').val((w / (hm * hm)).toFixed(2));
    }
}
$('#assessWeight, #assessHeight').on('input', calcBmi);

// Copy assessment data (Keluhan, RPS, RPD, Keluarga, Alergi, Obat, TTV, Fisik) from previous assessment
$(document).on('click', '.js-copy-prev-assess', function () {
    const a = $(this).data('assess');
    if (!a || typeof a !== 'object') return;

    const cleanVal = (v) => {
        if (v === null || v === undefined) return '';
        const s = String(v).trim();
        return (s === '' || s === '-') ? '' : s;
    };

    const fieldMap = [
        ['textarea[name="chief_complaint"]', a.assess_complaint],
        ['textarea[name="history_present_illness"]', a.history_present_illness],
        ['input[name="history_past_illness"]', a.history_past_illness],
        ['input[name="family_history"]', a.family_history],
        ['input[name="allergy_history"]', a.allergy_history],
        ['input[name="medication_history"]', a.medication_history],
        ['input[name="bp_systolic"]', a.bp_systolic],
        ['input[name="bp_diastolic"]', a.bp_diastolic],
        ['input[name="heart_rate"]', a.heart_rate],
        ['input[name="temperature"]', a.temperature],
        ['input[name="respiratory_rate"]', a.respiratory_rate],
        ['input[name="spo2"]', a.spo2],
        ['input[name="weight_kg"]', a.weight_kg],
        ['input[name="height_cm"]', a.height_cm],
        ['textarea[name="physical_exam"]', a.physical_exam]
    ];

    let copiedCount = 0;
    fieldMap.forEach(([selector, rawVal]) => {
        const val = cleanVal(rawVal);
        if (val !== '') {
            const $el = $('#formAssessment').find(selector);
            $el.val(val).addClass('border-success bg-emerald-soft');
            setTimeout(() => $el.removeClass('border-success bg-emerald-soft'), 1400);
            copiedCount++;
        }
    });

    calcBmi();
    if (copiedCount === 0) {
        KlinikUI.toastError('Catatan assessment tersebut belum memiliki isi klinis untuk disalin.');
    } else {
        KlinikUI.toastSuccess(copiedCount + ' kolom data assessment berhasil disalin ke form.');
    }
});

// Filter & search previous assessments
let prevAssessType = 'all';
function filterPrevAssess() {
    const q = ($('#prevAssessSearch').val() || '').toLowerCase().trim();
    let visible = 0;
    $('.js-prev-assess-item').each(function () {
        const matchType = (prevAssessType === 'all') || ($(this).data('type') === prevAssessType);
        const matchText = !q || String($(this).data('search') || '').includes(q);
        const show = matchType && matchText;
        $(this).toggleClass('d-none', !show);
        if (show) visible++;
    });
    $('#prevAssessEmpty').toggleClass('d-none', visible > 0);
}
$(document).on('click', '.js-prev-assess-filter', function () {
    $('.js-prev-assess-filter').removeClass('btn-teal active').addClass('btn-light border');
    $(this).removeClass('btn-light border').addClass('btn-teal active');
    prevAssessType = $(this).data('type');
    filterPrevAssess();
});
$('#prevAssessSearch').on('input', filterPrevAssess);

// Save Assessment (supports FormData for USG/specialist file uploads)
$('.js-save-assessment').on('click', function () {
    const mode = $(this).data('mode');
    const $btn = $(this);
    const submitFn = () => {
        KlinikUI.setBtnLoading($btn, true, 'Menyimpan...');
        const formData = new FormData($('#formAssessment')[0]);
        formData.append('action_mode', mode);
        $.ajax({
            url: '<?= base_url('rme/visit/' . (int) $visit['id'] . '/assessment') ?>',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false
        })
            .done(res => {
                KlinikUI.toastSuccess(res.message);
                setTimeout(() => location.reload(), 700);
            })
            .fail(xhr => KlinikUI.toastError(xhr.responseJSON?.message || 'Gagal menyimpan assessment.'))
            .always(() => KlinikUI.setBtnLoading($btn, false));
    };

    if (mode === 'final') {
        KlinikUI.confirm({
            title: 'Finalisasi & Kunci Assessment?',
            text: 'Setelah difinalisasi, Assessment tidak dapat diedit/dihapus lagi dan revisi hanya melalui Addendum.',
            confirmButtonText: 'Ya, Finalisasi & Kunci'
        }).then(r => { if (r.isConfirmed) submitFn(); });
    } else {
        submitFn();
    }
});

// CPPT: Dynamic ICD-10 Rows
function addDiagRow(code = '', name = '', type = 'primer') {
    const idx = Date.now() + Math.floor(Math.random() * 1000);
    const html = `
        <div class="row g-1 align-items-center mb-1 js-diag-row">
            <div class="col-7">
                <select class="form-select form-select-sm js-icd10-select" data-row="${idx}" style="width:100%">
                    ${code ? `<option value="${code}" selected>${code} — ${name}</option>` : ''}
                </select>
                <input type="hidden" name="diag_code[]" class="js-diag-code" value="${code}">
                <input type="hidden" name="diag_name[]" class="js-diag-name" value="${name}">
            </div>
            <div class="col-3">
                <select name="diag_type[]" class="form-select form-select-sm">
                    <option value="primer" ${type === 'primer' ? 'selected' : ''}>Primer</option>
                    <option value="sekunder" ${type === 'sekunder' ? 'selected' : ''}>Sekunder</option>
                </select>
            </div>
            <div class="col-2 text-end">
                <button type="button" class="btn btn-outline-danger btn-sm py-0 js-remove-row"><i class="bi bi-x"></i></button>
            </div>
        </div>
    `;
    const $row = $(html);
    $('#diagRowsContainer').append($row);

    $row.find('.js-icd10-select').select2({
        theme: 'bootstrap-5',
        placeholder: 'Cari kode/nama ICD-10...',
        ajax: {
            url: '<?= base_url('rme/search-icd10') ?>',
            dataType: 'json',
            delay: 200,
            data: p => ({ q: p.term || '' }),
            processResults: d => d
        }
    }).on('select2:select', function (e) {
        $row.find('.js-diag-code').val(e.params.data.id);
        $row.find('.js-diag-name').val(e.params.data.name_id);
    });
}

function addProcRow(serviceId = '', icd9 = '', qty = 1) {
    let opts = '<option value="">-- Pilih Tindakan --</option>';
    SERVICES_CATALOG.forEach(s => {
        opts += `<option value="${s.id}" data-icd9="${s.icd9cm_code || ''}" ${s.id == serviceId ? 'selected' : ''}>${s.name} (${KlinikUI.formatRupiah(s.price)})</option>`;
    });
    const html = `
        <div class="row g-1 align-items-center mb-1 js-proc-row">
            <div class="col-6">
                <select name="proc_service_id[]" class="form-select form-select-sm js-proc-srv">${opts}</select>
            </div>
            <div class="col-3">
                <input type="text" name="proc_icd9[]" class="form-control form-control-sm js-proc-icd9" value="${icd9}" placeholder="ICD-9-CM">
            </div>
            <div class="col-2">
                <input type="number" name="proc_qty[]" class="form-control form-control-sm tabular-nums" value="${qty}" min="1">
            </div>
            <div class="col-1 text-end">
                <button type="button" class="btn btn-outline-danger btn-sm py-0 js-remove-row"><i class="bi bi-x"></i></button>
            </div>
        </div>
    `;
    const $row = $(html);
    $('#procRowsContainer').append($row);
}

$(document).on('change', '.js-proc-srv', function () {
    const icd9 = $(this).find(':selected').data('icd9') || '';
    $(this).closest('.js-proc-row').find('.js-proc-icd9').val(icd9);
});

$(document).on('click', '.js-remove-row', function () {
    $(this).closest('.row, .js-rx-card').remove();
});

$('#btnAddDiag').on('click', () => addDiagRow());
$('#btnAddProc').on('click', () => addProcRow());
addDiagRow(); // initial empty row

// Save CPPT
$('.js-save-cppt').on('click', function () {
    const mode = $(this).data('mode');
    const $btn = $(this);
    const submitFn = () => {
        KlinikUI.setBtnLoading($btn, true, 'Menyimpan...');
        const payload = $('#formCppt').serialize() + '&action_mode=' + mode;
        $.post('<?= base_url('rme/visit/' . (int) $visit['id'] . '/cppt') ?>', payload)
            .done(res => {
                KlinikUI.toastSuccess(res.message);
                setTimeout(() => location.reload(), 700);
            })
            .fail(xhr => KlinikUI.toastError(xhr.responseJSON?.message || 'Gagal menyimpan CPPT.'))
            .always(() => KlinikUI.setBtnLoading($btn, false));
    };

    if (mode === 'final') {
        KlinikUI.confirm({
            title: 'Finalisasi & Kunci CPPT?',
            text: 'CPPT final tidak dapat diubah atau dihapus lagi (revisi hanya via Addendum).',
            confirmButtonText: 'Ya, Finalisasi'
        }).then(r => { if (r.isConfirmed) submitFn(); });
    } else {
        submitFn();
    }
});

// Edit Draft CPPT
$(document).on('click', '.js-edit-cppt', function () {
    const c = $(this).data('cppt');
    $('#cppt_id').val(c.id);
    $('#cppt_s').val(c.subjective);
    $('#cppt_o').val(c.objective);
    $('#cppt_a').val(c.assessment_text);
    $('#cppt_p').val(c.plan_text);
    $('#cppt_instr').val(c.instruction_text || '');
    $('#cpptFormTitle').text('Edit Draft CPPT #' + c.id);
    $('#btnResetCpptForm').removeClass('d-none');

    $('#diagRowsContainer').empty();
    const diags = JSON.parse(c.diagnoses_json || '[]');
    if (diags.length === 0) addDiagRow();
    diags.forEach(d => addDiagRow(d.icd10_code, d.icd10_name, d.type));

    $('#procRowsContainer').empty();
    const procs = JSON.parse(c.procedures_json || '[]');
    procs.forEach(p => addProcRow(p.service_id, p.icd9_code, p.qty));
});

$('#btnResetCpptForm').on('click', function () {
    $('#formCppt')[0].reset();
    $('#cppt_id').val(0);
    $('#cpptFormTitle').html('<i class="bi bi-plus-circle me-1"></i>Tulis CPPT Baru (SOAP)');
    $(this).addClass('d-none');
    $('#diagRowsContainer').empty();
    $('#procRowsContainer').empty();
    addDiagRow();
});

$(document).on('click', '.js-delete-cppt', function () {
    const id = $(this).data('id');
    KlinikUI.confirm({
        title: 'Hapus Draft CPPT?',
        text: 'Tindakan pada draft ini juga akan dihapus dari tagihan.',
        confirmButtonColor: '#e11d48',
        confirmButtonText: 'Ya, Hapus'
    }).then(r => {
        if (r.isConfirmed) {
            $.post('<?= base_url('rme/cppt/delete/') ?>' + id)
                .done(res => { KlinikUI.toastSuccess(res.message); setTimeout(() => location.reload(), 600); })
                .fail(xhr => KlinikUI.toastError(xhr.responseJSON?.message || 'Gagal menghapus CPPT.'));
        }
    });
});

// Addendum Modal
$(document).on('click', '.js-open-addendum', function () {
    $('#ad_target_table').val($(this).data('table'));
    $('#ad_target_id').val($(this).data('id'));
    $('#adTitle').text($(this).data('title'));
    $('#ad_reason').val('');
    $('#ad_note').val('');
    new bootstrap.Modal(document.getElementById('modalAddendum')).show();
});

$('#formAddendum').on('submit', function (e) {
    e.preventDefault();
    const $btn = $('#btnSaveAddendum');
    KlinikUI.setBtnLoading($btn, true, 'Menyimpan...');
    $.post('<?= base_url('rme/visit/' . (int) $visit['id'] . '/addendum') ?>', $(this).serialize())
        .done(res => {
            KlinikUI.toastSuccess(res.message);
            setTimeout(() => location.reload(), 700);
        })
        .fail(xhr => KlinikUI.toastError(xhr.responseJSON?.message || 'Gagal menyimpan addendum.'))
        .always(() => KlinikUI.setBtnLoading($btn, false));
});

// E-Resep Builder
let rxCounter = 0;
function medOptionsHtml() {
    let html = '<option value="">-- Pilih Obat --</option>';
    MEDICINES_CATALOG.forEach(m => {
        const stock = parseInt(m.available_stock || 0);
        html += `<option value="${m.id}" data-stock="${stock}">${m.name} (Stok: ${stock} ${m.unit})</option>`;
    });
    return html;
}

$('#btnAddRxNonRacikan').on('click', function () {
    const idx = rxCounter++;
    const html = `
        <div class="p-2 mb-2 bg-white rounded border js-rx-card" data-racikan="0">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="badge badge-teal">Non-Racikan</span>
                <button type="button" class="btn btn-outline-danger btn-sm py-0 js-remove-row"><i class="bi bi-x"></i></button>
            </div>
            <div class="row g-2">
                <div class="col-md-6">
                    <select class="form-select form-select-sm js-rx-med" required>${medOptionsHtml()}</select>
                </div>
                <div class="col-md-2">
                    <input type="number" class="form-control form-control-sm js-rx-qty tabular-nums" value="10" min="1" placeholder="Jml">
                </div>
                <div class="col-md-4">
                    <input type="text" class="form-control form-control-sm js-rx-signa" value="3x1 sesudah makan" placeholder="Signa">
                </div>
            </div>
        </div>
    `;
    $('#rxItemsContainer').append(html);
});

$('#btnAddRxRacikan').on('click', function () {
    const html = `
        <div class="p-2 mb-2 bg-white rounded border border-primary-subtle js-rx-card" data-racikan="1">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="badge bg-primary-subtle text-primary">Obat Racikan</span>
                <button type="button" class="btn btn-outline-danger btn-sm py-0 js-remove-row"><i class="bi bi-x"></i></button>
            </div>
            <div class="row g-2 mb-2">
                <div class="col-md-5">
                    <input type="text" class="form-control form-control-sm js-rx-racikan-name" placeholder="Nama Racikan (mis: Puyer Demam Anak)">
                </div>
                <div class="col-md-2">
                    <input type="number" class="form-control form-control-sm js-rx-qty tabular-nums" value="10" min="1" placeholder="Jml Bks">
                </div>
                <div class="col-md-2">
                    <input type="text" class="form-control form-control-sm js-rx-unit" value="Bungkus">
                </div>
                <div class="col-md-3">
                    <input type="text" class="form-control form-control-sm js-rx-signa" value="3x1 bungkus">
                </div>
            </div>
            <div class="js-racikan-comps"></div>
            <button type="button" class="btn btn-outline-secondary btn-sm py-0 js-add-comp">+ Komponen Obat</button>
        </div>
    `;
    const $card = $(html);
    $('#rxItemsContainer').append($card);
    $card.find('.js-add-comp').click();
});

$(document).on('click', '.js-add-comp', function () {
    const html = `
        <div class="row g-1 mb-1 js-comp-row">
            <div class="col-8">
                <select class="form-select form-select-sm js-comp-med">${medOptionsHtml()}</select>
            </div>
            <div class="col-3">
                <input type="number" class="form-control form-control-sm js-comp-qty tabular-nums" value="5" min="1" placeholder="Qty total">
            </div>
            <div class="col-1 text-end">
                <button type="button" class="btn btn-link text-danger p-0 js-remove-comp"><i class="bi bi-x-circle"></i></button>
            </div>
        </div>
    `;
    $(this).prev('.js-racikan-comps').append(html);
});

$(document).on('click', '.js-remove-comp', function () {
    $(this).closest('.js-comp-row').remove();
});

$('#btnSubmitRx').on('click', function () {
    const items = [];
    $('.js-rx-card').each(function () {
        const $card = $(this);
        const isRacikan = parseInt($card.data('racikan'));
        if (!isRacikan) {
            const medId = $card.find('.js-rx-med').val();
            if (medId) {
                items.push({
                    is_racikan: 0,
                    medicine_id: medId,
                    qty: $card.find('.js-rx-qty').val(),
                    signa: $card.find('.js-rx-signa').val()
                });
            }
        } else {
            const comps = [];
            $card.find('.js-comp-row').each(function () {
                const cid = $(this).find('.js-comp-med').val();
                if (cid) {
                    comps.push({ medicine_id: cid, qty: $(this).find('.js-comp-qty').val() });
                }
            });
            items.push({
                is_racikan: 1,
                racikan_name: $card.find('.js-rx-racikan-name').val() || 'Racikan',
                qty: $card.find('.js-rx-qty').val(),
                unit: $card.find('.js-rx-unit').val() || 'Bungkus',
                signa: $card.find('.js-rx-signa').val(),
                components: comps
            });
        }
    });

    if (items.length === 0) {
        KlinikUI.toastError('Tambahkan minimal 1 obat sebelum mengirim E-Resep.');
        return;
    }

    const $btn = $(this);
    KlinikUI.setBtnLoading($btn, true, 'Mengirim...');
    $.post('<?= base_url('rme/visit/' . (int) $visit['id'] . '/prescription') ?>', {
        items: items,
        notes: $('#rxNotes').val(),
        allergy_warning_ack: $('#rxAllergyAck').is(':checked') ? 1 : 0
    })
        .done(res => {
            KlinikUI.toastSuccess(res.message);
            setTimeout(() => location.reload(), 700);
        })
        .fail(xhr => KlinikUI.toastError(xhr.responseJSON?.message || 'Gagal mengirim E-Resep.'))
        .always(() => KlinikUI.setBtnLoading($btn, false));
});

// Lab Order
$('#btnSubmitLab').on('click', function () {
    const $btn = $(this);
    KlinikUI.setBtnLoading($btn, true, 'Mengirim...');
    $.post('<?= base_url('rme/visit/' . (int) $visit['id'] . '/lab-order') ?>', $('#formLabOrder').serialize())
        .done(res => {
            KlinikUI.toastSuccess(res.message);
            setTimeout(() => location.reload(), 700);
        })
        .fail(xhr => KlinikUI.toastError(xhr.responseJSON?.message || 'Gagal mengirim Order Lab.'))
        .always(() => KlinikUI.setBtnLoading($btn, false));
});

// Finish Visit
$('#btnFinishVisit').on('click', function () {
    KlinikUI.confirm({
        title: 'Selesaikan Pemeriksaan?',
        text: 'Status antrian pasien akan diubah menjadi SELESAI.',
        confirmButtonText: 'Ya, Selesaikan'
    }).then(r => {
        if (r.isConfirmed) {
            $.post('<?= base_url('rme/visit/' . (int) $visit['id'] . '/finish') ?>')
                .done(res => {
                    KlinikUI.toastSuccess(res.message);
                    const targetUrl = res.data?.redirect_url || '<?= base_url('antrian?type=' . ($visit['visit_type'] === 'igd' ? 'igd' : 'rawat_jalan')) ?>';
                    setTimeout(() => { window.location.href = targetUrl; }, 700);
                })
                .fail(xhr => KlinikUI.toastError(xhr.responseJSON?.message || 'Gagal menyelesaikan kunjungan.'));
        }
    });
});

// =========================================================================
// POLI GIGI: Interactive Odontogram
// =========================================================================
(function () {
    const $inputJson = $('#inputOdontoJson');
    if (!$inputJson.length) return;

    const COND_LABELS = {
        CAR: 'Karies',
        FIL: 'Tambalan',
        RCT: 'Sal. Akar',
        CRN: 'Crown',
        RR:  'Sisa Akar',
        MIS: 'Hilang',
        IMP: 'Impaksi',
        MOB: 'Goyang'
    };

    let odontoMap = {};
    try {
        odontoMap = JSON.parse($inputJson.val() || '{}') || {};
        if (Array.isArray(odontoMap)) odontoMap = {};
    } catch (e) {
        odontoMap = {};
    }

    let activeTool = 'SELECT';
    let selectedTooth = null;
    const isReadOnly = <?= $assessFinal ? 'true' : 'false' ?>;

    function syncOdontoState(updateSummary) {
        $inputJson.val(JSON.stringify(odontoMap));

        $('.odonto-tooth').each(function () {
            const $t = $(this);
            const num = String($t.data('tooth'));
            const item = odontoMap[num];
            $t.toggleClass('selected-tooth', num === selectedTooth);
            if (item && item.cond && item.cond !== 'NOR') {
                $t.attr('data-cond', item.cond);
                $t.find('.odonto-tooth-crown').text(item.cond === 'MIS' ? 'X' : item.cond);
                $t.find('.odonto-tooth-surf').text((item.surfaces || []).join(''));
            } else {
                $t.removeAttr('data-cond');
                $t.find('.odonto-tooth-crown').text('•');
                $t.find('.odonto-tooth-surf').text('');
            }
        });

        const keys = Object.keys(odontoMap).sort((a, b) => Number(a) - Number(b));
        const $findings = $('#odontoFindingsList').empty();
        const summaryParts = [];

        keys.forEach(num => {
            const item = odontoMap[num];
            if (!item || !item.cond || item.cond === 'NOR') return;
            const surfStr = (item.surfaces && item.surfaces.length) ? '[' + item.surfaces.join(',') + ']' : '';
            const label = COND_LABELS[item.cond] || item.cond;
            const notePart = item.note ? ' — ' + item.note : '';
            summaryParts.push(`${num}: ${label}${surfStr ? ' ' + surfStr : ''}${notePart}`);

            const badge = $(`<button type="button" class="btn btn-sm btn-light border py-0 px-2 js-pick-odonto-tooth" data-tooth="${num}" style="font-size:0.74rem;">
                <strong class="text-teal">#${num}</strong> ${item.cond}${surfStr ? ' ' + surfStr : ''}${item.note ? ' (' + $('<span>').text(item.note).html() + ')' : ''}
            </button>`);
            $findings.append(badge);
        });

        if (updateSummary) {
            $('#inputOdontoSummary').val(summaryParts.join('; '));
        }
    }

    function openToothEditor(num) {
        selectedTooth = String(num);
        const item = odontoMap[selectedTooth] || { cond: 'NOR', surfaces: [], note: '' };
        $('#odontoDetailBox').removeClass('d-none');
        $('#odontoEditToothNum').text(selectedTooth);
        $('#odontoEditCond').val(item.cond || 'NOR');
        $('.js-odonto-surf').each(function () {
            $(this).prop('checked', (item.surfaces || []).includes($(this).val()));
        });
        $('#odontoEditNote').val(item.note || '');
        syncOdontoState(false);
    }

    $('.odonto-palette .btn-tool').on('click', function () {
        $('.odonto-palette .btn-tool').removeClass('active');
        $(this).addClass('active');
        activeTool = $(this).data('tool');
    });

    $(document).on('click', '.odonto-tooth, .js-pick-odonto-tooth', function () {
        const num = String($(this).data('tooth'));
        if (!isReadOnly && $(this).hasClass('odonto-tooth') && activeTool !== 'SELECT') {
            if (activeTool === 'NOR') {
                delete odontoMap[num];
            } else {
                const prev = odontoMap[num] || {};
                odontoMap[num] = {
                    cond: activeTool,
                    surfaces: prev.surfaces || [],
                    note: prev.note || ''
                };
            }
            openToothEditor(num);
            syncOdontoState(true);
            return;
        }
        openToothEditor(num);
    });

    function saveEditorToTooth() {
        if (!selectedTooth || isReadOnly) return;
        const cond = $('#odontoEditCond').val();
        const surfs = $('.js-odonto-surf:checked').map(function () { return $(this).val(); }).get();
        const note = ($('#odontoEditNote').val() || '').trim();
        if (cond === 'NOR' && surfs.length === 0 && note === '') {
            delete odontoMap[selectedTooth];
        } else {
            odontoMap[selectedTooth] = { cond: cond, surfaces: surfs, note: note };
        }
        syncOdontoState(true);
    }

    $('#odontoEditCond, .js-odonto-surf').on('change', saveEditorToTooth);
    $('#odontoEditNote').on('input', saveEditorToTooth);

    $('#btnOdontoClearTooth').on('click', function () {
        if (!selectedTooth || isReadOnly) return;
        delete odontoMap[selectedTooth];
        openToothEditor(selectedTooth);
        syncOdontoState(true);
    });

    $('#btnCopyPrevOdonto').on('click', function () {
        const prevMap = $(this).data('prev-map');
        if (prevMap && typeof prevMap === 'object') {
            odontoMap = JSON.parse(JSON.stringify(prevMap));
            syncOdontoState(true);
        }
        if (!$('#inputGigiGingiva').val()) $('#inputGigiGingiva').val($(this).data('prev-gingiva') || '');
        if (!$('#inputGigiOklusi').val()) $('#inputGigiOklusi').val($(this).data('prev-oklusi') || '');
        KlinikUI.toastSuccess('Odontogram kunjungan sebelumnya berhasil disalin.');
    });

    syncOdontoState(false);
    const sigCanvas = document.getElementById('consentSigPad');
    if (sigCanvas) {
        const ctx = sigCanvas.getContext('2d');
        let drawing = false;
        window._sigHasInk = false;

        function getPos(ev) {
            const rect = sigCanvas.getBoundingClientRect();
            const clientX = ev.touches ? ev.touches[0].clientX : ev.clientX;
            const clientY = ev.touches ? ev.touches[0].clientY : ev.clientY;
            return {
                x: (clientX - rect.left) * (sigCanvas.width / rect.width),
                y: (clientY - rect.top) * (sigCanvas.height / rect.height)
            };
        }

        function startDraw(ev) {
            drawing = true;
            window._sigHasInk = true;
            const p = getPos(ev);
            ctx.beginPath();
            ctx.moveTo(p.x, p.y);
            ctx.lineWidth = 2.2;
            ctx.lineCap = 'round';
            ctx.strokeStyle = '#0f172a';
            ev.preventDefault();
        }
        function moveDraw(ev) {
            if (!drawing) return;
            const p = getPos(ev);
            ctx.lineTo(p.x, p.y);
            ctx.stroke();
            ev.preventDefault();
        }
        function endDraw() { drawing = false; }

        sigCanvas.addEventListener('mousedown', startDraw);
        sigCanvas.addEventListener('mousemove', moveDraw);
        window.addEventListener('mouseup', endDraw);
        sigCanvas.addEventListener('touchstart', startDraw, { passive: false });
        sigCanvas.addEventListener('touchmove', moveDraw, { passive: false });
        window.addEventListener('touchend', endDraw);

        $('#btnClearSig').on('click', function () {
            ctx.clearRect(0, 0, sigCanvas.width, sigCanvas.height);
            window._sigHasInk = false;
            $('#consentSigInput').val('');
        });
    }
})();

// =========================================================================
// POLI KANDUNGAN: HPL & Usia Kehamilan Otomatis + Upload/Preview USG
// =========================================================================
(function () {
    const $hpht = $('#obgHpht');
    if (!$hpht.length) return;

    function calcObgynFromHpht(forceOverwrite) {
        const val = $hpht.val();
        if (!val) {
            $('#obgTrimesterBadge').text('Menunggu HPHT');
            return;
        }
        const parts = val.split('-').map(Number);
        const hphtDate = new Date(parts[0], parts[1] - 1, parts[2]);
        if (isNaN(hphtDate.getTime())) return;

        // Naegele / 280 hari
        const hplDate = new Date(hphtDate.getTime() + 280 * 86400000);
        const hplStr = [
            hplDate.getFullYear(),
            String(hplDate.getMonth() + 1).padStart(2, '0'),
            String(hplDate.getDate()).padStart(2, '0')
        ].join('-');

        const today = new Date();
        today.setHours(0, 0, 0, 0);
        const diffDays = Math.floor((today.getTime() - hphtDate.getTime()) / 86400000);

        let ukText = '';
        let triText = 'HPHT tidak valid';
        if (diffDays >= 0) {
            const weeks = Math.floor(diffDays / 7);
            const days = diffDays % 7;
            ukText = days > 0 ? `${weeks} minggu ${days} hari` : `${weeks} minggu`;
            if (weeks < 13) triText = 'Trimester I';
            else if (weeks < 28) triText = 'Trimester II';
            else triText = 'Trimester III';
        }

        $('#obgTrimesterBadge').text(triText);
        if (forceOverwrite || !$('#obgHpl').val()) {
            $('#obgHpl').val(hplStr);
        }
        if (ukText && (forceOverwrite || !$('#obgUk').val())) {
            $('#obgUk').val(ukText);
        }
    }

    $hpht.on('change', function () { calcObgynFromHpht(true); });
    $('#btnRecalcObgyn').on('click', function () { calcObgynFromHpht(true); });
    if ($hpht.val()) {
        calcObgynFromHpht(false);
    }

    // Preview new selected USG files before saving
    $('#inputUsgFiles').on('change', function () {
        const files = this.files;
        const $wrap = $('#usgFilesPreviewNew').empty();
        if (!files || files.length === 0) {
            $wrap.addClass('d-none');
            return;
        }
        $wrap.removeClass('d-none');
        Array.from(files).forEach(file => {
            const isImg = file.type.startsWith('image/');
            const objUrl = URL.createObjectURL(file);
            const thumb = isImg
                ? `<img src="${objUrl}" class="w-100 h-100 object-fit-cover rounded border">`
                : `<div class="w-100 h-100 rounded border bg-white d-flex align-items-center justify-content-center text-danger"><i class="bi bi-file-earmark-pdf fs-4"></i></div>`;
            $wrap.append(`
                <div class="col-md-4 col-sm-6">
                    <div class="border border-teal-subtle rounded-2 p-2 bg-teal-soft d-flex align-items-center gap-2">
                        <div style="width:44px;height:44px;flex-shrink:0;">${thumb}</div>
                        <div class="min-w-0">
                            <div class="small fw-semibold text-truncate">${$('<span>').text(file.name).html()}</div>
                            <span class="badge badge-teal" style="font-size:0.65rem;">Siap diunggah saat Simpan</span>
                        </div>
                    </div>
                </div>
            `);
        });
    });

    // Remove saved USG attachment (persists when saved)
    $(document).on('click', '.js-remove-saved-usg', function () {
        $(this).closest('.js-saved-usg-item').remove();
        if ($('.js-saved-usg-item').length === 0) {
            $('#usgSavedFilesWrap').html('<div class="col-12 text-muted small fst-italic">Lampiran dihapus. Klik Simpan Draft / Finalisasi untuk menerapkan.</div>');
        }
    });

    // Open USG Modal Preview
    const $usgModalEl = $('#modalUsgPreview');
    const usgModal = $usgModalEl.length ? new bootstrap.Modal($usgModalEl[0]) : null;
    $(document).on('click', '.js-preview-usg', function () {
        if (!usgModal) return;
        const url = $(this).data('url');
        const name = $(this).data('name') || 'Lampiran USG';
        const type = $(this).data('type');
        $('#usgPreviewTitle').text(name);
        $('#usgPreviewOpenTab').attr('href', url);
        if (type === 'image') {
            $('#usgPreviewBody').html(`<img src="${url}" alt="${$('<span>').text(name).html()}" class="img-fluid rounded border" style="max-height:70vh;">`);
        } else {
            $('#usgPreviewBody').html(`<iframe src="${url}" style="width:100%;height:70vh;border:none;border-radius:6px;"></iframe>`);
        }
        usgModal.show();
    });
    const sigCanvas = document.getElementById('consentSigPad');
    if (sigCanvas) {
        const ctx = sigCanvas.getContext('2d');
        let drawing = false;
        window._sigHasInk = false;

        function getPos(ev) {
            const rect = sigCanvas.getBoundingClientRect();
            const clientX = ev.touches ? ev.touches[0].clientX : ev.clientX;
            const clientY = ev.touches ? ev.touches[0].clientY : ev.clientY;
            return {
                x: (clientX - rect.left) * (sigCanvas.width / rect.width),
                y: (clientY - rect.top) * (sigCanvas.height / rect.height)
            };
        }

        function startDraw(ev) {
            drawing = true;
            window._sigHasInk = true;
            const p = getPos(ev);
            ctx.beginPath();
            ctx.moveTo(p.x, p.y);
            ctx.lineWidth = 2.2;
            ctx.lineCap = 'round';
            ctx.strokeStyle = '#0f172a';
            ev.preventDefault();
        }
        function moveDraw(ev) {
            if (!drawing) return;
            const p = getPos(ev);
            ctx.lineTo(p.x, p.y);
            ctx.stroke();
            ev.preventDefault();
        }
        function endDraw() { drawing = false; }

        sigCanvas.addEventListener('mousedown', startDraw);
        sigCanvas.addEventListener('mousemove', moveDraw);
        window.addEventListener('mouseup', endDraw);
        sigCanvas.addEventListener('touchstart', startDraw, { passive: false });
        sigCanvas.addEventListener('touchmove', moveDraw, { passive: false });
        window.addEventListener('touchend', endDraw);

        $('#btnClearSig').on('click', function () {
            ctx.clearRect(0, 0, sigCanvas.width, sigCanvas.height);
            window._sigHasInk = false;
            $('#consentSigInput').val('');
        });
    }
})();

// =========================================================================
// SURAT MEDIS, CONSENT & PREVIEW CETAK RESUME / SURAT
// =========================================================================
(function () {
    const mapFields = {
        sakit: '#letterFieldsSakit',
        sehat: '#letterFieldsSehat',
        rujukan: '#letterFieldsRujukan',
        informed_consent: '#letterFieldsConsent'
    };
    $('#letterTypeSelect').on('change', function () {
        $('.js-letter-fields').addClass('d-none');
        const sel = mapFields[$(this).val()];
        if (sel) $(sel).removeClass('d-none');
    });

    $('#formClinicLetter').on('submit', function (e) {
        e.preventDefault();
        if (window._sigHasInk && document.getElementById('consentSigPad')) {
            $('#consentSigInput').val(document.getElementById('consentSigPad').toDataURL('image/png'));
        }
        const $btn = $('#btnSaveLetter');
        KlinikUI.setBtnLoading($btn, true, 'Menerbitkan...');
        $.post('<?= base_url('rme/visit/' . (int) $visit['id'] . '/letter') ?>', $(this).serialize())
            .done(res => {
                KlinikUI.toastSuccess(res.message);
                setTimeout(() => location.reload(), 650);
            })
            .fail(xhr => KlinikUI.toastError(xhr.responseJSON?.message || 'Gagal menerbitkan surat medis.'))
            .always(() => KlinikUI.setBtnLoading($btn, false));
    });

    const $printModalEl = $('#modalRmePrint');
    const printModal = $printModalEl.length ? new bootstrap.Modal($printModalEl[0]) : null;
    $(document).on('click', '.js-open-rme-print', function () {
        if (!printModal) return;
        $('#rmePrintTitle').text($(this).data('title') || 'Cetak Dokumen RME');
        $('#rmePrintFrame').attr('src', $(this).data('url'));
        printModal.show();
    });
    $('#btnPrintRmeFrame').on('click', function () {
        const f = document.getElementById('rmePrintFrame');
        if (f && f.contentWindow) { f.contentWindow.focus(); f.contentWindow.print(); }
    });
    $printModalEl.on('hidden.bs.modal', function () {
        $('#rmePrintFrame').attr('src', 'about:blank');
    });

    window.openMediaPreview = function (url, title) {
        $('#attachmentTitle').text(title || 'Preview Foto Klinis / Radiologi');
        $('#attachmentImg').attr('src', url);
        $('#attachmentDownload').attr('href', url);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalAttachment')).show();
    };

    function applyMediaFileToForm($form, file) {
        if (!file || !$form.length) return;
        const input = $form.find('input[name="media_file"]')[0];
        if (!input) return;
        const dt = new DataTransfer();
        dt.items.add(file);
        input.files = dt.files;

        const $title = $form.find('input[name="title"]');
        if ($title.length && !$title.val().trim()) {
            $title.val(file.name.replace(/\.[^/.]+$/, ''));
        }
        const $prev = $form.find('.js-media-preview');
        if ($prev.length) {
            if (file.type && file.type.startsWith('image/')) {
                const url = URL.createObjectURL(file);
                $prev.html(`<img src="${url}" alt="Preview" class="img-thumbnail" style="max-height:110px;"><div class="small text-teal fw-semibold mt-1">${file.name}</div>`).removeClass('d-none');
            } else {
                $prev.html(`<span class="badge badge-teal"><i class="bi bi-file-earmark me-1"></i>${file.name}</span>`).removeClass('d-none');
            }
        }
    }

    $(document).on('click', '.js-media-dropzone', function () {
        $(this).closest('form').find('input[name="media_file"]').trigger('click');
    });

    $(document).on('change', '#formRmeMedia input[name="media_file"]', function () {
        if (this.files && this.files[0]) {
            applyMediaFileToForm($(this).closest('form'), this.files[0]);
        }
    });

    $(document).on('dragover', '.js-media-dropzone', function (e) {
        e.preventDefault();
        $(this).addClass('bg-teal-soft');
    }).on('dragleave drop', '.js-media-dropzone', function (e) {
        e.preventDefault();
        $(this).removeClass('bg-teal-soft');
        if (e.type === 'drop') {
            const files = e.originalEvent.dataTransfer?.files;
            if (files && files[0]) {
                applyMediaFileToForm($(this).closest('form'), files[0]);
            }
        }
    });

    $(document).on('paste', function (e) {
        const $form = $('#formRmeMedia:visible').first();
        if (!$form.length || $form.find('input[name="media_file"]').prop('disabled')) return;
        const items = e.originalEvent?.clipboardData?.items;
        if (!items) return;
        for (let i = 0; i < items.length; i++) {
            const item = items[i];
            if (item.kind === 'file') {
                const blob = item.getAsFile();
                if (!blob) continue;
                const ext = (blob.type && blob.type.split('/')[1]) ? blob.type.split('/')[1].replace('jpeg', 'jpg') : 'png';
                const stamp = new Date().toISOString().replace(/[-:T.]/g, '').slice(0, 14);
                const namedFile = new File([blob], `ronsen_paste_${stamp}.${ext}`, { type: blob.type || 'image/png' });
                applyMediaFileToForm($form, namedFile);
                KlinikUI.toastSuccess('Foto dari clipboard ditempel! Klik "Unggah ke Galeri Pasien" untuk menyimpan.');
                break;
            }
        }
    });

    $(document).on('submit', '#formRmeMedia', function (e) {
        e.preventDefault();
        const $btn = $('#btnUploadMedia');
        const formData = new FormData(this);
        KlinikUI.setBtnLoading($btn, true, 'Mengunggah...');
        $.ajax({
            url: '<?= base_url('rme/visit/' . (int) $visit['id'] . '/media') ?>',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false
        }).done(res => {
            KlinikUI.toastSuccess(res.message);
            setTimeout(() => location.reload(), 650);
        }).fail(xhr => {
            KlinikUI.toastError(xhr.responseJSON?.message || 'Gagal mengunggah berkas.');
        }).always(() => KlinikUI.setBtnLoading($btn, false));
    });

    $(document).on('click', '.js-delete-media', function () {
        const id = $(this).data('id');
        KlinikUI.confirm({
            title: 'Hapus Foto / Berkas?',
            text: 'Berkas yang dihapus tidak dapat dikembalikan.',
            confirmButtonColor: '#e11d48',
            confirmButtonText: 'Ya, Hapus'
        }).then(res => {
            if (!res.isConfirmed) return;
            $.post('<?= base_url('rme/media/delete/') ?>' + id)
                .done(r => {
                    KlinikUI.toastSuccess(r.message);
                    setTimeout(() => location.reload(), 600);
                })
                .fail(xhr => KlinikUI.toastError(xhr.responseJSON?.message || 'Gagal menghapus berkas.'));
        });
    });
    const sigCanvas = document.getElementById('consentSigPad');
    if (sigCanvas) {
        const ctx = sigCanvas.getContext('2d');
        let drawing = false;
        window._sigHasInk = false;

        function getPos(ev) {
            const rect = sigCanvas.getBoundingClientRect();
            const clientX = ev.touches ? ev.touches[0].clientX : ev.clientX;
            const clientY = ev.touches ? ev.touches[0].clientY : ev.clientY;
            return {
                x: (clientX - rect.left) * (sigCanvas.width / rect.width),
                y: (clientY - rect.top) * (sigCanvas.height / rect.height)
            };
        }

        function startDraw(ev) {
            drawing = true;
            window._sigHasInk = true;
            const p = getPos(ev);
            ctx.beginPath();
            ctx.moveTo(p.x, p.y);
            ctx.lineWidth = 2.2;
            ctx.lineCap = 'round';
            ctx.strokeStyle = '#0f172a';
            ev.preventDefault();
        }
        function moveDraw(ev) {
            if (!drawing) return;
            const p = getPos(ev);
            ctx.lineTo(p.x, p.y);
            ctx.stroke();
            ev.preventDefault();
        }
        function endDraw() { drawing = false; }

        sigCanvas.addEventListener('mousedown', startDraw);
        sigCanvas.addEventListener('mousemove', moveDraw);
        window.addEventListener('mouseup', endDraw);
        sigCanvas.addEventListener('touchstart', startDraw, { passive: false });
        sigCanvas.addEventListener('touchmove', moveDraw, { passive: false });
        window.addEventListener('touchend', endDraw);

        $('#btnClearSig').on('click', function () {
            ctx.clearRect(0, 0, sigCanvas.width, sigCanvas.height);
            window._sigHasInk = false;
            $('#consentSigInput').val('');
        });
    }
})();
<?php if (! empty($isReadOnly)): ?>
(function () {
    const $tabContent = $('#rmeTabContent, .kl-rme-tab-content, .tab-content');
    $tabContent.find('input, select, textarea').prop('disabled', true);
    $tabContent.find('button[type="submit"], .js-save-assessment, .js-save-cppt, .js-add-addendum, #btnAddResepRow, #btnAddLabRow, #btnUploadMedia, #btnClearSig, #btnSaveAddendum, .js-del-cppt, .js-del-media, .js-remove-resep, .js-copy-assessment, .js-copy-odontogram, .odontogram-mode-btn').hide();
    $tabContent.find('.js-tooth-btn').css('pointer-events', 'none');
    $tabContent.find('form').on('submit', function (e) {
        e.preventDefault();
        return false;
    });
})();
<?php endif; ?>
</script>
<?= $this->endSection() ?>
