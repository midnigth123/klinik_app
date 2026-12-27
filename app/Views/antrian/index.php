<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php $isIgdMode = ($visitType ?? 'rawat_jalan') === 'igd'; ?>
<?php if (! empty($loggedDoctor)): ?>
<div class="alert alert-teal bg-teal-subtle border border-teal-subtle d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 mb-3">
    <div class="small text-dark">
        <i class="bi bi-person-badge text-teal me-1"></i>
        <?php if (empty($showAllDoctors)): ?>
            Menampilkan <strong>Antrian Pasien Anda</strong> (<strong><?= esc($loggedDoctor['full_name']) ?></strong> &bull; <?= esc($loggedDoctor['specialization']) ?>).
        <?php else: ?>
            Menampilkan <strong>Semua Dokter</strong> pada poli.
        <?php endif; ?>
    </div>
    <?php if (empty($showAllDoctors)): ?>
        <a href="<?= base_url('antrian?type=' . urlencode($visitType) . '&date=' . urlencode($filterDate) . '&scope=all') ?>" class="btn btn-light btn-sm border">
            <i class="bi bi-people me-1"></i>Lihat Semua Dokter
        </a>
    <?php else: ?>
        <a href="<?= base_url('antrian?type=' . urlencode($visitType) . '&date=' . urlencode($filterDate)) ?>" class="btn btn-teal btn-sm">
            <i class="bi bi-person-check me-1"></i>Fokus Pasien Saya
        </a>
    <?php endif; ?>
</div>
<?php endif; ?>
<div class="kl-card mb-3">
    <div class="kl-card-body py-3">
        <form method="get" action="<?= base_url('antrian') ?>" class="row g-3 align-items-end">
            <input type="hidden" name="type" value="<?= esc($visitType) ?>">
            <div class="col-sm-6 col-md-3">
                <label class="form-label small fw-semibold mb-1">Tanggal Kunjungan</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="bi bi-calendar3 text-teal"></i></span>
                    <input type="date" name="date" class="form-control" value="<?= esc($filterDate) ?>">
                    <?php if ($filterDate !== date('Y-m-d')): ?>
                        <a href="<?= base_url('antrian?type=' . urlencode($visitType)) ?>" class="btn btn-light border" title="Reset ke Hari Ini">Hari Ini</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php if (! $isIgdMode): ?>
            <div class="col-sm-6 col-md-4">
                <label class="form-label small fw-semibold mb-1">Filter Poliklinik</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="bi bi-hospital text-teal"></i></span>
                    <select name="polyclinic_id" class="form-select">
                        <option value="0">Semua Poliklinik</option>
                        <?php foreach ($polis as $pol): ?>
                            <option value="<?= (int) $pol['id'] ?>" <?= (int) $filterPolyId === (int) $pol['id'] ? 'selected' : '' ?>>
                                <?= esc($pol['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <?php endif; ?>
            <div class="<?= $isIgdMode ? 'col-md-9' : 'col-md-5' ?> d-flex flex-wrap gap-2 justify-content-md-end">
                <button type="submit" class="btn btn-teal btn-sm"><i class="bi bi-funnel me-1"></i>Terapkan</button>
                <a href="<?= base_url('antrian/display') ?>" target="_blank" class="btn btn-outline-teal btn-sm">
                    <i class="bi bi-tv me-1"></i>Display TV
                </a>
                <?php if (can_menu('registrasi')): ?>
                    <button type="button" class="btn <?= $isIgdMode ? 'btn-danger' : 'btn-teal' ?> btn-sm" data-bs-toggle="modal" data-bs-target="#modalRegistrasi">
                        <i class="bi bi-person-plus me-1"></i><?= $isIgdMode ? 'Tambah Registrasi IGD' : 'Tambah Registrasi RJ' ?>
                    </button>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="kl-card">
    <div class="kl-card-header">
        <div class="d-flex align-items-center gap-2">
            <span class="rounded-3 d-inline-flex align-items-center justify-content-center <?= $isIgdMode ? 'bg-rose-soft text-rose' : 'bg-teal-soft text-teal' ?>" style="width:34px;height:34px;">
                <i class="bi <?= $isIgdMode ? 'bi-heart-pulse-fill' : 'bi-people-fill' ?>"></i>
            </span>
            <div>
                <h6 class="mb-0 fw-bold">
                    <?= $isIgdMode ? 'Daftar Pasien & Triase IGD' : 'Daftar Pasien & Antrian Rawat Jalan' ?>
                </h6>
                <small class="text-muted"><?= format_tgl_indo($filterDate) ?></small>
            </div>
        </div>
        <span class="badge badge-teal tabular-nums fs-6 px-3 py-2"><?= count($visits) ?> Kunjungan</span>
    </div>
    <div class="kl-card-body">
        <?php if ($visits === []): ?>
            <div class="kl-empty-state">
                <i class="bi bi-calendar2-x"></i>
                <div class="fw-semibold">Tidak ada kunjungan pada tanggal &amp; filter ini</div>
                <p class="small text-muted mb-3">Belum ada pasien yang terdaftar untuk filter tanggal atau poliklinik yang dipilih.</p>
                <?php if (can_menu('registrasi')): ?>
                    <button type="button" class="btn <?= $isIgdMode ? 'btn-danger' : 'btn-teal' ?> btn-sm px-3" data-bs-toggle="modal" data-bs-target="#modalRegistrasi">
                        <i class="bi bi-person-plus me-1"></i><?= $isIgdMode ? 'Daftarkan Pasien IGD' : 'Daftarkan Pasien Baru' ?>
                    </button>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle js-datatable">
                    <thead>
                        <tr>
                            <th>Antrian</th>
                            <th>Pasien</th>
                            <th>Poliklinik &amp; Dokter</th>
                            <th>Penjamin</th>
                            <th>Status Antrian</th>
                            <th>Status Kasir</th>
                            <th class="text-end">Aksi Pelayanan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($visits as $v): ?>
                            <tr>
                                <td>
                                    <div class="fs-5 fw-bold tabular-nums text-teal"><?= esc($v['queue_number']) ?></div>
                                    <small class="text-muted tabular-nums"><?= esc($v['no_registrasi']) ?></small>
                                    <?php if ($v['visit_type'] === 'igd'): ?>
                                        <div class="mt-1"><?= triage_badge($v['triage_level']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-semibold">
                                        <?= esc($v['patient_name']) ?>
                                        <?php if ((int) $v['has_allergy'] === 1): ?>
                                            <span class="badge badge-rose ms-1" title="<?= esc($v['allergy_notes']) ?>">
                                                <i class="bi bi-exclamation-triangle-fill"></i> Alergi
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <small class="text-muted tabular-nums"><?= esc($v['no_rm']) ?> &bull; <?= esc(hitung_umur($v['birth_date'])) ?></small>
                                </td>
                                <td>
                                    <div class="fw-medium"><?= esc($v['poly_name']) ?></div>
                                    <small class="text-muted"><?= esc($v['doctor_name']) ?></small>
                                </td>
                                <td>
                                    <span class="badge <?= $v['guarantor_type'] === 'bpjs' ? 'badge-teal' : 'bg-light text-dark border' ?>">
                                        <?= strtoupper(esc($v['guarantor_type'])) ?>
                                    </span>
                                </td>
                                <td class="js-status-cell"><?= queue_status_badge($v['queue_status']) ?></td>
                                <td><?= payment_status_badge($v['payment_status']) ?></td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <?php if (in_array($v['queue_status'], ['menunggu', 'dipanggil'], true)): ?>
                                            <button type="button" class="btn btn-outline-warning text-dark js-queue-action"
                                                data-id="<?= (int) $v['id'] ?>"
                                                data-status="dipanggil"
                                                data-queue="<?= esc($v['queue_number']) ?>"
                                                data-patient="<?= esc($v['patient_name']) ?>"
                                                data-poly="<?= esc($v['poly_name']) ?>">
                                                <i class="bi bi-megaphone"></i> Panggil
                                            </button>
                                        <?php endif; ?>

                                        <button type="button" class="btn btn-light border js-open-ticket"
                                            data-url="<?= base_url('antrian/ticket/' . (int) $v['id'] . '?embed=1') ?>"
                                            data-no="<?= esc($v['queue_number']) ?>" title="Cetak Tiket Antrian">
                                            <i class="bi bi-ticket-perforated"></i>
                                        </button>

                                        <?php if (can_menu($isIgdMode ? 'rme_igd' : 'rme_rj') && $v['queue_status'] !== 'batal'): ?>
                                            <a href="<?= base_url('rme/visit/' . (int) $v['id']) ?>" class="btn btn-teal">
                                                <i class="bi bi-clipboard2-pulse me-1"></i>Periksa RME
                                            </a>
                                        <?php endif; ?>

                                        <?php if ($v['queue_status'] === 'diperiksa'): ?>
                                            <button type="button" class="btn btn-outline-success js-queue-action"
                                                data-id="<?= (int) $v['id'] ?>"
                                                data-status="selesai">
                                                <i class="bi bi-check2"></i> Selesai
                                            </button>
                                        <?php endif; ?>

                                        <?php if (in_array($v['queue_status'], ['menunggu', 'dipanggil'], true)): ?>
                                            <button type="button" class="btn btn-outline-danger js-queue-cancel"
                                                data-id="<?= (int) $v['id'] ?>">
                                                <i class="bi bi-x-lg"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if (can_menu('registrasi')): ?>
<!-- Modal Tambah Registrasi (RJ / IGD) -->
<div class="modal fade" id="modalRegistrasi" tabindex="-1" aria-labelledby="modalRegistrasiLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header <?= $isIgdMode ? 'bg-rose-soft' : '' ?>">
                <h6 class="modal-title fw-bold <?= $isIgdMode ? 'text-rose' : '' ?>" id="modalRegistrasiLabel">
                    <i class="bi <?= $isIgdMode ? 'bi-heart-pulse-fill text-rose' : 'bi-person-plus text-teal' ?> me-2"></i>
                    <?= $isIgdMode ? 'Registrasi Pasien IGD & Triase' : 'Registrasi Pasien Rawat Jalan' ?>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <!-- Panel Tambah Pasien Baru Inline (Collapsible) -->
                <div class="collapse mb-3" id="collapseQuickPatient">
                    <div class="p-3 rounded border bg-teal-soft">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-bold small text-teal"><i class="bi bi-person-plus-fill me-1"></i>Daftar Pasien Baru (Auto No. RM)</span>
                            <button type="button" class="btn btn-link btn-sm text-secondary p-0" data-bs-toggle="collapse" data-bs-target="#collapseQuickPatient">Tutup</button>
                        </div>
                        <form id="formQuickPatient">
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold mb-1">Nama Lengkap <span class="text-danger">*</span></label>
                                    <input type="text" name="full_name" class="form-control form-control-sm" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold mb-1">Gender <span class="text-danger">*</span></label>
                                    <select name="gender" class="form-select form-select-sm" required>
                                        <option value="L">Laki-laki</option>
                                        <option value="P">Perempuan</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold mb-1">Gol. Darah</label>
                                    <select name="blood_type" class="form-select form-select-sm">
                                        <option value="-">-</option><option value="A">A</option><option value="B">B</option><option value="AB">AB</option><option value="O">O</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold mb-1">Tempat Lahir</label>
                                    <input type="text" name="birth_place" class="form-control form-control-sm">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold mb-1">Tgl Lahir <span class="text-danger">*</span></label>
                                    <input type="date" name="birth_date" class="form-control form-control-sm" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold mb-1">No. HP / WA</label>
                                    <input type="text" name="phone" class="form-control form-control-sm">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold mb-1">NIK (16 Digit)</label>
                                    <input type="text" name="nik" class="form-control form-control-sm" maxlength="16">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold mb-1">No. Kartu BPJS</label>
                                    <input type="text" name="no_bpjs" class="form-control form-control-sm">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold mb-1">Alamat</label>
                                    <input type="text" name="address" class="form-control form-control-sm">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold mb-1 text-rose">Riwayat Alergi</label>
                                    <input type="text" name="allergy_notes" class="form-control form-control-sm" placeholder="Kosongkan jika tidak ada">
                                </div>
                                <div class="col-12 d-flex justify-content-between align-items-center mt-2">
                                    <div class="form-check mb-0">
                                        <input class="form-check-input" type="checkbox" name="general_consent_signed" value="1" id="qpConsent" checked>
                                        <label class="form-check-label small fw-semibold" for="qpConsent">General Consent ditandatangani</label>
                                    </div>
                                    <button type="submit" class="btn btn-teal btn-sm" id="btnSaveQuickPatient">
                                        <i class="bi bi-save me-1"></i>Simpan &amp; Pilih Pasien
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Form Registrasi Kunjungan -->
                <form action="<?= base_url('registrasi/store') ?>" method="post" id="formRegistrasi">
                    <?= csrf_field() ?>
                    <input type="hidden" name="visit_type" value="<?= esc($visitType === 'igd' ? 'igd' : 'rawat_jalan') ?>">

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label small fw-semibold mb-0">Cari Pasien Lama (No. RM / NIK / BPJS / Nama / HP) <span class="text-danger">*</span></label>
                            <button type="button" class="btn btn-outline-teal btn-sm py-0" data-bs-toggle="collapse" data-bs-target="#collapseQuickPatient">
                                <i class="bi bi-plus-circle me-1"></i>Pasien Baru
                            </button>
                        </div>
                        <select name="patient_id" id="selectPatient" class="form-select" style="width:100%;" required></select>
                        <div id="selectedPatientInfo" class="mt-2 d-none">
                            <div class="p-2 px-3 rounded border bg-light small d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div>
                                    <span class="fw-bold text-teal tabular-nums" id="infoNoRm"></span> &bull;
                                    <span class="fw-semibold" id="infoName"></span> (<span id="infoAge"></span>)
                                    <div class="text-muted">BPJS: <span id="infoBpjs">-</span> &bull; HP: <span id="infoPhone">-</span></div>
                                </div>
                                <div id="infoAllergyBadge"></div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-<?= $isIgdMode ? '6' : '4' ?>">
                            <label class="form-label small fw-semibold">Penjamin / Pembayaran</label>
                            <select name="guarantor_type" id="guarantorSelect" class="form-select" required>
                                <option value="umum">Umum / Pribadi</option>
                                <option value="bpjs">BPJS Kesehatan</option>
                                <option value="asuransi">Asuransi Lainnya</option>
                            </select>
                        </div>
                        <?php if (! $isIgdMode): ?>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Tgl Kunjungan / Booking</label>
                            <input type="date" name="visit_date" class="form-control" value="<?= esc($filterDate ?: date('Y-m-d')) ?>" min="<?= date('Y-m-d') ?>" required>
                        </div>
                        <?php endif; ?>
                        <div class="col-md-<?= $isIgdMode ? '6' : '4' ?> <?= $isIgdMode ? '' : 'd-none' ?>" id="bpjsSepWrapper">
                            <label class="form-label small fw-semibold">No. SEP / Rujukan BPJS (Opsional)</label>
                            <input type="text" name="bpjs_sep_no" class="form-control" placeholder="Contoh: SEP-20261214-0001">
                        </div>
                    </div>

                    <?php if ($isIgdMode): ?>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-rose"><i class="bi bi-exclamation-octagon me-1"></i>Tingkat Triase IGD <span class="text-danger">*</span></label>
                            <select name="triage_level" class="form-select border-danger" required>
                                <option value="merah">Merah — Gawat Darurat (Resusitasi Segera)</option>
                                <option value="kuning">Kuning — Urgent (Penanganan Cepat)</option>
                                <option value="hijau" selected>Hijau — Non-Urgent</option>
                                <option value="hitam">Hitam — Meninggal / DOA</option>
                            </select>
                        </div>
                    <?php endif; ?>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold"><?= $isIgdMode ? 'Unit IGD' : 'Poliklinik Tujuan' ?> <span class="text-danger">*</span></label>
                            <select name="polyclinic_id" id="polySelect" class="form-select" required>
                                <?php if (! $isIgdMode): ?>
                                    <option value="">-- Pilih Poliklinik --</option>
                                <?php endif; ?>
                                <?php foreach ($polis as $pol): ?>
                                    <option value="<?= (int) $pol['id'] ?>" <?= $isIgdMode ? 'selected' : '' ?>>
                                        <?= esc($pol['name']) ?> (Prefix <?= esc($pol['queue_prefix']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold"><?= $isIgdMode ? 'Dokter Jaga IGD' : 'Dokter Pemeriksa' ?> <span class="text-danger">*</span></label>
                            <select name="doctor_id" id="doctorSelect" class="form-select" required>
                                <?php if (! $isIgdMode): ?>
                                    <option value="">-- Pilih Dokter --</option>
                                <?php endif; ?>
                                <?php foreach ($doctors as $doc): ?>
                                    <option value="<?= (int) $doc['id'] ?>" data-poly="<?= (int) $doc['polyclinic_id'] ?>">
                                        <?= esc($doc['full_name']) ?> (<?= esc($doc['poly_name']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div id="doctorScheduleBadge" class="small mt-1"></div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold" for="antrianChiefComplaint">Keluhan Awal / Keperluan Kunjungan</label>
                        <textarea name="chief_complaint" id="antrianChiefComplaint" class="form-control" rows="2" placeholder="Contoh: Demam sejak 2 hari, nyeri dada, kontrol tekanan darah..."></textarea>
                    </div>

                    <div class="form-check p-2 px-3 rounded-3 bg-light border mb-3">
                        <input class="form-check-input ms-0 me-2" type="checkbox" name="general_consent" value="1" id="antrianGeneralConsent" <?= $isIgdMode ? '' : 'required' ?>>
                        <label class="form-check-label small" for="antrianGeneralConsent">
                            Pasien/wali menyetujui <strong>General Consent</strong> &amp; pemrosesan data RME (<strong>UU PDP</strong> &amp; <strong>PMK 24/2022</strong>)<?= $isIgdMode ? ' <span class="text-muted">(opsional saat kondisi gawat darurat IGD)</span>' : '' ?>.
                        </label>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-2 border-top">
                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn <?= $isIgdMode ? 'btn-danger' : 'btn-teal' ?>" id="btnSubmitReg">
                            <i class="bi bi-check2-circle me-1"></i>Daftarkan Kunjungan &amp; Cetak Antrian
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Modal Cetak Tiket Antrian (Same Tab Window) -->
<div class="modal fade" id="modalTicketPrint" tabindex="-1" aria-labelledby="modalTicketPrintLabel" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold" id="modalTicketPrintLabel"><i class="bi bi-ticket-perforated text-teal me-2"></i>Tiket Antrian <span id="ticketModalNo" class="text-teal tabular-nums"></span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-2 bg-light">
                <iframe id="ticketPrintFrame" title="Pratinjau Cetak Tiket Antrian" style="width:100%;height:340px;border:0;border-radius:8px;background:#fff;"></iframe>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-teal btn-sm" id="btnPrintTicketFrame"><i class="bi bi-printer me-1"></i>Cetak Tiket</button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const voiceEnabled = <?= $voiceEnabled ? 'true' : 'false' ?>;

function createHallReverb(ctx) {
    if (ctx._hallReverb) return ctx._hallReverb;
    const rate = ctx.sampleRate;
    const len = Math.floor(rate * 1.15);
    const impulse = ctx.createBuffer(2, len, rate);
    for (let ch = 0; ch < 2; ch++) {
        const data = impulse.getChannelData(ch);
        for (let i = 0; i < len; i++) {
            data[i] = (Math.random() * 2 - 1) * Math.pow(1 - i / len, 2.8);
        }
    }
    const conv = ctx.createConvolver();
    conv.buffer = impulse;
    ctx._hallReverb = conv;
    return conv;
}

function playQueueChime(onDone) {
    let called = false;
    const finish = () => { if (!called) { called = true; onDone(); } };
    try {
        const style = localStorage.getItem('simklinik_chime_style') || 'bandara';
        if (style === 'bandara') {
            if (!window._queueAirportAudio) {
                window._queueAirportAudio = new Audio('<?= base_url('assets/audio/bandara-chime.mp3') ?>');
            }
            const audio = window._queueAirportAudio;
            audio.currentTime = 0;
            audio.onended = finish;
            audio.onerror = finish;
            const safetyTimer = setTimeout(finish, 4000);
            const p = audio.play();
            if (p && typeof p.catch === 'function') {
                p.catch(() => { clearTimeout(safetyTimer); finish(); });
            }
            return;
        }

        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!AudioCtx) { finish(); return; }
        if (!window._queueChimeCtx) window._queueChimeCtx = new AudioCtx();
        const ctx = window._queueChimeCtx;
        if (ctx.state === 'suspended') ctx.resume();

        const presets = {
            elegan:   { freqs: [587.33, 739.99, 880.00, 1318.51], step: 0.25, dur: 1.45, wait: 1450 },
            tingtung: { freqs: [783.99, 587.33], step: 0.36, dur: 1.35, wait: 1250 },
            bandara:  { freqs: [392.00, 523.25, 659.25, 783.99], step: 0.33, dur: 1.75, wait: 1850 },
            tegas:    { freqs: [880.00, 1108.73, 1318.51, 1760.00], step: 0.19, dur: 1.15, wait: 1200 }
        };
        const cfg = presets[style] || presets.bandara;
        const now = ctx.currentTime;

        const comp = ctx.createDynamicsCompressor();
        comp.threshold.setValueAtTime(-12, now);
        comp.knee.setValueAtTime(16, now);
        comp.ratio.setValueAtTime(5, now);
        comp.connect(ctx.destination);

        const dryGain = ctx.createGain();
        dryGain.gain.setValueAtTime(0.85, now);
        dryGain.connect(comp);

        const wetGain = ctx.createGain();
        wetGain.gain.setValueAtTime(0.32, now);
        const reverb = createHallReverb(ctx);
        reverb.connect(wetGain);
        wetGain.connect(comp);

        cfg.freqs.forEach((freq, idx) => {
            const t = now + idx * cfg.step;
            const dur = idx === cfg.freqs.length - 1 ? cfg.dur : 0.9;

            const partials = [
                { mult: 1.0, peak: 0.52, decay: dur,        type: 'sine' },
                { mult: 2.0, peak: 0.18, decay: dur * 0.48, type: 'sine' },
                { mult: 3.0, peak: 0.07, decay: dur * 0.24, type: 'triangle' },
                { mult: 4.0, peak: 0.03, decay: 0.12,       type: 'sine' }
            ];
            partials.forEach(p => {
                const osc = ctx.createOscillator();
                const g = ctx.createGain();
                osc.type = p.type;
                osc.frequency.setValueAtTime(freq * p.mult, t);

                g.gain.setValueAtTime(0.0001, t);
                g.gain.linearRampToValueAtTime(p.peak, t + 0.008);
                g.gain.exponentialRampToValueAtTime(0.0001, t + p.decay);

                osc.connect(g);
                g.connect(dryGain);
                g.connect(reverb);
                osc.start(t);
                osc.stop(t + p.decay + 0.06);
            });
        });

        setTimeout(onDone, cfg.wait);
    } catch (e) {
        onDone();
    }
}

function speakQueue(queueNo, patientName, polyName) {
    if (!voiceEnabled || !('speechSynthesis' in window)) return;
    const synth = window.speechSynthesis;
    const spokenNo = String(queueNo || '').replace('-', ' ');
    const text = `Nomor antrian ${spokenNo}, atas nama ${patientName}, silakan menuju ${polyName}`;
    const utter = new SpeechSynthesisUtterance(text);
    utter.lang = 'id-ID';
    utter.rate = 0.92;

    const voices = synth.getVoices ? synth.getVoices() : [];
    const idVoice = voices.find(v => (v.lang || '').toLowerCase().startsWith('id'));
    if (idVoice) {
        utter.voice = idVoice;
    }

    // Simpan referensi global agar tidak di-GC browser saat berbicara
    window._activeQueueUtterance = utter;

    const startSpeak = () => {
        try {
            synth.speak(utter);
        } catch (e) {
            // abaikan error TTS browser
        }
    };

    playQueueChime(() => {
        if (synth.speaking || synth.pending) {
            synth.cancel();
            setTimeout(startSpeak, 80);
        } else {
            startSpeak();
        }
    });
}

$(document).on('click', '.js-queue-action', function () {
    const $btn = $(this);
    const $row = $btn.closest('tr');
    const id = $btn.data('id');
    const status = $btn.data('status');
    KlinikUI.setBtnLoading($btn, true, '...');
    $.post('<?= base_url('antrian/status/') ?>' + id, { status: status })
        .done(function (res) {
            if (res.status === 'success') {
                KlinikUI.toastSuccess(res.message);
                if (status === 'dipanggil') {
                    KlinikUI.setBtnLoading($btn, false);
                    $row.addClass('table-warning').attr('data-status', 'dipanggil');
                    $row.find('.js-status-cell').html('<span class="badge badge-amber">Dipanggil</span>');
                    speakQueue($btn.data('queue'), $btn.data('patient'), $btn.data('poly'));
                    return;
                }
                setTimeout(() => location.reload(), 600);
            } else {
                KlinikUI.toastError(res.message);
                KlinikUI.setBtnLoading($btn, false);
            }
        })
        .fail(xhr => {
            KlinikUI.toastError(xhr.responseJSON?.message || 'Gagal memperbarui antrian.');
            KlinikUI.setBtnLoading($btn, false);
        });
});

$(document).on('click', '.js-queue-cancel', function () {
    const id = $(this).data('id');
    KlinikUI.confirm({
        title: 'Batalkan Antrian?',
        text: 'Antrian ini akan ditandai batal.',
        confirmButtonColor: '#e11d48',
        confirmButtonText: 'Ya, Batalkan'
    }).then((res) => {
        if (res.isConfirmed) {
            $.post('<?= base_url('antrian/status/') ?>' + id, { status: 'batal' })
                .done(() => location.reload())
                .fail(() => KlinikUI.toastError('Gagal membatalkan antrian.'));
        }
    });
});

// Registration Modal Logic
$(function () {
    const $modalReg = $('#modalRegistrasi');
    if (!$modalReg.length) return;

    const allDoctorOptions = $('#doctorSelect option').clone();

    $('#selectPatient').select2({
        theme: 'bootstrap-5',
        dropdownParent: $modalReg,
        placeholder: 'Ketik No. RM, NIK, No. BPJS, Nama, atau No. HP...',
        allowClear: true,
        ajax: {
            url: '<?= base_url('registrasi/search-patient') ?>',
            dataType: 'json',
            delay: 250,
            data: params => ({ q: params.term || '' }),
            processResults: data => data
        }
    });

    function showPatientCard(p) {
        $('#infoNoRm').text(p.no_rm);
        $('#infoName').text(p.full_name);
        $('#infoAge').text(p.age || '-');
        $('#infoBpjs').text(p.no_bpjs || '-');
        $('#infoPhone').text(p.phone || '-');
        if (parseInt(p.has_allergy) === 1) {
            $('#infoAllergyBadge').html('<span class="badge badge-rose"><i class="bi bi-exclamation-triangle-fill me-1"></i>Alergi: ' + (p.allergy_notes || 'Ya') + '</span>');
        } else {
            $('#infoAllergyBadge').html('<span class="badge badge-emerald">Tidak Ada Alergi</span>');
        }
        $('#selectedPatientInfo').removeClass('d-none');
    }

    $('#selectPatient').on('select2:select', function (e) {
        showPatientCard(e.params.data);
    });

    $('#guarantorSelect').on('change', function () {
        if (!<?= $isIgdMode ? 'true' : 'false' ?>) {
            $('#bpjsSepWrapper').toggleClass('d-none', $(this).val() !== 'bpjs');
        }
    });

    const DOC_SCHEDULE_INFO = <?= json_encode($docScheduleInfo ?? []) ?>;
    function updateDoctorScheduleBadge() {
        const docId = String($('#doctorSelect').val() || '');
        const $badge = $('#doctorScheduleBadge');
        if (!docId || !DOC_SCHEDULE_INFO[docId]) {
            $badge.html('');
            return;
        }
        const info = DOC_SCHEDULE_INFO[docId];
        if (!info.has_schedules) {
            $badge.html('<span class="text-muted"><i class="bi bi-clock me-1"></i>Jadwal fleksibel (kuota terbuka)</span>');
            return;
        }
        if (!info.practicing_today && !<?= $isIgdMode ? 'true' : 'false' ?>) {
            $badge.html('<span class="text-rose fw-semibold"><i class="bi bi-exclamation-circle me-1"></i>Tidak ada jadwal praktik hari ini</span>');
            return;
        }
        const remaining = Math.max(0, (info.quota || 0) - (info.used || 0));
        const cls = remaining > 0 ? 'text-teal' : 'text-rose fw-semibold';
        $badge.html(`<span class="${cls}"><i class="bi bi-calendar-check me-1"></i>Praktik: ${info.hours || '24 Jam'} &bull; Sisa Kuota: ${remaining}/${info.quota}</span>`);
    }

    $('#doctorSelect').on('change', updateDoctorScheduleBadge);
    updateDoctorScheduleBadge();

    $('#polySelect').on('change', function () {
        const polyId = $(this).val();
        $('#doctorSelect').empty().append('<option value="">-- Pilih Dokter --</option>');
        let firstDoc = '';
        allDoctorOptions.each(function () {
            if ($(this).val() && (!polyId || $(this).data('poly') == polyId)) {
                $('#doctorSelect').append($(this).clone());
                if (!firstDoc) firstDoc = $(this).val();
            }
        });
        if (firstDoc) $('#doctorSelect').val(firstDoc);
        updateDoctorScheduleBadge();
    });

    $('#formQuickPatient').on('submit', function (e) {
        e.preventDefault();
        const $btn = $('#btnSaveQuickPatient');
        KlinikUI.setBtnLoading($btn, true, 'Menyimpan...');
        $.post('<?= base_url('registrasi/quick-patient') ?>', $(this).serialize())
            .done(function (res) {
                if (res.status === 'success') {
                    const p = res.data;
                    const opt = new Option(p.text, p.id, true, true);
                    $('#selectPatient').append(opt).trigger('change');
                    showPatientCard(p);
                    bootstrap.Collapse.getOrCreateInstance(document.getElementById('collapseQuickPatient')).hide();
                    $('#formQuickPatient')[0].reset();
                    KlinikUI.toastSuccess(res.message);
                } else {
                    KlinikUI.toastError(res.message);
                }
            })
            .fail(xhr => KlinikUI.toastError(xhr.responseJSON?.message || 'Gagal menyimpan pasien.'))
            .always(() => KlinikUI.setBtnLoading($btn, false));
    });

    $('#formRegistrasi').on('submit', function () {
        KlinikUI.setBtnLoading($('#btnSubmitReg'), true, 'Memproses...');
    });

    // Auto open modal when navigated via ?register=1
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('register') === '1') {
        bootstrap.Modal.getOrCreateInstance($modalReg[0]).show();
    }
});

const ticketPrintModal = new bootstrap.Modal(document.getElementById('modalTicketPrint'));
$(document).on('click', '.js-open-ticket', function () {
    $('#ticketModalNo').text($(this).data('no') || '');
    $('#ticketPrintFrame').attr('src', $(this).data('url'));
    ticketPrintModal.show();
});
$('#btnPrintTicketFrame').on('click', function () {
    const f = document.getElementById('ticketPrintFrame');
    if (f && f.contentWindow) { f.contentWindow.focus(); f.contentWindow.print(); }
});
$('#modalTicketPrint').on('hidden.bs.modal', function () { $('#ticketPrintFrame').attr('src', 'about:blank'); });
</script>
<?= $this->endSection() ?>
