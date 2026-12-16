<?php
$usgFiles = is_array($specData['obg_usg_files'] ?? null) ? $specData['obg_usg_files'] : [];

$ancHistory = [];
foreach ($previousAssessments ?? [] as $pa) {
    if (($pa['assess_specialist_type'] ?? '') === 'kandungan') {
        $prevSpec = json_decode((string) ($pa['specialist_data_json'] ?? '{}'), true) ?: [];
        $ancHistory[] = [
            'date'       => $pa['visit_datetime'],
            'gpa'        => $prevSpec['obg_gpa'] ?? '-',
            'uk'         => $prevSpec['obg_uk'] ?? '-',
            'hpl'        => $prevSpec['obg_hpl'] ?? '-',
            'tfu_djj'    => $prevSpec['obg_tfu_djj'] ?? '-',
            'presentasi' => $prevSpec['obg_presentasi'] ?? '-',
            'usg'        => $prevSpec['obg_usg_summary'] ?? '-',
            'td'         => (! empty($pa['bp_systolic']) && ! empty($pa['bp_diastolic'])) ? $pa['bp_systolic'] . '/' . $pa['bp_diastolic'] : '-',
            'bb'         => ! empty($pa['weight_kg']) ? $pa['weight_kg'] . ' kg' : '-',
            'complaint'  => $pa['assess_complaint'] ?? '-',
        ];
    }
}
?>

<div class="p-3 rounded-3 border bg-white mb-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <div class="fw-bold small text-dark">
            <i class="bi bi-calendar2-heart text-teal me-1"></i>Kalkulator Obstetri, HPL &amp; Usia Kehamilan Otomatis
        </div>
        <div class="d-flex align-items-center gap-2">
            <span id="obgTrimesterBadge" class="badge bg-light text-teal border">Menunggu HPHT</span>
            <?php if (! $assessFinal): ?>
                <button type="button" class="btn btn-outline-teal btn-sm py-0" id="btnRecalcObgyn">
                    <i class="bi bi-calculator me-1"></i>Hitung dari HPHT
                </button>
            <?php endif; ?>
        </div>
    </div>

    <div class="row g-2">
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Status Obstetri (G-P-A)</label>
            <input type="text" name="specialist[obg_gpa]" class="form-control form-control-sm" value="<?= esc($specData['obg_gpa'] ?? '') ?>" placeholder="G2P1A0">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">HPHT</label>
            <input type="date" name="specialist[obg_hpht]" id="obgHpht" class="form-control form-control-sm tabular-nums" value="<?= esc($specData['obg_hpht'] ?? '') ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">HPL (Naegele / Koreksi USG)</label>
            <input type="date" name="specialist[obg_hpl]" id="obgHpl" class="form-control form-control-sm tabular-nums bg-light fw-semibold" value="<?= esc($specData['obg_hpl'] ?? '') ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Usia Kehamilan (UK Otomatis)</label>
            <input type="text" name="specialist[obg_uk]" id="obgUk" class="form-control form-control-sm tabular-nums fw-bold text-teal" value="<?= esc($specData['obg_uk'] ?? '') ?>" placeholder="Otomatis dari HPHT (mis: 24 minggu 3 hari)">
        </div>

        <div class="col-md-4">
            <label class="form-label small fw-semibold">TFU (cm) &amp; DJJ (x/mnt)</label>
            <input type="text" name="specialist[obg_tfu_djj]" class="form-control form-control-sm" value="<?= esc($specData['obg_tfu_djj'] ?? '') ?>" placeholder="TFU 24 cm, DJJ 142 x/mnt reguler">
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Presentasi &amp; Letak Janin</label>
            <input type="text" name="specialist[obg_presentasi]" class="form-control form-control-sm" value="<?= esc($specData['obg_presentasi'] ?? '') ?>" placeholder="Presentasi Kepala / Punggung Kiri">
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Gerak Janin &amp; Kontraksi / His</label>
            <input type="text" name="specialist[obg_kontraksi_gerak]" class="form-control form-control-sm" value="<?= esc($specData['obg_kontraksi_gerak'] ?? '') ?>" placeholder="Gerak aktif (+), His (-)">
        </div>

        <div class="col-12">
            <label class="form-label small fw-semibold">Ringkasan Biometri &amp; Hasil USG</label>
            <input type="text" name="specialist[obg_usg_summary]" class="form-control form-control-sm" value="<?= esc($specData['obg_usg_summary'] ?? '') ?>" placeholder="Janin tunggal hidup intrauterin, BPD/AC/FL sesuai UK, EFBW 680 gr, plasenta fundus, ketuban cukup">
        </div>
    </div>
</div>

<!-- Lampiran Hasil USG -->
<div class="p-3 rounded-3 border bg-white mb-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <div>
            <div class="fw-bold small text-dark"><i class="bi bi-images text-teal me-1"></i>Lampiran Foto / Dokumen Hasil USG</div>
            <div class="text-muted" style="font-size:0.75rem;">Format JPG, PNG, WEBP, atau PDF (maks. 5 MB/file). Disimpan aman dan dapat dilihat langsung di RME.</div>
        </div>
    </div>

    <input type="hidden" name="keep_usg_files_present" value="1">

    <?php if (! $assessFinal): ?>
        <div class="mb-2">
            <input type="file" name="usg_files[]" id="inputUsgFiles" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp,.pdf" multiple>
        </div>
    <?php endif; ?>

    <div id="usgFilesPreviewNew" class="row g-2 mb-2 d-none"></div>

    <div id="usgSavedFilesWrap" class="row g-2">
        <?php if ($usgFiles === []): ?>
            <div class="col-12 text-muted small fst-italic" id="usgEmptyNote">Belum ada file hasil USG yang dilampirkan.</div>
        <?php else: ?>
            <?php foreach ($usgFiles as $uf): ?>
                <?php
                $fId   = (string) ($uf['id'] ?? '');
                $fMime = (string) ($uf['mime'] ?? '');
                $fUrl  = base_url('rme/attachment/' . (int) $visit['id'] . '/' . $fId);
                $isImg = str_starts_with($fMime, 'image/');
                ?>
                <div class="col-md-4 col-sm-6 js-saved-usg-item">
                    <input type="hidden" name="keep_usg_files[]" value="<?= esc($fId) ?>">
                    <div class="border rounded-2 p-2 bg-light d-flex align-items-center gap-2">
                        <div class="flex-shrink-0" style="width:48px;height:48px;">
                            <?php if ($isImg): ?>
                                <img src="<?= esc($fUrl) ?>" alt="USG" class="w-100 h-100 object-fit-cover rounded border">
                            <?php else: ?>
                                <div class="w-100 h-100 rounded border bg-white d-flex align-items-center justify-content-center text-danger">
                                    <i class="bi bi-file-earmark-pdf fs-4"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="min-w-0 flex-grow-1">
                            <div class="small fw-semibold text-truncate" title="<?= esc($uf['original_name'] ?? 'File USG') ?>">
                                <?= esc($uf['original_name'] ?? 'File USG') ?>
                            </div>
                            <div class="text-muted" style="font-size:0.7rem;">
                                <?= number_format(((int) ($uf['size'] ?? 0)) / 1024, 0) ?> KB
                            </div>
                            <div class="d-flex gap-1 mt-1">
                                <button type="button" class="btn btn-outline-teal btn-sm py-0 px-2 js-preview-usg"
                                    data-url="<?= esc($fUrl) ?>"
                                    data-name="<?= esc($uf['original_name'] ?? 'Hasil USG') ?>"
                                    data-type="<?= $isImg ? 'image' : 'pdf' ?>">
                                    <i class="bi bi-eye me-1"></i>Lihat
                                </button>
                                <?php if (! $assessFinal): ?>
                                    <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2 js-remove-saved-usg" title="Hapus lampiran">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Tabel Riwayat Kontrol ANC Sebelumnya -->
<?php if ($ancHistory !== []): ?>
    <div class="p-3 rounded-3 border bg-white">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="fw-bold small text-dark"><i class="bi bi-graph-up-arrow text-teal me-1"></i>Riwayat Kontrol Kehamilan (ANC) Sebelumnya</div>
            <span class="badge bg-light text-muted border"><?= count($ancHistory) ?> kunjungan</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-bordered align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Tanggal</th>
                        <th>G-P-A / UK</th>
                        <th>TD / BB</th>
                        <th>TFU &amp; DJJ</th>
                        <th>Presentasi</th>
                        <th>Ringkasan USG / Keluhan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ancHistory as $ah): ?>
                        <tr>
                            <td class="tabular-nums text-nowrap"><?= format_tgl_indo($ah['date']) ?></td>
                            <td class="tabular-nums"><strong><?= esc($ah['gpa']) ?></strong><br><small class="text-teal"><?= esc($ah['uk']) ?></small></td>
                            <td class="tabular-nums"><?= esc($ah['td']) ?><br><small class="text-muted"><?= esc($ah['bb']) ?></small></td>
                            <td><?= esc($ah['tfu_djj']) ?></td>
                            <td><?= esc($ah['presentasi']) ?></td>
                            <td>
                                <div><?= esc($ah['usg']) ?></div>
                                <?php if ($ah['complaint'] !== '-'): ?>
                                    <small class="text-muted">Keluhan: <?= esc($ah['complaint']) ?></small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
