<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<!-- Open POs Ready to Receive -->
<?php if ($openPos !== []): ?>
<div class="kl-card mb-3 border-teal-subtle">
    <div class="kl-card-header bg-teal-soft">
        <h6 class="mb-0 fw-bold text-teal"><i class="bi bi-truck me-2"></i>PO Menunggu Penerimaan Barang (<?= count($openPos) ?>)</h6>
    </div>
    <div class="kl-card-body py-2">
        <div class="d-flex flex-wrap gap-2">
            <?php foreach ($openPos as $op): ?>
                <a href="<?= base_url('farmasi/penerimaan/create/' . (int) $op['id']) ?>" class="btn btn-outline-teal btn-sm">
                    <i class="bi bi-box-arrow-in-down me-1"></i>
                    <strong><?= esc($op['po_number']) ?></strong> — <?= esc($op['supplier_name']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="kl-card">
    <div class="kl-card-header">
        <h6 class="mb-0 fw-bold"><i class="bi bi-box-arrow-in-down text-teal me-2"></i>Riwayat Penerimaan Obat (Terkonversi ke Batch Stok FEFO)</h6>
        <div class="d-flex gap-2">
            <a href="<?= base_url('farmasi/po') ?>" class="btn btn-outline-teal btn-sm"><i class="bi bi-file-earmark-text me-1"></i>Daftar PO</a>
            <a href="<?= base_url('farmasi/penerimaan/create') ?>" class="btn btn-teal btn-sm"><i class="bi bi-plus-lg me-1"></i>Terima Barang Baru</a>
        </div>
    </div>
    <div class="kl-card-body">
        <?php if ($receipts === []): ?>
            <div class="kl-empty-state">
                <i class="bi bi-box-seam"></i>
                <div class="fw-semibold">Belum ada dokumen penerimaan barang</div>
                <small>Terima barang dari Purchase Order (PO) atau langsung untuk membentuk stok batch berdasarkan Expired Date.</small>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle js-datatable">
                    <thead>
                        <tr>
                            <th>No. Penerimaan (GRN)</th>
                            <th>Ref. PO &amp; Faktur PBF</th>
                            <th>Supplier</th>
                            <th>Detail Batch &amp; Expired Date (Stok FEFO)</th>
                            <th>Total Nilai</th>
                            <th>Petugas</th>
                            <th class="text-end">Cetak</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($receipts as $r): ?>
                            <tr>
                                <td>
                                    <div class="fw-bold tabular-nums text-teal"><?= esc($r['receipt_number']) ?></div>
                                    <small class="text-muted tabular-nums"><?= format_tgl_indo($r['received_date']) ?></small>
                                </td>
                                <td class="small">
                                    <div>PO: <?= $r['po_number'] ? '<span class="badge badge-teal">' . esc($r['po_number']) . '</span>' : '<span class="text-muted">Tanpa PO</span>' ?></div>
                                    <div class="text-muted">Faktur: <?= esc($r['invoice_supplier_no'] ?: '-') ?></div>
                                </td>
                                <td class="fw-semibold small"><?= esc($r['supplier_name']) ?></td>
                                <td class="small">
                                    <?php foreach ($r['items'] as $it): ?>
                                        <div class="mb-1">
                                            <strong><?= esc($it['medicine_name']) ?></strong>:
                                            <span class="badge badge-emerald tabular-nums">+<?= (int) $it['qty_received'] ?> <?= esc($it['unit']) ?></span>
                                            <span class="text-muted tabular-nums">
                                                [Batch: <code><?= esc($it['batch_no']) ?></code> | ED: <strong><?= format_tgl_indo($it['expired_date']) ?></strong> | Sisa: <?= (int) ($it['qty_remaining'] ?? 0) ?>]
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                </td>
                                <td class="tabular-nums fw-bold"><?= format_rupiah($r['total_amount']) ?></td>
                                <td class="small"><?= esc($r['receiver_name'] ?: '-') ?></td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-light btn-sm border js-open-grn-print"
                                        data-url="<?= base_url('farmasi/penerimaan/print/' . (int) $r['id'] . '?embed=1') ?>"
                                        data-no="<?= esc($r['receipt_number']) ?>" title="Cetak Bukti Penerimaan">
                                        <i class="bi bi-printer"></i>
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

<!-- Modal Preview & Cetak Bukti Penerimaan (Same Tab Window) -->
<div class="modal fade" id="modalGrnPrint" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-printer text-teal me-2"></i>Bukti Penerimaan (GRN): <span id="grnPrintNo" class="text-teal tabular-nums"></span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-2 bg-light">
                <iframe id="grnPrintFrame" style="width:100%;height:540px;border:0;border-radius:8px;background:#fff;"></iframe>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-teal" id="btnPrintGrnFrame"><i class="bi bi-printer me-1"></i>Cetak GRN</button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const grnPrintModal = new bootstrap.Modal(document.getElementById('modalGrnPrint'));
$(document).on('click', '.js-open-grn-print', function () {
    $('#grnPrintNo').text($(this).data('no') || '');
    $('#grnPrintFrame').attr('src', $(this).data('url'));
    grnPrintModal.show();
});
$('#btnPrintGrnFrame').on('click', function () {
    const f = document.getElementById('grnPrintFrame');
    if (f && f.contentWindow) { f.contentWindow.focus(); f.contentWindow.print(); }
});
$('#modalGrnPrint').on('hidden.bs.modal', function () { $('#grnPrintFrame').attr('src', 'about:blank'); });
</script>
<?= $this->endSection() ?>
