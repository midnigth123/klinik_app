<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<!-- Alert Obat Kedaluwarsa / Mendekati ED <= 90 Hari -->
<div class="kl-card mb-3">
    <div class="kl-card-header">
        <h6 class="mb-0 fw-bold">
            <i class="bi bi-exclamation-diamond-fill text-amber me-2"></i>Monitoring Batch Kedaluwarsa (&le; 90 Hari)
        </h6>
        <div class="d-flex gap-2">
            <span class="badge <?= count($expiringBatches) > 0 ? 'badge-rose' : 'badge-emerald' ?> tabular-nums"><?= count($expiringBatches) ?> Batch</span>
            <a href="<?= base_url('farmasi/opname') ?>" class="btn btn-outline-teal btn-sm py-0">Ke Stock Opname / Write-Off</a>
        </div>
    </div>
    <div class="kl-card-body">
        <?php if ($expiringBatches === []): ?>
            <div class="text-muted small"><i class="bi bi-check-circle text-emerald me-1"></i>Tidak ada batch obat aktif yang kedaluwarsa dalam 90 hari ke depan.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Obat</th>
                            <th>No. Batch</th>
                            <th>Expired Date</th>
                            <th>Status ED</th>
                            <th class="text-end">Sisa Stok</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $todayStr = date('Y-m-d'); ?>
                        <?php foreach ($expiringBatches as $eb): ?>
                            <?php $isExp = $eb['expired_date'] < $todayStr; ?>
                            <tr class="<?= $isExp ? 'table-danger' : '' ?>">
                                <td class="fw-semibold small"><?= esc($eb['medicine_name']) ?> <span class="text-muted">(<?= esc($eb['medicine_code']) ?>)</span></td>
                                <td class="tabular-nums small"><code><?= esc($eb['batch_no']) ?></code></td>
                                <td class="tabular-nums small"><?= format_tgl_indo($eb['expired_date']) ?></td>
                                <td>
                                    <?= $isExp ? '<span class="badge badge-rose">SUDAH EXPIRED</span>' : '<span class="badge badge-amber">Mendekati ED</span>' ?>
                                </td>
                                <td class="text-end fw-bold tabular-nums"><?= (int) $eb['qty_remaining'] ?> <?= esc($eb['unit']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Filter Kartu Stok -->
<div class="kl-card mb-3">
    <div class="kl-card-body py-3">
        <form method="get" action="<?= base_url('farmasi/kartu-stok') ?>" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small fw-semibold mb-1">Filter Obat</label>
                <select name="medicine_id" class="form-select form-select-sm js-select2">
                    <option value="0">Semua Obat</option>
                    <?php foreach ($medicines as $m): ?>
                        <option value="<?= (int) $m['id'] ?>" <?= (int) $filterMedId === (int) $m['id'] ? 'selected' : '' ?>>
                            <?= esc($m['code']) ?> — <?= esc($m['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Jenis Mutasi</label>
                <select name="movement_type" class="form-select form-select-sm">
                    <option value="">Semua Mutasi</option>
                    <option value="in" <?= $filterMoveType === 'in' ? 'selected' : '' ?>>Masuk (Penerimaan / Retur Pasien)</option>
                    <option value="out_dispense" <?= $filterMoveType === 'out_dispense' ? 'selected' : '' ?>>Keluar FEFO (E-Resep)</option>
                    <option value="adjustment" <?= $filterMoveType === 'adjustment' ? 'selected' : '' ?>>Penyesuaian / Opname / Retur Supplier</option>
                    <option value="expired" <?= $filterMoveType === 'expired' ? 'selected' : '' ?>>Write-off Expired</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-teal btn-sm"><i class="bi bi-funnel me-1"></i>Tampilkan</button>
                <a href="<?= base_url('farmasi/kartu-stok') ?>" class="btn btn-light btn-sm border">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Tabel Kartu Stok -->
<div class="kl-card">
    <div class="kl-card-header">
        <h6 class="mb-0 fw-bold"><i class="bi bi-journal-check text-teal me-2"></i>Kartu Stok Mutasi Batch Obat (400 Terbaru)</h6>
    </div>
    <div class="kl-card-body">
        <?php if ($movements === []): ?>
            <div class="kl-empty-state">
                <i class="bi bi-journal-x"></i>
                <div class="fw-semibold">Belum ada riwayat mutasi stok</div>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle js-datatable">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Obat &amp; Batch</th>
                            <th>Jenis</th>
                            <th class="text-end">Perubahan</th>
                            <th class="text-end">Stok Batch Akhir</th>
                            <th>Keterangan &amp; Petugas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($movements as $mv): ?>
                            <?php
                            $mBadge = match ($mv['movement_type']) {
                                'in'           => '<span class="badge badge-emerald">MASUK</span>',
                                'out_dispense' => '<span class="badge badge-teal">FEFO KELUAR</span>',
                                'adjustment'   => '<span class="badge badge-amber">PENYESUAIAN</span>',
                                'expired'      => '<span class="badge badge-rose">EXPIRED</span>',
                                default        => esc($mv['movement_type']),
                            };
                            $delta = (int) $mv['qty_change'];
                            ?>
                            <tr>
                                <td class="tabular-nums small text-nowrap"><?= format_tgl_indo($mv['created_at'], true) ?></td>
                                <td class="small">
                                    <div class="fw-semibold"><?= esc($mv['medicine_name']) ?></div>
                                    <div class="text-muted tabular-nums">Batch: <code><?= esc($mv['batch_no']) ?></code> &bull; ED <?= format_tgl_indo($mv['expired_date']) ?></div>
                                </td>
                                <td><?= $mBadge ?></td>
                                <td class="text-end fw-bold tabular-nums <?= $delta >= 0 ? 'text-emerald' : 'text-rose' ?>">
                                    <?= $delta >= 0 ? '+' . $delta : $delta ?> <?= esc($mv['unit']) ?>
                                </td>
                                <td class="text-end tabular-nums fw-semibold"><?= (int) $mv['qty_after'] ?></td>
                                <td class="small">
                                    <div><?= esc($mv['notes'] ?: '-') ?></div>
                                    <small class="text-muted"><?= esc($mv['actor_name'] ?: 'Sistem') ?></small>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$('.js-select2').select2({ theme: 'bootstrap-5', width: '100%' });
</script>
<?= $this->endSection() ?>
