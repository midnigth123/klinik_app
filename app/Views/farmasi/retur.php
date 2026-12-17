<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="row g-3">
    <div class="col-lg-5">
        <div class="kl-card">
            <div class="kl-card-header">
                <h6 class="mb-0 fw-bold"><i class="bi bi-arrow-return-left text-teal me-2"></i>Input Retur Obat</h6>
            </div>
            <div class="kl-card-body">
                <form action="<?= base_url('farmasi/retur/store') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Jenis Retur <span class="text-danger">*</span></label>
                        <select name="return_type" id="returnTypeSelect" class="form-select form-select-sm" required>
                            <option value="patient_return">Retur dari Pasien (Menambah Stok Batch)</option>
                            <option value="supplier_return">Retur ke Supplier / PBF (Mengurangi Stok Batch)</option>
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Tanggal Retur</label>
                            <input type="date" name="return_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">No. Referensi (Resep / Faktur)</label>
                            <input type="text" name="reference_no" class="form-control form-control-sm" placeholder="RSP-... / INV-...">
                        </div>
                    </div>
                    <div class="mb-2 d-none" id="retSupplierWrap">
                        <label class="form-label small fw-semibold">Nama Supplier / PBF</label>
                        <input type="text" name="supplier_name" list="retSupplierList" class="form-control form-control-sm" placeholder="Pilih / ketik supplier">
                        <datalist id="retSupplierList">
                            <?php foreach ($suppliers as $sp): ?>
                                <option value="<?= esc($sp['name']) ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Pilih Batch Obat <span class="text-danger">*</span></label>
                        <select name="batch_id" class="form-select form-select-sm" required>
                            <option value="">-- Pilih Obat &amp; Batch --</option>
                            <?php foreach ($batches as $b): ?>
                                <option value="<?= (int) $b['id'] ?>">
                                    <?= esc($b['medicine_name']) ?> | Batch <?= esc($b['batch_no']) ?> | ED <?= format_tgl_indo($b['expired_date']) ?> (Sisa: <?= (int) $b['qty_remaining'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Jumlah Retur <span class="text-danger">*</span></label>
                        <input type="number" name="qty" class="form-control form-control-sm tabular-nums" min="1" value="1" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Alasan Retur <span class="text-danger">*</span></label>
                        <input type="text" name="reason" class="form-control form-control-sm" placeholder="Contoh: Kemasan rusak / batal terapi" required>
                    </div>
                    <button type="submit" class="btn btn-teal w-100 btn-sm"><i class="bi bi-check2-circle me-1"></i>Simpan Retur Obat</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="kl-card">
            <div class="kl-card-header">
                <h6 class="mb-0 fw-bold"><i class="bi bi-list-check text-teal me-2"></i>Riwayat Retur Obat</h6>
            </div>
            <div class="kl-card-body">
                <?php if ($returns === []): ?>
                    <div class="kl-empty-state">
                        <i class="bi bi-arrow-return-left"></i>
                        <div class="fw-semibold">Belum ada transaksi retur obat</div>
                    </div>
                <?php else: ?>
                    <?php foreach ($returns as $ret): ?>
                        <div class="p-3 rounded border bg-light mb-2 small">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <div>
                                    <strong class="text-teal tabular-nums"><?= esc($ret['return_no']) ?></strong>
                                    <span class="badge <?= $ret['return_type'] === 'patient_return' ? 'badge-emerald' : 'badge-amber' ?> ms-1">
                                        <?= $ret['return_type'] === 'patient_return' ? 'Retur Pasien (+)' : 'Retur Supplier (-)' ?>
                                    </span>
                                </div>
                                <span class="text-muted tabular-nums"><?= format_tgl_indo($ret['return_date']) ?></span>
                            </div>
                            <div class="text-muted">Ref: <?= esc($ret['reference_no'] ?: '-') ?> &bull; Alasan: <?= esc($ret['reason']) ?></div>
                            <ul class="mb-0 ps-3 mt-1">
                                <?php foreach ($ret['items'] as $it): ?>
                                    <li><strong><?= esc($it['medicine_name']) ?></strong> (<code><?= esc($it['batch_no']) ?></code>) — <?= (int) $it['qty'] ?> <?= esc($it['unit']) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$('#returnTypeSelect').on('change', function () {
    $('#retSupplierWrap').toggleClass('d-none', $(this).val() !== 'supplier_return');
});
</script>
<?= $this->endSection() ?>
