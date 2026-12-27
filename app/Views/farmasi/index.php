<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$rxCounts = ['all' => count($prescriptions), 'menunggu_verifikasi' => 0, 'disiapkan' => 0, 'siap_serah' => 0, 'diserahkan' => 0];
foreach ($prescriptions as $rxRow) {
    $st = $rxRow['status'];
    if (isset($rxCounts[$st])) {
        $rxCounts[$st]++;
    }
}
?>
<div class="kl-card mb-3">
    <div class="kl-card-body py-2">
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <span class="small fw-semibold text-muted me-1">Filter Status:</span>
            <div class="kl-filter-pills" data-target-table="#tableFarmasiRx">
                <button type="button" class="kl-filter-pill <?= $statusFilter === '' ? 'active' : '' ?>" data-status="">
                    Semua <span class="kl-filter-count"><?= $rxCounts['all'] ?></span>
                </button>
                <button type="button" class="kl-filter-pill <?= $statusFilter === 'menunggu_verifikasi' ? 'active' : '' ?>" data-status="menunggu_verifikasi">
                    Menunggu Verifikasi <span class="kl-filter-count"><?= $rxCounts['menunggu_verifikasi'] ?></span>
                </button>
                <button type="button" class="kl-filter-pill <?= $statusFilter === 'disiapkan' ? 'active' : '' ?>" data-status="disiapkan">
                    Disiapkan <span class="kl-filter-count"><?= $rxCounts['disiapkan'] ?></span>
                </button>
                <button type="button" class="kl-filter-pill <?= $statusFilter === 'siap_serah' ? 'active' : '' ?>" data-status="siap_serah">
                    Siap Serah <span class="kl-filter-count"><?= $rxCounts['siap_serah'] ?></span>
                </button>
                <button type="button" class="kl-filter-pill <?= $statusFilter === 'diserahkan' ? 'active' : '' ?>" data-status="diserahkan">
                    Diserahkan <span class="kl-filter-count"><?= $rxCounts['diserahkan'] ?></span>
                </button>
            </div>
        </div>
    </div>
</div>

<div class="kl-card">
    <div class="kl-card-header">
        <h6 class="mb-0 fw-bold"><i class="bi bi-capsule text-teal me-2"></i>Antrian E-Resep Farmasi</h6>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= base_url('farmasi/po') ?>" class="btn btn-outline-teal btn-sm"><i class="bi bi-cart-plus me-1"></i>Purchase Order (PO)</a>
            <a href="<?= base_url('farmasi/penerimaan') ?>" class="btn btn-outline-teal btn-sm"><i class="bi bi-box-arrow-in-down me-1"></i>Penerimaan Obat</a>
            <a href="<?= base_url('master/obat') ?>" class="btn btn-outline-teal btn-sm"><i class="bi bi-box-seam me-1"></i>Stok &amp; Batch Obat</a>
        </div>
    </div>
    <div class="kl-card-body">
        <?php if ($prescriptions === []): ?>
            <div class="kl-empty-state">
                <i class="bi bi-capsule"></i>
                <div class="fw-semibold">Belum ada antrian E-Resep</div>
                <small>Resep yang dikirim dokter dari Workspace RME akan otomatis muncul di sini.</small>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table id="tableFarmasiRx" class="table table-hover align-middle js-datatable">
                    <thead>
                        <tr>
                            <th>No. Resep &amp; Waktu</th>
                            <th>Pasien</th>
                            <th>Dokter &amp; Penjamin</th>
                            <th>Item Obat</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($prescriptions as $rx): ?>
                            <?php
                            $stBadge = match ($rx['status']) {
                                'menunggu_verifikasi' => '<span class="badge badge-amber">Menunggu Verifikasi</span>',
                                'disiapkan'           => '<span class="badge bg-primary-subtle text-primary">Disiapkan</span>',
                                'siap_serah'          => '<span class="badge badge-teal">Siap Serah</span>',
                                'diserahkan'          => '<span class="badge badge-emerald">Diserahkan (FEFO)</span>',
                                'batal'               => '<span class="badge badge-rose">Batal</span>',
                                default               => esc($rx['status']),
                            };
                            ?>
                            <tr data-status="<?= esc($rx['status']) ?>">
                                <td>
                                    <div class="fw-bold tabular-nums text-teal"><?= esc($rx['prescription_no']) ?></div>
                                    <small class="text-muted tabular-nums"><?= format_tgl_indo($rx['created_at'], true) ?></small>
                                </td>
                                <td>
                                    <div class="fw-semibold">
                                        <?= esc($rx['patient_name']) ?>
                                        <?php if ((int) $rx['has_allergy'] === 1): ?>
                                            <span class="badge badge-rose ms-1" title="<?= esc($rx['allergy_notes']) ?>"><i class="bi bi-exclamation-triangle-fill"></i> Alergi</span>
                                        <?php endif; ?>
                                    </div>
                                    <small class="text-muted tabular-nums"><?= esc($rx['no_rm']) ?> &bull; Antrian <?= esc($rx['queue_number']) ?></small>
                                </td>
                                <td class="small">
                                    <div><?= esc($rx['doctor_name']) ?></div>
                                    <span class="badge bg-light text-dark border"><?= strtoupper(esc($rx['guarantor_type'])) ?></span>
                                </td>
                                <td class="small">
                                    <?php foreach ($rx['items'] as $it): ?>
                                        <div>
                                            &bull; <strong><?= esc($it['item_name']) ?></strong>
                                            (<?= (int) $it['qty_dispensed'] ?> <?= esc($it['unit']) ?>)
                                            <span class="text-muted">[<?= esc($it['signa']) ?>]</span>
                                        </div>
                                    <?php endforeach; ?>
                                </td>
                                <td><?= $stBadge ?></td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <?php if ($rx['status'] === 'siap_serah'): ?>
                                            <button type="button" class="btn btn-outline-warning text-dark js-call-pharmacy"
                                                data-patient="<?= esc($rx['patient_name']) ?>"
                                                data-queue="<?= esc($rx['queue_number']) ?>">
                                                <i class="bi bi-megaphone"></i> Panggil
                                            </button>
                                        <?php endif; ?>
                                        <?php if (! in_array($rx['status'], ['diserahkan', 'batal'], true)): ?>
                                            <button type="button" class="btn btn-teal js-process-rx" data-rx='<?= esc(json_encode($rx), 'attr') ?>'>
                                                <i class="bi bi-check2-square me-1"></i>Proses / Serah
                                            </button>
                                        <?php endif; ?>
                                        <button type="button" class="btn btn-light border js-open-etiket"
                                            data-url="<?= base_url('farmasi/etiket/' . (int) $rx['id'] . '?embed=1') ?>"
                                            data-no="<?= esc($rx['prescription_no']) ?>">
                                            <i class="bi bi-printer"></i> Etiket
                                        </button>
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

<!-- Modal Proses Resep & FEFO -->
<div class="modal fade" id="modalProcessRx" tabindex="-1" aria-labelledby="modalProcessRxLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form id="formProcessRx" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold" id="modalProcessRxLabel"><i class="bi bi-capsule text-teal me-2"></i>Proses E-Resep: <span id="rxModalNo"></span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div id="rxAllergyWarn" class="alert alert-danger py-2 small d-none"></div>
                <div class="mb-3 p-2 px-3 rounded bg-light border small">
                    Pasien: <strong id="rxModalPatient"></strong> &bull; Dokter: <span id="rxModalDoctor"></span>
                    <div class="text-muted">Catatan dokter: <span id="rxModalNotes">-</span></div>
                </div>

                <div class="table-responsive mb-3">
                    <table class="table table-sm align-middle">
                        <thead>
                            <tr data-status="<?= esc($rx['status']) ?>">
                                <th>Nama Obat</th>
                                <th class="text-center">Stok Tersedia</th>
                                <th style="width:110px;">Jml Serah</th>
                                <th style="width:190px;">Signa / Aturan Pakai</th>
                                <th class="text-end">Harga Satuan</th>
                            </tr>
                        </thead>
                        <tbody id="rxItemsBody"></tbody>
                    </table>
                </div>

                <div class="row g-2 align-items-center">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold" for="rxTargetStatus">Update Status Resep</label>
                        <select name="status" id="rxTargetStatus" class="form-select">
                            <option value="disiapkan">Disiapkan</option>
                            <option value="siap_serah">Siap Serah (Sinkron Tagihan Kasir)</option>
                            <option value="diserahkan">Diserahkan ke Pasien (Potong Stok FEFO Otomatis)</option>
                            <option value="batal">Batalkan Resep</option>
                        </select>
                    </div>
                    <div class="col-md-6 small text-muted pt-3">
                        <i class="bi bi-info-circle text-teal me-1"></i>
                        Saat status diubah ke <strong>Diserahkan</strong>, sistem otomatis memotong stok dari batch dengan <strong>Expired Date terdekat (FEFO)</strong> dan menyinkronkan biaya obat ke Kasir.
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal"><i class="bi bi-check2-circle me-1"></i>Simpan &amp; Proses</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Preview & Cetak Etiket Obat (Same Tab Window) -->
<div class="modal fade" id="modalEtiket" tabindex="-1" aria-labelledby="modalEtiketLabel" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold" id="modalEtiketLabel"><i class="bi bi-printer text-teal me-2"></i>Etiket Obat: <span id="etiketModalNo"></span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-2 bg-light">
                <iframe id="etiketFrame" title="Pratinjau Cetak Etiket Obat" style="width:100%; height:480px; border:0; border-radius:10px; background:#f8fafc;"></iframe>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-teal" id="btnPrintEtiketFrame">
                    <i class="bi bi-printer me-1"></i>Cetak Etiket
                </button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).on('click', '.js-process-rx', function () {
    const rx = $(this).data('rx');
    $('#formProcessRx').attr('action', '<?= base_url('farmasi/process/') ?>' + rx.id);
    $('#rxModalNo').text(rx.prescription_no);
    $('#rxModalPatient').text(rx.patient_name + ' (' + rx.no_rm + ')');
    $('#rxModalDoctor').text(rx.doctor_name);
    $('#rxModalNotes').text(rx.notes || '-');

    if (parseInt(rx.has_allergy) === 1) {
        $('#rxAllergyWarn').removeClass('d-none').html('<i class="bi bi-exclamation-triangle-fill me-1"></i><strong>PERHATIAN ALERGI PASIEN:</strong> ' + (rx.allergy_notes || 'Ya'));
    } else {
        $('#rxAllergyWarn').addClass('d-none');
    }

    const nextMap = {
        'menunggu_verifikasi': 'disiapkan',
        'disiapkan': 'siap_serah',
        'siap_serah': 'diserahkan'
    };
    $('#rxTargetStatus').val(nextMap[rx.status] || 'diserahkan');

    let html = '';
    (rx.items || []).forEach(it => {
        const stockText = it.available_stock !== null ? `<span class="badge ${it.available_stock >= it.qty_dispensed ? 'badge-emerald' : 'badge-rose'} tabular-nums">${it.available_stock}</span>` : '<span class="badge bg-light text-dark border">Racikan</span>';
        html += `
            <tr>
                <td>
                    <input type="hidden" name="item_id[]" value="${it.id}">
                    <div class="fw-semibold small">${it.item_name}</div>
                    <small class="text-muted">Diminta: ${it.qty_requested} ${it.unit}</small>
                </td>
                <td class="text-center">${stockText}</td>
                <td><input type="number" name="qty_dispensed[]" class="form-control form-control-sm tabular-nums" value="${it.qty_dispensed}" min="1" required></td>
                <td><input type="text" name="signa[]" class="form-control form-control-sm" value="${it.signa}" required></td>
                <td class="text-end tabular-nums small">${KlinikUI.formatRupiah(it.unit_price)}</td>
            </tr>
        `;
    });
    $('#rxItemsBody').html(html);
    new bootstrap.Modal(document.getElementById('modalProcessRx')).show();
});

function playPharmacyAirportChime(onDone) {
    let called = false;
    const finish = () => { if (!called) { called = true; onDone(); } };
    try {
        if (!window._pharmAirportAudio) {
            window._pharmAirportAudio = new Audio('<?= base_url('assets/audio/bandara-chime.mp3') ?>');
        }
        const audio = window._pharmAirportAudio;
        audio.currentTime = 0;
        audio.onended = finish;
        audio.onerror = finish;
        const safetyTimer = setTimeout(finish, 4000);
        const p = audio.play();
        if (p && typeof p.catch === 'function') {
            p.catch(() => { clearTimeout(safetyTimer); finish(); });
        }
    } catch (e) {
        finish();
    }
}

$(document).on('click', '.js-call-pharmacy', function () {
    const patient = $(this).data('patient');
    const queue = $(this).data('queue');
    if ('speechSynthesis' in window) {
        window.speechSynthesis.cancel();
        playPharmacyAirportChime(() => {
            const utter = new SpeechSynthesisUtterance(`Panggilan pengambilan obat, atas nama ${patient}, nomor antrian ${String(queue).replace('-', ' ')}, silakan menuju loket farmasi.`);
            utter.lang = 'id-ID';
            utter.rate = 0.95;
            window.speechSynthesis.speak(utter);
        });
    }
    KlinikUI.toastSuccess('Memanggil ' + patient + ' ke loket Farmasi.');
});

$(document).on('click', '.js-open-etiket', function () {
    const url = $(this).data('url');
    const no  = $(this).data('no');
    $('#etiketModalNo').text(no);
    $('#etiketFrame').attr('src', url);
    new bootstrap.Modal(document.getElementById('modalEtiket')).show();
});

$('#btnPrintEtiketFrame').on('click', function () {
    const frame = document.getElementById('etiketFrame');
    if (frame && frame.contentWindow) {
        frame.contentWindow.focus();
        frame.contentWindow.print();
    }
});

$('#modalEtiket').on('hidden.bs.modal', function () {
    $('#etiketFrame').attr('src', 'about:blank');
});
</script>
<?= $this->endSection() ?>
