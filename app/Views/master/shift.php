<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="kl-card">
    <div class="kl-card-header">
        <h6 class="mb-0 fw-bold"><i class="bi bi-clock-history text-teal me-2"></i>Master Shift Kasir</h6>
        <button type="button" class="btn btn-teal btn-sm" data-bs-toggle="modal" data-bs-target="#modalAddShift">
            <i class="bi bi-plus-lg me-1"></i>Tambah Shift
        </button>
    </div>
    <div class="kl-card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle js-datatable">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Shift</th>
                        <th>Jam Operasional</th>
                        <th>Modal Awal Default</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($shifts as $s): ?>
                        <tr>
                            <td class="fw-bold"><?= esc($s['code']) ?></td>
                            <td class="fw-semibold"><?= esc($s['name']) ?></td>
                            <td class="tabular-nums">
                                <span class="badge bg-light text-dark border">
                                    <?= substr($s['start_time'], 0, 5) ?> - <?= substr($s['end_time'], 0, 5) ?> WIB
                                </span>
                            </td>
                            <td class="tabular-nums"><?= format_rupiah($s['default_opening_cash']) ?></td>
                            <td>
                                <?= (int) $s['is_active'] === 1
                                    ? '<span class="badge badge-emerald">Aktif</span>'
                                    : '<span class="badge bg-light text-muted border">Nonaktif</span>' ?>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-light btn-sm border js-edit-shift"
                                    data-shift='<?= esc(json_encode($s), 'attr') ?>'>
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

<!-- Modal Add Shift -->
<div class="modal fade" id="modalAddShift" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="<?= base_url('master/shift/store') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Tambah Master Shift</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Kode Shift</label>
                        <input type="text" name="code" class="form-control" placeholder="PAGI" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Nama Shift</label>
                        <input type="text" name="name" class="form-control" placeholder="Shift Pagi" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Jam Mulai</label>
                        <input type="time" name="start_time" class="form-control" value="07:00" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Jam Selesai</label>
                        <input type="time" name="end_time" class="form-control" value="14:00" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Modal Awal Laci Kas Default (Rp)</label>
                        <input type="number" name="default_opening_cash" class="form-control tabular-nums" value="200000" min="0" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal">Simpan Shift</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Shift -->
<div class="modal fade" id="modalEditShift" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="formEditShift" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Edit Master Shift</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Kode Shift</label>
                        <input type="text" name="code" id="es_code" class="form-control" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Nama Shift</label>
                        <input type="text" name="name" id="es_name" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Jam Mulai</label>
                        <input type="time" name="start_time" id="es_start_time" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Jam Selesai</label>
                        <input type="time" name="end_time" id="es_end_time" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Modal Awal Laci Kas Default (Rp)</label>
                        <input type="number" name="default_opening_cash" id="es_cash" class="form-control tabular-nums" min="0" required>
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="es_active">
                            <label class="form-check-label small fw-semibold" for="es_active">Shift Aktif</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).on('click', '.js-edit-shift', function () {
    const s = $(this).data('shift');
    $('#formEditShift').attr('action', '<?= base_url('master/shift/update/') ?>' + s.id);
    $('#es_code').val(s.code);
    $('#es_name').val(s.name);
    $('#es_start_time').val((s.start_time || '').substring(0, 5));
    $('#es_end_time').val((s.end_time || '').substring(0, 5));
    $('#es_cash').val(parseInt(s.default_opening_cash || 0, 10));
    $('#es_active').prop('checked', parseInt(s.is_active, 10) === 1);
    new bootstrap.Modal(document.getElementById('modalEditShift')).show();
});
</script>
<?= $this->endSection() ?>
