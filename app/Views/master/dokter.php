<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$days = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
?>
<div class="kl-card">
    <div class="kl-card-header">
        <h6 class="mb-0 fw-bold"><i class="bi bi-heart-pulse text-teal me-2"></i>Daftar Dokter &amp; Jadwal Praktik</h6>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= base_url('jadwal-dokter/display') ?>" target="_blank" class="btn btn-outline-teal btn-sm">
                <i class="bi bi-tv me-1"></i>Display TV Jadwal Dokter
            </a>
            <button type="button" class="btn btn-teal btn-sm" data-bs-toggle="modal" data-bs-target="#modalAddDoctor">
                <i class="bi bi-plus-lg me-1"></i>Tambah Dokter
            </button>
        </div>
    </div>
    <div class="kl-card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle js-datatable">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Dokter &amp; Spesialisasi</th>
                        <th>Poliklinik</th>
                        <th>SIP / IHS</th>
                        <th>Tarif Jasa</th>
                        <th>Jadwal Praktik</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($doctors as $d): ?>
                        <?php $docScheds = $schedMap[(int) $d['id']] ?? []; ?>
                        <tr>
                            <td class="fw-bold"><?= esc($d['code']) ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <?php if (! empty($d['photo_path'])): ?>
                                        <img src="<?= base_url($d['photo_path']) ?>" alt="<?= esc($d['full_name']) ?>" class="rounded-circle border object-fit-cover flex-shrink-0" style="width:42px;height:42px;">
                                    <?php else: ?>
                                        <span class="rounded-circle bg-teal-subtle text-teal border border-teal-subtle d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0" style="width:42px;height:42px;font-size:0.85rem;">
                                            <?= esc(mb_strtoupper(mb_substr(preg_replace('/^(dr\.?|drg\.?)\s*/i', '', $d['full_name']), 0, 2))) ?>
                                        </span>
                                    <?php endif; ?>
                                    <div>
                                        <div class="fw-semibold"><?= esc($d['full_name']) ?></div>
                                        <small class="text-muted"><?= esc($d['specialization']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge badge-teal"><?= esc($d['poly_name']) ?></span></td>
                            <td class="small">
                                <div>SIP: <?= esc($d['sip_number'] ?: '-') ?></div>
                                <div class="text-muted">IHS: <code><?= esc($d['ihs_practitioner_id'] ?: '-') ?></code></div>
                            </td>
                            <td class="tabular-nums"><?= $d['consultation_fee'] !== null ? format_rupiah($d['consultation_fee']) : '<span class="text-muted small">Ikut Poli</span>' ?></td>
                            <td class="small">
                                <?php if ($docScheds === []): ?>
                                    <span class="text-muted">Belum ada jadwal</span>
                                <?php else: ?>
                                    <?php foreach ($docScheds as $sc): ?>
                                        <div class="d-flex align-items-center gap-1 mb-1">
                                            <span class="badge bg-light text-dark border tabular-nums">
                                                <?= $days[(int) $sc['day_of_week']] ?? '' ?> <?= substr($sc['start_time'], 0, 5) ?>-<?= substr($sc['end_time'], 0, 5) ?>
                                            </span>
                                            <form action="<?= base_url('master/dokter/jadwal/delete/' . (int) $sc['id']) ?>" method="post" class="d-inline js-confirm-delete">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-link text-danger p-0 lh-1" title="Hapus jadwal"><i class="bi bi-x-circle"></i></button>
                                            </form>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                <button type="button" class="btn btn-outline-teal btn-sm py-0 px-2 mt-1 js-add-schedule" data-id="<?= (int) $d['id'] ?>" data-name="<?= esc($d['full_name']) ?>">
                                    + Jadwal
                                </button>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-light btn-sm border js-edit-doc" data-doc='<?= esc(json_encode($d), 'attr') ?>'>
                                    <i class="bi bi-pencil-square me-1"></i>Edit
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Add Doctor -->
<div class="modal fade" id="modalAddDoctor" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form action="<?= base_url('master/dokter/store') ?>" method="post" enctype="multipart/form-data" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Tambah Dokter Baru</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Kode Dokter</label>
                        <input type="text" name="code" class="form-control" placeholder="DR-007" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Nama Lengkap &amp; Gelar</label>
                        <input type="text" name="full_name" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Spesialisasi</label>
                        <input type="text" name="specialization" class="form-control" placeholder="Dokter Umum / Sp.A" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Poliklinik</label>
                        <select name="polyclinic_id" class="form-select" required>
                            <?php foreach ($polis as $pol): ?>
                                <option value="<?= (int) $pol['id'] ?>"><?= esc($pol['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Akun Login User (Opsional)</label>
                        <select name="user_id" class="form-select">
                            <option value="">-- Tanpa Akun --</option>
                            <?php foreach ($doctorUsers as $u): ?>
                                <option value="<?= (int) $u['id'] ?>"><?= esc($u['full_name']) ?> (<?= esc($u['username']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tarif Jasa Khusus (Rp)</label>
                        <input type="number" name="consultation_fee" class="form-control" placeholder="Kosongkan = ikut tarif poli">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">No. SIP</label>
                        <input type="text" name="sip_number" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">No. STR</label>
                        <input type="text" name="str_number" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">IHS Practitioner (SATUSEHAT)</label>
                        <input type="text" name="ihs_practitioner_id" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Foto Dokter <span class="text-muted fw-normal">(Opsional, PNG/JPG/WEBP maks 2MB untuk Display TV)</span></label>
                        <input type="file" name="photo" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal">Simpan Dokter</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Doctor -->
<div class="modal fade" id="modalEditDoctor" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form id="formEditDoctor" method="post" enctype="multipart/form-data" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Edit Data Dokter</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Kode</label>
                        <input type="text" name="code" id="ed_code" class="form-control" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Nama Lengkap</label>
                        <input type="text" name="full_name" id="ed_full_name" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Spesialisasi</label>
                        <input type="text" name="specialization" id="ed_specialization" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Poliklinik</label>
                        <select name="polyclinic_id" id="ed_polyclinic_id" class="form-select" required>
                            <?php foreach ($polis as $pol): ?>
                                <option value="<?= (int) $pol['id'] ?>"><?= esc($pol['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Akun Login User</label>
                        <select name="user_id" id="ed_user_id" class="form-select">
                            <option value="">-- Tanpa Akun --</option>
                            <?php foreach ($doctorUsers as $u): ?>
                                <option value="<?= (int) $u['id'] ?>"><?= esc($u['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tarif Khusus (Rp)</label>
                        <input type="number" name="consultation_fee" id="ed_consultation_fee" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">SIP</label>
                        <input type="text" name="sip_number" id="ed_sip_number" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">STR</label>
                        <input type="text" name="str_number" id="ed_str_number" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">IHS Practitioner</label>
                        <input type="text" name="ihs_practitioner_id" id="ed_ihs_practitioner_id" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Foto Dokter <span class="text-muted fw-normal">(PNG/JPG/WEBP maks 2MB)</span></label>
                        <div class="d-flex align-items-center gap-3">
                            <img id="ed_photo_preview" src="" alt="Preview Foto" class="rounded-circle border object-fit-cover d-none" style="width:52px;height:52px;">
                            <div class="flex-grow-1">
                                <input type="file" name="photo" class="form-control form-control-sm" accept="image/png,image/jpeg,image/webp">
                                <div class="form-check mt-1 d-none" id="ed_remove_photo_wrap">
                                    <input class="form-check-input" type="checkbox" name="remove_photo" value="1" id="ed_remove_photo">
                                    <label class="form-check-label small text-danger" for="ed_remove_photo">Hapus foto saat ini</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="ed_is_active">
                            <label class="form-check-label small fw-semibold" for="ed_is_active">Dokter Aktif</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tambah Jadwal -->
<div class="modal fade" id="modalAddSchedule" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm">
        <form id="formAddSchedule" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Tambah Jadwal: <span id="schedDocName"></span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Hari</label>
                    <select name="day_of_week" class="form-select" required>
                        <?php foreach ($days as $num => $dName): ?>
                            <option value="<?= $num ?>"><?= $dName ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Jam Mulai</label>
                        <input type="time" name="start_time" class="form-control" value="08:00" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Jam Selesai</label>
                        <input type="time" name="end_time" class="form-control" value="15:00" required>
                    </div>
                </div>
                <div>
                    <label class="form-label small fw-semibold">Kuota Pasien</label>
                    <input type="number" name="quota" class="form-control" value="30" min="1" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-teal btn-sm w-100">Simpan Jadwal</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).on('click', '.js-edit-doc', function () {
    const d = $(this).data('doc');
    $('#formEditDoctor').attr('action', '<?= base_url('master/dokter/update/') ?>' + d.id);
    $('#ed_code').val(d.code);
    $('#ed_full_name').val(d.full_name);
    $('#ed_specialization').val(d.specialization);
    $('#ed_polyclinic_id').val(d.polyclinic_id);
    $('#ed_user_id').val(d.user_id || '');
    $('#ed_consultation_fee').val(d.consultation_fee || '');
    $('#ed_sip_number').val(d.sip_number || '');
    $('#ed_str_number').val(d.str_number || '');
    $('#ed_ihs_practitioner_id').val(d.ihs_practitioner_id || '');
    $('#ed_is_active').prop('checked', parseInt(d.is_active) === 1);
    $('#ed_remove_photo').prop('checked', false);
    if (d.photo_path) {
        $('#ed_photo_preview').attr('src', '<?= base_url() ?>' + d.photo_path).removeClass('d-none');
        $('#ed_remove_photo_wrap').removeClass('d-none');
    } else {
        $('#ed_photo_preview').addClass('d-none').attr('src', '');
        $('#ed_remove_photo_wrap').addClass('d-none');
    }
    new bootstrap.Modal(document.getElementById('modalEditDoctor')).show();
});

$(document).on('click', '.js-add-schedule', function () {
    $('#formAddSchedule').attr('action', '<?= base_url('master/dokter/jadwal/store/') ?>' + $(this).data('id'));
    $('#schedDocName').text($(this).data('name'));
    new bootstrap.Modal(document.getElementById('modalAddSchedule')).show();
});
</script>
<?= $this->endSection() ?>
