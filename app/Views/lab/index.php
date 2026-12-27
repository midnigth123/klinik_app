<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="kl-card">
    <div class="kl-card-header">
        <h6 class="mb-0 fw-bold"><i class="bi bi-droplet-half text-teal me-2"></i>Antrian Order &amp; Hasil Laboratorium</h6>
    </div>
    <div class="kl-card-body">
        <?php if ($orders === []): ?>
            <div class="kl-empty-state">
                <i class="bi bi-eyedropper"></i>
                <div class="fw-semibold">Belum ada order pemeriksaan laboratorium</div>
                <small>Order lab dikirimkan oleh Dokter/Perawat dari tab Order Lab di Workspace RME.</small>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle js-datatable">
                    <thead>
                        <tr>
                            <th>No. Order &amp; Tgl</th>
                            <th>Pasien</th>
                            <th>Dokter Pengirim</th>
                            <th>Parameter Pemeriksaan</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $o): ?>
                            <?php
                            $stBadge = match ($o['status']) {
                                'ordered'   => '<span class="badge badge-amber">Menunggu Sampel</span>',
                                'sampling'  => '<span class="badge bg-primary-subtle text-primary">Proses Lab</span>',
                                'completed' => '<span class="badge badge-emerald">Selesai</span>',
                                'cancelled' => '<span class="badge bg-secondary">Batal</span>',
                                default     => esc($o['status']),
                            };
                            ?>
                            <tr>
                                <td>
                                    <div class="fw-bold tabular-nums text-teal"><?= esc($o['order_no']) ?></div>
                                    <small class="text-muted tabular-nums"><?= format_tgl_indo($o['ordered_at'], true) ?></small>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= esc($o['patient_name']) ?></div>
                                    <small class="text-muted tabular-nums"><?= esc($o['no_rm']) ?> &bull; <?= esc($o['no_registrasi']) ?></small>
                                </td>
                                <td class="small"><?= esc($o['doctor_name']) ?></td>
                                <td class="small">
                                    <?php foreach ($o['items'] as $it): ?>
                                        <div>
                                            &bull; <?= esc($it['test_name']) ?>
                                            <?php if ($it['result_value'] !== null): ?>
                                                : <strong><?= esc($it['result_value']) ?></strong> <?= esc($it['unit'] ?? '') ?>
                                                <?php if ($it['flag'] && $it['flag'] !== 'normal'): ?>
                                                    <span class="badge badge-rose"><?= strtoupper(esc($it['flag'])) ?></span>
                                                <?php elseif ($it['flag'] === 'normal'): ?>
                                                    <span class="badge badge-emerald">NORMAL</span>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </td>
                                <td><?= $stBadge ?></td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <?php if ($o['status'] !== 'cancelled'): ?>
                                            <button type="button" class="btn btn-teal js-open-lab-modal"
                                                data-order='<?= esc(json_encode($o), 'attr') ?>'>
                                                <i class="bi bi-pencil-square me-1"></i>Input Hasil
                                            </button>
                                        <?php endif; ?>
                                        <?php if ($o['status'] === 'completed'): ?>
                                            <button type="button" class="btn btn-light border js-open-lab-print"
                                                data-url="<?= base_url('laboratorium/print/' . (int) $o['id'] . '?embed=1') ?>"
                                                data-no="<?= esc($o['order_no']) ?>" title="Cetak Hasil Lab">
                                                <i class="bi bi-printer"></i>
                                            </button>
                                        <?php endif; ?>
                                        <?php if (in_array($o['status'], ['ordered', 'sampling'], true)): ?>
                                            <form action="<?= base_url('laboratorium/cancel/' . (int) $o['id']) ?>" method="post" class="d-inline js-confirm-delete" data-message="Batalkan order lab ini dan hapus dari tagihan?">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Batalkan Order">
                                                    <i class="bi bi-x-lg"></i>
                                                </button>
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

<!-- Modal Input Hasil Lab -->
<div class="modal fade" id="modalLabResult" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form id="formLabResult" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-eyedropper text-teal me-2"></i>Input Hasil Laboratorium: <span id="labOrderNo"></span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3 p-2 px-3 bg-light rounded border small">
                    Pasien: <strong id="labPatientName"></strong> &bull; Catatan Klinis: <span id="labClinicalNotes">-</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead>
                            <tr>
                                <th>Pemeriksaan</th>
                                <th>Rujukan</th>
                                <th style="width:170px;">Hasil</th>
                                <th style="width:140px;">Flag</th>
                                <th>Catatan</th>
                            </tr>
                        </thead>
                        <tbody id="labItemsBody"></tbody>
                    </table>
                </div>
                <div class="mt-2">
                    <label class="form-label small fw-semibold">Status Order Lab</label>
                    <select name="status" id="labOrderStatus" class="form-select form-select-sm" style="max-width:240px;">
                        <option value="sampling">Proses Lab / Sampling</option>
                        <option value="completed" selected>Selesai (Kirim ke RME)</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal"><i class="bi bi-check2-circle me-1"></i>Simpan Hasil Lab</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Preview & Cetak Hasil Lab (Same Tab Window) -->
<div class="modal fade" id="modalLabPrint" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-printer text-teal me-2"></i>Hasil Laboratorium: <span id="labPrintNo" class="text-teal tabular-nums"></span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-2 bg-light">
                <iframe id="labPrintFrame" style="width:100%; height:540px; border:0; border-radius:10px; background:#f8fafc;"></iframe>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-teal" id="btnPrintLabFrame"><i class="bi bi-printer me-1"></i>Cetak Hasil Lab</button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const labPrintModal = new bootstrap.Modal(document.getElementById('modalLabPrint'));
$(document).on('click', '.js-open-lab-print', function () {
    $('#labPrintNo').text($(this).data('no') || '');
    $('#labPrintFrame').attr('src', $(this).data('url'));
    labPrintModal.show();
});
$('#btnPrintLabFrame').on('click', function () {
    const f = document.getElementById('labPrintFrame');
    if (f && f.contentWindow) { f.contentWindow.focus(); f.contentWindow.print(); }
});
$('#modalLabPrint').on('hidden.bs.modal', function () {
    $('#labPrintFrame').attr('src', 'about:blank');
});
$(document).on('click', '.js-open-lab-modal', function () {
    const o = $(this).data('order');
    $('#formLabResult').attr('action', '<?= base_url('laboratorium/results/') ?>' + o.id);
    $('#labOrderNo').text(o.order_no);
    $('#labPatientName').text(o.patient_name + ' (' + o.no_rm + ')');
    $('#labClinicalNotes').text(o.clinical_notes || '-');
    $('#labOrderStatus').val(o.status === 'ordered' ? 'completed' : o.status);

    let html = '';
    (o.items || []).forEach(it => {
        html += `
            <tr>
                <td>
                    <input type="hidden" name="item_id[]" value="${it.id}">
                    <div class="fw-semibold small">${it.test_name}</div>
                    <small class="text-muted">${it.test_code}</small>
                </td>
                <td class="small text-muted">${it.reference_range || '-'} ${it.unit || ''}</td>
                <td><input type="text" name="result_value[]" class="form-control form-control-sm" value="${it.result_value || ''}" placeholder="Nilai hasil"></td>
                <td>
                    <select name="flag[]" class="form-select form-select-sm">
                        <option value="">-- Flag --</option>
                        <option value="normal" ${it.flag === 'normal' ? 'selected' : ''}>Normal</option>
                        <option value="tinggi" ${it.flag === 'tinggi' ? 'selected' : ''}>Tinggi (H)</option>
                        <option value="rendah" ${it.flag === 'rendah' ? 'selected' : ''}>Rendah (L)</option>
                        <option value="kritis" ${it.flag === 'kritis' ? 'selected' : ''}>Kritis (!)</option>
                    </select>
                </td>
                <td><input type="text" name="notes[]" class="form-control form-control-sm" value="${it.notes || ''}"></td>
            </tr>
        `;
    });
    $('#labItemsBody').html(html);
    new bootstrap.Modal(document.getElementById('modalLabResult')).show();
});
</script>
<?= $this->endSection() ?>
