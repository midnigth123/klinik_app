<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="kl-card mb-3 no-print">
    <div class="kl-card-body py-3">
        <form method="get" action="<?= base_url('laporan') ?>" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Dari Tanggal</label>
                <input type="date" name="date_from" class="form-control form-control-sm" value="<?= esc($dateFrom) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
                <input type="date" name="date_to" class="form-control form-control-sm" value="<?= esc($dateTo) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Poliklinik</label>
                <select name="polyclinic_id" class="form-select form-select-sm">
                    <option value="0">Semua Poliklinik</option>
                    <?php foreach ($polis as $pol): ?>
                        <option value="<?= (int) $pol['id'] ?>" <?= (int) $filterPolyId === (int) $pol['id'] ? 'selected' : '' ?>>
                            <?= esc($pol['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2 justify-content-md-end">
                <button type="submit" class="btn btn-teal btn-sm"><i class="bi bi-funnel me-1"></i>Terapkan</button>
                <a href="<?= base_url('laporan/export?' . http_build_query(['date_from' => $dateFrom, 'date_to' => $dateTo, 'polyclinic_id' => $filterPolyId])) ?>" class="btn btn-outline-teal btn-sm">
                    <i class="bi bi-file-earmark-excel me-1"></i>Excel
                </a>
                <button type="button" onclick="window.print()" class="btn btn-light btn-sm border">
                    <i class="bi bi-printer"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- KPI Summary Cards -->
<div class="row g-3 mb-3">
    <div class="col-md-3 col-6">
        <div class="kl-stat-card">
            <div class="kl-stat-icon bg-teal-soft text-teal"><i class="bi bi-people-fill"></i></div>
            <div>
                <div class="kl-stat-label">Total Kunjungan</div>
                <div class="kl-stat-value tabular-nums"><?= (int) $visitSummary['total'] ?></div>
                <div class="small text-muted">RJ Umum <?= (int) $visitSummary['rj_umum'] ?> &bull; BPJS <?= (int) $visitSummary['rj_bpjs'] ?> &bull; IGD <?= (int) $visitSummary['igd'] ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="kl-stat-card">
            <div class="kl-stat-icon bg-emerald-soft text-emerald"><i class="bi bi-cash-coin"></i></div>
            <div>
                <div class="kl-stat-label">Pendapatan Lunas (Pasien)</div>
                <div class="kl-stat-value tabular-nums fs-5 text-emerald"><?= format_rupiah($revSummary['paid_patient']) ?></div>
                <div class="small text-muted tabular-nums">Bruto: <?= format_rupiah($revSummary['bruto']) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="kl-stat-card">
            <div class="kl-stat-icon bg-amber-soft text-amber"><i class="bi bi-shield-check"></i></div>
            <div>
                <div class="kl-stat-label">Ditanggung BPJS / Piutang</div>
                <div class="kl-stat-value tabular-nums fs-5 text-teal"><?= format_rupiah($revSummary['bpjs']) ?></div>
                <div class="small text-rose tabular-nums">Belum Bayar: <?= format_rupiah($revSummary['unpaid']) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="kl-stat-card">
            <div class="kl-stat-icon bg-primary-subtle text-primary"><i class="bi bi-box-seam"></i></div>
            <div>
                <div class="kl-stat-label">Nilai Aset Stok Farmasi</div>
                <div class="kl-stat-value tabular-nums fs-5"><?= format_rupiah($stockAssetRow['total_asset_value'] ?? 0) ?></div>
                <div class="small text-muted tabular-nums"><?= number_format((int) ($stockAssetRow['total_units'] ?? 0), 0, ',', '.') ?> unit batch aktif</div>
            </div>
        </div>
    </div>
</div>

<!-- Tabs Laporan -->
<ul class="nav nav-tabs mb-3 no-print" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#repKunjungan" type="button">Kunjungan &amp; Poli</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#repIcd" type="button">10 Besar Penyakit (ICD-10)</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#repKeuangan" type="button">Pendapatan &amp; Jasa</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#repFarmasi" type="button">Pemakaian Obat</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#repLab" type="button">Laboratorium</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#repJasaDokter" type="button"><i class="bi bi-person-badge me-1 text-teal"></i>Jasa Medis Dokter</button></li>
</ul>

<div class="tab-content">
    <!-- TAB 1: KUNJUNGAN -->
    <div class="tab-pane fade show active" id="repKunjungan">
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <div class="kl-card h-100">
                    <div class="kl-card-header"><h6 class="mb-0 fw-bold">Rekap per Poliklinik</h6></div>
                    <div class="kl-card-body p-0">
                        <table class="table table-sm mb-0 small">
                            <tbody>
                                <?php if ($visitByPoly === []): ?>
                                    <tr><td class="text-center text-muted py-3">Tidak ada data</td></tr>
                                <?php else: foreach ($visitByPoly as $poly => $cnt): ?>
                                    <tr><td class="ps-3 fw-semibold"><?= esc($poly) ?></td><td class="text-end pe-3 fw-bold tabular-nums"><?= (int) $cnt ?></td></tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="kl-card h-100">
                    <div class="kl-card-header"><h6 class="mb-0 fw-bold">Rekap per Dokter</h6></div>
                    <div class="kl-card-body p-0">
                        <table class="table table-sm mb-0 small">
                            <tbody>
                                <?php if ($visitByDoctor === []): ?>
                                    <tr><td class="text-center text-muted py-3">Tidak ada data</td></tr>
                                <?php else: foreach ($visitByDoctor as $doc => $cnt): ?>
                                    <tr><td class="ps-3 fw-semibold"><?= esc($doc) ?></td><td class="text-end pe-3 fw-bold tabular-nums"><?= (int) $cnt ?></td></tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="kl-card">
            <div class="kl-card-header"><h6 class="mb-0 fw-bold">Detail Kunjungan (<?= count($visits) ?>)</h6></div>
            <div class="kl-card-body">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle js-datatable">
                        <thead><tr><th>No. Reg</th><th>Tanggal</th><th>Pasien</th><th>Poli / Dokter</th><th>Jenis / Penjamin</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php foreach ($visits as $v): ?>
                                <tr>
                                    <td class="tabular-nums fw-bold text-teal small"><?= esc($v['no_registrasi']) ?></td>
                                    <td class="tabular-nums small"><?= format_tgl_indo($v['visit_datetime'], true) ?></td>
                                    <td class="small"><strong><?= esc($v['patient_name']) ?></strong><br><span class="text-muted"><?= esc($v['no_rm']) ?></span></td>
                                    <td class="small"><?= esc($v['poly_name']) ?><br><span class="text-muted"><?= esc($v['doctor_name']) ?></span></td>
                                    <td class="small"><?= strtoupper(esc($v['visit_type'])) ?> &bull; <?= strtoupper(esc($v['guarantor_type'])) ?></td>
                                    <td><?= queue_status_badge($v['queue_status']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 2: 10 BESAR PENYAKIT -->
    <div class="tab-pane fade" id="repIcd">
        <div class="kl-card">
            <div class="kl-card-header"><h6 class="mb-0 fw-bold">10 Besar Diagnosa Penyakit (ICD-10)</h6></div>
            <div class="kl-card-body p-0">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th class="ps-3">#</th><th>Kode ICD-10</th><th>Nama Diagnosa</th><th class="text-end pe-3">Jumlah Kasus</th></tr></thead>
                    <tbody>
                        <?php if ($topIcd10 === []): ?>
                            <tr><td colspan="4" class="text-center text-muted py-4">Belum ada diagnosa CPPT pada periode ini.</td></tr>
                        <?php else: foreach ($topIcd10 as $idx => $ic): ?>
                            <tr>
                                <td class="ps-3 tabular-nums"><?= $idx + 1 ?></td>
                                <td class="fw-bold text-teal tabular-nums"><?= esc($ic['code']) ?></td>
                                <td><?= esc($ic['name']) ?></td>
                                <td class="text-end pe-3 fw-bold tabular-nums"><?= (int) $ic['total'] ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 3: PENDAPATAN & JASA -->
    <div class="tab-pane fade" id="repKeuangan">
        <div class="row g-3">
            <div class="col-md-6">
                <div class="kl-card h-100">
                    <div class="kl-card-header"><h6 class="mb-0 fw-bold">Pendapatan per Kategori Layanan</h6></div>
                    <div class="kl-card-body p-0">
                        <table class="table table-sm mb-0 small">
                            <thead><tr><th class="ps-3">Kategori</th><th class="text-center">Qty</th><th class="text-end pe-3">Total Nilai</th></tr></thead>
                            <tbody>
                                <?php if ($revByCategory === []): ?>
                                    <tr><td colspan="3" class="text-center text-muted py-3">Belum ada tagihan lunas/klaim.</td></tr>
                                <?php else: foreach ($revByCategory as $rc): ?>
                                    <tr>
                                        <td class="ps-3 text-uppercase fw-semibold"><?= esc($rc['item_type']) ?></td>
                                        <td class="text-center tabular-nums"><?= (int) $rc['total_qty'] ?></td>
                                        <td class="text-end pe-3 tabular-nums fw-bold"><?= format_rupiah($rc['total_amount']) ?></td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="kl-card h-100">
                    <div class="kl-card-header"><h6 class="mb-0 fw-bold">Penerimaan Lunas per Metode Bayar</h6></div>
                    <div class="kl-card-body p-0">
                        <table class="table table-sm mb-0 small">
                            <thead><tr><th class="ps-3">Metode Pembayaran</th><th class="text-end pe-3">Total Diterima</th></tr></thead>
                            <tbody>
                                <?php if ($revByMethod === []): ?>
                                    <tr><td colspan="2" class="text-center text-muted py-3">Belum ada transaksi lunas.</td></tr>
                                <?php else: foreach ($revByMethod as $m => $val): ?>
                                    <tr><td class="ps-3 fw-semibold"><?= esc($m) ?></td><td class="text-end pe-3 tabular-nums fw-bold text-emerald"><?= format_rupiah($val) ?></td></tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 4: PEMAKAIAN OBAT -->
    <div class="tab-pane fade" id="repFarmasi">
        <div class="kl-card">
            <div class="kl-card-header"><h6 class="mb-0 fw-bold">15 Obat Terbanyak Diresepkan (Periode Filter)</h6></div>
            <div class="kl-card-body p-0">
                <table class="table table-hover align-middle mb-0 small">
                    <thead><tr><th class="ps-3">Nama Obat / Racikan</th><th class="text-end">Total Qty</th><th class="text-end pe-3">Nilai Penjualan</th></tr></thead>
                    <tbody>
                        <?php if ($topMedicines === []): ?>
                            <tr><td colspan="3" class="text-center text-muted py-4">Belum ada pemakaian obat pada periode ini.</td></tr>
                        <?php else: foreach ($topMedicines as $tm): ?>
                            <tr>
                                <td class="ps-3 fw-semibold"><?= esc($tm['item_name']) ?></td>
                                <td class="text-end tabular-nums fw-bold"><?= (int) $tm['total_qty'] ?> <?= esc($tm['unit']) ?></td>
                                <td class="text-end pe-3 tabular-nums"><?= format_rupiah($tm['total_sales']) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 5: LABORATORIUM -->
    <div class="tab-pane fade" id="repLab">
        <div class="kl-card">
            <div class="kl-card-header"><h6 class="mb-0 fw-bold">Rekap Pemeriksaan Laboratorium</h6></div>
            <div class="kl-card-body p-0">
                <table class="table table-hover align-middle mb-0 small">
                    <thead><tr><th class="ps-3">Kode</th><th>Pemeriksaan Lab</th><th class="text-center">Jumlah Order</th><th class="text-center pe-3">Hasil Abnormal (H/L/Kritis)</th></tr></thead>
                    <tbody>
                        <?php if ($labSummary === []): ?>
                            <tr><td colspan="4" class="text-center text-muted py-4">Belum ada pemeriksaan laboratorium pada periode ini.</td></tr>
                        <?php else: foreach ($labSummary as $ls): ?>
                            <tr>
                                <td class="ps-3 fw-bold text-teal"><?= esc($ls['test_code']) ?></td>
                                <td class="fw-semibold"><?= esc($ls['test_name']) ?></td>
                                <td class="text-center tabular-nums fw-bold"><?= (int) $ls['total_tests'] ?></td>
                                <td class="text-center pe-3 tabular-nums"><span class="badge <?= (int) $ls['abnormal_count'] > 0 ? 'badge-rose' : 'badge-emerald' ?>"><?= (int) $ls['abnormal_count'] ?></span></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 6: JASA MEDIS DOKTER -->
    <div class="tab-pane fade" id="repJasaDokter">
        <div class="kl-card">
            <div class="kl-card-header">
                <h6 class="mb-0 fw-bold"><i class="bi bi-person-badge text-teal me-2"></i>Rekap Jasa Medis Dokter (Tagihan Lunas / Klaim BPJS)</h6>
                <span class="badge badge-teal">Konsultasi &amp; Tindakan</span>
            </div>
            <div class="kl-card-body p-0">
                <table class="table table-hover align-middle mb-0 small">
                    <thead>
                        <tr>
                            <th class="ps-3">Dokter</th>
                            <th>Poliklinik</th>
                            <th class="text-center">Kunjungan</th>
                            <th class="text-end">Total Konsultasi</th>
                            <th class="text-end">Total Tindakan</th>
                            <th class="text-end pe-3">Total Jasa Bruto</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($docFeeRows)): ?>
                            <tr><td colspan="6" class="text-center text-muted py-4">Belum ada transaksi jasa medis dokter yang lunas pada periode ini.</td></tr>
                        <?php else: foreach ($docFeeRows as $df): ?>
                            <?php $grand = (float) $df['total_konsul'] + (float) $df['total_tindakan']; ?>
                            <tr>
                                <td class="ps-3 fw-semibold"><?= esc($df['doctor_name']) ?></td>
                                <td><?= esc($df['poly_name']) ?></td>
                                <td class="text-center tabular-nums fw-bold"><?= (int) $df['total_visits'] ?></td>
                                <td class="text-end tabular-nums"><?= format_rupiah($df['total_konsul']) ?></td>
                                <td class="text-end tabular-nums"><?= format_rupiah($df['total_tindakan']) ?></td>
                                <td class="text-end pe-3 tabular-nums fw-bold text-emerald"><?= format_rupiah($grand) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
