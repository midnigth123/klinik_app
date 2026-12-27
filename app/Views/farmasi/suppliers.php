<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="kl-card">
    <div class="kl-card-header">
        <h6 class="mb-0 fw-bold"><i class="bi bi-truck text-teal me-2"></i>Daftar Supplier / PBF Farmasi</h6>
        <button type="button" class="btn btn-teal btn-sm" data-bs-toggle="modal" data-bs-target="#modalAddSupplier">
            <i class="bi bi-plus-lg me-1"></i>Tambah Supplier
        </button>
    </div>
    <div class="kl-card-body">
        <?php if ($suppliers === []): ?>
            <div class="kl-empty-state">
                <i class="bi bi-truck"></i>
                <div class="fw-semibold">Belum ada data supplier/PBF</div>
                <small>Tambahkan pemasok obat untuk mempercepat pembuatan Purchase Order dan Penerimaan barang.</small>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle js-datatable">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Supplier / PBF</th>
                            <th>Kontak</th>
                            <th>Alamat &amp; NPWP</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($suppliers as $s): ?>
                            <tr>
                                <td class="fw-bold tabular-nums"><?= esc($s['code']) ?></td>
                                <td class="fw-semibold"><?= esc($s['name']) ?></td>
                                <td class="small">
                                    <div><?= esc($s['phone'] ?: '-') ?></div>
                                    <div class="text-muted"><?= esc($s['email'] ?: '-') ?></div>
                                </td>
                                <td class="small">
                                    <div><?= esc($s['address'] ?: '-') ?></div>
                                    <div class="text-muted">NPWP: <?= esc($s['npwp'] ?: '-') ?></div>
                                </td>
                                <td>
                                    <?= (int) $s['is_active'] === 1 ? '<span class="badge badge-emerald">Aktif</span>' : '<span class="badge bg-secondary">Non-aktif</span>' ?>
                                </td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-light btn-sm border js-edit-sup" data-sup='<?= esc(json_encode($s), 'attr') ?>'>
                                        <i class="bi bi-pencil-square me-1"></i>Edit
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Tambah Supplier -->
<div class="modal fade" id="modalAddSupplier" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="<?= base_url('farmasi/supplier/store') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Tambah Supplier / PBF</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Kode <span class="text-danger">*</span></label>
                        <input type="text" name="code" class="form-control" placeholder="SUP-01" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Nama Supplier / PBF <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="PT Kimia Farma Trading" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">No. Telepon</label>
                        <input type="text" name="phone" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" name="email" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">NPWP</label>
                        <input type="text" name="npwp" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Alamat</label>
                        <textarea name="address" class="form-control" rows="2"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal">Simpan Supplier</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Supplier -->
<div class="modal fade" id="modalEditSupplier" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="formEditSupplier" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Edit Supplier / PBF</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Kode <span class="text-danger">*</span></label>
                        <input type="text" name="code" id="es_code" class="form-control" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Nama Supplier / PBF <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="es_name" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">No. Telepon</label>
                        <input type="text" name="phone" id="es_phone" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" name="email" id="es_email" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">NPWP</label>
                        <input type="text" name="npwp" id="es_npwp" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="is_active" id="es_active" class="form-select">
                            <option value="1">Aktif</option>
                            <option value="0">Non-aktif</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Alamat</label>
                        <textarea name="address" id="es_address" class="form-control" rows="2"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal">Perbarui</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).on('click', '.js-edit-sup', function () {
    const s = $(this).data('sup');
    $('#formEditSupplier').attr('action', '<?= base_url('farmasi/supplier/update/') ?>' + s.id);
    $('#es_code').val(s.code);
    $('#es_name').val(s.name);
    $('#es_phone').val(s.phone || '');
    $('#es_email').val(s.email || '');
    $('#es_npwp').val(s.npwp || '');
    $('#es_address').val(s.address || '');
    $('#es_active').val(s.is_active);
    new bootstrap.Modal(document.getElementById('modalEditSupplier')).show();
});
</script>
<?= $this->endSection() ?>
