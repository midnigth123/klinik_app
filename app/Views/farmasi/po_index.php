<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$poCounts = ['all' => count($orders), 'draft' => 0, 'ordered' => 0, 'partial_received' => 0, 'received' => 0];
foreach ($orders as $poRow) {
    $st = $poRow['status'];
    if (isset($poCounts[$st])) {
        $poCounts[$st]++;
    }
}
?>
<div class="kl-card mb-3">
    <div class="kl-card-body py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <span class="small fw-semibold text-muted me-1">Status PO:</span>
            <div class="kl-filter-pills" data-target-table="#tablePoList">
                <button type="button" class="kl-filter-pill <?= $statusFilter === '' ? 'active' : '' ?>" data-status="">
                    Semua <span class="kl-filter-count"><?= $poCounts['all'] ?></span>
                </button>
                <button type="button" class="kl-filter-pill <?= $statusFilter === 'draft' ? 'active' : '' ?>" data-status="draft">
                    Draft <span class="kl-filter-count"><?= $poCounts['draft'] ?></span>
                </button>
                <button type="button" class="kl-filter-pill <?= $statusFilter === 'ordered' ? 'active' : '' ?>" data-status="ordered">
                    Dipesan <span class="kl-filter-count"><?= $poCounts['ordered'] ?></span>
                </button>
                <button type="button" class="kl-filter-pill <?= $statusFilter === 'partial_received' ? 'active' : '' ?>" data-status="partial_received">
                    Sebagian <span class="kl-filter-count"><?= $poCounts['partial_received'] ?></span>
                </button>
                <button type="button" class="kl-filter-pill <?= $statusFilter === 'received' ? 'active' : '' ?>" data-status="received">
                    Selesai <span class="kl-filter-count"><?= $poCounts['received'] ?></span>
                </button>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= base_url('farmasi/penerimaan') ?>" class="btn btn-outline-teal btn-sm">
                <i class="bi bi-box-arrow-in-down me-1"></i>Daftar Penerimaan
            </a>
            <button type="button" class="btn btn-teal btn-sm" data-bs-toggle="modal" data-bs-target="#modalCreatePo">
                <i class="bi bi-plus-lg me-1"></i>Buat Purchase Order
            </button>
        </div>
    </div>
</div>

<div class="kl-card">
    <div class="kl-card-header">
        <h6 class="mb-0 fw-bold"><i class="bi bi-file-earmark-text text-teal me-2"></i>Daftar Purchase Order (PO) Farmasi</h6>
    </div>
    <div class="kl-card-body">
        <?php if ($orders === []): ?>
            <div class="kl-empty-state">
                <i class="bi bi-cart-plus"></i>
                <div class="fw-semibold">Belum ada Purchase Order (PO)</div>
                <small>Klik <strong>Buat Purchase Order</strong> untuk memesan stok obat ke PBF/Supplier.</small>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table id="tablePoList" class="table table-hover align-middle js-datatable">
                    <thead>
                        <tr>
                            <th>No. PO &amp; Tanggal</th>
                            <th>Supplier / PBF</th>
                            <th>Item Pesanan</th>
                            <th>Total Estimasi</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $o): ?>
                            <?php
                            $badge = match ($o['status']) {
                                'draft'            => '<span class="badge bg-secondary-subtle text-secondary">Draft</span>',
                                'ordered'          => '<span class="badge badge-amber">Dipesan (Menunggu Barang)</span>',
                                'partial_received' => '<span class="badge bg-primary-subtle text-primary">Diterima Sebagian</span>',
                                'received'         => '<span class="badge badge-emerald">Selesai Diterima</span>',
                                'cancelled'        => '<span class="badge badge-rose">Dibatalkan</span>',
                                default            => esc($o['status']),
                            };
                            ?>
                            <tr data-status="<?= esc($o['status']) ?>">
                                <td>
                                    <div class="fw-bold tabular-nums text-teal"><?= esc($o['po_number']) ?></div>
                                    <small class="text-muted tabular-nums">Order: <?= format_tgl_indo($o['order_date']) ?></small>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= esc($o['supplier_name']) ?></div>
                                    <small class="text-muted"><?= esc($o['supplier_phone'] ?: '-') ?></small>
                                </td>
                                <td class="small">
                                    <?php foreach ($o['items'] as $it): ?>
                                        <div>
                                            &bull; <strong><?= esc($it['medicine_name']) ?></strong>:
                                            <span class="tabular-nums"><?= (int) $it['qty_received'] ?>/<?= (int) $it['qty_ordered'] ?> <?= esc($it['unit']) ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </td>
                                <td class="tabular-nums fw-bold"><?= format_rupiah($o['total_amount']) ?></td>
                                <td><?= $badge ?></td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-light border js-open-po-print"
                                            data-url="<?= base_url('farmasi/po/print/' . (int) $o['id'] . '?embed=1') ?>"
                                            data-no="<?= esc($o['po_number']) ?>" title="Cetak PO">
                                            <i class="bi bi-printer"></i>
                                        </button>
                                        <?php if ($o['status'] === 'draft'): ?>
                                            <form action="<?= base_url('farmasi/po/status/' . (int) $o['id']) ?>" method="post" class="d-inline">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="status" value="ordered">
                                                <button type="submit" class="btn btn-outline-primary"><i class="bi bi-send me-1"></i>Kirim PO</button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if (in_array($o['status'], ['ordered', 'partial_received'], true)): ?>
                                            <a href="<?= base_url('farmasi/penerimaan/create/' . (int) $o['id']) ?>" class="btn btn-teal">
                                                <i class="bi bi-box-arrow-in-down me-1"></i>Terima Barang
                                            </a>
                                        <?php endif; ?>

                                        <?php if (in_array($o['status'], ['draft', 'ordered'], true)): ?>
                                            <form action="<?= base_url('farmasi/po/status/' . (int) $o['id']) ?>" method="post" class="d-inline js-confirm-delete" data-message="Batalkan Purchase Order <?= esc($o['po_number']) ?>?">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="status" value="cancelled">
                                                <button type="submit" class="btn btn-outline-danger"><i class="bi bi-x-lg"></i></button>
                                            </form>
                                        <?php endif; ?>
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

<!-- Modal Buat PO -->
<div class="modal fade" id="modalCreatePo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form action="<?= base_url('farmasi/po/store') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-cart-plus text-teal me-2"></i>Buat Purchase Order (PO) Obat</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-5">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label small fw-semibold mb-0">Nama Supplier / PBF <span class="text-danger">*</span></label>
                            <a href="<?= base_url('farmasi/supplier') ?>" target="_blank" class="small text-decoration-none text-teal">+ Master Supplier</a>
                        </div>
                        <select name="supplier_name" id="poSupplierSelect" class="form-select" required onchange="var opt=this.options[this.selectedIndex];var ph=document.querySelector('#modalCreatePo input[name=supplier_phone]');if(ph&&opt&&opt.dataset.phone)ph.value=opt.dataset.phone;">
                            <option value="">-- Pilih Supplier / PBF --</option>
                            <?php foreach ($suppliers ?? [] as $sp): ?>
                                <option value="<?= esc($sp['name']) ?>" data-phone="<?= esc($sp['phone'] ?? '') ?>">
                                    <?= esc($sp['name']) ?><?= ! empty($sp['phone']) ? ' (' . esc($sp['phone']) . ')' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Telp Supplier</label>
                        <input type="text" name="supplier_phone" class="form-control" placeholder="021-...">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Tgl Order</label>
                        <input type="date" name="order_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Est. Tiba</label>
                        <input type="date" name="expected_date" class="form-control" value="<?= date('Y-m-d', strtotime('+3 days')) ?>">
                    </div>
                </div>

                <div class="p-3 rounded border bg-light mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold small text-teal">Daftar Obat yang Dipesan</span>
                        <button type="button" class="btn btn-outline-teal btn-sm py-0" id="btnAddPoRow">+ Tambah Obat</button>
                    </div>
                    <div id="poItemsContainer"></div>
                    <div class="text-end mt-2 pt-2 border-top small">
                        Total Estimasi PO: <strong class="fs-6 text-teal tabular-nums" id="poGrandTotal">Rp 0</strong>
                    </div>
                </div>

                <div class="row g-2">
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Catatan PO</label>
                        <input type="text" name="notes" class="form-control" placeholder="Permintaan ED minimal 12 bulan ke depan">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Status Awal</label>
                        <select name="status" class="form-select">
                            <option value="ordered">Langsung Pesan (Ordered)</option>
                            <option value="draft">Simpan sebagai Draft</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal"><i class="bi bi-save me-1"></i>Simpan Purchase Order</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Preview & Cetak PO (Same Tab Window) -->
<div class="modal fade" id="modalPoPrint" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-printer text-teal me-2"></i>Cetak Purchase Order: <span id="poPrintNo" class="text-teal tabular-nums"></span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-2 bg-light">
                <iframe id="poPrintFrame" style="width:100%;height:540px;border:0;border-radius:8px;background:#fff;"></iframe>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-teal" id="btnPrintPoFrame"><i class="bi bi-printer me-1"></i>Cetak PO</button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const PO_MEDS = <?= json_encode($medicines) ?>;

function buildPoRow() {
    let opts = '<option value="">-- Pilih Obat --</option>';
    PO_MEDS.forEach(m => {
        opts += `<option value="${m.id}" data-price="${m.buy_price}" data-unit="${m.unit}">${m.name} (${m.unit})</option>`;
    });
    const html = `
        <div class="row g-2 align-items-center mb-2 js-po-row">
            <div class="col-md-5">
                <select name="medicine_id[]" class="form-select form-select-sm js-po-med" required>${opts}</select>
            </div>
            <div class="col-md-2">
                <input type="number" name="qty_ordered[]" class="form-control form-control-sm tabular-nums js-po-qty" value="50" min="1" required placeholder="Qty">
            </div>
            <div class="col-md-3">
                <input type="number" name="unit_price[]" class="form-control form-control-sm tabular-nums js-po-price" value="0" min="0" required placeholder="Harga Beli">
            </div>
            <div class="col-md-2 text-end">
                <button type="button" class="btn btn-outline-danger btn-sm js-remove-po-row"><i class="bi bi-trash"></i></button>
            </div>
        </div>
    `;
    $('#poItemsContainer').append(html);
}

function recalcPoTotal() {
    let total = 0;
    $('.js-po-row').each(function () {
        const q = parseFloat($(this).find('.js-po-qty').val()) || 0;
        const p = parseFloat($(this).find('.js-po-price').val()) || 0;
        total += q * p;
    });
    $('#poGrandTotal').text(KlinikUI.formatRupiah(total));
}

$(document).on('change', '.js-po-med', function () {
    const price = $(this).find(':selected').data('price') || 0;
    $(this).closest('.js-po-row').find('.js-po-price').val(price);
    recalcPoTotal();
});

$(document).on('input', '.js-po-qty, .js-po-price', recalcPoTotal);
$(document).on('click', '.js-remove-po-row', function () {
    $(this).closest('.js-po-row').remove();
    recalcPoTotal();
});
$('#btnAddPoRow').on('click', buildPoRow);

buildPoRow();

const poPrintModal = new bootstrap.Modal(document.getElementById('modalPoPrint'));
$(document).on('click', '.js-open-po-print', function () {
    $('#poPrintNo').text($(this).data('no') || '');
    $('#poPrintFrame').attr('src', $(this).data('url'));
    poPrintModal.show();
});
$('#btnPrintPoFrame').on('click', function () {
    const f = document.getElementById('poPrintFrame');
    if (f && f.contentWindow) { f.contentWindow.focus(); f.contentWindow.print(); }
});
$('#modalPoPrint').on('hidden.bs.modal', function () { $('#poPrintFrame').attr('src', 'about:blank'); });
</script>
<?= $this->endSection() ?>
