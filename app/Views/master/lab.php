<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="kl-card">
    <div class="kl-card-header">
        <h6 class="mb-0 fw-bold"><i class="bi bi-eyedropper text-teal me-2"></i>Master Pemeriksaan Laboratorium</h6>
        <button type="button" class="btn btn-teal btn-sm" data-bs-toggle="modal" data-bs-target="#modalAddLab">
            <i class="bi bi-plus-lg me-1"></i>Tambah Parameter Lab
        </button>
    </div>
    <div class="kl-card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle js-datatable">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Pemeriksaan</th>
                        <th>Kategori</th>
                        <th>Satuan &amp; Nilai Rujukan</th>
                        <th>LOINC</th>
                        <th>Tarif</th>
                        <th>BPJS</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($labs as $l): ?>
                        <tr>
                            <td class="fw-bold"><?= esc($l['code']) ?></td>
                            <td class="fw-semibold"><?= esc($l['name']) ?></td>
                            <td><span class="badge bg-light text-dark border"><?= esc($l['category']) ?></span></td>
                            <td class="small">
                                <div><?= esc($l['reference_range'] ?: '-') ?> <?= esc($l['unit'] ?: '') ?></div>
                            </td>
                            <td><code><?= esc($l['loinc_code'] ?: '-') ?></code></td>
                            <td class="tabular-nums fw-semibold"><?= format_rupiah($l['price']) ?></td>
                            <td>
                                <?= (int) $l['bpjs_covered'] === 1
                                    ? '<span class="badge badge-emerald">Ya</span>'
                                    : '<span class="badge badge-amber">Tidak</span>' ?>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-light btn-sm border js-edit-lab" data-lab='<?= esc(json_encode($l), 'attr') ?>'>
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

<!-- Modal Add Lab -->
<div class="modal fade" id="modalAddLab" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="<?= base_url('master/lab/store') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Tambah Pemeriksaan Lab</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Kode</label>
                        <input type="text" name="code" class="form-control" placeholder="LAB-01" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Nama Pemeriksaan</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Kategori</label>
                        <input type="text" name="category" class="form-control" value="Hematologi" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Satuan</label>
                        <input type="text" name="unit" class="form-control" placeholder="mg/dL, g/dL">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nilai Rujukan</label>
                        <input type="text" name="reference_range" class="form-control" placeholder="12.0 - 16.0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Kode LOINC (SATUSEHAT)</label>
                        <input type="text" name="loinc_code" class="form-control" placeholder="Opsional">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tarif (Rp)</label>
                        <input type="number" name="price" class="form-control" min="0" required>
                    </div>
                    <div class="col-md-6 d-flex align-items-end pb-2">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="bpjs_covered" value="1" id="addLabBpjs" checked>
                            <label class="form-check-label small fw-semibold" for="addLabBpjs">Ditanggung BPJS</label>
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

<!-- Modal Edit Lab -->
<div class="modal fade" id="modalEditLab" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="formEditLab" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Edit Pemeriksaan Lab</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Kode</label>
                        <input type="text" name="code" id="el_code" class="form-control" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Nama Pemeriksaan</label>
                        <input type="text" name="name" id="el_name" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Kategori</label>
                        <input type="text" name="category" id="el_category" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Satuan</label>
                        <input type="text" name="unit" id="el_unit" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nilai Rujukan</label>
                        <input type="text" name="reference_range" id="el_reference_range" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Kode LOINC</label>
                        <input type="text" name="loinc_code" id="el_loinc_code" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tarif (Rp)</label>
                        <input type="number" name="price" id="el_price" class="form-control" required>
                    </div>
                    <div class="col-6 d-flex align-items-end gap-3 pb-2">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="bpjs_covered" value="1" id="el_bpjs_covered">
                            <label class="form-check-label small fw-semibold" for="el_bpjs_covered">BPJS</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="el_is_active">
                            <label class="form-check-label small fw-semibold" for="el_is_active">Aktif</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal">Update</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).on('click', '.js-edit-lab', function () {
    const l = $(this).data('lab');
    $('#formEditLab').attr('action', '<?= base_url('master/lab/update/') ?>' + l.id);
    $('#el_code').val(l.code);
    $('#el_name').val(l.name);
    $('#el_category').val(l.category);
    $('#el_unit').val(l.unit || '');
    $('#el_reference_range').val(l.reference_range || '');
    $('#el_loinc_code').val(l.loinc_code || '');
    $('#el_price').val(l.price);
    $('#el_bpjs_covered').prop('checked', parseInt(l.bpjs_covered) === 1);
    $('#el_is_active').prop('checked', parseInt(l.is_active) === 1);
    new bootstrap.Modal(document.getElementById('modalEditLab')).show();
});
</script>
<?= $this->endSection() ?>
