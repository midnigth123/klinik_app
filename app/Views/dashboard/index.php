<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$hour = (int) date('H');
$greeting = $hour < 11 ? 'Selamat Pagi' : ($hour < 15 ? 'Selamat Siang' : ($hour < 18 ? 'Selamat Sore' : 'Selamat Malam'));
?>

<!-- Clinical Overview Hero -->
<div class="kl-hero-banner mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <span class="badge badge-teal mb-2">
                <i class="bi bi-calendar3 me-1"></i><?= format_tgl_indo(date('Y-m-d')) ?> &bull; Cabang <?= esc($activeBranch['code'] ?? 'PUSAT') ?>
            </span>
            <h4 class="fw-bold mb-1 text-dark" style="letter-spacing:-0.02em;">
                <?= $greeting ?>, <?= esc($currentUser['full_name'] ?? 'Staf Klinik') ?>
            </h4>
            <p class="text-muted small mb-0">
                Pantau kunjungan pasien, antrian poliklinik<?= $isIgd ? ' &amp; IGD' : '' ?>, status E-Resep farmasi, dan transaksi kasir secara real-time.
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2 position-relative" style="z-index:1;">
            <?php if (can_menu('registrasi')): ?>
                <a href="<?= base_url('antrian?type=rawat_jalan&register=1') ?>" class="btn btn-teal">
                    <i class="bi bi-person-plus me-1"></i>Registrasi Pasien
                </a>
            <?php endif; ?>
            <?php if (can_menu('display_tv')): ?>
                <a href="<?= base_url('antrian/display') ?>" target="_blank" class="btn btn-outline-teal">
                    <i class="bi bi-tv me-1"></i>Display Antrian TV
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="kl-kpi-card">
            <div>
                <div class="text-muted small fw-semibold mb-1">Kunjungan Hari Ini</div>
                <div class="fs-2 fw-bold tabular-nums text-dark lh-1 mb-2"><?= (int) $totalVisitsToday ?></div>
                <div class="small text-muted">
                    <span class="text-teal fw-semibold">Umum: <?= (int) $rjUmumCount ?></span> &bull;
                    <span class="text-primary fw-semibold">BPJS: <?= (int) $rjBpjsCount ?></span>
                    <?php if ($isIgd): ?>
                        &bull; <span class="text-rose fw-semibold">IGD: <?= (int) $igdCount ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <span class="kl-kpi-icon bg-teal-soft text-teal border border-teal-subtle"><i class="bi bi-people-fill"></i></span>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="kl-kpi-card">
            <div>
                <div class="text-muted small fw-semibold mb-1">Antrian Poli Aktif</div>
                <div class="fs-2 fw-bold tabular-nums text-amber lh-1 mb-2"><?= (int) $activeQueueCount ?></div>
                <div class="small text-muted">Menunggu / Dipanggil / Diperiksa</div>
            </div>
            <span class="kl-kpi-icon bg-amber-soft text-amber border border-warning-subtle"><i class="bi bi-hourglass-split"></i></span>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="kl-kpi-card">
            <div>
                <div class="text-muted small fw-semibold mb-1">Farmasi &amp; Laboratorium</div>
                <div class="fs-2 fw-bold tabular-nums text-primary lh-1 mb-2"><?= (int) $pendingPrescriptions ?> <span class="fs-6 text-muted fw-semibold">Resep</span></div>
                <div class="small text-muted">Order Lab aktif: <strong class="text-dark"><?= (int) $pendingLabs ?></strong></div>
            </div>
            <span class="kl-kpi-icon bg-primary-subtle text-primary border border-primary-subtle"><i class="bi bi-capsule"></i></span>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="kl-kpi-card">
            <div>
                <div class="text-muted small fw-semibold mb-1">Pendapatan Kasir Hari Ini</div>
                <div class="fs-4 fw-bold tabular-nums text-emerald lh-sm mb-2"><?= format_rupiah($todayRevenue) ?></div>
                <div class="small text-muted">Belum lunas: <strong class="text-rose"><?= (int) $unpaidCount ?></strong> tagihan</div>
            </div>
            <span class="kl-kpi-icon bg-emerald-soft text-emerald border border-success-subtle"><i class="bi bi-wallet2"></i></span>
        </div>
    </div>
</div>

<!-- Quick Shortcuts -->
<div class="kl-card mb-4">
    <div class="kl-card-body py-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="fw-bold text-dark small d-flex align-items-center gap-2">
                <span class="rounded-3 bg-amber-soft text-amber d-inline-flex align-items-center justify-content-center" style="width:32px;height:32px;">
                    <i class="bi bi-lightning-charge-fill"></i>
                </span>
                <div>
                    <div class="fw-bold text-dark">Akses Cepat Alur Pelayanan</div>
                    <small class="text-muted fw-normal" style="font-size:0.74rem;">Tekan <kbd class="kl-kbd">Ctrl K</kbd> kapan saja untuk lompat ke menu</small>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <?php if (can_menu('registrasi')): ?>
                    <a href="<?= base_url('antrian?type=rawat_jalan&register=1') ?>" class="kl-shortcut-pill"><span class="badge rounded-pill bg-teal-soft text-teal">1</span><i class="bi bi-person-plus text-teal"></i>Registrasi</a>
                <?php endif; ?>
                <?php if (can_any_menu(['antrian_rj', 'antrian_igd'])): ?>
                    <a href="<?= base_url('antrian') ?>" class="kl-shortcut-pill"><span class="badge rounded-pill bg-amber-soft text-amber">2</span><i class="bi bi-megaphone text-amber"></i>Antrian Poli</a>
                <?php endif; ?>
                <?php if (can_any_menu(['rme_rj', 'rme_igd'])): ?>
                    <a href="<?= base_url('rme') ?>" class="kl-shortcut-pill"><span class="badge rounded-pill bg-primary-subtle text-primary">3</span><i class="bi bi-clipboard2-pulse text-primary"></i>Workspace RME</a>
                <?php endif; ?>
                <?php if (can_menu('farmasi_resep')): ?>
                    <a href="<?= base_url('farmasi') ?>" class="kl-shortcut-pill"><span class="badge rounded-pill bg-emerald-soft text-emerald">4</span><i class="bi bi-capsule text-emerald"></i>Farmasi FEFO</a>
                <?php endif; ?>
                <?php if (can_menu('kasir')): ?>
                    <a href="<?= base_url('kasir') ?>" class="kl-shortcut-pill"><span class="badge rounded-pill bg-light text-dark border">5</span><i class="bi bi-cash-coin text-dark"></i>Kasir &amp; Kwitansi</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- Antrian Aktif Hari Ini -->
    <div class="col-lg-8">
        <div class="kl-card h-100">
            <div class="kl-card-header">
                <h6 class="mb-0 fw-bold"><i class="bi bi-list-ol text-teal me-2"></i>Antrian Aktif Hari Ini</h6>
                <a href="<?= base_url('antrian') ?>" class="btn btn-light btn-sm border">Lihat Semua</a>
            </div>
            <div class="kl-card-body p-0">
                <?php if ($activeQueues === []): ?>
                    <div class="kl-empty-state">
                        <i class="bi bi-calendar2-check"></i>
                        <div class="fw-semibold">Belum ada antrian aktif saat ini</div>
                        <small>Gunakan menu Registrasi Pasien untuk mendaftarkan kunjungan baru.</small>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th class="ps-3">No. Antrian</th>
                                    <th>Pasien</th>
                                    <th>Poli &amp; Dokter</th>
                                    <th>Penjamin</th>
                                    <th>Status</th>
                                    <th class="text-end pe-3">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($activeQueues as $q): ?>
                                    <tr>
                                        <td class="ps-3">
                                            <span class="badge badge-teal fs-6 tabular-nums"><?= esc($q['queue_number']) ?></span>
                                            <?php if ($q['visit_type'] === 'igd'): ?>
                                                <div class="mt-1"><?= triage_badge($q['triage_level']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="fw-semibold">
                                                <?= esc($q['patient_name']) ?>
                                                <?php if ((int) $q['has_allergy'] === 1): ?>
                                                    <span class="badge badge-rose ms-1" title="Pasien memiliki riwayat alergi"><i class="bi bi-exclamation-triangle-fill"></i> Alergi</span>
                                                <?php endif; ?>
                                            </div>
                                            <small class="text-muted tabular-nums"><?= esc($q['no_rm']) ?></small>
                                        </td>
                                        <td>
                                            <div class="fw-medium"><?= esc($q['poly_name']) ?></div>
                                            <small class="text-muted"><?= esc($q['doctor_name']) ?></small>
                                        </td>
                                        <td>
                                            <span class="badge <?= $q['guarantor_type'] === 'bpjs' ? 'badge-teal' : 'bg-light text-dark border' ?>">
                                                <?= strtoupper(esc($q['guarantor_type'])) ?>
                                            </span>
                                        </td>
                                        <td><?= queue_status_badge($q['queue_status']) ?></td>
                                        <td class="text-end pe-3">
                                            <?php if (can_menu(($q['visit_type'] ?? 'rawat_jalan') === 'igd' ? 'rme_igd' : 'rme_rj')): ?>
                                                <a href="<?= base_url('rme/visit/' . (int) $q['id']) ?>" class="btn btn-teal btn-sm">
                                                    <i class="bi bi-clipboard2-pulse me-1"></i>Buka RME
                                                </a>
                                            <?php elseif (can_any_menu(['antrian_rj', 'antrian_igd'])): ?>
                                                <a href="<?= base_url('antrian') ?>" class="btn btn-light btn-sm border">Detail</a>
                                            <?php endif; ?>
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

    <!-- Peringatan Stok Obat Minimum -->
    <div class="col-lg-4">
        <div class="kl-card h-100">
            <div class="kl-card-header">
                <h6 class="mb-0 fw-bold"><i class="bi bi-exclamation-circle text-amber me-2"></i>Stok Obat Menipis</h6>
                <?php if (can_menu('farmasi_obat')): ?>
                    <a href="<?= base_url('master/obat') ?>" class="btn btn-light btn-sm border">Kelola Obat</a>
                <?php endif; ?>
            </div>
            <div class="kl-card-body">
                <?php if ($lowStocks === []): ?>
                    <div class="kl-empty-state py-4">
                        <i class="bi bi-check-circle text-emerald"></i>
                        <div class="fw-semibold">Semua stok obat aman</div>
                        <small>Tidak ada obat di bawah batas stok minimum.</small>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($lowStocks as $ls): ?>
                            <div class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-semibold small"><?= esc($ls['name']) ?></div>
                                    <small class="text-muted">Min: <?= (int) $ls['min_stock'] ?> <?= esc($ls['unit']) ?></small>
                                </div>
                                <span class="badge badge-rose tabular-nums"><?= (int) $ls['total_stock'] ?> <?= esc($ls['unit']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Grafik Analitik Kunjungan 7 Hari -->
<div class="row g-3 mt-1">
    <div class="col-lg-8">
        <div class="kl-card">
            <div class="kl-card-header">
                <h6 class="mb-0 fw-bold"><i class="bi bi-graph-up-arrow text-teal me-2"></i>Tren Kunjungan 7 Hari Terakhir</h6>
                <span class="badge badge-teal">Live Analytics</span>
            </div>
            <div class="kl-card-body">
                <div style="height:240px;">
                    <canvas id="chartVisits7Days"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="kl-card h-100">
            <div class="kl-card-header">
                <h6 class="mb-0 fw-bold"><i class="bi bi-pie-chart-fill text-teal me-2"></i>Komposisi Kunjungan Hari Ini</h6>
            </div>
            <div class="kl-card-body d-flex align-items-center justify-content-center">
                <div style="height:220px;width:100%;">
                    <canvas id="chartGuarantorToday"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
$(function () {
    const ctxTrend = document.getElementById('chartVisits7Days');
    if (ctxTrend) {
        new Chart(ctxTrend, {
            type: 'line',
            data: {
                labels: <?= json_encode($trendLabels ?? []) ?>,
                datasets: [{
                    label: 'Jumlah Kunjungan',
                    data: <?= json_encode($trendValues ?? []) ?>,
                    borderColor: '#0d9488',
                    backgroundColor: 'rgba(13, 148, 136, 0.12)',
                    borderWidth: 2.5,
                    tension: 0.35,
                    fill: true,
                    pointBackgroundColor: '#0f766e',
                    pointRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 } },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    const ctxPie = document.getElementById('chartGuarantorToday');
    if (ctxPie) {
        new Chart(ctxPie, {
            type: 'doughnut',
            data: {
                labels: ['RJ Umum', 'RJ BPJS'<?= $isIgd ? ", 'IGD'" : '' ?>],
                datasets: [{
                    data: [<?= (int) $rjUmumCount ?>, <?= (int) $rjBpjsCount ?><?= $isIgd ? ', ' . (int) $igdCount : '' ?>],
                    backgroundColor: ['#0d9488', '#38bdf8'<?= $isIgd ? ", '#fb7185'" : '' ?>],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '66%',
                plugins: { legend: { position: 'bottom' } }
            }
        });
    }
});
</script>
<?= $this->endSection() ?>
