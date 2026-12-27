<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$todayYmd    = date('Y-m-d');
$nearExpYmd  = date('Y-m-d', strtotime('+90 days'));
?>
<!-- Header & Kontrol Opname Borongan -->
<div class="kl-card mb-3">
    <div class="kl-card-header">
        <div>
            <h6 class="mb-0 fw-bold"><i class="bi bi-clipboard2-check text-teal me-2"></i>Lembar Kerja Stock Opname Borongan</h6>
            <small class="text-muted">Pilih <strong>Mode Per-Obat</strong> (1 baris per obat, selisih otomatis disesuaikan ke batch FEFO) atau <strong>Mode Per-Batch</strong>.</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-outline-teal btn-sm" data-bs-toggle="modal" data-bs-target="#modalImportOpname">
                <i class="bi bi-file-earmark-excel me-1"></i>Import / Export Excel
            </button>
            <button type="button" class="btn btn-light border btn-sm" data-bs-toggle="modal" data-bs-target="#modalOpnameHistory">
                <i class="bi bi-clock-history me-1"></i>Riwayat Opname (<?= count($opnames) ?>)
            </button>
        </div>
    </div>

    <div class="kl-card-body">
        <form action="<?= base_url('farmasi/opname/store') ?>" method="post" id="formBulkOpname">
            <?= csrf_field() ?>
            <input type="hidden" name="opname_mode" id="opnameModeInput" value="per_medicine">
            <input type="hidden" name="opname_meds_json" id="opnameMedsJson">
            <input type="hidden" name="opname_items_json" id="opnameItemsJson">

            <div class="row g-2 align-items-end p-3 rounded border bg-light mb-3">
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">Tanggal Opname</label>
                    <input type="date" name="opname_date" class="form-control form-control-sm" value="<?= $todayYmd ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Catatan Berita Acara</label>
                    <input type="text" name="notes" class="form-control form-control-sm" placeholder="Opname bulanan / Pemusnahan batch ED">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Cakupan Simpan Borongan</label>
                    <select name="save_scope" id="opnameSaveScope" class="form-select form-select-sm">
                        <option value="diff_only" selected>Hanya yang berselisih / dicentang</option>
                        <option value="checked_only">Hanya baris yang dicentang</option>
                        <option value="all">Semua baris pada tabel</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex justify-content-md-end">
                    <button type="submit" class="btn btn-teal btn-sm w-100 fw-semibold" id="btnSubmitBulkOpname">
                        <i class="bi bi-save me-1"></i>Simpan Opname Borongan
                    </button>
                </div>
            </div>

            <!-- Switch Mode Tampilan + Filter & Aksi Cepat -->
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-teal js-switch-opn-mode active" data-mode="per_medicine">
                            <i class="bi bi-capsule me-1"></i>Per Obat (<?= count($medicineSummary ?? []) ?>)
                        </button>
                        <button type="button" class="btn btn-light border js-switch-opn-mode" data-mode="per_batch">
                            <i class="bi bi-layers me-1"></i>Per Batch (<?= count($activeBatches) ?>)
                        </button>
                    </div>

                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-outline-teal js-opn-filter active" data-filter="all">Semua</button>
                        <button type="button" class="btn btn-light border js-opn-filter" data-filter="diff">Ada Selisih (<span id="opnDiffCount">0</span>)</button>
                        <button type="button" class="btn btn-light border js-opn-filter d-none" id="btnFilterExpOnly" data-filter="exp">Expired / &le;90 Hr</button>
                    </div>

                    <button type="button" class="btn btn-outline-danger btn-sm d-none" id="btnZeroExpired">
                        <i class="bi bi-trash3 me-1"></i>Nol-kan Semua Expired
                    </button>
                    <button type="button" class="btn btn-light border btn-sm" id="btnResetOpname">
                        <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Fisik
                    </button>
                </div>
                <div style="min-width: 260px;">
                    <input type="text" id="opnameSearch" class="form-control form-control-sm" placeholder="Cari nama obat, kode, atau no. batch...">
                </div>
            </div>

            <!-- TABEL 1: MODE PER OBAT (1 BARIS PER OBAT) -->
            <div id="wrapOpnamePerMedicine">
                <?php if (($medicineSummary ?? []) === []): ?>
                    <div class="kl-empty-state">
                        <i class="bi bi-box-seam"></i>
                        <div class="fw-semibold">Belum ada data master obat aktif</div>
                    </div>
                <?php else: ?>
                    <div class="table-responsive" style="max-height: 540px; overflow-y: auto;">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="sticky-top bg-light">
                                <tr>
                                    <th style="width:36px;" class="text-center">
                                        <input type="checkbox" class="form-check-input" id="checkAllMedOpname" title="Centang semua terlihat">
                                    </th>
                                    <th>Nama Obat &amp; Kode</th>
                                    <th>Info Batch &amp; ED Terdekat</th>
                                    <th class="text-end" style="width:110px;">Total Sistem</th>
                                    <th style="width:130px;">Total Stok Fisik</th>
                                    <th class="text-center" style="width:95px;">Selisih</th>
                                    <th style="min-width:210px;">Alasan / Catatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($medicineSummary as $ms): ?>
                                    <?php
                                    $sysTotal = (int) $ms['total_system_qty'];
                                    $searchKey = strtolower($ms['medicine_code'] . ' ' . $ms['medicine_name']);
                                    ?>
                                    <tr class="js-med-opn-row"
                                        data-medicine-id="<?= (int) $ms['medicine_id'] ?>"
                                        data-sys="<?= $sysTotal ?>"
                                        data-search="<?= esc($searchKey, 'attr') ?>">
                                        <td class="text-center"><input type="checkbox" class="form-check-input js-med-check"></td>
                                        <td class="small">
                                            <div class="fw-semibold text-dark"><?= esc($ms['medicine_name']) ?></div>
                                            <div class="text-muted tabular-nums"><?= esc($ms['medicine_code']) ?> &bull; <?= esc($ms['unit']) ?></div>
                                        </td>
                                        <td class="small text-muted tabular-nums">
                                            <span class="badge bg-light text-dark border"><?= (int) $ms['batch_count'] ?> batch</span>
                                            <?php if (! empty($ms['nearest_exp'])): ?>
                                                <span class="ms-1">ED terdekat: <?= format_tgl_indo($ms['nearest_exp']) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end tabular-nums fw-semibold"><?= $sysTotal ?></td>
                                        <td>
                                            <input type="number" class="form-control form-control-sm tabular-nums fw-bold js-med-phys" value="<?= $sysTotal ?>" min="0">
                                        </td>
                                        <td class="text-center tabular-nums js-med-diff">
                                            <span class="badge bg-light text-muted border">0</span>
                                        </td>
                                        <td>
                                            <input type="text" class="form-control form-control-sm js-med-reason" placeholder="Opsional...">
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- TABEL 2: MODE PER BATCH (DETAIL BATCH & ED) -->
            <div id="wrapOpnamePerBatch" class="d-none">
                <?php if ($activeBatches === []): ?>
                    <div class="kl-empty-state">
                        <i class="bi bi-box-seam"></i>
                        <div class="fw-semibold">Belum ada batch stok obat</div>
                        <small>Lakukan penerimaan barang terlebih dahulu pada menu Penerimaan (FEFO).</small>
                    </div>
                <?php else: ?>
                    <div class="table-responsive" style="max-height: 540px; overflow-y: auto;">
                        <table class="table table-sm table-hover align-middle mb-0" id="tableBulkOpname">
                            <thead class="sticky-top bg-light">
                                <tr>
                                    <th style="width:36px;" class="text-center">
                                        <input type="checkbox" class="form-check-input" id="checkAllOpname" title="Centang semua baris terlihat">
                                    </th>
                                    <th>Obat &amp; Kode</th>
                                    <th>No. Batch &amp; Expired Date</th>
                                    <th class="text-end" style="width:95px;">Sistem</th>
                                    <th style="width:120px;">Stok Fisik</th>
                                    <th class="text-center" style="width:90px;">Selisih</th>
                                    <th style="width:155px;">Jenis</th>
                                    <th style="min-width:190px;">Alasan / Catatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($activeBatches as $ab): ?>
                                    <?php
                                    $sysQty    = (int) $ab['qty_remaining'];
                                    $isExpired = $ab['expired_date'] < $todayYmd;
                                    $isNearExp = ! $isExpired && $ab['expired_date'] <= $nearExpYmd;
                                    $searchKey = strtolower($ab['medicine_code'] . ' ' . $ab['medicine_name'] . ' ' . $ab['batch_no']);
                                    ?>
                                    <tr class="js-bulk-opn-row <?= $isExpired ? 'table-danger' : ($isNearExp ? 'table-warning' : '') ?>"
                                        data-batch-id="<?= (int) $ab['id'] ?>"
                                        data-sys="<?= $sysQty ?>"
                                        data-expired="<?= $isExpired ? '1' : '0' ?>"
                                        data-near-exp="<?= ($isExpired || $isNearExp) ? '1' : '0' ?>"
                                        data-search="<?= esc($searchKey, 'attr') ?>">
                                        <td class="text-center">
                                            <input type="checkbox" class="form-check-input js-opn-check">
                                        </td>
                                        <td class="small">
                                            <div class="fw-semibold text-dark"><?= esc($ab['medicine_name']) ?></div>
                                            <div class="text-muted tabular-nums"><?= esc($ab['medicine_code']) ?> &bull; <?= esc($ab['unit']) ?></div>
                                        </td>
                                        <td class="small">
                                            <code class="tabular-nums"><?= esc($ab['batch_no']) ?></code>
                                            <div class="tabular-nums mt-1">
                                                ED: <?= format_tgl_indo($ab['expired_date']) ?>
                                                <?php if ($isExpired): ?>
                                                    <span class="badge badge-rose ms-1">Expired</span>
                                                <?php elseif ($isNearExp): ?>
                                                    <span class="badge badge-amber ms-1">&le; 90 Hr</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="text-end tabular-nums fw-semibold"><?= $sysQty ?></td>
                                        <td>
                                            <input type="number" class="form-control form-control-sm tabular-nums fw-bold js-opn-phys"
                                                value="<?= $sysQty ?>" min="0">
                                        </td>
                                        <td class="text-center tabular-nums js-opn-diff">
                                            <span class="badge bg-light text-muted border">0</span>
                                        </td>
                                        <td>
                                            <select class="form-select form-select-sm js-opn-type">
                                                <option value="adjustment" selected>Opname / Selisih</option>
                                                <option value="expired">Write-off Expired</option>
                                            </select>
                                        </td>
                                        <td>
                                            <input type="text" class="form-control form-control-sm js-opn-reason" placeholder="Opsional...">
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Modal Import / Export Excel Opname Borongan -->
<div class="modal fade" id="modalImportOpname" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="<?= base_url('farmasi/opname/import') ?>" method="post" enctype="multipart/form-data" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-file-earmark-excel text-teal me-2"></i>Import Excel/CSV Stock Opname Borongan</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="p-3 rounded border bg-teal-soft mb-3 small">
                    <div class="fw-bold text-teal mb-1">1. Unduh Lembar Opname Batch Aktif</div>
                    <div class="text-muted mb-2">File Excel sudah berisi daftar seluruh batch, stok sistem saat ini, dan kolom <code>stok_fisik</code> siap diisi.</div>
                    <a href="<?= base_url('farmasi/opname/template') ?>" class="btn btn-teal btn-sm">
                        <i class="bi bi-download me-1"></i>Download Lembar Opname (.xlsx)
                    </a>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Tanggal Opname</label>
                        <input type="date" name="opname_date" class="form-control form-control-sm" value="<?= $todayYmd ?>" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Cakupan Import</label>
                        <select name="save_scope" class="form-select form-select-sm">
                            <option value="diff_only">Hanya yang berselisih</option>
                            <option value="all">Semua baris di file</option>
                        </select>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">2. Upload File Hasil Hitung (.xlsx / .xls / .csv) <span class="text-danger">*</span></label>
                    <input type="file" name="opname_file" class="form-control form-control-sm" accept=".xlsx,.xls,.csv" required>
                </div>
                <div>
                    <label class="form-label small fw-semibold">Catatan Berita Acara</label>
                    <input type="text" name="notes" class="form-control form-control-sm" placeholder="Opname bulanan via import Excel">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal"><i class="bi bi-upload me-1"></i>Proses Import Opname</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Riwayat Berita Acara Stock Opname -->
<div class="modal fade" id="modalOpnameHistory" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-clock-history text-teal me-2"></i>Riwayat Berita Acara Stock Opname</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <?php if ($opnames === []): ?>
                    <div class="kl-empty-state py-4">
                        <i class="bi bi-clipboard2"></i>
                        <div class="fw-semibold">Belum ada riwayat stock opname</div>
                    </div>
                <?php else: ?>
                    <?php foreach ($opnames as $op): ?>
                        <div class="p-3 rounded border bg-light mb-2 small">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <div>
                                    <strong class="text-teal tabular-nums"><?= esc($op['opname_no']) ?></strong>
                                    <span class="text-muted">&bull; <?= format_tgl_indo($op['opname_date']) ?> &bull; <?= esc($op['creator_name'] ?: '-') ?></span>
                                </div>
                                <span class="badge badge-teal"><?= count($op['items']) ?> Batch</span>
                            </div>
                            <?php if (! empty($op['notes'])): ?>
                                <div class="text-muted mb-1"><?= esc($op['notes']) ?></div>
                            <?php endif; ?>
                            <ul class="mb-0 ps-3">
                                <?php foreach ($op['items'] as $it): ?>
                                    <li>
                                        <strong><?= esc($it['medicine_name']) ?></strong> (<code><?= esc($it['batch_no']) ?></code>):
                                        Sistem <?= (int) $it['system_qty'] ?> &rarr; Fisik <?= (int) $it['physical_qty'] ?>
                                        (<span class="<?= (int) $it['diff_qty'] < 0 ? 'text-rose' : ((int) $it['diff_qty'] > 0 ? 'text-emerald' : 'text-muted') ?> fw-bold"><?= (int) $it['diff_qty'] > 0 ? '+' . $it['diff_qty'] : $it['diff_qty'] ?></span>, <?= strtoupper(esc($it['adjustment_type'])) ?>)
                                        — <em><?= esc($it['reason']) ?></em>
                                    </li>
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
(function ($) {
    let opnameMode = 'per_medicine';
    let activeFilter = 'all';

    function updateDiffBadge($row, physSelector, diffSelector) {
        const sys = parseInt($row.data('sys'), 10) || 0;
        const phys = Math.max(0, parseInt($row.find(physSelector).val(), 10) || 0);
        const diff = phys - sys;
        const $badge = $row.find(diffSelector);
        if (diff > 0) {
            $badge.html(`<span class="badge badge-emerald">+${diff}</span>`);
            $row.attr('data-has-diff', '1');
        } else if (diff < 0) {
            $badge.html(`<span class="badge badge-rose">${diff}</span>`);
            $row.attr('data-has-diff', '1');
        } else {
            $badge.html('<span class="badge bg-light text-muted border">0</span>');
            $row.attr('data-has-diff', '0');
        }
    }

    function refreshFilterAndCounts() {
        const q = ($('#opnameSearch').val() || '').trim().toLowerCase();
        let diffCnt = 0;

        if (opnameMode === 'per_medicine') {
            $('.js-med-opn-row').each(function () {
                const $row = $(this);
                const hasDiff = $row.attr('data-has-diff') === '1';
                if (hasDiff) diffCnt++;
                const matchSearch = !q || ($row.data('search') || '').includes(q);
                const matchFilter = activeFilter === 'all' || (activeFilter === 'diff' && hasDiff);
                $row.toggleClass('d-none', !(matchSearch && matchFilter));
            });
        } else {
            $('.js-bulk-opn-row').each(function () {
                const $row = $(this);
                const hasDiff = $row.attr('data-has-diff') === '1';
                if (hasDiff) diffCnt++;
                const matchSearch = !q || ($row.data('search') || '').includes(q);
                const matchFilter = activeFilter === 'all'
                    || (activeFilter === 'diff' && hasDiff)
                    || (activeFilter === 'exp' && String($row.data('near-exp')) === '1');
                $row.toggleClass('d-none', !(matchSearch && matchFilter));
            });
        }

        $('#opnDiffCount').text(diffCnt);
    }

    $('.js-med-opn-row').each(function () { updateDiffBadge($(this), '.js-med-phys', '.js-med-diff'); });
    $('.js-bulk-opn-row').each(function () { updateDiffBadge($(this), '.js-opn-phys', '.js-opn-diff'); });
    refreshFilterAndCounts();

    $('.js-switch-opn-mode').on('click', function () {
        opnameMode = $(this).data('mode');
        $('#opnameModeInput').val(opnameMode);
        $('.js-switch-opn-mode').removeClass('active btn-teal').addClass('btn-light border');
        $(this).addClass('active btn-teal').removeClass('btn-light border');

        const isBatch = opnameMode === 'per_batch';
        $('#wrapOpnamePerMedicine').toggleClass('d-none', isBatch);
        $('#wrapOpnamePerBatch').toggleClass('d-none', !isBatch);
        $('#btnFilterExpOnly, #btnZeroExpired').toggleClass('d-none', !isBatch);
        if (!isBatch && activeFilter === 'exp') {
            activeFilter = 'all';
            $('.js-opn-filter').removeClass('active btn-outline-teal').addClass('btn-light border');
            $('.js-opn-filter[data-filter="all"]').addClass('active btn-outline-teal').removeClass('btn-light border');
        }
        refreshFilterAndCounts();
    });

    $(document).on('input', '.js-med-phys', function () {
        const $row = $(this).closest('.js-med-opn-row');
        updateDiffBadge($row, '.js-med-phys', '.js-med-diff');
        if ($row.attr('data-has-diff') === '1') $row.find('.js-med-check').prop('checked', true);
        refreshFilterAndCounts();
    });

    $(document).on('input', '.js-opn-phys', function () {
        const $row = $(this).closest('.js-bulk-opn-row');
        updateDiffBadge($row, '.js-opn-phys', '.js-opn-diff');
        if ($row.attr('data-has-diff') === '1') $row.find('.js-opn-check').prop('checked', true);
        refreshFilterAndCounts();
    });

    $('.js-opn-filter').on('click', function () {
        $('.js-opn-filter').removeClass('active btn-outline-teal').addClass('btn-light border');
        $(this).addClass('active btn-outline-teal').removeClass('btn-light border');
        activeFilter = $(this).data('filter');
        refreshFilterAndCounts();
    });

    $('#opnameSearch').on('input', refreshFilterAndCounts);

    $('#checkAllMedOpname').on('change', function () {
        $('.js-med-opn-row:not(.d-none) .js-med-check').prop('checked', $(this).is(':checked'));
    });

    $('#checkAllOpname').on('change', function () {
        $('.js-bulk-opn-row:not(.d-none) .js-opn-check').prop('checked', $(this).is(':checked'));
    });

    $('#btnZeroExpired').on('click', function () {
        let count = 0;
        $('.js-bulk-opn-row').each(function () {
            const $row = $(this);
            if (String($row.data('expired')) === '1' && (parseInt($row.data('sys'), 10) || 0) > 0) {
                $row.find('.js-opn-phys').val(0);
                $row.find('.js-opn-type').val('expired');
                $row.find('.js-opn-check').prop('checked', true);
                if (!$row.find('.js-opn-reason').val()) $row.find('.js-opn-reason').val('Write-off batch kedaluwarsa');
                updateDiffBadge($row, '.js-opn-phys', '.js-opn-diff');
                count++;
            }
        });
        refreshFilterAndCounts();
        if (count > 0) KlinikUI.toastSuccess(`${count} batch expired diset Stok Fisik = 0.`);
        else KlinikUI.toastError('Tidak ada batch sudah expired yang masih memiliki sisa stok.');
    });

    $('#btnResetOpname').on('click', function () {
        if (opnameMode === 'per_medicine') {
            $('.js-med-opn-row').each(function () {
                const $row = $(this);
                $row.find('.js-med-phys').val($row.data('sys'));
                $row.find('.js-med-reason').val('');
                $row.find('.js-med-check').prop('checked', false);
                updateDiffBadge($row, '.js-med-phys', '.js-med-diff');
            });
            $('#checkAllMedOpname').prop('checked', false);
        } else {
            $('.js-bulk-opn-row').each(function () {
                const $row = $(this);
                $row.find('.js-opn-phys').val($row.data('sys'));
                $row.find('.js-opn-type').val('adjustment');
                $row.find('.js-opn-reason').val('');
                $row.find('.js-opn-check').prop('checked', false);
                updateDiffBadge($row, '.js-opn-phys', '.js-opn-diff');
            });
            $('#checkAllOpname').prop('checked', false);
        }
        refreshFilterAndCounts();
    });

    $('#formBulkOpname').on('submit', function (e) {
        const form = this;
        if ($(form).data('confirmed')) return true;
        e.preventDefault();

        const scope = $('#opnameSaveScope').val();
        const list = [];
        let targetCount = 0;

        if (opnameMode === 'per_medicine') {
            $('.js-med-opn-row').each(function () {
                const $row = $(this);
                const medId = parseInt($row.data('medicine-id'), 10);
                const sys = parseInt($row.data('sys'), 10) || 0;
                const phys = Math.max(0, parseInt($row.find('.js-med-phys').val(), 10) || 0);
                const checked = $row.find('.js-med-check').is(':checked');
                const diff = phys - sys;
                if (scope === 'checked_only' && !checked) return;
                if (scope === 'diff_only' && diff === 0 && !checked) return;
                targetCount++;
                list.push({
                    medicine_id: medId,
                    physical_qty: phys,
                    reason: ($row.find('.js-med-reason').val() || '').trim(),
                    checked: checked
                });
            });
            $('#opnameMedsJson').val(JSON.stringify(list));
        } else {
            $('.js-bulk-opn-row').each(function () {
                const $row = $(this);
                const batchId = parseInt($row.data('batch-id'), 10);
                const sys = parseInt($row.data('sys'), 10) || 0;
                const phys = Math.max(0, parseInt($row.find('.js-opn-phys').val(), 10) || 0);
                const checked = $row.find('.js-opn-check').is(':checked');
                const diff = phys - sys;
                if (scope === 'checked_only' && !checked) return;
                if (scope === 'diff_only' && diff === 0 && !checked) return;
                targetCount++;
                list.push({
                    batch_id: batchId,
                    physical_qty: phys,
                    adjustment_type: $row.find('.js-opn-type').val() || 'adjustment',
                    reason: ($row.find('.js-opn-reason').val() || '').trim(),
                    checked: checked
                });
            });
            $('#opnameItemsJson').val(JSON.stringify(list));
        }

        if (targetCount === 0) {
            KlinikUI.toastError('Belum ada item yang berubah atau dicentang untuk disimpan.');
            return;
        }

        KlinikUI.confirm({
            title: 'Simpan Stock Opname Borongan?',
            text: `Sebanyak ${targetCount} ${opnameMode === 'per_medicine' ? 'obat' : 'batch'} akan diproses ke berita acara opname.`,
            confirmButtonText: 'Ya, Simpan Opname'
        }).then(function (res) {
            if (res.isConfirmed) {
                $(form).data('confirmed', true);
                KlinikUI.setBtnLoading($('#btnSubmitBulkOpname'), true, 'Menyimpan...');
                form.submit();
            }
        });
    });
})(jQuery);
</script>
<?= $this->endSection() ?>
