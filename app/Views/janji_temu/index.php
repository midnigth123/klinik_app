<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$statusCounts = ['all' => count($appointments), 'terjadwal' => 0, 'dikonfirmasi' => 0, 'hadir' => 0, 'batal' => 0];
foreach ($appointments as $a) {
    $st = $a['status'] ?? 'terjadwal';
    if (isset($statusCounts[$st])) {
        $statusCounts[$st]++;
    }
}
$clinicName = $clinicSetting['clinic_name'] ?? 'Klinik Medika Nusantara';

$formatWaPhone = static function (?string $phone): string {
    $digits = preg_replace('/\D+/', '', (string) $phone);
    if ($digits === '') {
        return '';
    }
    if (str_starts_with($digits, '0')) {
        return '62' . substr($digits, 1);
    }
    if (str_starts_with($digits, '8')) {
        return '62' . $digits;
    }
    return $digits;
};
?>

<!-- Filter & Action Card -->
<div class="kl-card mb-3">
    <div class="kl-card-body py-3">
        <form method="get" action="<?= base_url('janji-temu') ?>" class="row g-3 align-items-end">
            <div class="col-sm-6 col-md-3">
                <label class="form-label small fw-semibold mb-1">Tanggal Janji Temu</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="bi bi-calendar-event text-teal"></i></span>
                    <input type="date" name="date" class="form-control" value="<?= esc($filterDate) ?>">
                </div>
            </div>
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
            <div class="col-md-5 d-flex flex-wrap gap-2 justify-content-md-end">
                <button type="submit" class="btn btn-teal btn-sm"><i class="bi bi-funnel me-1"></i>Terapkan</button>
                <a href="<?= base_url('antrian?type=rawat_jalan') ?>" class="d-none"></a>
                <a href="<?= base_url('booking' . (session()->get('tenant_code') ? '?tenant=' . urlencode((string) session()->get('tenant_code')) : '')) ?>" target="_blank" class="btn btn-light border btn-sm" title="Buka Halaman Booking Online Pasien">
                    <i class="bi bi-globe text-teal me-1"></i>Form Booking Online
                </a>
                <a href="<?= base_url('janji-temu?scope=upcoming') ?>" class="btn btn-outline-teal btn-sm <?= $showAllDates ? 'active' : '' ?>">
                    <i class="bi bi-calendar-range me-1"></i>Semua Mendatang
                </a>
                <button type="button" class="btn btn-teal btn-sm" data-bs-toggle="modal" data-bs-target="#modalAddAppointment">
                    <i class="bi bi-calendar-plus me-1"></i>Buat Janji Temu
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Daftar Janji Temu -->
<div class="kl-card">
    <div class="kl-card-header flex-wrap">
        <div class="d-flex align-items-center gap-2">
            <span class="rounded-3 bg-teal-soft text-teal d-inline-flex align-items-center justify-content-center" style="width:36px;height:36px;">
                <i class="bi bi-calendar2-check-fill"></i>
            </span>
            <div>
                <h6 class="mb-0 fw-bold">
                    <?= $showAllDates ? 'Daftar Janji Temu Mendatang' : 'Daftar Janji Temu (' . format_tgl_indo($filterDate) . ')' ?>
                </h6>
                <small class="text-muted">Klik <strong>Kirim WA</strong> untuk pengingat otomatis atau <strong>Check-in</strong> saat pasien tiba</small>
            </div>
        </div>

        <div class="kl-filter-pills" data-target-table="#tblAppointments">
            <button type="button" class="kl-filter-pill active" data-status="">
                Semua <span class="kl-filter-count"><?= $statusCounts['all'] ?></span>
            </button>
            <button type="button" class="kl-filter-pill" data-status="terjadwal">
                Terjadwal <span class="kl-filter-count"><?= $statusCounts['terjadwal'] ?></span>
            </button>
            <button type="button" class="kl-filter-pill" data-status="dikonfirmasi">
                Dikonfirmasi <span class="kl-filter-count"><?= $statusCounts['dikonfirmasi'] ?></span>
            </button>
            <button type="button" class="kl-filter-pill" data-status="hadir">
                Hadir <span class="kl-filter-count"><?= $statusCounts['hadir'] ?></span>
            </button>
        </div>
    </div>

    <div class="kl-card-body">
        <?php if ($appointments === []): ?>
            <div class="kl-empty-state">
                <i class="bi bi-calendar2-plus"></i>
                <div class="fw-semibold">Belum ada janji temu pada tanggal ini</div>
                <p class="small text-muted mb-3">Jadwalkan kontrol ulang atau reservasi pasien agar antrian lebih tertata.</p>
                <button type="button" class="btn btn-teal btn-sm px-3" data-bs-toggle="modal" data-bs-target="#modalAddAppointment">
                    <i class="bi bi-calendar-plus me-1"></i>Buat Janji Temu Baru
                </button>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle js-datatable" id="tblAppointments">
                    <thead>
                        <tr>
                            <th>Jadwal</th>
                            <th>Pasien &amp; WhatsApp</th>
                            <th>Poliklinik &amp; Dokter</th>
                            <th>Keperluan / Catatan</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($appointments as $a): ?>
                            <?php
                            $waNumber = $formatWaPhone($a['patient_phone']);
                            $waMsg    = sprintf(
                                "Halo Bapak/Ibu %s,\nKami dari *%s* mengingatkan jadwal janji temu / kontrol Anda:\n• Tanggal: %s\n• Jam: %s WIB\n• Poli: %s\n• Dokter: %s\n\nMohon hadir 15 menit sebelum jadwal. Balas pesan ini untuk konfirmasi kehadiran. Terima kasih.",
                                $a['patient_name'],
                                $clinicName,
                                format_tgl_indo($a['appointment_date']),
                                $a['appointment_time'],
                                $a['poly_name'] ?? '-',
                                $a['doctor_name'] ?? '-'
                            );
                            $waUrl = $waNumber !== '' ? ('https://wa.me/' . $waNumber . '?text=' . rawurlencode($waMsg)) : '';
                            $statusBadge = match ($a['status']) {
                                'dikonfirmasi' => '<span class="badge badge-teal"><i class="bi bi-check2-circle me-1"></i>Dikonfirmasi</span>',
                                'hadir'        => '<span class="badge badge-emerald"><i class="bi bi-person-check me-1"></i>Hadir / Antrian</span>',
                                'batal'        => '<span class="badge badge-rose"><i class="bi bi-x-circle me-1"></i>Batal</span>',
                                default        => '<span class="badge badge-amber"><i class="bi bi-clock me-1"></i>Terjadwal</span>',
                            };
                            ?>
                            <tr data-status="<?= esc($a['status']) ?>">
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="fw-bold text-teal tabular-nums fs-6"><?= esc($a['appointment_time']) ?> WIB</span>
                                        <?php if (! empty($a['queue_number'])): ?>
                                            <span class="badge bg-teal-subtle text-teal border border-teal-subtle tabular-nums"><?= esc($a['queue_number']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <small class="text-muted"><?= format_tgl_indo($a['appointment_date']) ?><?= ! empty($a['booking_code']) ? ' &bull; ' . esc($a['booking_code']) : '' ?></small>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark"><?= esc($a['patient_name']) ?></div>
                                    <div class="small text-muted tabular-nums">
                                        <?php if (! empty($a['no_rm'])): ?>
                                            <span class="badge bg-light text-dark border me-1"><?= esc($a['no_rm']) ?></span>
                                        <?php endif; ?>
                                        <i class="bi bi-whatsapp text-success me-1"></i><?= esc($a['patient_phone'] ?: 'Belum ada No. HP') ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-medium"><?= esc($a['poly_name'] ?? '-') ?></div>
                                    <small class="text-muted"><?= esc($a['doctor_name'] ?? '-') ?></small>
                                </td>
                                <td>
                                    <div class="small text-secondary" style="max-width:240px;">
                                        <?= esc($a['notes'] ?: '-') ?>
                                    </div>
                                    <?php if (! empty($a['wa_reminded_at'])): ?>
                                        <span class="badge badge-emerald mt-1" style="font-size:0.68rem;">
                                            <i class="bi bi-whatsapp me-1"></i>WA Terkirim <?= date('d/m H:i', strtotime($a['wa_reminded_at'])) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td><?= $statusBadge ?></td>
                                <td class="text-end">
                                    <div class="d-inline-flex flex-wrap gap-1 justify-content-end">
                                        <?php if ($waUrl !== '' && $a['status'] !== 'batal'): ?>
                                            <a href="<?= esc($waUrl) ?>" target="_blank"
                                                class="btn btn-success btn-sm js-wa-remind"
                                                data-id="<?= (int) $a['id'] ?>" title="Kirim Pengingat WhatsApp">
                                                <i class="bi bi-whatsapp me-1"></i>Kirim WA
                                            </a>
                                        <?php endif; ?>

                                        <?php if ($a['status'] === 'terjadwal'): ?>
                                            <button type="button" class="btn btn-outline-teal btn-sm js-app-status"
                                                data-id="<?= (int) $a['id'] ?>" data-status="dikonfirmasi" title="Tandai Sudah Dikonfirmasi">
                                                <i class="bi bi-check2"></i> Konfirmasi
                                            </button>
                                        <?php endif; ?>

                                        <?php if (in_array($a['status'], ['terjadwal', 'dikonfirmasi'], true)): ?>
                                            <button type="button" class="btn btn-teal btn-sm js-app-checkin"
                                                data-id="<?= (int) $a['id'] ?>"
                                                data-name="<?= esc($a['patient_name']) ?>">
                                                <i class="bi bi-box-arrow-in-right me-1"></i>Check-in
                                            </button>
                                            <button type="button" class="btn btn-light border btn-sm text-danger js-app-status"
                                                data-id="<?= (int) $a['id'] ?>" data-status="batal" title="Batalkan Janji Temu">
                                                <i class="bi bi-x-lg"></i>
                                            </button>
                                        <?php elseif ($a['status'] === 'hadir' && ! empty($a['visit_id'])): ?>
                                            <a href="<?= base_url('rme/visit/' . (int) $a['visit_id']) ?>" class="btn btn-outline-teal btn-sm">
                                                <i class="bi bi-clipboard2-pulse me-1"></i>Buka RME
                                            </a>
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

<!-- Modal Tambah Janji Temu -->
<div class="modal fade" id="modalAddAppointment" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form action="<?= base_url('janji-temu/store') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-calendar-plus text-teal me-2"></i>Buat Janji Temu Baru</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-light border small py-2 mb-3">
                    <i class="bi bi-info-circle text-teal me-1"></i>
                    Pilih pasien terdaftar di bawah, atau langsung ketik <strong>Nama &amp; No. WhatsApp</strong> untuk pasien baru.
                </div>

                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Cari Pasien Terdaftar (Opsional)</label>
                        <select name="patient_id" id="selectAppPatient" class="form-select"></select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nama Lengkap Pasien <span class="text-danger">*</span></label>
                        <input type="text" name="patient_name" id="appPatientName" class="form-control" placeholder="Nama pasien" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">No. HP / WhatsApp</label>
                        <input type="text" name="patient_phone" id="appPatientPhone" class="form-control" placeholder="contoh: 081234567890">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Poliklinik <span class="text-danger">*</span></label>
                        <select name="polyclinic_id" class="form-select" required>
                            <option value="">-- Pilih Poliklinik --</option>
                            <?php foreach ($polis as $pol): ?>
                                <option value="<?= (int) $pol['id'] ?>"><?= esc($pol['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Dokter <span class="text-danger">*</span></label>
                        <select name="doctor_id" class="form-select" required>
                            <option value="">-- Pilih Dokter --</option>
                            <?php foreach ($doctors as $doc): ?>
                                <option value="<?= (int) $doc['id'] ?>"><?= esc($doc['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tanggal Janji Temu <span class="text-danger">*</span></label>
                        <input type="date" name="appointment_date" class="form-control" value="<?= esc($filterDate ?: date('Y-m-d')) ?>" min="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Jam Kunjungan</label>
                        <input type="time" name="appointment_time" class="form-control" value="09:00" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Penjamin</label>
                        <select name="guarantor_type" class="form-select">
                            <option value="umum">Umum / Pribadi</option>
                            <option value="bpjs">BPJS Kesehatan</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Keperluan / Rencana Tindakan</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Misal: Kontrol behel, penambalan gigi geraham, atau konsultasi ulang..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal"><i class="bi bi-check2-circle me-1"></i>Simpan Janji Temu</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Check-in & Lengkapi Data Master Pasien -->
<div class="modal fade" id="modalCheckinPatient" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form id="formCheckinPatient" class="modal-content">
            <input type="hidden" id="ci_app_id">
            <div class="modal-header">
                <div>
                    <h6 class="modal-title fw-bold mb-0">
                        <i class="bi bi-person-vcard text-teal me-2"></i>Check-in &amp; Lengkapi Data Master Pasien
                    </h6>
                    <small class="text-muted" id="ci_visit_subtitle">-</small>
                </div>
                <span class="badge ms-auto me-2" id="ci_patient_badge">-</span>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert small py-2 mb-3" id="ci_missing_alert"></div>

                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" id="ci_full_name" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold mb-1">Jenis Kelamin <span class="text-danger">*</span></label>
                        <select name="gender" id="ci_gender" class="form-select form-select-sm" required>
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold mb-1">Gol. Darah</label>
                        <select name="blood_type" id="ci_blood_type" class="form-select form-select-sm">
                            <option value="-">-</option>
                            <option value="A">A</option>
                            <option value="B">B</option>
                            <option value="AB">AB</option>
                            <option value="O">O</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold mb-1">Tempat Lahir</label>
                        <input type="text" name="birth_place" id="ci_birth_place" class="form-control form-control-sm" placeholder="Kota lahir">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold mb-1">Tanggal Lahir <span class="text-danger">*</span></label>
                        <input type="date" name="birth_date" id="ci_birth_date" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold mb-1">No. HP / WhatsApp <span class="text-danger">*</span></label>
                        <input type="text" name="phone" id="ci_phone" class="form-control form-control-sm" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">NIK (16 Digit)</label>
                        <input type="text" name="nik" id="ci_nik" class="form-control form-control-sm" maxlength="16" placeholder="Isi NIK pasien">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">No. Kartu BPJS</label>
                        <input type="text" name="no_bpjs" id="ci_no_bpjs" class="form-control form-control-sm" placeholder="13 digit No. BPJS (jika peserta BPJS)">
                    </div>

                    <div class="col-md-8">
                        <label class="form-label small fw-semibold mb-1">Alamat Lengkap</label>
                        <input type="text" name="address" id="ci_address" class="form-control form-control-sm" placeholder="Jalan, RT/RW, Kelurahan">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold mb-1">Kota / Kabupaten</label>
                        <input type="text" name="city" id="ci_city" class="form-control form-control-sm" placeholder="Kota">
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-semibold mb-1">Riwayat Alergi</label>
                        <input type="text" name="allergy_notes" id="ci_allergy_notes" class="form-control form-control-sm" placeholder="Kosongkan jika tidak ada riwayat alergi">
                    </div>

                    <div class="col-12 mt-2">
                        <div class="p-2 rounded-3 bg-light border">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="general_consent_signed" value="1" id="ci_consent">
                                <label class="form-check-label small fw-semibold" for="ci_consent">
                                    General Consent (Persetujuan Umum Pasien) sudah ditandatangani
                                </label>
                            </div>
                            <input type="text" name="general_consent_signer" id="ci_consent_signer" class="form-control form-control-sm mt-2" placeholder="Nama penandatangan consent (default: nama pasien)">
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal" id="btnSubmitCheckin">
                    <i class="bi bi-box-arrow-in-right me-1"></i>Simpan Data &amp; Check-in ke Antrian
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(function () {
    $('#selectAppPatient').select2({
        theme: 'bootstrap-5',
        dropdownParent: $('#modalAddAppointment'),
        placeholder: 'Ketik No. RM / Nama / NIK pasien...',
        allowClear: true,
        ajax: {
            url: '<?= base_url('registrasi/search-patient') ?>',
            dataType: 'json',
            delay: 250,
            data: params => ({ q: params.term || '' }),
            processResults: data => ({ results: data.results || [] })
        }
    }).on('select2:select', function (e) {
        const d = e.params.data;
        $('#appPatientName').val(d.full_name || '');
        if (d.phone) $('#appPatientPhone').val(d.phone);
    }).on('select2:clear', function () {
        $('#appPatientName').val('');
        $('#appPatientPhone').val('');
    });

    $('.js-wa-remind').on('click', function () {
        const id = $(this).data('id');
        $.post('<?= base_url('janji-temu/wa-reminded/') ?>' + id);
    });

    $('.js-app-status').on('click', function () {
        const id = $(this).data('id');
        const status = $(this).data('status');
        const label = status === 'batal' ? 'batalkan' : 'konfirmasi';
        KlinikUI.confirm({
            title: 'Ubah Status Janji Temu?',
            text: 'Anda yakin ingin menandai janji temu ini sebagai ' + label + '?'
        }).then((res) => {
            if (!res.isConfirmed) return;
            $.post('<?= base_url('janji-temu/status/') ?>' + id, { status: status })
                .done(() => location.reload())
                .fail(xhr => KlinikUI.toastError(xhr.responseJSON?.message));
        });
    });

    const checkinModalEl = document.getElementById('modalCheckinPatient');
    const checkinModal   = checkinModalEl ? new bootstrap.Modal(checkinModalEl) : null;

    $('.js-app-checkin').on('click', function () {
        const id = $(this).data('id');
        $.getJSON('<?= base_url('janji-temu/checkin-preview/') ?>' + id)
            .done(function (res) {
                const d       = res.data;
                const app     = d.appointment;
                const form    = d.form;
                const missing = d.missing_fields || [];

                $('#ci_app_id').val(app.id);
                $('#ci_visit_subtitle').text(
                    (app.poly_name || '-') + ' • ' + (app.doctor_name || '-') +
                    (app.queue_number ? ' • Antrian ' + app.queue_number : '')
                );

                const badge = $('#ci_patient_badge');
                if (d.is_new_patient) {
                    badge.attr('class', 'badge bg-warning-subtle text-warning-emphasis border border-warning-subtle ms-auto me-2')
                         .text('Pasien Baru (Buat No. RM Otomatis)');
                } else {
                    badge.attr('class', 'badge bg-success-subtle text-success border border-success-subtle ms-auto me-2')
                         .text('Pasien Lama • ' + (d.patient.no_rm || '-'));
                }

                const alertBox = $('#ci_missing_alert');
                if (missing.length > 0) {
                    alertBox.attr('class', 'alert alert-warning small py-2 mb-3')
                            .html('<i class="bi bi-exclamation-triangle-fill me-1"></i><strong>Data Master Pasien belum lengkap:</strong> ' + missing.join(', ') + '. Silakan lengkapi sebelum check-in.');
                } else {
                    alertBox.attr('class', 'alert alert-success small py-2 mb-3')
                            .html('<i class="bi bi-check-circle-fill me-1"></i>Data Master Pasien sudah lengkap. Periksa kembali lalu klik Check-in.');
                }

                $('#ci_full_name').val(form.full_name || '');
                $('#ci_gender').val(form.gender || 'L');
                $('#ci_blood_type').val(form.blood_type || '-');
                $('#ci_birth_place').val(form.birth_place || '');
                $('#ci_birth_date').val(form.birth_date || '1990-01-01');
                $('#ci_phone').val(form.phone || '');
                $('#ci_nik').val(form.nik || '');
                $('#ci_no_bpjs').val(form.no_bpjs || '');
                $('#ci_address').val(form.address || '');
                $('#ci_city').val(form.city || '');
                $('#ci_allergy_notes').val(form.allergy_notes || '');
                $('#ci_consent').prop('checked', Number(form.general_consent_signed) === 1);
                $('#ci_consent_signer').val(form.general_consent_signer || '');

                // Highlight empty/incomplete inputs
                const markEmpty = (sel, cond) => $(sel).toggleClass('border-warning', cond);
                markEmpty('#ci_nik', !form.nik);
                markEmpty('#ci_no_bpjs', app.guarantor_type === 'bpjs' && !form.no_bpjs);
                markEmpty('#ci_birth_date', !form.birth_date || form.birth_date === '1990-01-01');
                markEmpty('#ci_address', !form.address);

                checkinModal?.show();
            })
            .fail(xhr => KlinikUI.toastError(xhr.responseJSON?.message || 'Gagal memuat data pasien.'));
    });

    $('#formCheckinPatient').on('submit', function (e) {
        e.preventDefault();
        const id  = $('#ci_app_id').val();
        const btn = $('#btnSubmitCheckin');
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Memproses Check-in...');

        $.post('<?= base_url('janji-temu/checkin/') ?>' + id, $(this).serialize())
            .done(function (res) {
                checkinModal?.hide();
                KlinikUI.toastSuccess(res.message);
                setTimeout(() => location.reload(), 900);
            })
            .fail(function (xhr) {
                KlinikUI.toastError(xhr.responseJSON?.message || 'Gagal memproses check-in.');
                btn.prop('disabled', false).html('<i class="bi bi-box-arrow-in-right me-1"></i>Simpan Data &amp; Check-in ke Antrian');
            });
    });
});
</script>
<?= $this->endSection() ?>
