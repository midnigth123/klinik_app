<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="row g-3">
    <div class="col-12">
        <div class="kl-card">
            <div class="kl-card-header">
                <h6 class="mb-0 fw-bold"><i class="bi bi-box-seam text-teal me-2"></i>Katalog Obat &amp; Total Stok Tersedia</h6>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalImportMed">
                        <i class="bi bi-file-earmark-spreadsheet me-1"></i>Import Excel / CSV
                    </button>
                    <a href="<?= base_url('farmasi/penerimaan/create') ?>" class="btn btn-outline-teal btn-sm">
                        <i class="bi bi-box-arrow-in-down me-1"></i>Penerimaan Obat (Batch FEFO)
                    </a>
                    <button type="button" class="btn btn-teal btn-sm" data-bs-toggle="modal" data-bs-target="#modalAddMed">
                        <i class="bi bi-plus-lg me-1"></i>Tambah Obat Baru
                    </button>
                </div>
            </div>
            <div class="kl-card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle js-datatable">
                        <thead>
                            <tr>
                                <th>Kode / KFA</th>
                                <th>Nama Obat</th>
                                <th>Kategori &amp; Satuan</th>
                                <th>Harga Beli / Jual</th>
                                <th>Stok Aktif</th>
                                <th>ED Terdekat (FEFO)</th>
                                <th>BPJS</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($medicines as $m): ?>
                                <?php
                                $isLow = (int) $m['total_stock'] <= (int) $m['min_stock'];
                                $medBatches = $batchesByMed[(int) $m['id']] ?? [];
                                ?>
                                <tr>
                                    <td>
                                        <button type="button"
                                            class="btn btn-link p-0 fw-bold text-teal text-decoration-none js-view-med-batches"
                                            data-med='<?= esc(json_encode($m), 'attr') ?>'
                                            data-batches='<?= esc(json_encode($medBatches), 'attr') ?>'
                                            title="Klik untuk melihat detail batch, jumlah, harga beli & harga total">
                                            <?= esc($m['code']) ?> <i class="bi bi-layers-half ms-1 small"></i>
                                        </button>
                                        <div class="small text-muted">
                                            KFA: <code><?= esc($m['kfa_code'] ?: '-') ?></code> &bull;
                                            <span class="text-teal"><?= count($medBatches) ?> batch</span>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold"><?= esc($m['name']) ?></div>
                                        <small class="text-muted"><?= esc($m['generic_name'] ?: '-') ?></small>
                                    </td>
                                    <td><?= esc($m['category']) ?> / <?= esc($m['unit']) ?></td>
                                    <td class="tabular-nums small">
                                        <div>Beli: <?= format_rupiah($m['buy_price']) ?></div>
                                        <div class="fw-semibold text-teal">Jual: <?= format_rupiah($m['sell_price']) ?></div>
                                    </td>
                                    <td class="tabular-nums">
                                        <span class="badge <?= $isLow ? 'badge-rose' : 'badge-emerald' ?>">
                                            <?= (int) $m['total_stock'] ?> <?= esc($m['unit']) ?>
                                        </span>
                                        <div class="small text-muted">Min: <?= (int) $m['min_stock'] ?></div>
                                    </td>
                                    <td class="tabular-nums small"><?= $m['nearest_exp'] ? format_tgl_indo($m['nearest_exp']) : '-' ?></td>
                                    <td><?= (int) $m['bpjs_covered'] === 1 ? '<span class="badge badge-teal">BPJS</span>' : '<span class="badge bg-light text-dark border">Non-BPJS</span>' ?></td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-light btn-sm border js-edit-med" data-med='<?= esc(json_encode($m), 'attr') ?>'>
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
    </div>

    <!-- Daftar Batch FEFO -->
    <div class="col-12">
        <div class="kl-card">
            <div class="kl-card-header">
                <h6 class="mb-0 fw-bold"><i class="bi bi-layers text-amber me-2"></i>Daftar Batch Obat Aktif (Diurutkan FEFO: Expired Terdekat)</h6>
            </div>
            <div class="kl-card-body">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle js-datatable">
                        <thead>
                            <tr>
                                <th>No. Batch</th>
                                <th>Kode &amp; Nama Obat</th>
                                <th>Tanggal Kedaluwarsa</th>
                                <th>Sisa Stok</th>
                                <th>Harga Beli</th>
                                <th>Harga Total</th>
                                <th>Supplier</th>
                                <th>Tgl Terima</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($batches as $b): ?>
                                <?php
                                $daysLeft = (int) ((strtotime($b['expired_date']) - time()) / 86400);
                                $expClass = $daysLeft < 0 ? 'badge-rose' : ($daysLeft <= 90 ? 'badge-amber' : 'badge-emerald');
                                $lineTotal = (int) $b['qty_remaining'] * (float) $b['buy_price'];
                                ?>
                                <tr>
                                    <td class="fw-bold tabular-nums"><?= esc($b['batch_no']) ?></td>
                                    <td>
                                        <div class="fw-semibold"><?= esc($b['medicine_name']) ?></div>
                                        <small class="text-muted"><?= esc($b['medicine_code']) ?></small>
                                    </td>
                                    <td class="tabular-nums">
                                        <span class="badge <?= $expClass ?>"><?= format_tgl_indo($b['expired_date']) ?></span>
                                    </td>
                                    <td class="tabular-nums fw-bold"><?= (int) $b['qty_remaining'] ?> / <?= (int) $b['qty_initial'] ?> <?= esc($b['unit']) ?></td>
                                    <td class="tabular-nums small"><?= format_rupiah($b['buy_price']) ?></td>
                                    <td class="tabular-nums fw-semibold text-teal"><?= format_rupiah($lineTotal) ?></td>
                                    <td class="small"><?= esc($b['supplier'] ?: '-') ?></td>
                                    <td class="small tabular-nums"><?= format_tgl_indo($b['received_at']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah Obat -->
<div class="modal fade" id="modalAddMed" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="<?= base_url('master/obat/store') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Tambah Master Obat</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Kode Obat</label>
                        <input type="text" name="code" class="form-control" placeholder="OBT-01" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Nama Obat (Dagang/Kekuatan)</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nama Generik</label>
                        <input type="text" name="generic_name" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Kode KFA (SATUSEHAT)</label>
                        <input type="text" name="kfa_code" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Kategori</label>
                        <input type="text" name="category" class="form-control" value="Tablet" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Satuan</label>
                        <input type="text" name="unit" class="form-control" value="Tablet" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Harga Beli</label>
                        <input type="number" name="buy_price" class="form-control" min="0" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Harga Jual</label>
                        <input type="number" name="sell_price" class="form-control" min="0" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Stok Min.</label>
                        <input type="number" name="min_stock" class="form-control" value="20" min="1" required>
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="bpjs_covered" value="1" id="addMedBpjs" checked>
                            <label class="form-check-label small fw-semibold" for="addMedBpjs">Obat Formularium / Ditanggung BPJS</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal">Simpan Obat</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Obat -->
<div class="modal fade" id="modalEditMed" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="formEditMed" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Edit Data Obat</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Kode</label>
                        <input type="text" name="code" id="em_code" class="form-control" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Nama Obat</label>
                        <input type="text" name="name" id="em_name" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Generik</label>
                        <input type="text" name="generic_name" id="em_generic_name" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Kode KFA</label>
                        <input type="text" name="kfa_code" id="em_kfa_code" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Kategori</label>
                        <input type="text" name="category" id="em_category" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Satuan</label>
                        <input type="text" name="unit" id="em_unit" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Harga Beli</label>
                        <input type="number" name="buy_price" id="em_buy_price" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Harga Jual</label>
                        <input type="number" name="sell_price" id="em_sell_price" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Stok Min.</label>
                        <input type="number" name="min_stock" id="em_min_stock" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="bpjs_covered" value="1" id="em_bpjs_covered">
                            <label class="form-check-label small fw-semibold" for="em_bpjs_covered">BPJS</label>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="em_is_active">
                            <label class="form-check-label small fw-semibold" for="em_is_active">Aktif</label>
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

<!-- Modal Detail Batch per Kode Obat -->
<div class="modal fade" id="modalMedBatches" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h6 class="modal-title fw-bold mb-0">
                        <i class="bi bi-layers-half text-teal me-2"></i>Detail Batch Obat: <span id="mbTitleCode" class="text-teal"></span>
                    </h6>
                    <small class="text-muted" id="mbTitleName"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>No. Batch</th>
                                <th>Expired Date</th>
                                <th>Supplier &amp; Tgl Terima</th>
                                <th class="text-end">Jumlah</th>
                                <th class="text-end">Harga Beli</th>
                                <th class="text-end">Harga Total</th>
                            </tr>
                        </thead>
                        <tbody id="mbBody"></tbody>
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td colspan="3" class="text-end">Total Keseluruhan Batch Aktif</td>
                                <td class="text-end tabular-nums" id="mbTotalQty">0</td>
                                <td></td>
                                <td class="text-end tabular-nums text-teal" id="mbTotalAmount">Rp 0</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <a href="<?= base_url('farmasi/penerimaan/create') ?>" class="btn btn-outline-teal btn-sm">
                    <i class="bi bi-box-arrow-in-down me-1"></i>Tambah via Penerimaan Obat
                </a>
                <button type="button" class="btn btn-light border btn-sm" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Import Excel / CSV & Download Template -->
<div class="modal fade" id="modalImportMed" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form action="<?= base_url('master/obat/import') ?>" method="post" enctype="multipart/form-data" class="modal-content" id="formImportMed">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-file-earmark-spreadsheet text-teal me-2"></i>Import Master Obat (Excel / CSV)</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <!-- Alur Singkat 3 Langkah -->
                <div class="row g-2 mb-3">
                    <div class="col-md-4">
                        <div class="p-2 px-3 rounded border bg-light h-100 small">
                            <div class="fw-bold text-teal mb-1"><span class="badge badge-teal me-1">1</span>Unduh Template</div>
                            <div class="text-muted">Download file <code>.xlsx</code> atau <code>.csv</code> resmi di bawah ini.</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-2 px-3 rounded border bg-light h-100 small">
                            <div class="fw-bold text-teal mb-1"><span class="badge badge-teal me-1">2</span>Mapping Data Obat</div>
                            <div class="text-muted">Salin data obat Anda ke kolom template tanpa mengubah nama header baris ke-1.</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-2 px-3 rounded border bg-light h-100 small">
                            <div class="fw-bold text-teal mb-1"><span class="badge badge-teal me-1">3</span>Unggah &amp; Import</div>
                            <div class="text-muted">Upload file hasil mapping, lalu klik <strong>Mulai Import Obat</strong>.</div>
                        </div>
                    </div>
                </div>

                <!-- Langkah 1: Download Template -->
                <div class="p-3 rounded border bg-teal-soft mb-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <div>
                            <div class="fw-bold text-teal small">Langkah 1 — Unduh Template Mapping Resmi</div>
                            <div class="small text-muted">File Excel sudah dilengkapi sheet <strong>Panduan_Mapping</strong> untuk memudahkan pengisian.</div>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="<?= base_url('master/obat/template?format=xlsx') ?>" class="btn btn-teal btn-sm">
                                <i class="bi bi-file-earmark-excel me-1"></i>Template Excel (.xlsx)
                            </a>
                            <a href="<?= base_url('master/obat/template?format=csv') ?>" class="btn btn-outline-teal btn-sm">
                                <i class="bi bi-filetype-csv me-1"></i>Template CSV (.csv)
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Petunjuk Pengisian Kolom -->
                <div class="p-3 rounded border bg-light mb-3 small">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold text-dark"><i class="bi bi-info-circle text-teal me-1"></i>Petunjuk Pengisian &amp; Aturan Mapping Kolom</span>
                        <span class="badge bg-white text-muted border">Baris 1 = Header (Jangan Diubah)</span>
                    </div>
                    <ul class="mb-2 ps-3 text-muted">
                        <li><strong>Kolom Wajib (*):</strong> <code>kode_obat*</code>, <code>nama_obat*</code>, dan <code>satuan*</code> (contoh: <em>Tablet, Kaplet, Kapsul, Botol, Tube, Ampul</em>).</li>
                        <li><strong>Harga Beli &amp; Jual:</strong> isi angka saja (contoh: <code>1500</code> tanpa tulisan <code>Rp</code>).</li>
                        <li><strong>Kolom <code>bpjs_covered</code>:</strong> isi <code>1</code> / <code>Ya</code> jika ditanggung BPJS, atau <code>0</code> / <code>Tidak</code> jika Non-BPJS.</li>
                        <li><strong>Kolom Opsional:</strong> <code>nama_generik</code>, <code>kategori</code> (default: <em>Tablet</em>), <code>kode_kfa</code> (SATUSEHAT), dan <code>stok_minimal</code> (default: <code>10</code>).</li>
                    </ul>
                    <div class="p-2 rounded bg-amber-soft border border-warning-subtle text-dark">
                        <i class="bi bi-lightbulb-fill text-amber me-1"></i>
                        <strong>Catatan Stok Awal:</strong> Import ini hanya mengisi <strong>katalog master obat</strong>. Untuk menambahkan <strong>jumlah stok, No. Batch, &amp; Expired Date (FEFO)</strong>, gunakan menu <strong>Farmasi &amp; Obat → Penerimaan (FEFO)</strong>.
                    </div>
                </div>

                <!-- Langkah 2: Upload File -->
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Langkah 2 — Pilih File Excel / CSV Hasil Mapping <span class="text-danger">*</span></label>
                        <input type="file" name="import_file" class="form-control" accept=".xlsx,.xls,.csv" required>
                        <small class="text-muted">Mendukung format <code>.xlsx</code>, <code>.xls</code>, dan <code>.csv</code> (UTF-8).</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Jika Kode Obat Sudah Ada</label>
                        <select name="duplicate_mode" class="form-select form-select-sm">
                            <option value="upsert">Perbarui Data Obat (Upsert)</option>
                            <option value="skip">Lewati (Jangan Timpa)</option>
                        </select>
                    </div>
                    <div class="col-md-6 d-flex align-items-end pb-1">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="skip_examples" value="1" id="chkSkipExamples" checked>
                            <label class="form-check-label small fw-semibold" for="chkSkipExamples">
                                Abaikan baris contoh (<code>OBT-EX01</code>, <code>OBT-EX02</code>)
                            </label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal" id="btnSubmitImportMed">
                    <i class="bi bi-upload me-1"></i>Mulai Import Obat
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).on('click', '.js-edit-med', function () {
    const m = $(this).data('med');
    $('#formEditMed').attr('action', '<?= base_url('master/obat/update/') ?>' + m.id);
    $('#em_code').val(m.code);
    $('#em_name').val(m.name);
    $('#em_generic_name').val(m.generic_name || '');
    $('#em_kfa_code').val(m.kfa_code || '');
    $('#em_category').val(m.category);
    $('#em_unit').val(m.unit);
    $('#em_buy_price').val(m.buy_price);
    $('#em_sell_price').val(m.sell_price);
    $('#em_min_stock').val(m.min_stock);
    $('#em_bpjs_covered').prop('checked', parseInt(m.bpjs_covered) === 1);
    $('#em_is_active').prop('checked', parseInt(m.is_active) === 1);
    new bootstrap.Modal(document.getElementById('modalEditMed')).show();
});

$(document).on('click', '.js-view-med-batches', function () {
    const m = $(this).data('med');
    const batches = $(this).data('batches') || [];

    $('#mbTitleCode').text(m.code);
    $('#mbTitleName').text(m.name + ' (' + m.unit + ') • KFA: ' + (m.kfa_code || '-'));

    let html = '';
    let totalQty = 0;
    let totalVal = 0;

    if (batches.length === 0) {
        html = '<tr><td colspan="6" class="text-center text-muted py-4">Belum ada batch stok aktif untuk obat ini. Silakan terima barang melalui menu Penerimaan Obat.</td></tr>';
    } else {
        batches.forEach(b => {
            const qty = parseInt(b.qty_remaining) || 0;
            const buy = parseFloat(b.buy_price) || 0;
            const sub = qty * buy;
            totalQty += qty;
            totalVal += sub;
            html += `
                <tr>
                    <td class="fw-bold tabular-nums">${b.batch_no}</td>
                    <td class="tabular-nums"><span class="badge badge-teal">${b.expired_date}</span></td>
                    <td class="small">
                        <div>${b.supplier || '-'}</div>
                        <small class="text-muted">${b.received_at || '-'}</small>
                    </td>
                    <td class="text-end tabular-nums fw-semibold">${qty} <small class="text-muted">/ ${b.qty_initial} ${m.unit}</small></td>
                    <td class="text-end tabular-nums">${KlinikUI.formatRupiah(buy)}</td>
                    <td class="text-end tabular-nums fw-bold text-teal">${KlinikUI.formatRupiah(sub)}</td>
                </tr>
            `;
        });
    }

    $('#mbBody').html(html);
    $('#mbTotalQty').text(totalQty + ' ' + m.unit);
    $('#mbTotalAmount').text(KlinikUI.formatRupiah(totalVal));
    new bootstrap.Modal(document.getElementById('modalMedBatches')).show();
});

$('#formImportMed').on('submit', function () {
    KlinikUI.setBtnLoading($('#btnSubmitImportMed'), true, 'Mengimpor...');
});
</script>
<?= $this->endSection() ?>
