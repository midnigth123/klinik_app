<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="kl-card">
    <div class="kl-card-header">
        <div>
            <h6 class="mb-0 fw-bold"><i class="bi bi-person-vcard text-teal me-2"></i>Daftar Pasien Terdaftar</h6>
        </div>
        <?php if (can_menu('registrasi')): ?>
        <button type="button" class="btn btn-teal btn-sm" data-bs-toggle="modal" data-bs-target="#modalAddPatient">
            <i class="bi bi-plus-lg me-1"></i>Tambah Pasien Baru
        </button>
        <?php endif; ?>
    </div>
    <div class="kl-card-body">
        <?php if ($patients === []): ?>
            <div class="kl-empty-state">
                <i class="bi bi-people"></i>
                <div class="fw-semibold">Belum ada data pasien</div>
                <small>Klik tombol Tambah Pasien Baru untuk mendaftarkan pasien pertama.</small>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle js-datatable">
                    <thead>
                        <tr>
                            <th>No. RM</th>
                            <th>Nama Pasien</th>
                            <th>NIK / BPJS</th>
                            <th>Gender / Umur</th>
                            <th>Kontak</th>
                            <th>Alergi &amp; Consent</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($patients as $p): ?>
                            <tr>
                                <td class="tabular-nums fw-bold text-teal"><?= esc($p['no_rm']) ?></td>
                                <td>
                                    <div class="fw-semibold"><?= esc($p['full_name']) ?></div>
                                    <?php if (!empty($p['ihs_patient_id'])): ?>
                                        <small class="text-muted">IHS: <code><?= esc($p['ihs_patient_id']) ?></code></small>
                                    <?php endif; ?>
                                </td>
                                <td class="tabular-nums small">
                                    <div>NIK: <?= esc($p['nik'] ?: '-') ?></div>
                                    <div class="text-muted">BPJS: <?= esc($p['no_bpjs'] ?: '-') ?></div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border"><?= $p['gender'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></span>
                                    <div class="small text-muted mt-1"><?= esc(hitung_umur($p['birth_date'])) ?></div>
                                </td>
                                <td class="small">
                                    <div><?= esc($p['phone'] ?: '-') ?></div>
                                    <div class="text-muted text-truncate" style="max-width: 180px;"><?= esc($p['address'] ?: '-') ?></div>
                                </td>
                                <td>
                                    <?php if ((int) $p['has_allergy'] === 1): ?>
                                        <span class="badge badge-rose mb-1 d-inline-block"><i class="bi bi-exclamation-triangle-fill me-1"></i>Alergi</span>
                                    <?php endif; ?>
                                    <?php if ((int) $p['general_consent_signed'] === 1): ?>
                                        <span class="badge badge-emerald d-inline-block"><i class="bi bi-file-earmark-check me-1"></i>Consent OK</span>
                                    <?php else: ?>
                                        <span class="badge badge-amber d-inline-block">Belum Consent</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-light border js-open-pasien-card"
                                            data-url="<?= base_url('master/pasien/card/' . (int) $p['id'] . '?embed=1') ?>"
                                            data-rm="<?= esc($p['no_rm']) ?>" title="Cetak Kartu Pasien">
                                            <i class="bi bi-person-badge"></i>
                                        </button>
                                        <?php if (can_menu('registrasi')): ?>
                                        <button type="button" class="btn btn-light border js-edit-patient"
                                            data-patient='<?= esc(json_encode($p), 'attr') ?>'>
                                            <i class="bi bi-pencil-square me-1"></i>Edit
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

<!-- Modal Tambah Pasien -->
<div class="modal fade" id="modalAddPatient" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form action="<?= base_url('master/pasien/store') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-person-plus text-teal me-2"></i>Registrasi Master Pasien Baru</h6>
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
                            <option value="-">-</option>
                            <option value="A">A</option>
                            <option value="B">B</option>
                            <option value="AB">AB</option>
                            <option value="O">O</option>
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
                        <input type="text" name="phone" class="form-control" placeholder="0812...">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">NIK (16 Digit)</label>
                        <input type="text" name="nik" class="form-control" maxlength="16">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">No. Kartu BPJS</label>
                        <input type="text" name="no_bpjs" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">IHS Patient ID (SATUSEHAT)</label>
                        <input type="text" name="ihs_patient_id" class="form-control" placeholder="Opsional">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Alamat Lengkap</label>
                        <input type="text" name="address" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Kota / Kab.</label>
                        <input type="text" name="city" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Kontak Darurat (Nama)</label>
                        <input type="text" name="emergency_contact_name" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Hubungan</label>
                        <input type="text" name="emergency_contact_relation" class="form-control" placeholder="Suami/Istri/Orang Tua">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">No. HP Darurat</label>
                        <input type="text" name="emergency_contact_phone" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold text-rose"><i class="bi bi-exclamation-triangle me-1"></i>Catatan Riwayat Alergi (Obat/Makanan)</label>
                        <textarea name="allergy_notes" class="form-control" rows="2" placeholder="Kosongkan jika tidak ada riwayat alergi"></textarea>
                    </div>
                    <div class="col-12 bg-light p-3 rounded border">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="general_consent_signed" value="1" id="addConsentCheck" checked>
                            <label class="form-check-label fw-semibold small" for="addConsentCheck">
                                General Consent (Persetujuan Umum Pelayanan &amp; Pelepasan Informasi RME) telah ditandatangani
                            </label>
                        </div>
                        <input type="text" name="general_consent_signer" class="form-control form-control-sm mt-2" placeholder="Nama penandatangan consent (default: nama pasien)">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal"><i class="bi bi-save me-1"></i>Simpan Pasien (Auto No. RM)</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Pasien -->
<div class="modal fade" id="modalEditPatient" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form id="formEditPatient" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-pencil-square text-teal me-2"></i>Edit Data Pasien <span id="editNoRmBadge" class="badge badge-teal ms-1"></span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nama Lengkap</label>
                        <input type="text" name="full_name" id="ep_full_name" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Gender</label>
                        <select name="gender" id="ep_gender" class="form-select" required>
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Gol. Darah</label>
                        <select name="blood_type" id="ep_blood_type" class="form-select">
                            <option value="-">-</option><option value="A">A</option><option value="B">B</option><option value="AB">AB</option><option value="O">O</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tempat Lahir</label>
                        <input type="text" name="birth_place" id="ep_birth_place" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tanggal Lahir</label>
                        <input type="date" name="birth_date" id="ep_birth_date" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">No. HP</label>
                        <input type="text" name="phone" id="ep_phone" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">NIK</label>
                        <input type="text" name="nik" id="ep_nik" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">No. BPJS</label>
                        <input type="text" name="no_bpjs" id="ep_no_bpjs" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">IHS Patient ID</label>
                        <input type="text" name="ihs_patient_id" id="ep_ihs_patient_id" class="form-control">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Alamat</label>
                        <input type="text" name="address" id="ep_address" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Kota</label>
                        <input type="text" name="city" id="ep_city" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold text-rose">Catatan Alergi</label>
                        <textarea name="allergy_notes" id="ep_allergy_notes" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="col-12 bg-light p-3 rounded border">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="general_consent_signed" value="1" id="ep_general_consent_signed">
                            <label class="form-check-label fw-semibold small" for="ep_general_consent_signed">General Consent Ditandatangani</label>
                        </div>
                        <input type="text" name="general_consent_signer" id="ep_general_consent_signer" class="form-control form-control-sm mt-2" placeholder="Nama penandatangan">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal"><i class="bi bi-save me-1"></i>Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Cetak Kartu Pasien (Same Tab Window) -->
<div class="modal fade" id="modalPasienCard" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-person-badge text-teal me-2"></i>Kartu Identitas Pasien <span id="pasienCardRm" class="text-teal tabular-nums"></span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-2 bg-light">
                <iframe id="pasienCardFrame" style="width:100%;height:330px;border:0;border-radius:8px;background:#fff;"></iframe>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-teal btn-sm" id="btnPrintPasienCard"><i class="bi bi-printer me-1"></i>Cetak Kartu</button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const pasienCardModal = new bootstrap.Modal(document.getElementById('modalPasienCard'));
$(document).on('click', '.js-open-pasien-card', function () {
    $('#pasienCardRm').text($(this).data('rm') || '');
    $('#pasienCardFrame').attr('src', $(this).data('url'));
    pasienCardModal.show();
});
$('#btnPrintPasienCard').on('click', function () {
    const f = document.getElementById('pasienCardFrame');
    if (f && f.contentWindow) { f.contentWindow.focus(); f.contentWindow.print(); }
});
$('#modalPasienCard').on('hidden.bs.modal', function () { $('#pasienCardFrame').attr('src', 'about:blank'); });
$(document).on('click', '.js-edit-patient', function () {
    const p = $(this).data('patient');
    $('#formEditPatient').attr('action', '<?= base_url('master/pasien/update/') ?>' + p.id);
    $('#editNoRmBadge').text(p.no_rm);
    $('#ep_full_name').val(p.full_name);
    $('#ep_gender').val(p.gender);
    $('#ep_blood_type').val(p.blood_type || '-');
    $('#ep_birth_place').val(p.birth_place || '');
    $('#ep_birth_date').val(p.birth_date);
    $('#ep_phone').val(p.phone || '');
    $('#ep_nik').val(p.nik || '');
    $('#ep_no_bpjs').val(p.no_bpjs || '');
    $('#ep_ihs_patient_id').val(p.ihs_patient_id || '');
    $('#ep_address').val(p.address || '');
    $('#ep_city').val(p.city || '');
    $('#ep_allergy_notes').val(p.allergy_notes || '');
    $('#ep_general_consent_signed').prop('checked', parseInt(p.general_consent_signed) === 1);
    $('#ep_general_consent_signer').val(p.general_consent_signer || '');
    new bootstrap.Modal(document.getElementById('modalEditPatient')).show();
});
</script>
<?= $this->endSection() ?>
