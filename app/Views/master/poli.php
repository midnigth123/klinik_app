<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="kl-card">
    <div class="kl-card-header">
        <h6 class="mb-0 fw-bold"><i class="bi bi-building-add text-teal me-2"></i>Daftar Poliklinik &amp; Spesialis</h6>
        <button type="button" class="btn btn-teal btn-sm" data-bs-toggle="modal" data-bs-target="#modalAddPoli">
            <i class="bi bi-plus-lg me-1"></i>Tambah Poli
        </button>
    </div>
    <div class="kl-card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle js-datatable">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Poliklinik</th>
                        <th>Tipe Spesialis (RME)</th>
                        <th>Prefix Antrian</th>
                        <th>Tarif Konsultasi</th>
                        <th>SATUSEHAT Location</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($polis as $pol): ?>
                        <tr>
                            <td class="fw-bold"><?= esc($pol['code']) ?></td>
                            <td class="fw-semibold"><?= esc($pol['name']) ?></td>
                            <td><span class="badge badge-teal"><?= esc(strtoupper($pol['specialist_type'])) ?></span></td>
                            <td class="tabular-nums fw-bold"><?= esc($pol['queue_prefix']) ?>-001</td>
                            <td class="tabular-nums"><?= format_rupiah($pol['consultation_fee']) ?></td>
                            <td><code><?= esc($pol['satusehat_location_id'] ?: '-') ?></code></td>
                            <td>
                                <?= (int) $pol['is_active'] === 1
                                    ? '<span class="badge badge-emerald">Aktif</span>'
                                    : '<span class="badge bg-secondary">Non-Aktif</span>' ?>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-light btn-sm border js-edit-poli"
                                    data-poli='<?= esc(json_encode($pol), 'attr') ?>'>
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

<!-- Modal Add Poli -->
<div class="modal fade" id="modalAddPoli" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="<?= base_url('master/poli/store') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Tambah Poliklinik / Spesialis</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Kode Poli</label>
                        <input type="text" name="code" class="form-control" placeholder="MATA" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Nama Poliklinik</label>
                        <input type="text" name="name" class="form-control" placeholder="Poli Mata" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tipe Spesialis (Form RME)</label>
                        <select name="specialist_type" class="form-select" required>
                            <option value="umum">Umum</option>
                            <option value="gigi">Gigi &amp; Mulut (Odontogram)</option>
                            <option value="anak">Kesehatan Anak (Tumbuh Kembang)</option>
                            <option value="kandungan">Kandungan &amp; Kebidanan (ANC/OBG)</option>
                            <option value="penyakit_dalam">Penyakit Dalam (Kronis/Metabolik)</option>
                            <option value="igd">IGD (Triase &amp; Resusitasi)</option>
                            <option value="lainnya">Spesialis Lainnya</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Prefix Antrian</label>
                        <input type="text" name="queue_prefix" class="form-control" maxlength="4" placeholder="M" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tarif Konsultasi (Rp)</label>
                        <input type="number" name="consultation_fee" class="form-control" value="50000" min="0" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">SATUSEHAT Location ID</label>
                        <input type="text" name="satusehat_location_id" class="form-control" placeholder="Opsional">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal">Simpan Poli</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Poli -->
<div class="modal fade" id="modalEditPoli" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="formEditPoli" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Edit Poliklinik</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Kode Poli</label>
                        <input type="text" name="code" id="epol_code" class="form-control" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Nama Poliklinik</label>
                        <input type="text" name="name" id="epol_name" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tipe Spesialis</label>
                        <select name="specialist_type" id="epol_specialist_type" class="form-select" required>
                            <option value="umum">Umum</option>
                            <option value="gigi">Gigi &amp; Mulut</option>
                            <option value="anak">Kesehatan Anak</option>
                            <option value="kandungan">Kandungan &amp; Kebidanan</option>
                            <option value="penyakit_dalam">Penyakit Dalam</option>
                            <option value="igd">IGD</option>
                            <option value="lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Prefix Antrian</label>
                        <input type="text" name="queue_prefix" id="epol_queue_prefix" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tarif Konsultasi (Rp)</label>
                        <input type="number" name="consultation_fee" id="epol_consultation_fee" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">SATUSEHAT Location ID</label>
                        <input type="text" name="satusehat_location_id" id="epol_satusehat_location_id" class="form-control">
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="epol_is_active">
                            <label class="form-check-label small fw-semibold" for="epol_is_active">Poliklinik Aktif</label>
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
$(document).on('click', '.js-edit-poli', function () {
    const p = $(this).data('poli');
    $('#formEditPoli').attr('action', '<?= base_url('master/poli/update/') ?>' + p.id);
    $('#epol_code').val(p.code);
    $('#epol_name').val(p.name);
    $('#epol_specialist_type').val(p.specialist_type);
    $('#epol_queue_prefix').val(p.queue_prefix);
    $('#epol_consultation_fee').val(p.consultation_fee);
    $('#epol_satusehat_location_id').val(p.satusehat_location_id || '');
    $('#epol_is_active').prop('checked', parseInt(p.is_active) === 1);
    new bootstrap.Modal(document.getElementById('modalEditPoli')).show();
});
</script>
<?= $this->endSection() ?>
