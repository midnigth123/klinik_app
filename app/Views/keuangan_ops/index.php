<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<!-- Filter Periode -->
<div class="kl-card mb-3">
    <div class="kl-card-body py-3">
        <form method="get" action="<?= base_url('keuangan-operasional') ?>" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold mb-1">Dari Tanggal</label>
                <input type="date" name="date_from" class="form-control form-control-sm" value="<?= esc($dateFrom) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
                <input type="date" name="date_to" class="form-control form-control-sm" value="<?= esc($dateTo) ?>">
            </div>
            <div class="col-md-4 d-flex gap-2 justify-content-md-end">
                <button type="submit" class="btn btn-teal btn-sm"><i class="bi bi-funnel me-1"></i>Terapkan Periode</button>
            </div>
        </form>
    </div>
</div>

<!-- KPI Laba Rugi -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="kl-kpi-card">
            <div>
                <div class="text-muted small fw-semibold mb-1">Pemasukan Kasir (Lunas)</div>
                <div class="fs-4 fw-bold text-emerald tabular-nums"><?= format_rupiah($totalIncome) ?></div>
            </div>
            <span class="kl-kpi-icon bg-emerald-soft text-emerald"><i class="bi bi-arrow-down-left-circle"></i></span>
        </div>
    </div>
    <div class="col-md-4">
        <div class="kl-kpi-card">
            <div>
                <div class="text-muted small fw-semibold mb-1">Pengeluaran &amp; Komisi</div>
                <div class="fs-4 fw-bold text-rose tabular-nums"><?= format_rupiah($totalExpenses + $totalCommissions) ?></div>
                <small class="text-muted tabular-nums">Ops: <?= format_rupiah($totalExpenses) ?> &bull; Komisi: <?= format_rupiah($totalCommissions) ?></small>
            </div>
            <span class="kl-kpi-icon bg-rose-soft text-rose"><i class="bi bi-arrow-up-right-circle"></i></span>
        </div>
    </div>
    <div class="col-md-4">
        <div class="kl-kpi-card">
            <div>
                <div class="text-muted small fw-semibold mb-1">Laba Bersih Periode Ini</div>
                <div class="fs-4 fw-bold <?= $netProfit >= 0 ? 'text-teal' : 'text-rose' ?> tabular-nums"><?= format_rupiah($netProfit) ?></div>
            </div>
            <span class="kl-kpi-icon bg-teal-soft text-teal"><i class="bi bi-wallet2"></i></span>
        </div>
    </div>
</div>

<ul class="nav kl-rme-tabs mb-3" id="finOpsTabs" role="tablist">
    <li class="nav-item">
        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabExpense" type="button">
            <i class="bi bi-receipt me-1"></i>1. Pengeluaran &amp; Kas Kecil
            <span class="badge badge-rose ms-1 tabular-nums"><?= count($expenses) ?></span>
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabShift" type="button">
            <i class="bi bi-calendar-week me-1"></i>2. Jadwal Shift Staf
            <span class="badge badge-teal ms-1 tabular-nums"><?= count($shifts) ?></span>
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabKomisi" type="button">
            <i class="bi bi-people me-1"></i>3. Komisi Asisten / Perawat
            <span class="badge badge-amber ms-1 tabular-nums"><?= count($commissions) ?></span>
        </button>
    </li>
</ul>

<div class="tab-content">
    <!-- TAB 1: PENGELUARAN -->
    <div class="tab-pane fade show active" id="tabExpense">
        <div class="row g-3">
            <div class="col-lg-4">
                <div class="kl-card">
                    <div class="kl-card-header"><h6 class="mb-0 fw-bold">Catat Pengeluaran Baru</h6></div>
                    <div class="kl-card-body">
                        <form action="<?= base_url('keuangan-operasional/expense/store') ?>" method="post">
                            <?= csrf_field() ?>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Tanggal</label>
                                <input type="date" name="expense_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Kategori</label>
                                <select name="category" class="form-select form-select-sm">
                                    <option value="operasional">Operasional (Listrik/Air/Internet)</option>
                                    <option value="gaji">Gaji &amp; Tunjangan</option>
                                    <option value="atk">ATK &amp; Rumah Tangga</option>
                                    <option value="perawatan">Perawatan / Servis Alat</option>
                                    <option value="lainnya">Lain-lain</option>
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Keterangan <span class="text-danger">*</span></label>
                                <input type="text" name="description" class="form-control form-control-sm" placeholder="Misal: Bayar listrik bulan ini" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Nominal (Rp) <span class="text-danger">*</span></label>
                                <input type="number" name="amount" class="form-control form-control-sm tabular-nums" min="100" required>
                            </div>
                            <button type="submit" class="btn btn-teal btn-sm w-100">Simpan Pengeluaran</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="kl-card">
                    <div class="kl-card-header"><h6 class="mb-0 fw-bold">Daftar Pengeluaran</h6></div>
                    <div class="kl-card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle js-datatable">
                                <thead><tr><th>Tanggal</th><th>Kategori</th><th>Keterangan</th><th class="text-end">Nominal</th><th class="text-end">Aksi</th></tr></thead>
                                <tbody>
                                    <?php foreach ($expenses as $e): ?>
                                        <tr>
                                            <td class="tabular-nums small"><?= format_tgl_indo($e['expense_date']) ?></td>
                                            <td><span class="badge bg-light text-dark border text-uppercase"><?= esc($e['category']) ?></span></td>
                                            <td class="fw-semibold"><?= esc($e['description']) ?></td>
                                            <td class="text-end tabular-nums text-rose fw-bold"><?= format_rupiah($e['amount']) ?></td>
                                            <td class="text-end">
                                                <form action="<?= base_url('keuangan-operasional/expense/delete/' . (int) $e['id']) ?>" method="post" class="d-inline js-confirm-delete">
                                                    <?= csrf_field() ?>
                                                    <button type="submit" class="btn btn-light btn-sm border text-danger"><i class="bi bi-trash"></i></button>
                                                </form>
                                            </td>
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

    <!-- TAB 2: SHIFT STAF -->
    <div class="tab-pane fade" id="tabShift">
        <div class="row g-3">
            <div class="col-lg-4">
                <div class="kl-card">
                    <div class="kl-card-header"><h6 class="mb-0 fw-bold">Tambah Jadwal Shift Staf</h6></div>
                    <div class="kl-card-body">
                        <form action="<?= base_url('keuangan-operasional/shift/store') ?>" method="post">
                            <?= csrf_field() ?>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Nama Staf / Perawat <span class="text-danger">*</span></label>
                                <input type="text" name="staff_name" class="form-control form-control-sm" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Peran</label>
                                <input type="text" name="role_label" class="form-control form-control-sm" value="Perawat / Asisten Gigi">
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Tanggal</label>
                                <input type="date" name="shift_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Jam Shift</label>
                                <select name="shift_name" class="form-select form-select-sm">
                                    <option value="Pagi (08:00 - 15:00)">Pagi (08:00 - 15:00)</option>
                                    <option value="Siang / Sore (14:00 - 21:00)">Siang / Sore (14:00 - 21:00)</option>
                                    <option value="Full Day (09:00 - 18:00)">Full Day (09:00 - 18:00)</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-teal btn-sm w-100">Simpan Shift</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="kl-card">
                    <div class="kl-card-header"><h6 class="mb-0 fw-bold">Daftar Jadwal Shift Staf</h6></div>
                    <div class="kl-card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle js-datatable">
                                <thead><tr><th>Tanggal</th><th>Nama Staf</th><th>Peran</th><th>Shift</th></tr></thead>
                                <tbody>
                                    <?php foreach ($shifts as $s): ?>
                                        <tr>
                                            <td class="tabular-nums small"><?= format_tgl_indo($s['shift_date']) ?></td>
                                            <td class="fw-semibold"><?= esc($s['staff_name']) ?></td>
                                            <td><?= esc($s['role_label']) ?></td>
                                            <td><span class="badge badge-teal"><?= esc($s['shift_name']) ?></span></td>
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

    <!-- TAB 3: KOMISI ASISTEN -->
    <div class="tab-pane fade" id="tabKomisi">
        <div class="row g-3">
            <div class="col-lg-4">
                <div class="kl-card">
                    <div class="kl-card-header"><h6 class="mb-0 fw-bold">Catat Komisi Asisten</h6></div>
                    <div class="kl-card-body">
                        <form action="<?= base_url('keuangan-operasional/commission/store') ?>" method="post">
                            <?= csrf_field() ?>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Tanggal</label>
                                <input type="date" name="comm_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Nama Asisten / Perawat <span class="text-danger">*</span></label>
                                <input type="text" name="staff_name" class="form-control form-control-sm" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Tindakan <span class="text-danger">*</span></label>
                                <input type="text" name="action_name" class="form-control form-control-sm" placeholder="Misal: Asistensi Scaling / Behel" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Nominal Komisi (Rp) <span class="text-danger">*</span></label>
                                <input type="number" name="amount" class="form-control form-control-sm tabular-nums" min="100" required>
                            </div>
                            <button type="submit" class="btn btn-teal btn-sm w-100">Simpan Komisi</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-8">
                <div class="kl-card">
                    <div class="kl-card-header"><h6 class="mb-0 fw-bold">Rekap Komisi Asisten / Perawat</h6></div>
                    <div class="kl-card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle js-datatable">
                                <thead><tr><th>Tanggal</th><th>Nama Asisten</th><th>Tindakan</th><th class="text-end">Komisi</th></tr></thead>
                                <tbody>
                                    <?php foreach ($commissions as $c): ?>
                                        <tr>
                                            <td class="tabular-nums small"><?= format_tgl_indo($c['comm_date']) ?></td>
                                            <td class="fw-semibold"><?= esc($c['staff_name']) ?></td>
                                            <td><?= esc($c['action_name']) ?></td>
                                            <td class="text-end tabular-nums fw-bold text-emerald"><?= format_rupiah($c['amount']) ?></td>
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
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(function () {
    const hash = window.location.hash;
    if (hash === '#tabShift' || hash === '#tabKomisi') {
        const trigger = document.querySelector('[data-bs-target="' + hash + '"]');
        if (trigger) bootstrap.Tab.getOrCreateInstance(trigger).show();
    }
});
</script>
<?= $this->endSection() ?>
