<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="alert alert-light border d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 mb-3">
    <div class="small text-muted">
        <i class="bi bi-shield-check text-teal me-1"></i>
        Katalog <strong>ICD-10 &amp; ICD-9-CM</strong> mengacu standar <strong>Permenkes / KMK HK.01.07/MENKES/1186/2022 &amp; 1423/2022</strong> (Umum, Gigi, Kebidanan, IGD).
    </div>
    <form action="<?= base_url('master/icd/sync-permenkes') ?>" method="post" class="m-0">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-outline-teal btn-sm">
            <i class="bi bi-cloud-download me-1"></i>Sinkron Standar Kemenkes
        </button>
    </form>
</div>
<div class="row g-3">
    <!-- ICD-10 -->
    <div class="col-lg-6">
        <div class="kl-card h-100">
            <div class="kl-card-header">
                <h6 class="mb-0 fw-bold"><i class="bi bi-journal-medical text-teal me-2"></i>Master Diagnosa ICD-10</h6>
                <div class="d-flex gap-2 flex-wrap">
                    <button type="button" class="btn btn-outline-teal btn-sm" data-bs-toggle="modal" data-bs-target="#modalImportIcd10">
                        <i class="bi bi-file-earmark-spreadsheet me-1"></i>Import Excel/CSV
                    </button>
                    <button type="button" class="btn btn-teal btn-sm" data-bs-toggle="modal" data-bs-target="#modalAddIcd10">
                        <i class="bi bi-plus-lg me-1"></i>Tambah ICD-10
                    </button>
                </div>
            </div>
            <div class="kl-card-body">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle js-datatable">
                        <thead>
                            <tr><th>Kode</th><th>Nama Diagnosa</th><th>Kategori</th><th>Status</th><th class="text-end">Aksi</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($icd10List as $ic): ?>
                                <tr>
                                    <td class="fw-bold tabular-nums text-teal"><?= esc($ic['code']) ?></td>
                                    <td class="small">
                                        <div class="fw-semibold"><?= esc($ic['name_id']) ?></div>
                                        <div class="text-muted"><?= esc($ic['name_en']) ?></div>
                                    </td>
                                    <td class="small"><?= esc($ic['category'] ?: '-') ?></td>
                                    <td><?= (int) $ic['is_active'] === 1 ? '<span class="badge badge-emerald">Aktif</span>' : '<span class="badge bg-secondary">Non-aktif</span>' ?></td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-light btn-sm border py-0 js-edit-icd10" data-item='<?= esc(json_encode($ic), 'attr') ?>'>Edit</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- ICD-9-CM -->
    <div class="col-lg-6">
        <div class="kl-card h-100">
            <div class="kl-card-header">
                <h6 class="mb-0 fw-bold"><i class="bi bi-bandaid text-teal me-2"></i>Master Prosedur ICD-9-CM</h6>
                <button type="button" class="btn btn-teal btn-sm" data-bs-toggle="modal" data-bs-target="#modalAddIcd9">
                    <i class="bi bi-plus-lg me-1"></i>Tambah ICD-9-CM
                </button>
            </div>
            <div class="kl-card-body">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle js-datatable">
                        <thead>
                            <tr><th>Kode</th><th>Nama Prosedur</th><th>Status</th><th class="text-end">Aksi</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($icd9List as $i9): ?>
                                <tr>
                                    <td class="fw-bold tabular-nums text-teal"><?= esc($i9['code']) ?></td>
                                    <td class="small">
                                        <div class="fw-semibold"><?= esc($i9['name_id']) ?></div>
                                        <div class="text-muted"><?= esc($i9['name_en']) ?></div>
                                    </td>
                                    <td><?= (int) $i9['is_active'] === 1 ? '<span class="badge badge-emerald">Aktif</span>' : '<span class="badge bg-secondary">Non-aktif</span>' ?></td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-light btn-sm border py-0 js-edit-icd9" data-item='<?= esc(json_encode($i9), 'attr') ?>'>Edit</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Add ICD-10 -->
<div class="modal fade" id="modalAddIcd10" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="<?= base_url('master/icd10/store') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header"><h6 class="modal-title fw-bold">Tambah Kode ICD-10</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-2">
                    <div class="col-md-4"><label class="form-label small fw-semibold">Kode ICD-10 *</label><input type="text" name="code" class="form-control" placeholder="A09.9" required></div>
                    <div class="col-md-8"><label class="form-label small fw-semibold">Kategori</label><input type="text" name="category" class="form-control" placeholder="Infeksi / Respirasi"></div>
                    <div class="col-12"><label class="form-label small fw-semibold">Nama Bahasa Indonesia *</label><input type="text" name="name_id" class="form-control" required></div>
                    <div class="col-12"><label class="form-label small fw-semibold">Nama Bahasa Inggris</label><input type="text" name="name_en" class="form-control"></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-teal">Simpan</button></div>
        </form>
    </div>
</div>

<!-- Modal Edit ICD-10 -->
<div class="modal fade" id="modalEditIcd10" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="formEditIcd10" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header"><h6 class="modal-title fw-bold">Edit Kode ICD-10</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-2">
                    <div class="col-md-4"><label class="form-label small fw-semibold">Kode ICD-10 *</label><input type="text" name="code" id="e10_code" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Kategori</label><input type="text" name="category" id="e10_cat" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Status</label><select name="is_active" id="e10_active" class="form-select"><option value="1">Aktif</option><option value="0">Non-aktif</option></select></div>
                    <div class="col-12"><label class="form-label small fw-semibold">Nama Bahasa Indonesia *</label><input type="text" name="name_id" id="e10_id" class="form-control" required></div>
                    <div class="col-12"><label class="form-label small fw-semibold">Nama Bahasa Inggris</label><input type="text" name="name_en" id="e10_en" class="form-control"></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-teal">Perbarui</button></div>
        </form>
    </div>
</div>

<!-- Modal Add ICD-9 -->
<div class="modal fade" id="modalAddIcd9" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="<?= base_url('master/icd9/store') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header"><h6 class="modal-title fw-bold">Tambah Kode ICD-9-CM</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-2">
                    <div class="col-md-4"><label class="form-label small fw-semibold">Kode ICD-9-CM *</label><input type="text" name="code" class="form-control" placeholder="89.03" required></div>
                    <div class="col-12"><label class="form-label small fw-semibold">Nama Bahasa Indonesia *</label><input type="text" name="name_id" class="form-control" required></div>
                    <div class="col-12"><label class="form-label small fw-semibold">Nama Bahasa Inggris</label><input type="text" name="name_en" class="form-control"></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-teal">Simpan</button></div>
        </form>
    </div>
</div>

<!-- Modal Edit ICD-9 -->
<div class="modal fade" id="modalEditIcd9" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="formEditIcd9" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header"><h6 class="modal-title fw-bold">Edit Kode ICD-9-CM</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-2">
                    <div class="col-md-6"><label class="form-label small fw-semibold">Kode ICD-9-CM *</label><input type="text" name="code" id="e9_code" class="form-control" required></div>
                    <div class="col-md-6"><label class="form-label small fw-semibold">Status</label><select name="is_active" id="e9_active" class="form-select"><option value="1">Aktif</option><option value="0">Non-aktif</option></select></div>
                    <div class="col-12"><label class="form-label small fw-semibold">Nama Bahasa Indonesia *</label><input type="text" name="name_id" id="e9_id" class="form-control" required></div>
                    <div class="col-12"><label class="form-label small fw-semibold">Nama Bahasa Inggris</label><input type="text" name="name_en" id="e9_en" class="form-control"></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-teal">Perbarui</button></div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<div class="modal fade" id="modalImportIcd10" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="<?= base_url('master/icd10/import') ?>" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h6 class="modal-title fw-bold"><i class="bi bi-file-earmark-spreadsheet text-teal me-2"></i>Import Master ICD-10 (Excel / CSV)</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-light border small mb-3">
                        <div class="fw-semibold mb-1"><i class="bi bi-download text-teal me-1"></i>Unduh Template Resmi:</div>
                        <div class="d-flex gap-2 mt-2">
                            <a href="<?= base_url('master/icd10/template') ?>" class="btn btn-sm btn-outline-teal">
                                <i class="bi bi-file-earmark-excel me-1"></i>Template .XLSX
                            </a>
                            <a href="<?= base_url('master/icd10/template?format=csv') ?>" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-filetype-csv me-1"></i>Template .CSV
                            </a>
                        </div>
                        <div class="text-muted mt-2" style="font-size:11.5px;">Kolom wajib: <code>kode*</code>, <code>nama_id*</code>. Opsional: <code>nama_en</code>, <code>kategori</code>.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Pilih File Excel / CSV <span class="text-danger">*</span></label>
                        <input type="file" name="import_file" class="form-control" accept=".xlsx,.xls,.csv" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jika Kode ICD-10 Sudah Ada</label>
                        <select name="duplicate_mode" class="form-select">
                            <option value="upsert" selected>Perbarui Data (Upsert)</option>
                            <option value="skip">Lewati Kode yang Sudah Ada (Skip)</option>
                        </select>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="skip_examples" value="1" id="chkSkipIcdExamples" checked>
                        <label class="form-check-label small" for="chkSkipIcdExamples">Abaikan baris contoh template (<code>EX-J06.9</code>, <code>EX-A09</code>)</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-teal btn-sm"><i class="bi bi-upload me-1"></i>Mulai Import</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?= $this->section('scripts') ?>
<script>
$(document).on('click', '.js-edit-icd10', function () {
    const it = $(this).data('item');
    $('#formEditIcd10').attr('action', '<?= base_url('master/icd10/update/') ?>' + it.id);
    $('#e10_code').val(it.code);
    $('#e10_cat').val(it.category || '');
    $('#e10_id').val(it.name_id);
    $('#e10_en').val(it.name_en || '');
    $('#e10_active').val(it.is_active);
    new bootstrap.Modal(document.getElementById('modalEditIcd10')).show();
});
$(document).on('click', '.js-edit-icd9', function () {
    const it = $(this).data('item');
    $('#formEditIcd9').attr('action', '<?= base_url('master/icd9/update/') ?>' + it.id);
    $('#e9_code').val(it.code);
    $('#e9_id').val(it.name_id);
    $('#e9_en').val(it.name_en || '');
    $('#e9_active').val(it.is_active);
    new bootstrap.Modal(document.getElementById('modalEditIcd9')).show();
});
</script>
<?= $this->endSection() ?>
