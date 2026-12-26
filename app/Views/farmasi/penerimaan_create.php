<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="kl-card">
    <div class="kl-card-header">
        <div>
            <h6 class="mb-0 fw-bold"><i class="bi bi-box-arrow-in-down text-teal me-2"></i>Penerimaan Obat ke Stok Batch (FEFO)</h6>
            <small class="text-muted">Setiap item yang diterima wajib mencantumkan No. Batch &amp; Expired Date dan otomatis menjadi stok siap pakai.</small>
        </div>
        <a href="<?= base_url('farmasi/penerimaan') ?>" class="btn btn-light btn-sm border">Kembali</a>
    </div>
    <div class="kl-card-body">
        <!-- Quick PO Switcher -->
        <div class="p-3 rounded border bg-light mb-3">
            <div class="row g-2 align-items-end">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold mb-1">Ambil Data dari Purchase Order (Opsional)</label>
                    <select id="poSelector" class="form-select form-select-sm">
                        <option value="">-- Penerimaan Langsung (Tanpa PO) --</option>
                        <?php foreach ($openPos as $op): ?>
                            <option value="<?= (int) $op['id'] ?>" <?= ($selectedPo && (int) $selectedPo['id'] === (int) $op['id']) ? 'selected' : '' ?>>
                                <?= esc($op['po_number']) ?> — <?= esc($op['supplier_name']) ?> (<?= format_tgl_indo($op['order_date']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6 small text-muted">
                    <i class="bi bi-info-circle text-teal me-1"></i>Memilih PO akan otomatis memuat daftar obat dan sisa jumlah yang belum diterima.
                </div>
            </div>
        </div>

        <form action="<?= base_url('farmasi/penerimaan/store') ?>" method="post" id="formGrn">
            <?= csrf_field() ?>
            <input type="hidden" name="purchase_order_id" value="<?= (int) ($selectedPo['id'] ?? 0) ?>">

            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label small fw-semibold mb-0">Supplier / PBF <span class="text-danger">*</span></label>
                        <a href="<?= base_url('farmasi/supplier') ?>" target="_blank" class="small text-decoration-none text-teal">+ Master Supplier</a>
                    </div>
                    <?php
                    $selectedSupplier = (string) ($selectedPo['supplier_name'] ?? '');
                    $supplierNames    = array_map(static fn ($s) => (string) $s['name'], $suppliers ?? []);
                    ?>
                    <select name="supplier_name" class="form-select" required>
                        <option value="">-- Pilih Supplier / PBF --</option>
                        <?php if ($selectedSupplier !== '' && ! in_array($selectedSupplier, $supplierNames, true)): ?>
                            <option value="<?= esc($selectedSupplier) ?>" selected><?= esc($selectedSupplier) ?></option>
                        <?php endif; ?>
                        <?php foreach ($suppliers ?? [] as $sp): ?>
                            <option value="<?= esc($sp['name']) ?>" <?= $selectedSupplier === $sp['name'] ? 'selected' : '' ?>>
                                <?= esc($sp['name']) ?><?= ! empty($sp['phone']) ? ' (' . esc($sp['phone']) . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">No. Faktur / Surat Jalan Supplier</label>
                    <input type="text" name="invoice_supplier_no" class="form-control" placeholder="FK-2026-00912">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Tanggal Terima <span class="text-danger">*</span></label>
                    <input type="date" name="received_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
            </div>

            <div class="p-3 rounded border bg-white mb-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold small text-teal">Daftar Obat Diterima (Batch &amp; Exp Date)</span>
                    <button type="button" class="btn btn-outline-teal btn-sm py-0" id="btnAddGrnRow">+ Tambah Baris / Split Batch</button>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="min-width:220px;">Obat</th>
                                <th style="width:140px;">No. Batch <span class="text-danger">*</span></th>
                                <th style="width:155px;">Expired Date <span class="text-danger">*</span></th>
                                <th style="width:105px;">Qty Terima</th>
                                <th style="width:130px;">Harga Beli (Rp)</th>
                                <th style="width:50px;"></th>
                            </tr>
                        </thead>
                        <tbody id="grnItemsBody">
                            <?php $seqCounter = (int) ($nextBatchSeq ?? 1); ?>
                            <?php if ($poItems !== []): ?>
                                <?php foreach ($poItems as $pi): ?>
                                    <?php
                                    $rem = max(1, (int) $pi['qty_ordered'] - (int) $pi['qty_received']);
                                    $autoBatch = ($batchPrefix ?? 'BCH-' . date('ymd') . '-') . str_pad((string) $seqCounter++, 3, '0', STR_PAD_LEFT);
                                    ?>
                                    <tr class="js-grn-row">
                                        <td>
                                            <input type="hidden" name="purchase_order_item_id[]" value="<?= (int) $pi['id'] ?>">
                                            <select name="medicine_id[]" class="form-select form-select-sm js-grn-med" required>
                                                <?php foreach ($medicines as $m): ?>
                                                    <option value="<?= (int) $m['id'] ?>" data-price="<?= esc($m['buy_price']) ?>" <?= (int) $m['id'] === (int) $pi['medicine_id'] ? 'selected' : '' ?>>
                                                        <?= esc($m['name']) ?> (<?= esc($m['unit']) ?>)
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <small class="text-muted">Sisa PO: <?= $rem ?> <?= esc($pi['unit']) ?></small>
                                        </td>
                                        <td><input type="text" name="batch_no[]" class="form-control form-control-sm tabular-nums fw-semibold" value="<?= esc($autoBatch) ?>" required></td>
                                        <td><input type="date" name="expired_date[]" class="form-control form-control-sm" min="<?= date('Y-m-d') ?>" required></td>
                                        <td><input type="number" name="qty_received[]" class="form-control form-control-sm tabular-nums js-grn-qty" value="<?= $rem ?>" min="1" required></td>
                                        <td><input type="number" name="buy_price[]" class="form-control form-control-sm tabular-nums js-grn-price" value="<?= (int) $pi['unit_price'] ?>" min="0" required></td>
                                        <td class="text-end"><button type="button" class="btn btn-outline-danger btn-sm js-del-grn"><i class="bi bi-x"></i></button></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="text-end mt-2 pt-2 border-top small">
                    Total Nilai Penerimaan: <strong class="fs-6 text-teal tabular-nums" id="grnTotal">Rp 0</strong>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-semibold">Catatan Penerimaan</label>
                <input type="text" name="notes" class="form-control" placeholder="Kondisi kemasan baik, segel utuh">
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="<?= base_url('farmasi/penerimaan') ?>" class="btn btn-light border">Batal</a>
                <button type="submit" class="btn btn-teal px-4">
                    <i class="bi bi-check2-circle me-1"></i>Simpan Penerimaan &amp; Tambah Stok FEFO
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const GRN_MEDS = <?= json_encode($medicines) ?>;
const BATCH_PREFIX = <?= json_encode($batchPrefix ?? ('BCH-' . date('ymd') . '-')) ?>;
let nextBatchSeq = <?= (int) ($seqCounter ?? ($nextBatchSeq ?? 1)) ?>;

function nextAutoBatchNo() {
    const seqStr = String(nextBatchSeq++).padStart(3, '0');
    return BATCH_PREFIX + seqStr;
}

$('#poSelector').on('change', function () {
    const id = $(this).val();
    window.location.href = id ? '<?= base_url('farmasi/penerimaan/create/') ?>' + id : '<?= base_url('farmasi/penerimaan/create') ?>';
});

function addGrnRow() {
    let opts = '<option value="">-- Pilih Obat --</option>';
    GRN_MEDS.forEach(m => {
        opts += `<option value="${m.id}" data-price="${m.buy_price}">${m.name} (${m.unit})</option>`;
    });
    const autoBatch = nextAutoBatchNo();
    const html = `
        <tr class="js-grn-row">
            <td>
                <input type="hidden" name="purchase_order_item_id[]" value="">
                <select name="medicine_id[]" class="form-select form-select-sm js-grn-med" required>${opts}</select>
            </td>
            <td><input type="text" name="batch_no[]" class="form-control form-control-sm tabular-nums fw-semibold" value="${autoBatch}" required></td>
            <td><input type="date" name="expired_date[]" class="form-control form-control-sm" min="<?= date('Y-m-d') ?>" required></td>
            <td><input type="number" name="qty_received[]" class="form-control form-control-sm tabular-nums js-grn-qty" value="10" min="1" required></td>
            <td><input type="number" name="buy_price[]" class="form-control form-control-sm tabular-nums js-grn-price" value="0" min="0" required></td>
            <td class="text-end"><button type="button" class="btn btn-outline-danger btn-sm js-del-grn"><i class="bi bi-x"></i></button></td>
        </tr>
    `;
    $('#grnItemsBody').append(html);
}

function recalcGrn() {
    let total = 0;
    $('.js-grn-row').each(function () {
        const q = parseFloat($(this).find('.js-grn-qty').val()) || 0;
        const p = parseFloat($(this).find('.js-grn-price').val()) || 0;
        total += q * p;
    });
    $('#grnTotal').text(KlinikUI.formatRupiah(total));
}

$(document).on('change', '.js-grn-med', function () {
    const p = $(this).find(':selected').data('price') || 0;
    $(this).closest('.js-grn-row').find('.js-grn-price').val(p);
    recalcGrn();
});
$(document).on('input', '.js-grn-qty, .js-grn-price', recalcGrn);
$(document).on('click', '.js-del-grn', function () {
    $(this).closest('.js-grn-row').remove();
    recalcGrn();
});
$('#btnAddGrnRow').on('click', addGrnRow);

if ($('.js-grn-row').length === 0) {
    addGrnRow();
}
recalcGrn();
</script>
<?= $this->endSection() ?>
