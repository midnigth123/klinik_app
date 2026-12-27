<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php $isIgdMode = ($mode ?? 'rawat_jalan') === 'igd'; ?>
<div class="row g-3">
    <!-- Form Registrasi Kunjungan -->
    <div class="col-lg-7">
        <div class="kl-card <?= $isIgdMode ? 'border-danger-subtle' : '' ?>">
            <div class="kl-card-header <?= $isIgdMode ? 'bg-rose-soft' : '' ?>">
                <h6 class="mb-0 fw-bold <?= $isIgdMode ? 'text-rose' : '' ?>">
                    <i class="bi <?= $isIgdMode ? 'bi-heart-pulse-fill text-rose' : 'bi-person-plus text-teal' ?> me-2"></i>
                    <?= $isIgdMode ? 'Form Registrasi Pasien IGD' : 'Form Registrasi Pasien Rawat Jalan' ?>
                </h6>
                <button type="button" class="btn btn-outline-teal btn-sm" data-bs-toggle="modal" data-bs-target="#modalQuickPatient">
                    <i class="bi bi-plus-circle me-1"></i>Daftar Pasien Baru
                </button>
            </div>
            <div class="kl-card-body">
                <form action="<?= base_url('registrasi/store') ?>" method="post" id="formRegistrasi">
                    <?= csrf_field() ?>
                    <input type="hidden" name="visit_type" value="<?= esc($mode ?? 'rawat_jalan') ?>">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Cari Pasien Lama (No. RM / NIK / No. BPJS / Nama / HP) <span class="text-danger">*</span></label>
                        <select name="patient_id" id="selectPatient" class="form-select" required></select>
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
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Penjamin / Pembayaran</label>
                            <select name="guarantor_type" id="guarantorSelect" class="form-select" required>
                                <option value="umum">Umum / Pribadi</option>
                                <option value="bpjs">BPJS Kesehatan</option>
                                <option value="asuransi">Asuransi Lainnya</option>
                            </select>
                        </div>
                        <div class="col-md-6 <?= $isIgdMode ? '' : 'd-none' ?>" id="bpjsSepWrapper">
                            <label class="form-label small fw-semibold">No. SEP / Rujukan BPJS (Opsional)</label>
                            <input type="text" name="bpjs_sep_no" class="form-control" placeholder="Contoh: SEP-20261214-0001">
                        </div>
                    </div>

                    <?php if ($isIgdMode): ?>
                        <div class="mb-3" id="triageWrapper">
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
                                    <option value="<?= (int) $pol['id'] ?>" data-type="<?= esc($pol['specialist_type']) ?>" <?= $isIgdMode ? 'selected' : '' ?>>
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
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Keluhan Awal / Keperluan Kunjungan</label>
                        <textarea name="chief_complaint" class="form-control" rows="2" placeholder="Contoh: Demam sejak 2 hari, kontrol tekanan darah, atau cabut gigi"></textarea>
                    </div>

                    <div class="form-check p-2 px-3 rounded-3 bg-light border mb-3">
                        <input class="form-check-input ms-0 me-2" type="checkbox" name="general_consent" value="1" id="regGeneralConsent" required>
                        <label class="form-check-label small" for="regGeneralConsent">
                            Pasien/wali menyetujui <strong>General Consent</strong> &amp; pemrosesan data rekam medis elektronik sesuai <strong>UU PDP (UU No. 27/2022)</strong> &amp; <strong>PMK 24/2022</strong>.
                        </label>
                    </div>

                    <button type="submit" class="btn btn-teal w-100 py-2 fw-semibold" id="btnSubmitReg">
                        <i class="bi bi-check2-circle me-1"></i>Daftarkan Kunjungan &amp; Cetak Nomor Antrian
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Kunjungan Terbaru Hari Ini -->
    <div class="col-lg-5">
        <div class="kl-card h-100">
            <div class="kl-card-header">
                <h6 class="mb-0 fw-bold"><i class="bi bi-clock-history text-teal me-2"></i>Registrasi Terbaru Hari Ini</h6>
                <a href="<?= base_url('antrian') ?>" class="btn btn-light btn-sm border">Ke Antrian</a>
            </div>
            <div class="kl-card-body p-0">
                <?php if ($recentVisits === []): ?>
                    <div class="kl-empty-state">
                        <i class="bi bi-inbox"></i>
                        <div class="fw-semibold">Belum ada kunjungan hari ini</div>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($recentVisits as $rv): ?>
                            <div class="list-group-item px-3 py-2">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="badge badge-teal tabular-nums me-1"><?= esc($rv['queue_number']) ?></span>
                                        <span class="fw-semibold"><?= esc($rv['patient_name']) ?></span>
                                    </div>
                                    <?= queue_status_badge($rv['queue_status']) ?>
                                </div>
                                <div class="small text-muted mt-1">
                                    <?= esc($rv['no_rm']) ?> &bull; <?= esc($rv['poly_name']) ?> &bull; <?= strtoupper(esc($rv['guarantor_type'])) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal Daftar Pasien Baru Cepat -->
<div class="modal fade" id="modalQuickPatient" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form id="formQuickPatient" class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-person-plus text-teal me-2"></i>Daftar Pasien Baru (Auto No. RM)</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Jenis Kelamin <span class="text-danger">*</span></label>
                        <select name="gender" class="form-select" required>
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Gol. Darah</label>
                        <select name="blood_type" class="form-select">
                            <option value="-">-</option><option value="A">A</option><option value="B">B</option><option value="AB">AB</option><option value="O">O</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tempat Lahir</label>
                        <input type="text" name="birth_place" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tanggal Lahir <span class="text-danger">*</span></label>
                        <input type="date" name="birth_date" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">No. HP / WhatsApp</label>
                        <input type="text" name="phone" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">NIK (16 Digit)</label>
                        <input type="text" name="nik" class="form-control" maxlength="16">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">No. Kartu BPJS</label>
                        <input type="text" name="no_bpjs" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Alamat</label>
                        <input type="text" name="address" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold text-rose">Riwayat Alergi (Obat/Makanan)</label>
                        <input type="text" name="allergy_notes" class="form-control" placeholder="Kosongkan jika tidak ada alergi">
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="general_consent_signed" value="1" id="qpConsent" checked>
                            <label class="form-check-label small fw-semibold" for="qpConsent">General Consent telah ditandatangani pasien/wali</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal" id="btnSaveQuickPatient"><i class="bi bi-save me-1"></i>Simpan &amp; Pilih Pasien</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(function () {
    const allDoctorOptions = $('#doctorSelect option').clone();

    $('#selectPatient').select2({
        theme: 'bootstrap-5',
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
                    bootstrap.Modal.getInstance(document.getElementById('modalQuickPatient')).hide();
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
});
</script>
<?= $this->endSection() ?>
