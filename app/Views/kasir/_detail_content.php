<?php
$isSettled = in_array($invoice['status'], ['lunas', 'klaim_bpjs'], true);
$isBpjs    = $invoice['guarantor_type'] === 'bpjs';
$isModal   = $isModal ?? false;
$baseNonCovered = (float) ($invoice['subtotal'] - $invoice['bpjs_covered_total']);
?>
<div class="kasir-detail-wrapper" data-base-non-covered="<?= $baseNonCovered ?>" data-invoice-id="<?= (int) $invoice['id'] ?>">
    <!-- Info Pasien & Tagihan Ringkas -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3 mb-3 rounded-3 border bg-light">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="fw-bold text-teal tabular-nums"><?= esc($invoice['invoice_no']) ?></span>
                <span class="text-muted">&bull;</span>
                <span class="fw-semibold text-dark"><?= esc($invoice['patient_name']) ?></span>
                <span class="badge bg-white text-dark border tabular-nums"><?= esc($invoice['no_rm']) ?></span>
                <span class="badge <?= $isBpjs ? 'badge-teal' : 'bg-white text-dark border' ?>">
                    <?= strtoupper(esc($invoice['guarantor_type'])) ?>
                </span>
            </div>
            <div class="small text-muted mt-1">
                <span class="tabular-nums"><?= esc($invoice['no_registrasi']) ?></span>
                &bull; <?= esc($invoice['poly_name']) ?>
                &bull; <?= esc($invoice['doctor_name']) ?>
            </div>
        </div>
        <div><?= payment_status_badge($invoice['status']) ?></div>
    </div>

    <div class="row g-3">
        <!-- Rincian Tagihan -->
        <div class="col-lg-8">
            <div class="kl-card h-100">
                <div class="kl-card-header">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-receipt text-teal me-2"></i>Rincian Item Tagihan</h6>
                    <span class="small text-muted"><?= count($items) ?> item</span>
                </div>
                <div class="kl-card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="ps-3">Kategori</th>
                                    <th>Uraian Layanan / Item</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-end">Harga</th>
                                    <th class="text-end">Subtotal</th>
                                    <?php if ($isBpjs): ?>
                                        <th class="text-center">Penjaminan</th>
                                    <?php endif; ?>
                                    <?php if (! $isSettled): ?>
                                        <th class="text-end pe-3" style="width:46px;"></th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($items === []): ?>
                                    <tr>
                                        <td colspan="<?= ($isBpjs ? 6 : 5) + (! $isSettled ? 1 : 0) ?>" class="text-center text-muted py-4">
                                            Belum ada item tagihan pada kunjungan ini.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($items as $it): ?>
                                        <tr>
                                            <td class="ps-3">
                                                <span class="badge bg-light text-dark border text-uppercase"><?= esc($it['item_type']) ?></span>
                                            </td>
                                            <td>
                                                <div class="fw-semibold small"><?= esc($it['item_name']) ?></div>
                                                <small class="text-muted"><?= esc($it['item_code'] ?: '-') ?></small>
                                            </td>
                                            <td class="text-center tabular-nums"><?= (int) $it['qty'] ?></td>
                                            <td class="text-end tabular-nums small"><?= format_rupiah($it['unit_price']) ?></td>
                                            <td class="text-end tabular-nums fw-semibold"><?= format_rupiah($it['subtotal']) ?></td>
                                            <?php if ($isBpjs): ?>
                                                <td class="text-center">
                                                    <?php if (! $isSettled): ?>
                                                        <form action="<?= base_url('kasir/toggle-bpjs/' . (int) $invoice['id'] . '/' . (int) $it['id']) ?>" method="post" class="d-inline js-toggle-bpjs-form">
                                                            <?= csrf_field() ?>
                                                            <button type="submit" class="btn btn-sm <?= (int) $it['bpjs_covered'] === 1 ? 'btn-outline-success' : 'btn-outline-warning text-dark' ?> py-0">
                                                                <?= (int) $it['bpjs_covered'] === 1 ? 'Ditanggung BPJS' : 'Biaya Pasien' ?>
                                                            </button>
                                                        </form>
                                                    <?php else: ?>
                                                        <?= (int) $it['bpjs_covered'] === 1 ? '<span class="badge badge-teal">BPJS</span>' : '<span class="badge badge-amber">Pasien</span>' ?>
                                                    <?php endif; ?>
                                                </td>
                                            <?php endif; ?>
                                            <?php if (! $isSettled): ?>
                                                <td class="text-end pe-3">
                                                    <?php if (($it['source_table'] ?? '') === 'manual'): ?>
                                                        <form action="<?= base_url('kasir/delete-item/' . (int) $invoice['id'] . '/' . (int) $it['id']) ?>" method="post" class="d-inline js-del-invoice-item-form">
                                                            <?= csrf_field() ?>
                                                            <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-1" title="Hapus biaya manual"><i class="bi bi-trash"></i></button>
                                                        </form>
                                                    <?php endif; ?>
                                                </td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if (! $isSettled): ?>
                        <div class="p-3 border-top bg-light">
                            <div class="small fw-bold text-teal mb-2"><i class="bi bi-plus-circle me-1"></i>Tambah Item Biaya Tambahan (Opsional)</div>
                            <form action="<?= base_url('kasir/add-item/' . (int) $invoice['id']) ?>" method="post" class="row g-2 align-items-end js-add-invoice-item-form">
                                <?= csrf_field() ?>
                                <div class="col-md-3">
                                    <select name="item_type" class="form-select form-select-sm">
                                        <option value="lainnya">Biaya Lainnya</option>
                                        <option value="tindakan">Tindakan Tambahan</option>
                                        <option value="administrasi">Administrasi / Surat</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <input type="text" name="item_name" class="form-control form-control-sm" placeholder="Uraian biaya (mis: Surat Sehat / Alkes)" required>
                                </div>
                                <div class="col-md-2">
                                    <input type="number" name="qty" class="form-control form-control-sm tabular-nums" value="1" min="1" required>
                                </div>
                                <div class="col-md-2">
                                    <input type="number" name="unit_price" class="form-control form-control-sm tabular-nums" placeholder="Tarif" min="0" required>
                                </div>
                                <div class="col-md-1">
                                    <button type="submit" class="btn btn-teal btn-sm w-100" title="Tambah"><i class="bi bi-plus-lg"></i></button>
                                </div>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Panel Pembayaran -->
        <div class="col-lg-4">
            <div class="kl-card h-100">
                <div class="kl-card-header">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-credit-card text-teal me-2"></i>Proses Pembayaran</h6>
                </div>
                <div class="kl-card-body">
                    <div class="p-3 rounded bg-light border mb-3">
                        <div class="d-flex justify-content-between small mb-1">
                            <span>Total Tagihan Bruto</span>
                            <strong class="tabular-nums"><?= format_rupiah($invoice['subtotal']) ?></strong>
                        </div>
                        <?php if ($isBpjs): ?>
                            <div class="d-flex justify-content-between small mb-1 text-teal">
                                <span>Ditanggung BPJS (SEP: <?= esc($invoice['bpjs_sep_no'] ?: '-') ?>)</span>
                                <strong class="tabular-nums">- <?= format_rupiah($invoice['bpjs_covered_total']) ?></strong>
                            </div>
                        <?php endif; ?>
                        <div class="d-flex justify-content-between small mb-1 text-muted">
                            <span>Diskon</span>
                            <span class="tabular-nums js-disp-discount">- <?= format_rupiah($invoice['discount_amount']) ?></span>
                        </div>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold">Tagihan Bayar Pasien</span>
                            <span class="fs-5 fw-bold text-dark tabular-nums js-disp-payable"><?= format_rupiah($invoice['patient_payable_total']) ?></span>
                        </div>
                        <?php $dpPaid = (float) ($totalInstallmentsPaid ?? 0); ?>
                        <?php if ($dpPaid > 0): ?>
                            <div class="d-flex justify-content-between small text-emerald mt-1">
                                <span>Sudah Dibayar (DP / Cicilan)</span>
                                <strong class="tabular-nums">- <?= format_rupiah($dpPaid) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-1 pt-1 border-top">
                                <span class="fw-bold text-teal">Sisa Tagihan</span>
                                <span class="fs-4 fw-bold text-teal tabular-nums"><?= format_rupiah(max(0, (float) $invoice['patient_payable_total'] - $dpPaid)) ?></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if (! empty($installments)): ?>
                        <div class="mb-3 p-2 rounded border bg-white">
                            <div class="small fw-bold text-muted mb-1"><i class="bi bi-clock-history me-1"></i>Riwayat DP / Cicilan</div>
                            <?php foreach ($installments as $inst): ?>
                                <div class="d-flex justify-content-between small py-1 border-bottom">
                                    <div>
                                        <span class="fw-semibold"><?= strtoupper(esc($inst['payment_method'])) ?></span>
                                        <span class="text-muted"> &bull; <?= date('d/m/y H:i', strtotime($inst['paid_at'])) ?></span>
                                        <?php if (! empty($inst['notes'])): ?>
                                            <div class="text-muted" style="font-size:0.72rem;"><?= esc($inst['notes']) ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <strong class="tabular-nums text-emerald"><?= format_rupiah($inst['amount']) ?></strong>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <?php if (! $isSettled): ?>
                        <?php $hasActiveShift = ! empty($activeShift); ?>
                        <?php if (! $hasActiveShift): ?>
                            <div class="alert alert-warning small py-2 mb-3">
                                <i class="bi bi-lock-fill me-1"></i>
                                <strong>Shift Kasir belum dibuka.</strong> Pembayaran dinonaktifkan sampai Anda membuka shift kasir.
                            </div>
                        <?php endif; ?>
                        <form action="<?= base_url('kasir/pay/' . (int) $invoice['id']) ?>" method="post" class="js-kasir-pay-form">
                            <?= csrf_field() ?>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Diskon (Rp)</label>
                                <input type="number" name="discount_amount" class="form-control form-control-sm tabular-nums js-input-discount" value="<?= (int) $invoice['discount_amount'] ?>" min="0">
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Alasan Diskon (Opsional)</label>
                                <input type="text" name="discount_reason" class="form-control form-control-sm" placeholder="Promo / Karyawan" value="<?= esc($invoice['discount_reason'] ?? '') ?>">
                            </div>

                            <?php if ($isBpjs): ?>
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">Status Penyelesaian BPJS</label>
                                    <select name="settle_as" class="form-select form-select-sm">
                                        <option value="klaim_bpjs">Klaim BPJS (klaim_bpjs)</option>
                                        <option value="lunas">Lunas (Selisih Dibayar)</option>
                                    </select>
                                </div>
                            <?php endif; ?>

                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Metode Pembayaran</label>
                                <select name="payment_method" class="form-select form-select-sm js-payment-method">
                                    <option value="tunai">Tunai</option>
                                    <option value="qris">QRIS</option>
                                    <option value="debit">Kartu Debit / EDC</option>
                                    <option value="transfer">Transfer Bank</option>
                                    <?php if ($isBpjs): ?>
                                        <option value="bpjs_klaim" <?= (float) $invoice['patient_payable_total'] <= 0 ? 'selected' : '' ?>>Klaim BPJS Penuh</option>
                                    <?php endif; ?>
                                </select>
                            </div>

                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Nominal Dibayar Pasien (Rp)</label>
                                <?php $sisaPayable = max(0, (float) $invoice['patient_payable_total'] - (float) ($totalInstallmentsPaid ?? 0)); ?>
                                <input type="number" name="paid_amount" class="form-control tabular-nums fw-bold js-input-paid" value="<?= (int) $sisaPayable ?>" min="0" required>
                            </div>

                            <div class="p-2 px-3 rounded bg-emerald-soft border border-success-subtle d-flex justify-content-between align-items-center mb-3">
                                <span class="small fw-semibold text-emerald">Kembalian:</span>
                                <strong class="fs-5 tabular-nums text-emerald js-disp-change">Rp 0</strong>
                            </div>

                            <button type="submit" class="btn btn-teal w-100 py-2 fw-semibold js-btn-pay-submit" <?= ! $hasActiveShift ? 'disabled' : '' ?>>
                                <i class="bi bi-check2-circle me-1"></i><?= $hasActiveShift ? 'Selesaikan Pelunasan' : 'Terkunci (Buka Shift Dulu)' ?>
                            </button>
                        </form>

                        <!-- Pembayaran Bertahap / Cicilan (DP) -->
                        <div class="mt-3 pt-3 border-top">
                            <button class="btn btn-outline-teal btn-sm w-100" type="button" data-bs-toggle="collapse" data-bs-target="#collapseInstallmentForm" <?= ! $hasActiveShift ? 'disabled' : '' ?>>
                                <i class="bi bi-calendar2-range me-1"></i>Bayar Bertahap / Cicilan (DP)
                            </button>
                            <div class="collapse mt-2" id="collapseInstallmentForm">
                                <form action="<?= base_url('kasir/installment/' . (int) $invoice['id']) ?>" method="post" class="p-2 rounded bg-light border"
                                      onsubmit="event.preventDefault(); const f=this; $.post(f.action, $(f).serialize()).done(r=>{ KlinikUI.toastSuccess(r.message); setTimeout(()=>location.reload(),700); }).fail(x=>KlinikUI.toastError(x.responseJSON?.message));">
                                    <?= csrf_field() ?>
                                    <div class="mb-2">
                                        <label class="form-label small fw-semibold mb-1">Nominal DP / Cicilan (Rp)</label>
                                        <input type="number" name="amount" class="form-control form-control-sm tabular-nums" min="1000" placeholder="Misal: 500000" required>
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label small fw-semibold mb-1">Metode</label>
                                        <select name="payment_method" class="form-select form-select-sm">
                                            <option value="tunai">Tunai</option>
                                            <option value="qris">QRIS</option>
                                            <option value="debit">Kartu Debit / EDC</option>
                                            <option value="transfer">Transfer Bank</option>
                                        </select>
                                    </div>
                                    <div class="mb-2">
                                        <input type="text" name="notes" class="form-control form-control-sm" placeholder="Catatan (mis: DP Behel Tahap 1)">
                                    </div>
                                    <button type="submit" class="btn btn-teal btn-sm w-100">Simpan Cicilan / DP</button>
                                </form>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="p-3 rounded bg-emerald-soft border border-success-subtle mb-3 small">
                            <div><strong>Metode:</strong> <?= strtoupper(esc($invoice['payment_method'] ?: '-')) ?></div>
                            <div><strong>Dibayar:</strong> <span class="tabular-nums"><?= format_rupiah($invoice['paid_amount']) ?></span></div>
                            <div><strong>Kembalian:</strong> <span class="tabular-nums"><?= format_rupiah($invoice['change_amount']) ?></span></div>
                            <div><strong>Waktu Bayar:</strong> <?= format_tgl_indo($invoice['paid_at'], true) ?></div>
                        </div>
                        <button type="button"
                            class="btn btn-teal w-100 fw-semibold mb-2 js-open-kwitansi"
                            data-url="<?= base_url('kasir/kwitansi/' . (int) $invoice['id'] . '?embed=1') ?>"
                            data-no="<?= esc($invoice['invoice_no']) ?>">
                            <i class="bi bi-printer me-1"></i>Cetak Kwitansi Pembayaran
                        </button>
                        <form action="<?= base_url('kasir/void/' . (int) $invoice['id']) ?>" method="post" class="js-void-payment-form mb-2">
                            <?= csrf_field() ?>
                            <input type="hidden" name="void_reason" value="">
                            <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                                <i class="bi bi-arrow-counterclockwise me-1"></i>Void / Batalkan Pembayaran
                            </button>
                        </form>
                        <?php if ($isModal): ?>
                            <button type="button" class="btn btn-light border w-100" data-bs-dismiss="modal">Tutup</button>
                        <?php else: ?>
                            <a href="<?= base_url('kasir') ?>" class="btn btn-light border w-100">Kembali ke Daftar Kasir</a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
