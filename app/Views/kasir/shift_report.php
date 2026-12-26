<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<!-- Filter Bar -->
<div class="kl-card mb-3">
    <div class="kl-card-body py-3">
        <form method="get" action="<?= base_url('kasir/laporan-shift') ?>" class="row g-2 align-items-end">
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Dari Tanggal</label>
                <input type="date" name="from" class="form-control form-control-sm" value="<?= esc($dateFrom) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
                <input type="date" name="to" class="form-control form-control-sm" value="<?= esc($dateTo) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Master Shift</label>
                <select name="shift" class="form-select form-select-sm">
                    <option value="">-- Semua Shift --</option>
                    <?php foreach ($shiftMasters as $sm): ?>
                        <option value="<?= esc($sm['name']) ?>" <?= $shiftFilter === $sm['name'] ? 'selected' : '' ?>>
                            <?= esc($sm['name']) ?> (<?= substr($sm['start_time'], 0, 5) ?> - <?= substr($sm['end_time'], 0, 5) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold mb-1">Kasir</label>
                <select name="cashier_id" class="form-select form-select-sm">
                    <option value="0">-- Semua Kasir --</option>
                    <?php foreach ($cashiers as $cs): ?>
                        <option value="<?= (int) $cs['cashier_id'] ?>" <?= (int) $cashierId === (int) $cs['cashier_id'] ? 'selected' : '' ?>>
                            <?= esc($cs['cashier_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex flex-wrap gap-2 justify-content-md-end">
                <button type="submit" class="btn btn-teal btn-sm">
                    <i class="bi bi-funnel me-1"></i>Tampilkan
                </button>
                <a href="<?= base_url('kasir/laporan-shift/export?from=' . urlencode($dateFrom) . '&to=' . urlencode($dateTo) . '&shift=' . urlencode($shiftFilter) . '&cashier_id=' . (int) $cashierId) ?>"
                   class="btn btn-outline-success btn-sm">
                    <i class="bi bi-file-earmark-excel me-1"></i>Excel
                </a>
                <a href="<?= base_url('kasir') ?>" class="btn btn-light btn-sm border">
                    <i class="bi bi-arrow-left me-1"></i>Kasir
                </a>
            </div>
        </form>
    </div>
</div>

<!-- KPI Summary -->
<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <div class="kl-kpi-card">
            <div>
                <div class="kl-kpi-label">Total Shift</div>
                <div class="kl-kpi-value tabular-nums"><?= (int) $summary['total_shifts'] ?></div>
            </div>
            <span class="kl-kpi-icon bg-teal-soft text-teal"><i class="bi bi-clock-history"></i></span>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kl-kpi-card">
            <div>
                <div class="kl-kpi-label">Total Penerimaan</div>
                <div class="kl-kpi-value tabular-nums text-teal"><?= format_rupiah($summary['total_received']) ?></div>
            </div>
            <span class="kl-kpi-icon bg-emerald-soft text-emerald"><i class="bi bi-cash-stack"></i></span>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kl-kpi-card">
            <div>
                <div class="kl-kpi-label">Total Tunai Masuk</div>
                <div class="kl-kpi-value tabular-nums"><?= format_rupiah($summary['total_tunai']) ?></div>
            </div>
            <span class="kl-kpi-icon bg-amber-soft text-amber"><i class="bi bi-wallet2"></i></span>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="kl-kpi-card">
            <div>
                <div class="kl-kpi-label">Non-Tunai (QRIS/EDC/TF)</div>
                <div class="kl-kpi-value tabular-nums"><?= format_rupiah($summary['total_non_tunai']) ?></div>
            </div>
            <span class="kl-kpi-icon bg-sky-soft text-sky"><i class="bi bi-credit-card"></i></span>
        </div>
    </div>
</div>

<!-- Shift Table -->
<div class="kl-card">
    <div class="kl-card-header">
        <h6 class="mb-0 fw-bold"><i class="bi bi-file-earmark-bar-graph text-teal me-2"></i>Rekap Laporan Per Shift Kasir</h6>
        <small class="text-muted tabular-nums"><?= format_tgl_indo($dateFrom) ?> s/d <?= format_tgl_indo($dateTo) ?></small>
    </div>
    <div class="kl-card-body">
        <?php if ($rows === []): ?>
            <div class="kl-empty-state">
                <i class="bi bi-clock"></i>
                <div class="fw-semibold">Tidak ada data shift pada periode ini</div>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle js-datatable">
                    <thead>
                        <tr>
                            <th>Shift &amp; Kasir</th>
                            <th>Waktu Operasional</th>
                            <th class="text-end">Modal Awal</th>
                            <th class="text-end">Tunai</th>
                            <th class="text-end">Non-Tunai</th>
                            <th class="text-end">Total Masuk</th>
                            <th class="text-end">Selisih Kas</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r): ?>
                            <?php
                            $sh = $r['shift'];
                            $bm = $r['by_method'];
                            $isOpen = $sh['status'] === 'open';
                            ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="fw-bold text-dark"><?= esc($sh['shift_name'] ?: ('Shift #' . $sh['id'])) ?></span>
                                        <?= $isOpen
                                            ? '<span class="badge badge-emerald">Berjalan</span>'
                                            : '<span class="badge bg-light text-secondary border">Tutup</span>' ?>
                                    </div>
                                    <small class="text-muted"><?= esc($sh['cashier_name']) ?> &bull; <span class="tabular-nums"><?= (int) $r['trx_count'] ?> trx</span></small>
                                </td>
                                <td class="small tabular-nums">
                                    <div>Buka: <?= format_tgl_indo($sh['opened_at'], true) ?></div>
                                    <div class="text-muted">Tutup: <?= $sh['closed_at'] ? format_tgl_indo($sh['closed_at'], true) : '<span class="text-emerald fw-semibold">Masih Aktif</span>' ?></div>
                                </td>
                                <td class="text-end tabular-nums"><?= format_rupiah($sh['opening_cash']) ?></td>
                                <td class="text-end tabular-nums fw-semibold"><?= format_rupiah($bm['tunai']) ?></td>
                                <td class="text-end tabular-nums small">
                                    <div><?= format_rupiah($r['non_tunai']) ?></div>
                                    <span class="text-muted" style="font-size:0.7rem;">
                                        Q: <?= format_rupiah($bm['qris']) ?> &bull; D/T: <?= format_rupiah($bm['debit'] + $bm['transfer']) ?>
                                    </span>
                                </td>
                                <td class="text-end tabular-nums fw-bold text-teal"><?= format_rupiah($r['total_in']) ?></td>
                                <td class="text-end tabular-nums fw-bold <?= !$isOpen && (float) ($sh['diff_cash'] ?? 0) < 0 ? 'text-rose' : 'text-emerald' ?>">
                                    <?= $isOpen ? '<span class="text-muted fw-normal small">-</span>' : format_rupiah($sh['diff_cash'] ?? 0) ?>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-teal js-view-shift-trx"
                                            data-title="<?= esc(($sh['shift_name'] ?: 'Shift #' . $sh['id']) . ' — ' . $sh['cashier_name']) ?>"
                                            data-trx='<?= esc(json_encode($r['transactions']), 'attr') ?>'>
                                            <i class="bi bi-list-ul me-1"></i>Rincian
                                        </button>
                                        <a href="<?= base_url('kasir/shift/print/' . (int) $sh['id']) ?>" target="_blank" class="btn btn-light border" title="Cetak Rekap Shift">
                                            <i class="bi bi-printer"></i>
                                        </a>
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

<!-- Modal Rincian Transaksi Shift -->
<div class="modal fade" id="modalShiftTrx" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-receipt text-teal me-2"></i>Rincian Transaksi: <span id="shiftTrxTitle"></span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-sm align-middle small mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>No. Invoice</th>
                                <th>Pasien</th>
                                <th>Metode</th>
                                <th>Waktu Bayar</th>
                                <th class="text-end">Nominal</th>
                            </tr>
                        </thead>
                        <tbody id="shiftTrxBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).on('click', '.js-view-shift-trx', function () {
    const title = $(this).data('title') || '';
    const trx   = $(this).data('trx') || [];
    $('#shiftTrxTitle').text(title);

    const $body = $('#shiftTrxBody').empty();
    if (!trx.length) {
        $body.append('<tr><td colspan="5" class="text-center text-muted py-4">Belum ada transaksi lunas pada shift ini.</td></tr>');
    } else {
        trx.forEach(t => {
            const amt = 'Rp ' + Number(t.amount || 0).toLocaleString('id-ID');
            $body.append(`
                <tr>
                    <td class="fw-bold text-teal tabular-nums">${$('<div>').text(t.invoice_no).html()}</td>
                    <td>${$('<div>').text(t.patient_name).html()} <small class="text-muted">(${$('<div>').text(t.no_rm).html()})</small></td>
                    <td><span class="badge bg-light text-dark border">${$('<div>').text(t.method).html()}</span></td>
                    <td class="tabular-nums text-muted">${$('<div>').text(t.paid_at || '-').html()}</td>
                    <td class="text-end fw-bold tabular-nums">${amt}</td>
                </tr>
            `);
        });
    }
    new bootstrap.Modal(document.getElementById('modalShiftTrx')).show();
});
</script>
<?= $this->endSection() ?>
