<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$hasClockedIn  = ! empty($todayAttendance['clock_in']);
$hasClockedOut = ! empty($todayAttendance['clock_out']);
$gpsEnabled    = (int) ($gpsSetting['gps_enabled'] ?? 0) === 1;
$gpsRadiusM    = (int) ($gpsSetting['gps_radius_m'] ?? 100);
?>

<!-- Top Bar: Absensi Hari Ini + Filter Periode -->
<div class="row g-3 mb-3">
    <div class="col-lg-8">
        <div class="kl-card h-100">
            <div class="kl-card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="badge badge-teal"><i class="bi bi-fingerprint me-1"></i>Absensi Hari Ini &bull; <?= format_tgl_indo(date('Y-m-d')) ?></span>
                        <?php if ($gpsEnabled): ?>
                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle"><i class="bi bi-geo-alt-fill me-1"></i>GPS Aktif (Radius <?= $gpsRadiusM ?>m)</span>
                        <?php endif; ?>
                        <?php if ($hasClockedIn && ! $hasClockedOut): ?>
                            <span class="badge badge-emerald">Sudah Masuk: <?= substr($todayAttendance['clock_in'], 0, 5) ?> WIB</span>
                        <?php elseif ($hasClockedOut): ?>
                            <span class="badge bg-light text-dark border">Masuk <?= substr($todayAttendance['clock_in'], 0, 5) ?> &bull; Pulang <?= substr($todayAttendance['clock_out'], 0, 5) ?> WIB</span>
                        <?php else: ?>
                            <span class="badge badge-amber">Belum Absen Masuk</span>
                        <?php endif; ?>
                    </div>
                    <div class="small text-muted">
                        Halo <strong><?= esc(session()->get('full_name')) ?></strong>, silakan catat jam kehadiran harian Anda di sini.
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    <?php if (! $hasClockedIn): ?>
                        <form action="<?= base_url('hr/clock-in') ?>" method="post" id="formClockIn" class="d-flex flex-wrap gap-2 align-items-center">
                            <?= csrf_field() ?>
                            <input type="hidden" name="gps_lat" class="js-gps-lat">
                            <input type="hidden" name="gps_lng" class="js-gps-lng">
                            <select name="shift_master_id" class="form-select form-select-sm" style="width:auto;">
                                <?php foreach ($shiftMasters as $sm): ?>
                                    <option value="<?= (int) $sm['id'] ?>">
                                        <?= esc($sm['name']) ?> (<?= substr($sm['start_time'], 0, 5) ?>-<?= substr($sm['end_time'], 0, 5) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-teal btn-sm" id="btnClockInSubmit">
                                <i class="bi bi-box-arrow-in-right me-1"></i>Absen Masuk
                            </button>
                        </form>
                    <?php elseif (! $hasClockedOut): ?>
                        <form action="<?= base_url('hr/clock-out') ?>" method="post" id="formClockOut" class="d-flex flex-wrap gap-2 align-items-center">
                            <?= csrf_field() ?>
                            <input type="hidden" name="gps_lat" class="js-gps-lat">
                            <input type="hidden" name="gps_lng" class="js-gps-lng">
                            <div class="input-group input-group-sm" style="width:165px;">
                                <span class="input-group-text">Lembur</span>
                                <input type="number" step="0.5" min="0" name="overtime_hours" class="form-control tabular-nums" value="0" title="Jam lembur">
                                <span class="input-group-text">jam</span>
                            </div>
                            <button type="submit" class="btn btn-outline-danger btn-sm" id="btnClockOutSubmit">
                                <i class="bi bi-box-arrow-right me-1"></i>Absen Pulang
                            </button>
                        </form>
                    <?php else: ?>
                        <span class="badge bg-success-subtle text-success border border-success-subtle py-2 px-3">
                            <i class="bi bi-check2-all me-1"></i>Absensi Hari Ini Selesai
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="kl-card h-100">
            <div class="kl-card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <div class="small text-muted fw-semibold">Periode Bulan</div>
                    <form method="get" action="<?= base_url('hr') ?>" class="d-flex gap-2 mt-1">
                        <input type="month" name="period" class="form-control form-control-sm tabular-nums" value="<?= esc($period) ?>">
                        <button type="submit" class="btn btn-light btn-sm border">Tampilkan</button>
                    </form>
                </div>
                <?php if ($isHrManager): ?>
                    <div class="text-end">
                        <div class="small text-muted">Total Gaji <?= esc($period) ?></div>
                        <div class="fw-bold text-teal tabular-nums fs-6"><?= format_rupiah($totalPayrollNet) ?></div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Tabs -->
<ul class="nav kl-rme-tabs mb-3" id="hrTabs" role="tablist">
    <li class="nav-item">
        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabAbsensi" type="button">
            <i class="bi bi-calendar-check me-1"></i>1. Rekap Absensi
            <span class="badge badge-teal ms-1 tabular-nums"><?= count($attendances) ?></span>
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabPayroll" type="button">
            <i class="bi bi-cash-stack me-1"></i>2. Penggajian &amp; Slip Gaji
            <span class="badge badge-emerald ms-1 tabular-nums"><?= count($payrolls) ?></span>
        </button>
    </li>
    <?php if ($isHrManager): ?>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabMasterGaji" type="button">
                <i class="bi bi-sliders me-1"></i>3. Master Komponen Gaji
                <span class="badge badge-amber ms-1 tabular-nums"><?= count($profiles) ?></span>
            </button>
        </li>
    <?php endif; ?>
</ul>

<div class="tab-content">
    <!-- TAB 1: REKAP ABSENSI -->
    <div class="tab-pane fade show active" id="tabAbsensi">
        <div class="row g-3">
            <?php if ($isHrManager): ?>
                <div class="col-lg-4">
                    <div class="kl-card">
                        <div class="kl-card-header"><h6 class="mb-0 fw-bold">Input / Koreksi Absensi Staf</h6></div>
                        <div class="kl-card-body">
                            <form action="<?= base_url('hr/attendance/save') ?>" method="post">
                                <?= csrf_field() ?>
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">Karyawan</label>
                                    <select name="user_id" class="form-select form-select-sm" required>
                                        <?php foreach ($profiles as $pr): ?>
                                            <option value="<?= (int) $pr['user_id'] ?>"><?= esc($pr['full_name']) ?> (<?= strtoupper(esc($pr['role'])) ?>)</option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="row g-2 mb-2">
                                    <div class="col-6">
                                        <label class="form-label small fw-semibold">Tanggal</label>
                                        <input type="date" name="attendance_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small fw-semibold">Status</label>
                                        <select name="status" class="form-select form-select-sm">
                                            <option value="hadir">Hadir</option>
                                            <option value="terlambat">Terlambat</option>
                                            <option value="izin">Izin</option>
                                            <option value="sakit">Sakit</option>
                                            <option value="cuti">Cuti</option>
                                            <option value="alpa">Alpa</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="row g-2 mb-2">
                                    <div class="col-4">
                                        <label class="form-label small fw-semibold">Masuk</label>
                                        <input type="time" name="clock_in" class="form-control form-control-sm" value="08:00">
                                    </div>
                                    <div class="col-4">
                                        <label class="form-label small fw-semibold">Pulang</label>
                                        <input type="time" name="clock_out" class="form-control form-control-sm" value="15:00">
                                    </div>
                                    <div class="col-4">
                                        <label class="form-label small fw-semibold">Lembur (jam)</label>
                                        <input type="number" step="0.5" min="0" name="overtime_hours" class="form-control form-control-sm" value="0">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Catatan</label>
                                    <input type="text" name="notes" class="form-control form-control-sm" placeholder="Opsional...">
                                </div>
                                <button type="submit" class="btn btn-teal btn-sm w-100">Simpan Absensi</button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="<?= $isHrManager ? 'col-lg-8' : 'col-12' ?>">
                <div class="kl-card">
                    <div class="kl-card-header flex-wrap gap-2">
                        <h6 class="mb-0 fw-bold">
                            Daftar Kehadiran <?= ($attScope ?? 'mine') === 'all' ? 'Semua Staf' : 'Saya' ?> (<?= esc($period) ?>)
                        </h6>
                        <?php if ($isHrManager): ?>
                            <div class="btn-group btn-group-sm">
                                <a href="<?= base_url('hr?period=' . urlencode($period) . '&att_scope=mine') ?>"
                                   class="btn <?= ($attScope ?? 'mine') === 'mine' ? 'btn-teal' : 'btn-light border' ?>">
                                    Absensi Saya
                                </a>
                                <a href="<?= base_url('hr?period=' . urlencode($period) . '&att_scope=all') ?>"
                                   class="btn <?= ($attScope ?? 'mine') === 'all' ? 'btn-teal' : 'btn-light border' ?>">
                                    Semua Staf
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="kl-card-body">
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle js-datatable">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Nama Karyawan</th>
                                        <th>Shift</th>
                                        <th>Jam Masuk / Pulang</th>
                                        <th>Lembur</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($attendances as $a): ?>
                                        <?php
                                        $stBadge = match ($a['status']) {
                                            'hadir'     => '<span class="badge badge-emerald">Hadir</span>',
                                            'terlambat' => '<span class="badge badge-amber">Terlambat (' . (int) $a['late_minutes'] . 'm)</span>',
                                            'alpa'      => '<span class="badge badge-rose">Alpa</span>',
                                            default     => '<span class="badge bg-light text-dark border">' . strtoupper(esc($a['status'])) . '</span>',
                                        };
                                        ?>
                                        <tr>
                                            <td class="tabular-nums small"><?= format_tgl_indo($a['attendance_date']) ?></td>
                                            <td>
                                                <div class="fw-semibold small"><?= esc($a['full_name']) ?></div>
                                                <small class="text-muted"><?= strtoupper(esc($a['role'])) ?></small>
                                            </td>
                                            <td class="small"><?= esc($a['shift_name'] ?: '-') ?></td>
                                            <td class="tabular-nums small">
                                                <?= $a['clock_in'] ? substr($a['clock_in'], 0, 5) : '-' ?> &rarr;
                                                <?= $a['clock_out'] ? substr($a['clock_out'], 0, 5) : '-' ?>
                                                <?php if (isset($a['clock_in_distance_m']) && $a['clock_in_distance_m'] !== null): ?>
                                                    <div><span class="badge bg-info-subtle text-info-emphasis border" style="font-size:0.68rem;"><i class="bi bi-geo-alt me-1"></i><?= (int) $a['clock_in_distance_m'] ?> m</span></div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="tabular-nums small"><?= (float) $a['overtime_hours'] > 0 ? (float) $a['overtime_hours'] . ' jam' : '-' ?></td>
                                            <td><?= $stBadge ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 2: PENGGAJIAN & SLIP GAJI -->
    <div class="tab-pane fade" id="tabPayroll">
        <div class="kl-card">
            <div class="kl-card-header flex-wrap gap-2">
                <div>
                    <h6 class="mb-0 fw-bold">Daftar Gaji Karyawan — Periode <?= esc($period) ?></h6>
                    <small class="text-muted">Otomatis menggabungkan Gaji Pokok, Tunjangan, Uang Shift, Lembur, Jasa Medis Dokter, Komisi Asisten &amp; Potongan</small>
                </div>
                <?php if ($isHrManager): ?>
                    <form action="<?= base_url('hr/payroll/generate') ?>" method="post" class="m-0">
                        <?= csrf_field() ?>
                        <input type="hidden" name="period_month" value="<?= esc($period) ?>">
                        <button type="submit" class="btn btn-teal btn-sm">
                            <i class="bi bi-calculator me-1"></i>Hitung / Generate Gaji <?= esc($period) ?>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
            <div class="kl-card-body">
                <?php if ($payrolls === []): ?>
                    <div class="kl-empty-state">
                        <i class="bi bi-cash-stack"></i>
                        <div class="fw-semibold">Belum ada data gaji untuk periode <?= esc($period) ?></div>
                        <?php if ($isHrManager): ?>
                            <p class="small text-muted mb-0">Klik tombol <strong>Hitung / Generate Gaji</strong> di kanan atas untuk menghitung gaji seluruh staf secara otomatis.</p>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle js-datatable">
                            <thead>
                                <tr>
                                    <th>Karyawan</th>
                                    <th>Hadir / Telat / Alpa</th>
                                    <th class="text-end">Pokok + Tunjangan</th>
                                    <th class="text-end">Shift + Lembur</th>
                                    <th class="text-end">Jasa Medis / Komisi</th>
                                    <th class="text-end">Potongan / Kasbon</th>
                                    <th class="text-end">Gaji Bersih</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($payrolls as $p): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold"><?= esc($p['employee_name']) ?></div>
                                            <small class="text-muted"><?= esc($p['role_label']) ?></small>
                                        </td>
                                        <td class="small tabular-nums">
                                            <span class="badge bg-light text-dark border"><?= (int) $p['present_days'] ?>H</span>
                                            <span class="badge bg-warning-subtle text-warning-emphasis border"><?= (int) $p['late_days'] ?>T</span>
                                            <span class="badge bg-danger-subtle text-danger border"><?= (int) $p['absent_days'] ?>A</span>
                                        </td>
                                        <td class="text-end tabular-nums small"><?= format_rupiah((float) $p['base_salary'] + (float) $p['allowance_total']) ?></td>
                                        <td class="text-end tabular-nums small"><?= format_rupiah((float) $p['shift_fee_total'] + (float) $p['overtime_total']) ?></td>
                                        <td class="text-end tabular-nums small text-teal">
                                            <?= format_rupiah((float) $p['medical_fee_total'] + (float) $p['commission_total'] + (float) $p['other_bonus']) ?>
                                        </td>
                                        <td class="text-end tabular-nums small text-rose">
                                            - <?= format_rupiah((float) $p['deduction_total'] + (float) $p['cash_advance']) ?>
                                        </td>
                                        <td class="text-end tabular-nums fw-bold text-dark"><?= format_rupiah($p['net_salary']) ?></td>
                                        <td>
                                            <?= $p['status'] === 'paid'
                                                ? '<span class="badge badge-emerald">Dibayar</span>'
                                                : '<span class="badge badge-amber">Draft</span>' ?>
                                        </td>
                                        <td class="text-end">
                                            <div class="btn-group btn-group-sm">
                                                <?php if ($isHrManager && $p['status'] !== 'paid'): ?>
                                                    <button type="button" class="btn btn-light border js-edit-payroll"
                                                        data-pay='<?= esc(json_encode($p), 'attr') ?>' title="Sesuaikan Bonus / Kasbon">
                                                        <i class="bi bi-pencil-square"></i>
                                                    </button>
                                                    <form action="<?= base_url('hr/payroll/pay/' . (int) $p['id']) ?>" method="post" class="d-inline"
                                                          onsubmit="return confirm('Bayar gaji <?= esc($p['employee_name'], 'js') ?> sebesar <?= esc(format_rupiah($p['net_salary']), 'js') ?>? Otomatis tercatat ke Pengeluaran Operasional.')">
                                                        <?= csrf_field() ?>
                                                        <button type="submit" class="btn btn-teal btn-sm" title="Bayar Gaji">
                                                            <i class="bi bi-check2-circle me-1"></i>Bayar
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                                <a href="<?= base_url('hr/slip/' . (int) $p['id']) ?>" target="_blank" class="btn btn-outline-teal btn-sm" title="Cetak Slip Gaji">
                                                    <i class="bi bi-printer me-1"></i>Slip
                                                </a>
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
    </div>

    <!-- TAB 3: MASTER KOMPONEN GAJI -->
    <?php if ($isHrManager): ?>
        <div class="tab-pane fade" id="tabMasterGaji">
            <div class="kl-card">
                <div class="kl-card-header">
                    <h6 class="mb-0 fw-bold">Pengaturan Komponen Gaji &amp; Fee Per Karyawan</h6>
                </div>
                <div class="kl-card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle js-datatable">
                            <thead>
                                <tr>
                                    <th>Karyawan</th>
                                    <th class="text-end">Gaji Pokok</th>
                                    <th class="text-end">Tunjangan Tetap</th>
                                    <th class="text-end">Uang Duduk/Shift</th>
                                    <th class="text-end">Lembur/Jam</th>
                                    <th class="text-end">Fee Dokter (%)</th>
                                    <th class="text-end">Pot. Telat / Alpa</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($profiles as $pr): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold"><?= esc($pr['full_name']) ?></div>
                                            <small class="text-muted"><?= esc($pr['employee_code']) ?> &bull; <?= strtoupper(esc($pr['role'])) ?></small>
                                        </td>
                                        <td class="text-end tabular-nums"><?= format_rupiah($pr['base_salary']) ?></td>
                                        <td class="text-end tabular-nums"><?= format_rupiah($pr['allowance_fixed']) ?></td>
                                        <td class="text-end tabular-nums"><?= format_rupiah($pr['shift_fee']) ?></td>
                                        <td class="text-end tabular-nums"><?= format_rupiah($pr['overtime_rate']) ?></td>
                                        <td class="text-end tabular-nums fw-semibold text-teal"><?= (float) $pr['doctor_fee_pct'] ?>%</td>
                                        <td class="text-end tabular-nums small text-rose">
                                            <?= format_rupiah($pr['late_penalty']) ?> / <?= format_rupiah($pr['absent_penalty']) ?>
                                        </td>
                                        <td class="text-end">
                                            <button type="button" class="btn btn-light btn-sm border js-edit-profile"
                                                data-profile='<?= esc(json_encode($pr), 'attr') ?>'>
                                                <i class="bi bi-pencil-square me-1"></i>Atur Gaji
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php if ($isHrManager): ?>
<!-- Modal Edit Komponen Gaji -->
<div class="modal fade" id="modalEditProfile" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="<?= base_url('hr/profile/save') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="profile_id" id="hp_id">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Atur Komponen Gaji: <span id="hp_name"></span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Gaji Pokok (Rp)</label>
                        <input type="number" name="base_salary" id="hp_base" class="form-control form-control-sm tabular-nums" min="0" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tunjangan Tetap (Rp)</label>
                        <input type="number" name="allowance_fixed" id="hp_allow" class="form-control form-control-sm tabular-nums" min="0" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Uang Duduk / Shift (Rp/Hadir)</label>
                        <input type="number" name="shift_fee" id="hp_shift" class="form-control form-control-sm tabular-nums" min="0" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tarif Lembur (Rp/Jam)</label>
                        <input type="number" name="overtime_rate" id="hp_ot" class="form-control form-control-sm tabular-nums" min="0" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Jasa Medis Dokter (%)</label>
                        <input type="number" step="0.5" min="0" max="100" name="doctor_fee_pct" id="hp_pct" class="form-control form-control-sm tabular-nums" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Pot. Telat (Rp/Hari)</label>
                        <input type="number" name="late_penalty" id="hp_late" class="form-control form-control-sm tabular-nums" min="0" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Pot. Alpa (Rp/Hari)</label>
                        <input type="number" name="absent_penalty" id="hp_absent" class="form-control form-control-sm tabular-nums" min="0" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Info Rekening Bank (Opsional)</label>
                        <input type="text" name="bank_info" id="hp_bank" class="form-control form-control-sm" placeholder="Contoh: BCA 1234567890">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal">Simpan Komponen</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Bonus / Kasbon Payroll -->
<div class="modal fade" id="modalEditPayroll" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <form id="formEditPayroll" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Penyesuaian Gaji: <span id="ep_name"></span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Bonus Lainnya (Rp)</label>
                    <input type="number" name="other_bonus" id="ep_bonus" class="form-control form-control-sm tabular-nums" min="0" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Potongan Kasbon / Pinjaman (Rp)</label>
                    <input type="number" name="cash_advance" id="ep_kasbon" class="form-control form-control-sm tabular-nums" min="0" required>
                </div>
                <div>
                    <label class="form-label small fw-semibold">Catatan</label>
                    <input type="text" name="notes" id="ep_notes" class="form-control form-control-sm" placeholder="Catatan slip gaji...">
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-teal btn-sm w-100">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(function () {
    const gpsRequired = <?= $gpsEnabled ? 'true' : 'false' ?>;
    $('#formClockIn, #formClockOut').on('submit', function (e) {
        if (!gpsRequired) return true;
        const form = this;
        if ($(form).data('gps-ready')) return true;
        e.preventDefault();

        if (!navigator.geolocation) {
            KlinikUI.toastError('Browser Anda tidak mendukung GPS.');
            return false;
        }
        const $btn = $(form).find('button[type="submit"]');
        const origHtml = $btn.html();
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Cek GPS...');

        navigator.geolocation.getCurrentPosition(
            function (pos) {
                $(form).find('.js-gps-lat').val(pos.coords.latitude.toFixed(7));
                $(form).find('.js-gps-lng').val(pos.coords.longitude.toFixed(7));
                $(form).data('gps-ready', true);
                form.submit();
            },
            function (err) {
                $btn.prop('disabled', false).html(origHtml);
                KlinikUI.toastError('Gagal membaca GPS: ' + err.message);
            },
            { enableHighAccuracy: true, timeout: 10000 }
        );
    });

    if (window.location.hash) {
        const targetBtn = document.querySelector('#hrTabs button[data-bs-target="' + window.location.hash + '"]');
        if (targetBtn) new bootstrap.Tab(targetBtn).show();
    }

    $(document).on('click', '.js-edit-profile', function () {
        const p = $(this).data('profile');
        $('#hp_id').val(p.id);
        $('#hp_name').text(p.full_name);
        $('#hp_base').val(parseInt(p.base_salary || 0, 10));
        $('#hp_allow').val(parseInt(p.allowance_fixed || 0, 10));
        $('#hp_shift').val(parseInt(p.shift_fee || 0, 10));
        $('#hp_ot').val(parseInt(p.overtime_rate || 0, 10));
        $('#hp_pct').val(parseFloat(p.doctor_fee_pct || 0));
        $('#hp_late').val(parseInt(p.late_penalty || 0, 10));
        $('#hp_absent').val(parseInt(p.absent_penalty || 0, 10));
        $('#hp_bank').val(p.bank_info || '');
        new bootstrap.Modal(document.getElementById('modalEditProfile')).show();
    });

    $(document).on('click', '.js-edit-payroll', function () {
        const p = $(this).data('pay');
        $('#formEditPayroll').attr('action', '<?= base_url('hr/payroll/update/') ?>' + p.id);
        $('#ep_name').text(p.employee_name);
        $('#ep_bonus').val(parseInt(p.other_bonus || 0, 10));
        $('#ep_kasbon').val(parseInt(p.cash_advance || 0, 10));
        $('#ep_notes').val(p.notes || '');
        new bootstrap.Modal(document.getElementById('modalEditPayroll')).show();
    });
});
</script>
<?= $this->endSection() ?>
