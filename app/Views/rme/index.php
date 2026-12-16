<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="kl-card mb-3">
    <div class="kl-card-body py-3">
        <form method="get" action="<?= base_url('rme') ?>" class="row g-2 align-items-end">
            <input type="hidden" name="type" value="<?= esc($visitType) ?>">
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Tanggal Kunjungan</label>
                <input type="date" name="date" class="form-control form-control-sm" value="<?= esc($filterDate) ?>">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-teal btn-sm"><i class="bi bi-search me-1"></i>Tampilkan</button>
            </div>
        </form>
    </div>
</div>

<div class="kl-card">
    <div class="kl-card-header">
        <h6 class="mb-0 fw-bold">
            <i class="bi <?= $visitType === 'igd' ? 'bi-heart-pulse-fill text-rose' : 'bi-clipboard2-pulse text-teal' ?> me-2"></i>
            <?= $visitType === 'igd' ? 'Daftar Pasien Pemeriksaan RME IGD' : 'Daftar Pasien Pemeriksaan RME Rawat Jalan' ?> (<?= format_tgl_indo($filterDate) ?>)
        </h6>
    </div>
    <div class="kl-card-body">
        <?php if ($visits === []): ?>
            <div class="kl-empty-state">
                <i class="bi bi-clipboard2"></i>
                <div class="fw-semibold">Belum ada pasien untuk diperiksa pada tanggal ini</div>
                <small>Pasien yang didaftarkan melalui Registrasi akan tampil di sini.</small>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle js-datatable">
                    <thead>
                        <tr>
                            <th>Antrian</th>
                            <th>No. MR (Buka RME)</th>
                            <th>Pasien</th>
                            <th>Poli / Spesialis &amp; Dokter</th>
                            <th>Status Antrian</th>
                            <th>Kelengkapan RME</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($visits as $v): ?>
                            <tr>
                                <td>
                                    <span class="fw-bold fs-5 tabular-nums text-teal"><?= esc($v['queue_number']) ?></span>
                                    <div class="small text-muted tabular-nums"><?= esc($v['no_registrasi']) ?></div>
                                </td>
                                <td>
                                    <a href="<?= base_url('rme/visit/' . (int) $v['id']) ?>"
                                       class="btn btn-outline-teal btn-sm fw-bold tabular-nums"
                                       title="Klik untuk membuka Workspace RME pasien">
                                        <i class="bi bi-clipboard2-pulse me-1"></i><?= esc($v['no_rm']) ?>
                                    </a>
                                </td>
                                <td>
                                    <div class="fw-semibold">
                                        <?= esc($v['patient_name']) ?>
                                        <?php if ((int) $v['has_allergy'] === 1): ?>
                                            <span class="badge badge-rose ms-1"><i class="bi bi-exclamation-triangle-fill"></i> Alergi</span>
                                        <?php endif; ?>
                                    </div>
                                    <small class="text-muted"><?= $v['gender'] === 'L' ? 'Laki-laki' : 'Perempuan' ?> &bull; <?= esc(hitung_umur($v['birth_date'])) ?></small>
                                </td>
                                <td>
                                    <div class="fw-medium"><?= esc($v['poly_name']) ?></div>
                                    <small class="text-muted"><?= esc($v['doctor_name']) ?></small>
                                </td>
                                <td><?= queue_status_badge($v['queue_status']) ?></td>
                                <td class="small">
                                    <?php if ($v['assessment_status'] === 'final'): ?>
                                        <span class="badge badge-emerald">Assessment Final</span>
                                    <?php elseif ($v['assessment_status'] === 'draft'): ?>
                                        <span class="badge badge-amber">Assessment Draft</span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-muted border">Belum Assessment</span>
                                    <?php endif; ?>
                                    <span class="badge badge-teal ms-1 tabular-nums"><?= (int) $v['cppt_count'] ?> CPPT</span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
