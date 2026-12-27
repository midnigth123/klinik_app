<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="kl-card">
    <div class="kl-card-header">
        <h6 class="mb-0 fw-bold"><i class="bi bi-bandaid text-teal me-2"></i>Master Tindakan &amp; Layanan Medis</h6>
        <button type="button" class="btn btn-teal btn-sm" data-bs-toggle="modal" data-bs-target="#modalAddService">
            <i class="bi bi-plus-lg me-1"></i>Tambah Tindakan
        </button>
    </div>
    <div class="kl-card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle js-datatable">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Tindakan / Layanan</th>
                        <th>Kategori</th>
                        <th>Poli</th>
                        <th>ICD-9-CM</th>
                        <th>Tarif</th>
                        <th>Penjaminan BPJS</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($services as $s): ?>
                        <tr>
                            <td class="fw-bold"><?= esc($s['code']) ?></td>
                            <td class="fw-semibold"><?= esc($s['name']) ?></td>
                            <td><span class="badge bg-light text-dark border text-uppercase"><?= esc($s['category']) ?></span></td>
                            <td><?= esc($s['poly_name'] ?: 'Semua Poli') ?></td>
                            <td><code><?= esc($s['icd9cm_code'] ?: '-') ?></code></td>
                            <td class="tabular-nums fw-semibold"><?= format_rupiah($s['price']) ?></td>
                            <td>
                                <?= (int) $s['bpjs_covered'] === 1
                                    ? '<span class="badge badge-emerald">Ditanggung BPJS</span>'
                                    : '<span class="badge badge-amber">Non-BPJS / Selisih</span>' ?>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-light btn-sm border js-edit-service" data-service='<?= esc(json_encode($s), 'attr') ?>'>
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

<!-- Modal Add Service -->
<div class="modal fade" id="modalAddService" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="<?= base_url('master/tindakan/store') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Tambah Tindakan Medis</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Kode</label>
                        <input type="text" name="code" class="form-control" placeholder="SRV-01" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Nama Tindakan</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Kategori</label>
                        <select name="category" class="form-select">
                            <option value="tindakan">Tindakan</option>
                            <option value="konsultasi">Konsultasi</option>
                            <option value="keperawatan">Keperawatan</option>
                            <option value="igd">IGD</option>
                            <option value="administrasi">Administrasi</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Poliklinik</label>
                        <select name="polyclinic_id" class="form-select">
                            <option value="">Semua Poli</option>
                            <?php foreach ($polis as $pol): ?>
                                <option value="<?= (int) $pol['id'] ?>"><?= esc($pol['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Kode ICD-9-CM</label>
                        <input type="text" name="icd9cm_code" class="form-control" placeholder="mis: 93.94">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tarif (Rp)</label>
                        <input type="number" name="price" class="form-control" min="0" required>
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="bpjs_covered" value="1" id="addSrvBpjs" checked>
                            <label class="form-check-label small fw-semibold" for="addSrvBpjs">Ditanggung BPJS Kesehatan</label>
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

<!-- Modal Edit Service -->
<div class="modal fade" id="modalEditService" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="formEditService" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Edit Tindakan Medis</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Kode</label>
                        <input type="text" name="code" id="es_code" class="form-control" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Nama Tindakan</label>
                        <input type="text" name="name" id="es_name" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Kategori</label>
                        <select name="category" id="es_category" class="form-select">
                            <option value="tindakan">Tindakan</option>
                            <option value="konsultasi">Konsultasi</option>
                            <option value="keperawatan">Keperawatan</option>
                            <option value="igd">IGD</option>
                            <option value="administrasi">Administrasi</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Poliklinik</label>
                        <select name="polyclinic_id" id="es_polyclinic_id" class="form-select">
                            <option value="">Semua Poli</option>
                            <?php foreach ($polis as $pol): ?>
                                <option value="<?= (int) $pol['id'] ?>"><?= esc($pol['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Kode ICD-9-CM</label>
                        <input type="text" name="icd9cm_code" id="es_icd9cm_code" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tarif (Rp)</label>
                        <input type="number" name="price" id="es_price" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="bpjs_covered" value="1" id="es_bpjs_covered">
                            <label class="form-check-label small fw-semibold" for="es_bpjs_covered">Ditanggung BPJS</label>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="es_is_active">
                            <label class="form-check-label small fw-semibold" for="es_is_active">Aktif</label>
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
$(document).on('click', '.js-edit-service', function () {
    const s = $(this).data('service');
    $('#formEditService').attr('action', '<?= base_url('master/tindakan/update/') ?>' + s.id);
    $('#es_code').val(s.code);
    $('#es_name').val(s.name);
    $('#es_category').val(s.category);
    $('#es_polyclinic_id').val(s.polyclinic_id || '');
    $('#es_icd9cm_code').val(s.icd9cm_code || '');
    $('#es_price').val(s.price);
    $('#es_bpjs_covered').prop('checked', parseInt(s.bpjs_covered) === 1);
    $('#es_is_active').prop('checked', parseInt(s.is_active) === 1);
    new bootstrap.Modal(document.getElementById('modalEditService')).show();
});
</script>
<?= $this->endSection() ?>
