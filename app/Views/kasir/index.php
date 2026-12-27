<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$invCounts = ['all' => count($invoices), 'belum_bayar' => 0, 'cicilan' => 0, 'lunas' => 0, 'klaim_bpjs' => 0];
foreach ($invoices as $invRow) {
    $st = $invRow['status'];
    if (isset($invCounts[$st])) {
        $invCounts[$st]++;
    }
}
?>
<div class="kl-card mb-3">
    <div class="kl-card-body py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <span class="small fw-semibold text-muted me-1">Filter Tagihan:</span>
            <div class="kl-filter-pills" data-target-table="#tableKasir">
                <button type="button" class="kl-filter-pill <?= $statusFilter === '' ? 'active' : '' ?>" data-status="">
                    Semua <span class="kl-filter-count"><?= $invCounts['all'] ?></span>
                </button>
                <button type="button" class="kl-filter-pill <?= $statusFilter === 'belum_bayar' ? 'active' : '' ?>" data-status="belum_bayar">
                    Belum Bayar <span class="kl-filter-count"><?= $invCounts['belum_bayar'] ?></span>
                </button>
                <button type="button" class="kl-filter-pill <?= $statusFilter === 'cicilan' ? 'active' : '' ?>" data-status="cicilan">
                    Cicilan <span class="kl-filter-count"><?= $invCounts['cicilan'] ?></span>
                </button>
                <button type="button" class="kl-filter-pill <?= $statusFilter === 'lunas' ? 'active' : '' ?>" data-status="lunas">
                    Lunas <span class="kl-filter-count"><?= $invCounts['lunas'] ?></span>
                </button>
                <button type="button" class="kl-filter-pill <?= $statusFilter === 'klaim_bpjs' ? 'active' : '' ?>" data-status="klaim_bpjs">
                    Klaim BPJS <span class="kl-filter-count"><?= $invCounts['klaim_bpjs'] ?></span>
                </button>
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <?php if (! empty($activeShift)): ?>
                <span class="badge badge-emerald py-2 px-2 tabular-nums">
                    <i class="bi bi-clock me-1"></i><?= ! empty($activeShift['shift_name']) ? esc($activeShift['shift_name']) . ' &bull; ' : 'Shift Aktif: ' ?><?= esc($activeShift['cashier_name']) ?> &bull; Tunai: <?= format_rupiah($shiftCashTotal ?? 0) ?>
                </span>
            <?php endif; ?>
            <div class="kl-soft-action-group">
                <?php if (! empty($activeShift)): ?>
                    <button type="button" class="kl-soft-action-btn is-danger" data-bs-toggle="modal" data-bs-target="#modalCloseShift">
                        <i class="bi bi-door-closed"></i>Tutup Shift
                    </button>
                <?php else: ?>
                    <button type="button" class="kl-soft-action-btn is-primary" data-bs-toggle="modal" data-bs-target="#modalOpenShift">
                        <i class="bi bi-door-open"></i>Buka Shift Kasir
                    </button>
                <?php endif; ?>
                <button type="button" class="kl-soft-action-btn" data-bs-toggle="modal" data-bs-target="#modalShiftHistory">
                    <i class="bi bi-journal-check"></i>Riwayat Shift
                </button>
                <a href="<?= base_url('kasir/laporan-shift') ?>" class="kl-soft-action-btn">
                    <i class="bi bi-file-earmark-bar-graph"></i>Laporan Per Shift
                </a>
            </div>
        </div>
    </div>
</div>

<?php if (empty($activeShift)): ?>
<div class="alert alert-warning border-warning-subtle d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="small">
        <i class="bi bi-lock-fill me-2"></i>
        <strong>Shift Kasir Belum Dibuka!</strong> Pembayaran tagihan pasien tidak dapat diproses sebelum Anda membuka shift kasir terlebih dahulu.
    </div>
    <button type="button" class="btn btn-warning btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#modalOpenShift">
        <i class="bi bi-door-open me-1"></i>Buka Shift Kasir Sekarang
    </button>
</div>
<?php endif; ?>

<div class="kl-card">
    <div class="kl-card-header">
        <h6 class="mb-0 fw-bold"><i class="bi bi-cash-coin text-teal me-2"></i>Daftar Tagihan Kunjungan (Kasir)</h6>
    </div>
    <div class="kl-card-body">
        <?php if ($invoices === []): ?>
            <div class="kl-empty-state">
                <i class="bi bi-receipt"></i>
                <div class="fw-semibold">Belum ada data tagihan</div>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table id="tableKasir" class="table table-hover align-middle js-datatable">
                    <thead>
                        <tr>
                            <th>No. Invoice &amp; Reg</th>
                            <th>Pasien</th>
                            <th>Poliklinik</th>
                            <th>Penjamin</th>
                            <th>Total Tagihan</th>
                            <th>Ditanggung BPJS</th>
                            <th>Bayar Pasien</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($invoices as $inv): ?>
                            <tr data-status="<?= esc($inv['status']) ?>">
                                <td>
                                    <div class="fw-bold tabular-nums text-teal"><?= esc($inv['invoice_no']) ?></div>
                                    <small class="text-muted tabular-nums"><?= esc($inv['no_registrasi']) ?></small>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= esc($inv['patient_name']) ?></div>
                                    <small class="text-muted tabular-nums"><?= esc($inv['no_rm']) ?></small>
                                </td>
                                <td class="small"><?= esc($inv['poly_name']) ?></td>
                                <td>
                                    <span class="badge <?= $inv['guarantor_type'] === 'bpjs' ? 'badge-teal' : 'bg-light text-dark border' ?>">
                                        <?= strtoupper(esc($inv['guarantor_type'])) ?>
                                    </span>
                                </td>
                                <td class="tabular-nums fw-semibold"><?= format_rupiah($inv['subtotal']) ?></td>
                                <td class="tabular-nums text-teal"><?= format_rupiah($inv['bpjs_covered_total']) ?></td>
                                <td class="tabular-nums fw-bold text-dark"><?= format_rupiah($inv['patient_payable_total']) ?></td>
                                <td><?= payment_status_badge($inv['status']) ?></td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <?php $isUnpaidOrCicilan = in_array($inv['status'], ['belum_bayar', 'cicilan'], true); ?>
                                        <?php if ($isUnpaidOrCicilan && empty($activeShift)): ?>
                                            <button type="button"
                                                class="btn btn-secondary js-kasir-need-shift"
                                                data-invoice-no="<?= esc($inv['invoice_no']) ?>"
                                                title="Buka Shift Kasir terlebih dahulu untuk memproses pembayaran">
                                                <i class="bi bi-lock me-1"></i>Bayar / Proses
                                            </button>
                                        <?php else: ?>
                                            <button type="button"
                                                class="btn btn-teal js-open-kasir-detail"
                                                data-url="<?= base_url('kasir/detail/' . (int) $inv['id'] . '?modal=1') ?>"
                                                data-invoice-no="<?= esc($inv['invoice_no']) ?>">
                                                <i class="bi bi-receipt-cutoff me-1"></i><?= $isUnpaidOrCicilan ? 'Bayar / Proses' : 'Detail' ?>
                                            </button>
                                        <?php endif; ?>
                                        <?php if (in_array($inv['status'], ['lunas', 'klaim_bpjs'], true)): ?>
                                            <button type="button"
                                                class="btn btn-light border js-open-kwitansi"
                                                data-url="<?= base_url('kasir/kwitansi/' . (int) $inv['id'] . '?embed=1') ?>"
                                                data-no="<?= esc($inv['invoice_no']) ?>"
                                                title="Cetak Kwitansi">
                                                <i class="bi bi-printer"></i>
                                            </button>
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

<!-- Modal Detail & Pembayaran Kasir -->
<div class="modal fade" id="modalKasirDetail" tabindex="-1" data-bs-focus="false" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">
                    <i class="bi bi-cash-coin text-teal me-2"></i>Detail &amp; Pembayaran Tagihan <span id="kasirModalInvNo" class="text-teal tabular-nums"></span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body" id="kasirModalBody">
                <div class="text-center py-5 text-muted">
                    <div class="spinner-border text-teal mb-2" role="status"></div>
                    <div class="small">Memuat rincian tagihan...</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Preview & Cetak Kwitansi (Same Tab Window) -->
<div class="modal fade" id="modalKwitansi" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">
                    <i class="bi bi-printer text-teal me-2"></i>Kwitansi Pembayaran: <span id="kwitansiModalNo" class="text-teal tabular-nums"></span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-2 bg-light">
                <iframe id="kwitansiFrame" style="width:100%; height:560px; border:0; border-radius:10px; background:#f8fafc;"></iframe>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-teal" id="btnPrintKwitansiFrame">
                    <i class="bi bi-printer me-1"></i>Cetak Kwitansi
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Buka Shift Kasir -->
<div class="modal fade" id="modalOpenShift" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <form action="<?= base_url('kasir/shift/open') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-door-open text-teal me-2"></i>Buka Shift Kasir</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label small fw-semibold mb-0">Pilih Shift <span class="text-danger">*</span></label>
                        <?php if (can_menu('master_klinik')): ?>
                            <a href="<?= base_url('master/shift') ?>" target="_blank" class="small text-decoration-none text-teal">+ Master Shift</a>
                        <?php endif; ?>
                    </div>
                    <select name="shift_master_id" id="openShiftMasterSelect" class="form-select form-select-sm" required>
                        <option value="">-- Pilih Shift --</option>
                        <?php foreach ($shiftMasters ?? [] as $sm): ?>
                            <?php $label = $sm['name'] . ' (' . substr($sm['start_time'], 0, 5) . ' - ' . substr($sm['end_time'], 0, 5) . ')'; ?>
                            <option value="<?= (int) $sm['id'] ?>"
                                data-cash="<?= (int) $sm['default_opening_cash'] ?>"
                                data-label="<?= esc($label) ?>">
                                <?= esc($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Modal Awal Laci Kas (Rp)</label>
                    <input type="number" name="opening_cash" id="openShiftCashInput" class="form-control tabular-nums" value="200000" min="0" required>
                </div>
                <div>
                    <label class="form-label small fw-semibold">Catatan</label>
                    <input type="text" name="notes" id="openShiftNotesInput" class="form-control form-control-sm" placeholder="Otomatis terisi dari shift atau tambah catatan...">
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-teal w-100">Mulai Shift</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tutup Shift Kasir -->
<?php if (! empty($activeShift)): ?>
<?php $expectedCash = (float) $activeShift['opening_cash'] + (float) ($shiftCashTotal ?? 0); ?>
<div class="modal fade" id="modalCloseShift" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="<?= base_url('kasir/shift/close/' . (int) $activeShift['id']) ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-door-closed text-rose me-2"></i>Tutup Shift Kasir</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="p-3 rounded border bg-light small mb-3">
                    <div class="d-flex justify-content-between mb-1"><span>Mulai Shift:</span><strong class="tabular-nums"><?= format_tgl_indo($activeShift['opened_at'], true) ?></strong></div>
                    <div class="d-flex justify-content-between mb-1"><span>Modal Awal:</span><strong class="tabular-nums"><?= format_rupiah($activeShift['opening_cash']) ?></strong></div>
                    <div class="d-flex justify-content-between mb-1"><span>Penerimaan Tunai Shift:</span><strong class="tabular-nums text-teal"><?= format_rupiah($shiftCashTotal ?? 0) ?></strong></div>
                    <div class="d-flex justify-content-between mb-1"><span>Total Semua Metode:</span><strong class="tabular-nums"><?= format_rupiah($shiftAllTotal ?? 0) ?></strong></div>
                    <hr class="my-2">
                    <div class="d-flex justify-content-between fw-bold"><span>Ekspektasi Tunai di Laci:</span><span class="text-teal tabular-nums"><?= format_rupiah($expectedCash) ?></span></div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Jumlah Uang Tunai Aktual di Laci (Rp) <span class="text-danger">*</span></label>
                    <input type="number" name="actual_cash" class="form-control tabular-nums fw-bold" value="<?= (int) $expectedCash ?>" min="0" required>
                </div>
                <div>
                    <label class="form-label small fw-semibold">Catatan Tutup Shift</label>
                    <textarea name="notes" class="form-control form-control-sm" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger">Tutup &amp; Rekap Shift</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Modal Riwayat Shift -->
<div class="modal fade" id="modalShiftHistory" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-journal-check text-teal me-2"></i>Riwayat Tutup Shift Kasir (10 Terbaru)</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <?php if (($recentShifts ?? []) === []): ?>
                    <div class="kl-empty-state py-4"><i class="bi bi-clock"></i><div>Belum ada riwayat tutup shift</div></div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle small">
                            <thead><tr><th>Kasir</th><th>Waktu Shift</th><th class="text-end">Modal</th><th class="text-end">Ekspektasi</th><th class="text-end">Aktual</th><th class="text-end">Selisih</th><th class="text-end">Cetak</th></tr></thead>
                            <tbody>
                                <?php foreach ($recentShifts as $sh): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= esc($sh['cashier_name']) ?></td>
                                        <td class="tabular-nums"><?= format_tgl_indo($sh['opened_at'], true) ?> &rarr; <?= format_tgl_indo($sh['closed_at'], true) ?></td>
                                        <td class="text-end tabular-nums"><?= format_rupiah($sh['opening_cash']) ?></td>
                                        <td class="text-end tabular-nums"><?= format_rupiah($sh['expected_cash']) ?></td>
                                        <td class="text-end tabular-nums fw-semibold"><?= format_rupiah($sh['actual_cash']) ?></td>
                                        <td class="text-end tabular-nums <?= (float) $sh['diff_cash'] < 0 ? 'text-rose' : 'text-emerald' ?> fw-bold"><?= format_rupiah($sh['diff_cash']) ?></td>
                                        <td class="text-end">
                                            <button type="button" class="btn btn-light btn-sm border py-0 js-open-kwitansi"
                                                data-url="<?= base_url('kasir/shift/print/' . (int) $sh['id'] . '?embed=1') ?>"
                                                data-no="Shift #<?= (int) $sh['id'] ?>" title="Cetak Rekap Shift">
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
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function ($) {
    const $modalEl = $('#modalKasirDetail');
    const $modalBody = $('#kasirModalBody');
    const modalInstance = new bootstrap.Modal($modalEl[0], { focus: false });
    const $kwitansiModalEl = $('#modalKwitansi');
    const kwitansiModal = new bootstrap.Modal($kwitansiModalEl[0]);
    let currentDetailUrl = '';
    let kasirDirty = false;
    let openingKwitansiFromDetail = false;

    function recalcDetail($wrap) {
        const baseNonCovered = parseFloat($wrap.data('base-non-covered')) || 0;
        const disc = Math.min(baseNonCovered, Math.max(0, parseFloat($wrap.find('.js-input-discount').val()) || 0));
        const payable = Math.max(0, baseNonCovered - disc);
        const paid = Math.max(0, parseFloat($wrap.find('.js-input-paid').val()) || 0);
        const change = Math.max(0, paid - payable);
        $wrap.find('.js-disp-discount').text('- ' + KlinikUI.formatRupiah(disc));
        $wrap.find('.js-disp-payable').text(KlinikUI.formatRupiah(payable));
        $wrap.find('.js-disp-change').text(KlinikUI.formatRupiah(change));
    }

    function loadModalDetail(url, showSpinner) {
        currentDetailUrl = url;
        if (showSpinner) {
            $modalBody.html(
                '<div class="text-center py-5 text-muted">' +
                    '<div class="spinner-border text-teal mb-2" role="status"></div>' +
                    '<div class="small">Memuat rincian tagihan...</div>' +
                '</div>'
            );
        }
        $.get(url)
            .done(function (html) {
                $modalBody.html(html);
                const $wrap = $modalBody.find('.kasir-detail-wrapper');
                if ($wrap.length) {
                    recalcDetail($wrap);
                }
            })
            .fail(function (xhr) {
                const msg = xhr.responseJSON?.message || 'Gagal memuat detail tagihan.';
                $modalBody.html('<div class="alert alert-danger mb-0">' + msg + '</div>');
            });
    }

    $('#openShiftMasterSelect').on('change', function () {
        const opt = this.options[this.selectedIndex];
        if (!opt || !opt.value) return;
        if (opt.dataset.cash) $('#openShiftCashInput').val(opt.dataset.cash);
        if (opt.dataset.label) $('#openShiftNotesInput').val(opt.dataset.label);
    });

    $(document).on('click', '.js-kasir-need-shift', function () {
        Swal.fire({
            icon: 'warning',
            title: 'Shift Kasir Belum Dibuka',
            text: 'Silakan buka shift kasir terlebih dahulu sebelum memproses pembayaran.',
            showCancelButton: true,
            confirmButtonColor: '#0f766e',
            confirmButtonText: 'Buka Shift Kasir',
            cancelButtonText: 'Tutup'
        }).then((res) => {
            if (res.isConfirmed) {
                const modalEl = document.getElementById('modalOpenShift');
                if (modalEl) new bootstrap.Modal(modalEl).show();
            }
        });
    });

    $(document).on('click', '.js-open-kasir-detail', function () {
        const url = $(this).data('url');
        const invNo = $(this).data('invoice-no') || '';
        kasirDirty = false;
        $('#kasirModalInvNo').text(invNo ? '— ' + invNo : '');
        loadModalDetail(url, true);
        modalInstance.show();
    });

    $modalEl.on('input', '.js-input-discount, .js-input-paid', function () {
        recalcDetail($(this).closest('.kasir-detail-wrapper'));
    });

    $modalEl.on('submit', '.js-toggle-bpjs-form, .js-add-invoice-item-form, .js-del-invoice-item-form', function (e) {
        e.preventDefault();
        const $form = $(this);
        const $btn = $form.find('button[type="submit"]');
        KlinikUI.setBtnLoading($btn, true, '...');

        $.post($form.attr('action'), $form.serialize())
            .done(function (res) {
                kasirDirty = true;
                KlinikUI.toastSuccess(res.message || 'Tagihan diperbarui.');
                loadModalDetail(currentDetailUrl, false);
            })
            .fail(function (xhr) {
                KlinikUI.setBtnLoading($btn, false);
                KlinikUI.toastError(xhr.responseJSON?.message || 'Gagal memperbarui tagihan.');
            });
    });

    $modalEl.on('submit', '.js-void-payment-form', function (e) {
        e.preventDefault();
        const $form = $(this);
        Swal.fire({
            icon: 'warning',
            title: 'Void / Batalkan Pembayaran?',
            input: 'text',
            inputLabel: 'Alasan Void (Wajib diisi)',
            inputPlaceholder: 'Contoh: Salah input metode / Revisi tindakan dokter',
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            confirmButtonText: 'Ya, Void Pembayaran',
            cancelButtonText: 'Batal',
            didOpen: () => {
                const inp = Swal.getInput();
                if (inp) setTimeout(() => inp.focus(), 50);
            },
            inputValidator: (v) => (!v || !v.trim()) ? 'Alasan void wajib diisi!' : null
        }).then(function (result) {
            if (!result.isConfirmed) return;
            $form.find('input[name="void_reason"]').val(result.value.trim());
            const $btn = $form.find('button[type="submit"]');
            KlinikUI.setBtnLoading($btn, true, 'Memproses...');
            $.post($form.attr('action'), $form.serialize())
                .done(function (res) {
                    kasirDirty = true;
                    KlinikUI.toastSuccess(res.message || 'Pembayaran berhasil di-void.');
                    loadModalDetail(currentDetailUrl, false);
                })
                .fail(function (xhr) {
                    KlinikUI.setBtnLoading($btn, false);
                    KlinikUI.toastError(xhr.responseJSON?.message || 'Gagal void pembayaran.');
                });
        });
    });

    $modalEl.on('submit', '.js-kasir-pay-form', function (e) {
        e.preventDefault();
        const $form = $(this);
        const $btn = $form.find('.js-btn-pay-submit');

        KlinikUI.confirm({
            title: 'Konfirmasi Pembayaran',
            text: 'Pastikan nominal tagihan, diskon, dan metode pembayaran sudah sesuai.',
            confirmButtonText: 'Ya, Selesaikan Pembayaran'
        }).then(function (result) {
            if (!result.isConfirmed) return;

            KlinikUI.setBtnLoading($btn, true, 'Memproses...');
            $.post($form.attr('action'), $form.serialize())
                .done(function (res) {
                    kasirDirty = true;
                    KlinikUI.toastSuccess(res.message || 'Pembayaran berhasil diproses.');
                    loadModalDetail(currentDetailUrl, false);
                })
                .fail(function (xhr) {
                    KlinikUI.setBtnLoading($btn, false);
                    KlinikUI.toastError(xhr.responseJSON?.message || 'Gagal memproses pembayaran.');
                });
        });
    });

    $modalEl.on('hidden.bs.modal', function () {
        if (kasirDirty && !openingKwitansiFromDetail) {
            window.location.reload();
        }
    });

    $(document).on('click', '.js-open-kwitansi', function () {
        const url = $(this).data('url');
        const no  = $(this).data('no') || '';
        $('#kwitansiModalNo').text(no);
        $('#kwitansiFrame').attr('src', url);

        if ($modalEl.hasClass('show')) {
            openingKwitansiFromDetail = true;
            modalInstance.hide();
        }
        const shiftHistModal = bootstrap.Modal.getInstance(document.getElementById('modalShiftHistory'));
        if (shiftHistModal && $('#modalShiftHistory').hasClass('show')) {
            shiftHistModal.hide();
        }
        kwitansiModal.show();
    });

    $('#btnPrintKwitansiFrame').on('click', function () {
        const frame = document.getElementById('kwitansiFrame');
        if (frame && frame.contentWindow) {
            frame.contentWindow.focus();
            frame.contentWindow.print();
        }
    });

    $kwitansiModalEl.on('hidden.bs.modal', function () {
        $('#kwitansiFrame').attr('src', 'about:blank');
        openingKwitansiFromDetail = false;
        if (kasirDirty) {
            window.location.reload();
        }
    });
})(jQuery);
</script>
<?= $this->endSection() ?>
