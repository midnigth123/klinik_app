<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$invCounts = ['all' => count($invoices), 'belum_bayar' => 0, 'lunas' => 0, 'klaim_bpjs' => 0];
foreach ($invoices as $invRow) {
    $st = $invRow['status'];
    if (isset($invCounts[$st])) {
        $invCounts[$st]++;
    }
}
?>
<div class="kl-card mb-3">
    <div class="kl-card-body py-2">
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <span class="small fw-semibold text-muted me-1">Filter Tagihan:</span>
            <div class="kl-filter-pills" data-target-table="#tableKasir">
                <button type="button" class="kl-filter-pill <?= $statusFilter === '' ? 'active' : '' ?>" data-status="">
                    Semua <span class="kl-filter-count"><?= $invCounts['all'] ?></span>
                </button>
                <button type="button" class="kl-filter-pill <?= $statusFilter === 'belum_bayar' ? 'active' : '' ?>" data-status="belum_bayar">
                    Belum Bayar <span class="kl-filter-count"><?= $invCounts['belum_bayar'] ?></span>
                </button>
                <button type="button" class="kl-filter-pill <?= $statusFilter === 'lunas' ? 'active' : '' ?>" data-status="lunas">
                    Lunas <span class="kl-filter-count"><?= $invCounts['lunas'] ?></span>
                </button>
                <button type="button" class="kl-filter-pill <?= $statusFilter === 'klaim_bpjs' ? 'active' : '' ?>" data-status="klaim_bpjs">
                    Klaim BPJS <span class="kl-filter-count"><?= $invCounts['klaim_bpjs'] ?></span>
                </button>
            </div>
        </div>
    </div>
</div>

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
                                        <button type="button"
                                            class="btn btn-teal js-open-kasir-detail"
                                            data-url="<?= base_url('kasir/detail/' . (int) $inv['id'] . '?modal=1') ?>"
                                            data-invoice-no="<?= esc($inv['invoice_no']) ?>">
                                            <i class="bi bi-receipt-cutoff me-1"></i><?= $inv['status'] === 'belum_bayar' ? 'Bayar / Proses' : 'Detail' ?>
                                        </button>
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
<div class="modal fade" id="modalKasirDetail" tabindex="-1" aria-hidden="true">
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
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function ($) {
    const $modalEl = $('#modalKasirDetail');
    const $modalBody = $('#kasirModalBody');
    const modalInstance = new bootstrap.Modal($modalEl[0]);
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

    $modalEl.on('submit', '.js-toggle-bpjs-form', function (e) {
        e.preventDefault();
        const $form = $(this);
        const $btn = $form.find('button[type="submit"]');
        KlinikUI.setBtnLoading($btn, true, 'Memproses...');

        $.post($form.attr('action'), $form.serialize())
            .done(function (res) {
                kasirDirty = true;
                KlinikUI.toastSuccess(res.message || 'Status penjaminan BPJS diperbarui.');
                loadModalDetail(currentDetailUrl, false);
            })
            .fail(function (xhr) {
                KlinikUI.setBtnLoading($btn, false);
                KlinikUI.toastError(xhr.responseJSON?.message || 'Gagal memperbarui status BPJS.');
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
