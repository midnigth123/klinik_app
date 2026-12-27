<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-3" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i><?= esc(session()->getFlashdata('error')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show shadow-sm mb-3" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i><?= esc(session()->getFlashdata('success')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<div class="kl-hero-banner mb-4" style="overflow:visible;z-index:15;">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <span class="badge badge-teal mb-2"><i class="bi bi-hdd-stack me-1"></i>Central DB: <?= esc($centralDb) ?></span>
            <h5 class="fw-bold mb-1">Arsitektur Multi-Tenant (Database-per-Tenant)</h5>
            <p class="text-muted small mb-0">
                Setiap klinik client mendapat database MySQL terpisah (<code>db_klinik_&lt;kode&gt;</code>). Kelola billing, NOC, bot Telegram, &amp; sinkronisasi dari satu panel.
            </p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <!-- Dropdown 1: Paket & Billing -->
            <div class="dropdown">
                <button class="btn btn-light border dropdown-toggle btn-sm px-3 py-2" type="button" data-bs-toggle="dropdown">
                    <i class="bi bi-receipt-cutoff text-primary me-1"></i>Paket &amp; Billing
                </button>
                <div class="dropdown-menu dropdown-menu-end shadow border p-2" style="width:270px;border-radius:14px;">
                    <div class="px-2 py-1 text-uppercase fw-bold text-muted" style="font-size:0.68rem;letter-spacing:0.06em;">Langganan &amp; Tagihan</div>
                    <a href="#" class="dropdown-item rounded-3 py-2 d-flex align-items-start gap-2" data-bs-toggle="modal" data-bs-target="#modalMasterPlans">
                        <span class="rounded-2 bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width:32px;height:32px;"><i class="bi bi-boxes"></i></span>
                        <div class="text-wrap"><div class="fw-semibold small">Master Paket</div><div class="text-muted" style="font-size:0.72rem;">Atur harga &amp; durasi paket langganan</div></div>
                    </a>
                    <a href="#" class="dropdown-item rounded-3 py-2 d-flex align-items-start gap-2" data-bs-toggle="modal" data-bs-target="#modalBillingLogs">
                        <span class="rounded-2 bg-light text-secondary border d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width:32px;height:32px;"><i class="bi bi-file-earmark-text"></i></span>
                        <div class="text-wrap"><div class="fw-semibold small">Riwayat Billing</div><div class="text-muted" style="font-size:0.72rem;">Log transaksi &amp; invoice perpanjangan</div></div>
                    </a>
                </div>
            </div>

            <!-- Dropdown 2: Server & Monitor -->
            <div class="dropdown">
                <button class="btn btn-light border dropdown-toggle btn-sm px-3 py-2" type="button" data-bs-toggle="dropdown">
                    <i class="bi bi-hdd-network text-info me-1"></i>Server &amp; Monitor
                </button>
                <div class="dropdown-menu dropdown-menu-end shadow border p-2" style="width:280px;border-radius:14px;">
                    <div class="px-2 py-1 text-uppercase fw-bold text-muted" style="font-size:0.68rem;letter-spacing:0.06em;">Monitoring &amp; Kontrol Server</div>
                    <a href="<?= base_url('status') ?>" target="_blank" class="dropdown-item rounded-3 py-2 d-flex align-items-start gap-2">
                        <span class="rounded-2 bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width:32px;height:32px;"><i class="bi bi-display"></i></span>
                        <div class="text-wrap"><div class="fw-semibold small">Dashboard Monitor NOC <i class="bi bi-box-arrow-up-right ms-1" style="font-size:0.7rem;"></i></div><div class="text-muted" style="font-size:0.72rem;">Pantau uptime &amp; status server real-time</div></div>
                    </a>
                    <a href="#" class="dropdown-item rounded-3 py-2 d-flex align-items-start gap-2" data-bs-toggle="modal" data-bs-target="#modalTelegramAlert">
                        <span class="rounded-2 bg-info-subtle text-info d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width:32px;height:32px;"><i class="bi bi-telegram"></i></span>
                        <div class="text-wrap"><div class="fw-semibold small">Bot Alert Server</div><div class="text-muted" style="font-size:0.72rem;">Pengaturan notifikasi Telegram pusat</div></div>
                    </a>
                    <div class="dropdown-divider my-1"></div>
                    <a href="#" id="btnDropdownMaint" class="dropdown-item rounded-3 py-2 d-flex align-items-start gap-2">
                        <span class="rounded-2 bg-rose-soft text-rose d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width:32px;height:32px;"><i class="bi bi-power"></i></span>
                        <div class="text-wrap"><div class="fw-semibold small text-rose">Mode Maintenance</div><div class="text-muted" style="font-size:0.72rem;">Putus akses sementara seluruh tenant</div></div>
                    </a>
                </div>
            </div>

            <!-- Dropdown 3: Utilitas DB -->
            <div class="dropdown">
                <button class="btn btn-light border dropdown-toggle btn-sm px-3 py-2" type="button" data-bs-toggle="dropdown">
                    <i class="bi bi-database text-secondary me-1"></i>Utilitas DB
                </button>
                <div class="dropdown-menu dropdown-menu-end shadow border p-2" style="width:280px;border-radius:14px;">
                    <div class="px-2 py-1 text-uppercase fw-bold text-muted" style="font-size:0.68rem;letter-spacing:0.06em;">Sinkronisasi &amp; Migrasi</div>
                    <a href="#" class="dropdown-item rounded-3 py-2 d-flex align-items-start gap-2" id="btnSyncDevOnly">
                        <span class="rounded-2 bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width:32px;height:32px;"><i class="bi bi-arrow-repeat"></i></span>
                        <div class="text-wrap"><div class="fw-semibold small">Sinkron Akun Dev</div><div class="text-muted" style="font-size:0.72rem;">Sebarkan akun dev ke seluruh DB client</div></div>
                    </a>
                    <a href="#" class="dropdown-item rounded-3 py-2 d-flex align-items-start gap-2" id="btnSyncAllTenants">
                        <span class="rounded-2 bg-info-subtle text-info d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width:32px;height:32px;"><i class="bi bi-database-check"></i></span>
                        <div class="text-wrap"><div class="fw-semibold small">Sinkron Skema DB</div><div class="text-muted" style="font-size:0.72rem;">Samakan tabel &amp; kolom pusat ke tenant</div></div>
                    </a>
                    <a href="#" class="dropdown-item rounded-3 py-2 d-flex align-items-start gap-2" data-bs-toggle="modal" data-bs-target="#modalMigrations">
                        <span class="rounded-2 bg-light text-secondary border d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width:32px;height:32px;"><i class="bi bi-git"></i></span>
                        <div class="text-wrap"><div class="fw-semibold small">Versi &amp; Riwayat Migrasi</div><div class="text-muted" style="font-size:0.72rem;">Lihat changelog &amp; riwayat skema DB</div></div>
                    </a>
                </div>
            </div>

            <button type="button" class="btn btn-teal btn-sm px-3 py-2" data-bs-toggle="modal" data-bs-target="#modalAddTenant">
                <i class="bi bi-plus-circle me-1"></i>Tambah Tenant Baru
            </button>
        </div>
    </div>
</div>

<!-- Saklar Global Maintenance Mode -->
<div class="kl-card mb-4 <?= ! empty($maintenance['enabled']) ? 'border-danger' : '' ?>" id="cardMaintMode">
    <div class="kl-card-body py-3">
        <form action="<?= base_url('tenants/maintenance') ?>" method="post" class="row g-2 align-items-center">
            <?= csrf_field() ?>
            <div class="col-lg-4 d-flex align-items-center gap-3">
                <span class="rounded-3 d-inline-flex align-items-center justify-content-center <?= ! empty($maintenance['enabled']) ? 'bg-rose-soft text-rose' : 'bg-emerald-soft text-emerald' ?>" style="width:42px;height:42px;flex-shrink:0;">
                    <i class="bi <?= ! empty($maintenance['enabled']) ? 'bi-cone-striped fs-5' : 'bi-shield-check fs-5' ?>"></i>
                </span>
                <div>
                    <div class="fw-bold small d-flex align-items-center gap-2">
                        <span>Global Maintenance Mode</span>
                        <span class="badge <?= ! empty($maintenance['enabled']) ? 'badge-rose' : 'badge-emerald' ?>">
                            <?= ! empty($maintenance['enabled']) ? 'AKTIF (SEMUA TENANT MATI)' : 'NORMAL' ?>
                        </span>
                    </div>
                    <small class="text-muted">Mengunci seluruh tenant saat update server (akun <code>dev</code> tetap bisa masuk).</small>
                </div>
            </div>
            <div class="col-lg-5">
                <input type="text" name="message" class="form-control form-control-sm"
                       value="<?= esc($maintenance['message'] ?? '') ?>"
                       placeholder="Pesan maintenance yang tampil ke seluruh client...">
            </div>
            <div class="col-lg-3 d-flex align-items-center justify-content-lg-end gap-3">
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" name="enabled" value="1" id="switchMaint" <?= ! empty($maintenance['enabled']) ? 'checked' : '' ?>>
                    <label class="form-check-label small fw-bold" for="switchMaint">Maintenance</label>
                </div>
                <button type="submit" class="btn <?= ! empty($maintenance['enabled']) ? 'btn-danger' : 'btn-teal' ?> btn-sm px-3">
                    Terapkan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Broadcast Pemberitahuan Global -->
<div class="kl-card mb-4 <?= ! empty($broadcast['enabled']) ? 'border-warning' : '' ?>">
    <div class="kl-card-body py-3">
        <form action="<?= base_url('tenants/broadcast') ?>" method="post" class="row g-2 align-items-center">
            <?= csrf_field() ?>
            <div class="col-lg-3 d-flex align-items-center gap-3">
                <span class="rounded-3 d-inline-flex align-items-center justify-content-center bg-amber-soft text-amber" style="width:42px;height:42px;flex-shrink:0;">
                    <i class="bi bi-megaphone-fill fs-5"></i>
                </span>
                <div>
                    <div class="fw-bold small d-flex align-items-center gap-2">
                        <span>Broadcast Pengumuman</span>
                        <span class="badge <?= ! empty($broadcast['enabled']) ? 'badge-amber' : 'bg-light text-muted border' ?>">
                            <?= ! empty($broadcast['enabled']) ? 'TAYANG' : 'OFF' ?>
                        </span>
                    </div>
                    <small class="text-muted">Tampil berjalan di semua halaman menu.</small>
                </div>
            </div>
            <div class="col-lg-2">
                <select name="level" class="form-select form-select-sm">
                    <option value="warning" <?= ($broadcast['level'] ?? '') === 'warning' ? 'selected' : '' ?>>Peringatan (Kuning)</option>
                    <option value="danger" <?= ($broadcast['level'] ?? '') === 'danger' ? 'selected' : '' ?>>Penting / Urgent (Merah)</option>
                    <option value="info" <?= ($broadcast['level'] ?? '') === 'info' ? 'selected' : '' ?>>Info (Teal/Biru)</option>
                </select>
            </div>
            <div class="col-lg-4">
                <input type="text" name="message" class="form-control form-control-sm"
                       value="<?= esc($broadcast['message'] ?? '') ?>"
                       placeholder="Misal: Akan ada maintenance server pukul 22.00 WIB, harap simpan data...">
            </div>
            <div class="col-lg-3 d-flex align-items-center justify-content-lg-end gap-3">
                <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" name="enabled" value="1" id="switchBroadcast" <?= ! empty($broadcast['enabled']) ? 'checked' : '' ?>>
                    <label class="form-check-label small fw-bold" for="switchBroadcast">Tayangkan</label>
                </div>
                <button type="submit" class="btn btn-teal btn-sm px-3">Kirim</button>
            </div>
        </form>
    </div>
</div>

<div class="kl-card">
    <div class="kl-card-header">
        <h6 class="mb-0 fw-bold"><i class="bi bi-buildings text-teal me-2"></i>Daftar Klinik Client (Tenant)</h6>
        <span class="badge badge-teal tabular-nums"><?= count($tenants) ?> Tenant</span>
    </div>
    <div class="kl-card-body">
        <?php if ($tenants === []): ?>
            <div class="kl-empty-state">
                <i class="bi bi-buildings"></i>
                <div class="fw-semibold">Belum ada tenant client terdaftar</div>
                <p class="small text-muted mb-3">Klik <strong>Daftarkan Tenant Baru</strong> untuk membuat database baru otomatis untuk klinik client.</p>
                <button type="button" class="btn btn-teal btn-sm" data-bs-toggle="modal" data-bs-target="#modalAddTenant">
                    <i class="bi bi-plus-lg me-1"></i>Daftarkan Tenant Pertama
                </button>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle js-datatable">
                    <thead>
                        <tr>
                            <th>Kode Tenant (Login)</th>
                            <th>Nama Klinik &amp; Pemilik</th>
                            <th>Database MySQL</th>
                            <th>Paket &amp; Masa Aktif</th>
                            <th>Terakhir Sinkron</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tenants as $t): ?>
                            <?php
                            $expDate   = $t['expired_at'] ?? '';
                            $isExpired = $expDate !== '' && $expDate < date('Y-m-d');
                            $daysLeft  = $expDate !== '' ? (int) floor((strtotime($expDate) - strtotime(date('Y-m-d'))) / 86400) : null;
                            ?>
                            <tr>
                                <td><span class="badge badge-teal fs-6"><?= esc($t['code']) ?></span></td>
                                <td>
                                    <div class="fw-semibold"><?= esc($t['name']) ?></div>
                                    <small class="text-muted"><?= esc($t['owner_name'] ?: '-') ?> <?= ! empty($t['phone']) ? '&bull; ' . esc($t['phone']) : '' ?></small>
                                </td>
                                <td><code><?= esc($t['db_name']) ?></code></td>
                                <td class="small">
                                    <span class="badge bg-light text-dark border fw-semibold"><?= esc($t['plan_name'] ?? 'Pro') ?></span>
                                    <?php if ($expDate !== ''): ?>
                                        <div class="mt-1 tabular-nums <?= $isExpired ? 'text-rose fw-bold' : ($daysLeft <= 7 ? 'text-amber fw-semibold' : 'text-muted') ?>">
                                            <?= $isExpired ? 'EXPIRED (' . format_tgl_indo($expDate) . ')' : 's/d ' . format_tgl_indo($expDate) . ' (' . $daysLeft . ' hari)' ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-muted mt-1">Unlimited</div>
                                    <?php endif; ?>
                                </td>
                                <td class="small tabular-nums"><?= ! empty($t['last_synced_at']) ? format_tgl_indo($t['last_synced_at'], true) : '-' ?></td>
                                <td>
                                    <?php if ($isExpired): ?>
                                        <span class="badge badge-rose">EXPIRED</span>
                                    <?php else: ?>
                                        <span class="badge <?= $t['status'] === 'active' ? 'badge-emerald' : 'badge-rose' ?>">
                                            <?= strtoupper(esc($t['status'])) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <button type="button" class="btn btn-outline-primary btn-sm js-edit-tenant"
                                            data-id="<?= (int) $t['id'] ?>"
                                            data-name="<?= esc($t['name']) ?>"
                                            data-code="<?= esc($t['code']) ?>"
                                            data-db="<?= esc($t['db_name']) ?>"
                                            data-owner="<?= esc($t['owner_name'] ?? '') ?>"
                                            data-phone="<?= esc($t['phone'] ?? '') ?>"
                                            data-mode="<?= esc($t['clinic_mode'] ?? 'umum') ?>"
                                            title="Edit Profil Tenant">
                                            <i class="bi bi-pencil-square me-1"></i>Edit
                                        </button>
                                        <button type="button" class="btn btn-outline-warning text-dark btn-sm js-edit-sub"
                                            data-id="<?= (int) $t['id'] ?>"
                                            data-name="<?= esc($t['name']) ?>"
                                            data-code="<?= esc($t['code']) ?>"
                                            data-db="<?= esc($t['db_name']) ?>"
                                            data-plan="<?= esc($t['plan_name'] ?? 'Pro') ?>"
                                            data-exp="<?= esc($expDate) ?>"
                                            data-days="<?= $daysLeft !== null ? (int) $daysLeft : '' ?>"
                                            data-status="<?= esc($t['status']) ?>"
                                            title="Lisensi &amp; Perpanjang Langganan">
                                            <i class="bi bi-key-fill me-1"></i>Lisensi
                                        </button>
                                        <a href="<?= base_url('tenants/backup/' . (int) $t['id']) ?>" class="btn btn-success btn-sm" title="Unduh Backup SQL Database Tenant">
                                            <i class="bi bi-database-down me-1"></i>Backup
                                        </a>
                                        <?php if ($t['status'] === 'active'): ?>
                                            <form action="<?= base_url('tenants/enter/' . (int) $t['id']) ?>" method="post" class="d-inline">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-teal btn-sm">
                                                    <i class="bi bi-box-arrow-in-right me-1"></i>Masuk
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        <form action="<?= base_url('tenants/toggle/' . (int) $t['id']) ?>" method="post" class="d-inline">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-light btn-sm border">
                                                <?= $t['status'] === 'active' ? '<i class="bi bi-pause-circle text-danger me-1"></i>Suspend' : '<i class="bi bi-play-circle text-success me-1"></i>Aktifkan' ?>
                                            </button>
                                        </form>
                                        <button type="button" class="btn btn-outline-danger btn-sm js-delete-tenant"
                                            data-id="<?= (int) $t['id'] ?>"
                                            data-name="<?= esc($t['name']) ?>"
                                            data-code="<?= esc($t['code']) ?>"
                                            data-db="<?= esc($t['db_name']) ?>"
                                            title="Hapus Tenant">
                                            <i class="bi bi-trash me-1"></i>Hapus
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

<?php if (! empty($archivedTenants)): ?>
<div class="kl-card mt-4 border-secondary-subtle">
    <div class="kl-card-header bg-light">
        <h6 class="mb-0 fw-bold text-secondary">
            <i class="bi bi-archive me-2"></i>Arsip Tenant Nonaktif (<code>is_active = 0</code>)
        </h6>
        <span class="badge bg-secondary-subtle text-secondary border tabular-nums"><?= count($archivedTenants) ?> Arsip</span>
    </div>
    <div class="kl-card-body">
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Kode Tenant</th>
                        <th>Nama Klinik &amp; Pemilik</th>
                        <th>Database MySQL</th>
                        <th>Dinonaktifkan Pada</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($archivedTenants as $at): ?>
                        <tr>
                            <td><span class="badge bg-secondary-subtle text-secondary"><?= esc($at['code']) ?></span></td>
                            <td>
                                <div class="fw-semibold text-muted"><?= esc($at['name']) ?></div>
                                <small class="text-muted"><?= esc($at['owner_name'] ?: '-') ?> <?= ! empty($at['phone']) ? '&bull; ' . esc($at['phone']) : '' ?></small>
                            </td>
                            <td><code class="text-muted"><?= esc($at['db_name']) ?></code></td>
                            <td class="small text-muted tabular-nums"><?= ! empty($at['updated_at']) ? format_tgl_indo($at['updated_at'], true) : '-' ?></td>
                            <td class="text-end">
                                <form action="<?= base_url('tenants/restore/' . (int) $at['id']) ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-outline-success btn-sm">
                                        <i class="bi bi-arrow-counterclockwise me-1"></i>Aktifkan Kembali
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Modal Tambah Tenant Baru -->
<div class="modal fade" id="modalAddTenant" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form action="<?= base_url('tenants/store') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header bg-white">
                <div>
                    <h6 class="modal-title fw-bold mb-0"><i class="bi bi-hospital text-teal me-2"></i>Registrasi Tenant / Klinik Baru</h6>
                    <small class="text-muted">Buat database tenant baru dan tetapkan paket langganan pertama.</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Nama Klinik / Tenant <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="addTenantName" class="form-control" placeholder="Contoh: Klinik Gigi Bintang" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Kode Klinik / Slug (Unique) <span class="text-danger">*</span></label>
                        <input type="text" name="code" id="addTenantCode" class="form-control" placeholder="Contoh: klinik_bintang" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Nama Database Client</label>
                        <input type="text" name="db_name" id="addTenantDb" class="form-control" placeholder="Contoh: db_klinik_bintang">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Status Awal</label>
                        <select name="status" class="form-select">
                            <option value="active">Y - Langsung Aktif Beroperasi</option>
                            <option value="suspended">N - Nonaktif Sementara</option>
                        </select>
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-semibold mb-1"><i class="bi bi-shop text-primary me-1"></i>Mode Layanan / Jenis Klinik Tenant</label>
                        <select name="clinic_mode" class="form-select">
                            <option value="umum">Klinik Umum / Pratama (Rawat Jalan + IGD)</option>
                            <option value="gigi">Klinik Gigi / Dental (Odontogram + Non-IGD)</option>
                            <option value="spesialis">Klinik Spesialis / Utama</option>
                        </select>
                        <small class="text-muted" style="font-size:0.74rem;">Menentukan fitur &amp; pengaturan layanan awal yang aktif di tenant ini.</small>
                    </div>

                    <!-- Paket Berlangganan Pertama -->
                    <div class="col-12">
                        <div class="p-3 rounded-3 border bg-light">
                            <div class="fw-bold small text-primary mb-2"><i class="bi bi-box-seam me-1"></i>Paket Berlangganan Pertama</div>
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold mb-1">Pilih Paket Langganan</label>
                                    <select name="plan_name" id="addTenantPlan" class="form-select form-select-sm">
                                        <option value="Paket 1 Bulan" data-days="30" data-price="150000" selected>Paket 1 Bulan (30 Hari) - Rp 150.000</option>
                                        <option value="Paket 3 Bulan" data-days="90" data-price="400000">Paket 3 Bulan (90 Hari) - Rp 400.000</option>
                                        <option value="Paket 1 Tahun" data-days="365" data-price="1500000">Paket 1 Tahun (365 Hari) - Rp 1.500.000</option>
                                        <option value="Trial 14 Hari" data-days="14" data-price="0">Trial 14 Hari - Rp 0</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold mb-1">Tanggal Mulai</label>
                                    <input type="date" id="addTenantStart" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold mb-1">Jatuh Tempo Pertama</label>
                                    <input type="date" name="expired_at" id="addTenantExp" class="form-control form-control-sm fw-bold text-primary" value="<?= date('Y-m-d', strtotime('+30 days')) ?>">
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold mb-1">Harga Normal (Rp)</label>
                                    <input type="number" id="addTenantPrice" class="form-control form-control-sm tabular-nums fw-bold" value="150000" min="0">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold mb-1">Jenis Potongan Diskon</label>
                                    <select id="addTenantDiscType" class="form-select form-select-sm">
                                        <option value="none">Tanpa Diskon</option>
                                        <option value="nominal">Potongan Nominal (Rp)</option>
                                        <option value="percent">Potongan Persen (%)</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold mb-1">Nilai Diskon</label>
                                    <input type="number" id="addTenantDiscVal" class="form-control form-control-sm tabular-nums" value="0" min="0">
                                </div>

                                <div class="col-12 mt-2">
                                    <div class="p-2 px-3 rounded bg-white border d-flex justify-content-between align-items-center">
                                        <span class="small fw-bold text-muted">TOTAL BIAYA REGISTRASI:</span>
                                        <span class="fs-5 fw-bold text-emerald tabular-nums" id="addTenantTotalDisp">Rp 150.000</span>
                                        <input type="hidden" name="total_fee" id="addTenantTotalInput" value="150000">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Username Pemilik / Admin Tenant</label>
                        <input type="text" name="admin_username" class="form-control" value="admin" placeholder="Contoh: bos_bintang" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Password Admin Tenant</label>
                        <input type="text" name="admin_password" class="form-control" value="admin123" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-white">
                <button type="button" class="btn btn-light border px-4" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal px-4"><i class="bi bi-database-add me-1"></i>Daftarkan Tenant &amp; Buat DB</button>
            </div>
        </form>
    </div>
</div>
<!-- Modal Edit Langganan Tenant -->
<div class="modal fade" id="modalEditSub" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form id="formEditSub" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header bg-white">
                <div>
                    <h6 class="modal-title fw-bold mb-0"><i class="bi bi-sliders text-warning me-2"></i>Konfigurasi Lisensi &amp; Paket Langganan</h6>
                    <small class="text-muted">Pilih paket, atur durasi hari otomatis, dan terapkan potongan diskon.</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <!-- Tenant Summary Banner -->
                <div class="p-3 rounded-3 border bg-light mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <div class="text-uppercase fw-bold text-muted" style="font-size:0.68rem;">Klinik / Tenant Terpilih</div>
                        <h6 class="fw-bold mb-0 text-dark" id="subTenantName">-</h6>
                        <div class="small text-muted">
                            Database: <code id="subTenantDb">-</code> &bull; Slug: <code id="subTenantCode">-</code>
                        </div>
                    </div>
                    <div class="text-end">
                        <div class="small text-muted">Jatuh Tempo Saat Ini:</div>
                        <div class="fw-bold tabular-nums" id="subCurrExpDisp">-</div>
                        <span class="badge rounded-pill" id="subCurrDaysBadge">-</span>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1"><i class="bi bi-boxes text-primary me-1"></i>Pilih Paket Langganan</label>
                        <select name="plan_name" id="subPlan" class="form-select form-select-sm">
                            <option value="" data-days="0" data-price="0">-- Pilih Paket Langganan --</option>
                            <?php foreach ($plans ?? [] as $pl): ?>
                                <option value="<?= esc($pl['name']) ?>" data-days="<?= (int) $pl['duration_days'] ?>" data-price="<?= (int) $pl['price'] ?>">
                                    <?= esc($pl['name']) ?> (<?= (int) $pl['duration_days'] ?> Hari) - <?= format_rupiah($pl['price']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted" style="font-size:0.72rem;">Memilih paket otomatis mengisi harga normal dan kalkulasi hari.</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1"><i class="bi bi-calculator text-primary me-1"></i>Metode Hitung Hari</label>
                        <select id="subCalcMethod" class="form-select form-select-sm">
                            <option value="accumulate">Akumulasi (+ Sisa Hari Aktif)</option>
                            <option value="reset">Reset Mulai Hari Ini</option>
                        </select>
                        <small class="text-muted" style="font-size:0.72rem;">Rekomendasi: Akumulasi agar sisa hari klinik tidak hangus.</small>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-semibold mb-1"><i class="bi bi-gift text-warning me-1"></i>Bonus Hari (Opsional)</label>
                        <div class="input-group input-group-sm">
                            <input type="number" id="subBonusDays" class="form-control tabular-nums" value="0" min="0">
                            <span class="input-group-text">Hari</span>
                        </div>
                        <small class="text-muted" style="font-size:0.7rem;">Ekstra gratis (contoh: 30 untuk bonus 1 bulan).</small>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold mb-1"><i class="bi bi-calendar-check text-success me-1"></i>Jatuh Tempo Baru</label>
                        <input type="date" name="expired_at" id="subExp" class="form-control form-control-sm fw-bold text-primary">
                        <small class="text-primary" style="font-size:0.7rem;">Otomatis terhitung atau atur manual.</small>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold mb-1"><i class="bi bi-toggle-on text-primary me-1"></i>Status Akses</label>
                        <select name="status" id="subStatus" class="form-select form-select-sm">
                            <option value="active">Y - Akses Aktif Penuh</option>
                            <option value="suspended">N - Tangguhkan / Nonaktif</option>
                        </select>
                        <small class="text-muted" style="font-size:0.7rem;">Status operasional aplikasi.</small>
                    </div>
                </div>

                <!-- Rincian Tagihan & Potongan Diskon -->
                <div class="p-3 rounded-3 border bg-light">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold small text-primary"><i class="bi bi-receipt me-1"></i>Rincian Tagihan &amp; Potongan Diskon</span>
                        <span class="badge bg-white text-muted border" style="font-size:0.7rem;">Billing Transaksi</span>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1">Harga Normal Paket (Rp)</label>
                            <input type="number" name="normal_price" id="subNormalPrice" class="form-control form-control-sm tabular-nums fw-bold" value="0" min="0">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1">Jenis Potongan Diskon</label>
                            <select id="subDiscType" class="form-select form-select-sm">
                                <option value="none">Tanpa Diskon</option>
                                <option value="nominal">Potongan Nominal (Rp)</option>
                                <option value="percent">Potongan Persen (%)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1">Nilai Diskon</label>
                            <input type="number" id="subDiscVal" class="form-control form-control-sm tabular-nums" value="0" min="0">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold mb-1">Alasan / Catatan Diskon (Opsional)</label>
                            <input type="text" name="notes" class="form-control form-control-sm" placeholder="Contoh: Diskon Promo Akhir Tahun / Loyalitas">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1">Metode Bayar</label>
                            <select name="payment_method" class="form-select form-select-sm">
                                <option value="Transfer Bank">Transfer Bank</option>
                                <option value="QRIS">QRIS</option>
                                <option value="Tunai">Tunai</option>
                            </select>
                        </div>
                    </div>
                    <div class="p-2 px-3 rounded bg-white border">
                        <div class="text-uppercase fw-bold text-muted" style="font-size:0.68rem;">Total Tagihan Bersih (Setelah Diskon)</div>
                        <div class="fs-4 fw-bold text-emerald tabular-nums" id="subTotalDisp">Rp 0</div>
                        <input type="hidden" name="renewal_fee" id="subTotalInput" value="0">
                        <input type="hidden" name="duration_days" id="subTotalDaysInput" value="0">
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-white justify-content-between">
                <button type="button" class="btn btn-light border px-4" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal px-4"><i class="bi bi-cloud-check me-1"></i>Simpan Lisensi &amp; Sinkronkan DB</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 1: Master Paket Langganan -->
<div class="modal fade" id="modalMasterPlans" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-white">
                <div>
                    <h6 class="modal-title fw-bold mb-0"><i class="bi bi-boxes text-primary me-2"></i>Kelola Master Paket Langganan SaaS</h6>
                    <small class="text-muted">Atur daftar paket, durasi hari, harga normal, dan promo perpanjangan klinik.</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-4">
                    <div class="col-lg-4">
                        <form action="<?= base_url('tenants/plans/store') ?>" method="post" id="formMasterPlan" class="p-3 rounded-3 border bg-light">
                            <?= csrf_field() ?>
                            <input type="hidden" name="plan_id" id="mpId" value="0">
                            <div class="fw-bold small text-primary mb-3"><i class="bi bi-plus-circle me-1"></i><span id="mpFormTitle">Tambah Paket Baru</span></div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold mb-1">Nama Paket</label>
                                <input type="text" name="name" id="mpName" class="form-control form-control-sm" placeholder="Contoh: Paket 1 Tahun (Tahunan)" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold mb-1">Durasi (Hari)</label>
                                <div class="input-group input-group-sm">
                                    <input type="number" name="duration_days" id="mpDays" class="form-control" value="365" min="1" required>
                                    <span class="input-group-text">Hari</span>
                                </div>
                                <small class="text-muted" style="font-size:0.7rem;">1 Bulan = 30, 3 Bulan = 90, 1 Tahun = 365</small>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold mb-1">Harga Normal (Rp)</label>
                                <input type="number" name="price" id="mpPrice" class="form-control form-control-sm tabular-nums" value="1500000" min="0" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold mb-1">Keterangan / Badge Promo</label>
                                <input type="text" name="description" id="mpDesc" class="form-control form-control-sm" placeholder="Contoh: Paling Populer - Hemat 25%">
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold mb-1">Warna Badge</label>
                                <select name="badge_color" id="mpColor" class="form-select form-select-sm">
                                    <option value="primary">Biru (Primary)</option>
                                    <option value="warning">Kuning (Warning)</option>
                                    <option value="success">Hijau (Success)</option>
                                    <option value="dark">Hitam (Dark)</option>
                                    <option value="info">Cyan (Info)</option>
                                </select>
                            </div>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-light border btn-sm px-3" id="btnResetPlan">Reset</button>
                                <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><i class="bi bi-save me-1"></i>Simpan Paket</button>
                            </div>
                        </form>
                    </div>
                    <div class="col-lg-8">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div class="fw-bold small">Daftar Paket Langganan Tersedia (<?= count($plans ?? []) ?> Paket)</div>
                            <small class="text-muted">Paket ini otomatis muncul di modal aktivasi lisensi.</small>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 small">
                                <thead>
                                    <tr>
                                        <th>Nama Paket</th>
                                        <th>Durasi</th>
                                        <th>Harga Normal</th>
                                        <th>Keterangan</th>
                                        <th class="text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($plans ?? [] as $pl): ?>
                                        <?php $bCol = $pl['badge_color'] ?? 'primary'; ?>
                                        <tr>
                                            <td><span class="badge rounded-pill bg-<?= esc($bCol) ?> px-3 py-1"><?= esc($pl['name']) ?></span></td>
                                            <td class="fw-bold tabular-nums"><?= (int) $pl['duration_days'] ?> Hari</td>
                                            <td class="fw-bold tabular-nums"><?= format_rupiah($pl['price']) ?></td>
                                            <td class="text-muted" style="max-width:220px;"><?= esc($pl['description'] ?? '-') ?></td>
                                            <td class="text-end">
                                                <div class="d-inline-flex gap-1">
                                                    <button type="button" class="btn btn-outline-primary btn-sm rounded-circle js-edit-plan"
                                                        style="width:30px;height:30px;padding:0;"
                                                        data-id="<?= (int) $pl['id'] ?>"
                                                        data-name="<?= esc($pl['name']) ?>"
                                                        data-days="<?= (int) $pl['duration_days'] ?>"
                                                        data-price="<?= (int) $pl['price'] ?>"
                                                        data-desc="<?= esc($pl['description'] ?? '') ?>"
                                                        data-color="<?= esc($bCol) ?>" title="Edit Paket">
                                                        <i class="bi bi-pencil-square"></i>
                                                    </button>
                                                    <form action="<?= base_url('tenants/plans/delete/' . (int) $pl['id']) ?>" method="post" class="d-inline js-confirm-delete">
                                                        <?= csrf_field() ?>
                                                        <button type="submit" class="btn btn-outline-danger btn-sm rounded-circle" style="width:30px;height:30px;padding:0;" title="Hapus Paket">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-white">
                <button type="button" class="btn btn-secondary btn-sm px-4" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal 2: Riwayat Billing SaaS -->
<div class="modal fade" id="modalBillingLogs" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-white">
                <div>
                    <h6 class="modal-title fw-bold mb-0"><i class="bi bi-receipt-cutoff text-teal me-2"></i>Riwayat Billing &amp; Transaksi Perpanjangan Klinik</h6>
                    <small class="text-muted">Catatan audit pembayaran, potongan diskon, dan jatuh tempo perpanjangan lisensi tenant.</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <div class="table-responsive" style="max-height:440px;">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead>
                            <tr>
                                <th class="ps-3">Tanggal</th>
                                <th>Klinik / Tenant</th>
                                <th>Paket Dipilih</th>
                                <th class="text-center">Total Hari</th>
                                <th>Jatuh Tempo Baru</th>
                                <th class="text-end">Harga Normal</th>
                                <th class="text-end">Potongan Diskon</th>
                                <th class="text-end">Total Bayar</th>
                                <th>Catatan</th>
                                <th class="text-center pe-3">Aksi WhatsApp</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($billingLogs)): ?>
                                <tr><td colspan="10" class="text-center text-muted py-4">Belum ada riwayat transaksi billing.</td></tr>
                            <?php else: foreach ($billingLogs as $bl): ?>
                                <?php
                                $waDigits = preg_replace('/\D+/', '', (string) ($bl['tenant_phone'] ?? ''));
                                if (str_starts_with($waDigits, '0')) $waDigits = '62' . substr($waDigits, 1);
                                $waText = rawurlencode("Halo *" . $bl['tenant_name'] . "*,\nBerikut rincian billing langganan SIMKLINIK:\n• No. Invoice: " . $bl['invoice_no'] . "\n• Paket: " . $bl['plan_name'] . "\n• Total Bayar: " . format_rupiah($bl['amount']) . "\n• Masa Aktif s/d: " . (! empty($bl['new_expired_at']) ? date('d-m-Y', strtotime($bl['new_expired_at'])) : '-') . "\n\nTerima kasih!");
                                ?>
                                <tr>
                                    <td class="ps-3 tabular-nums text-muted" style="white-space:nowrap;">
                                        <?= date('d/m/Y', strtotime($bl['created_at'])) ?><br>
                                        <span style="font-size:0.72rem;"><?= date('H:i', strtotime($bl['created_at'])) ?></span>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark"><?= esc($bl['tenant_name']) ?></div>
                                        <small class="text-danger"><?= esc($bl['tenant_code'] ?? $bl['invoice_no']) ?></small>
                                    </td>
                                    <td><span class="badge rounded-pill bg-primary-subtle text-primary px-3 py-1"><?= esc($bl['plan_name']) ?></span></td>
                                    <td class="text-center fw-bold tabular-nums">+<?= (int) ($bl['duration_days'] ?? 30) ?> Hari</td>
                                    <td class="tabular-nums fw-bold text-emerald"><?= ! empty($bl['new_expired_at']) ? date('d-m-Y', strtotime($bl['new_expired_at'])) : '-' ?></td>
                                    <td class="text-end tabular-nums text-muted"><?= format_rupiah($bl['normal_price'] ?? $bl['amount']) ?></td>
                                    <td class="text-end tabular-nums text-muted"><?= (float) ($bl['discount_amount'] ?? 0) > 0 ? '- ' . format_rupiah($bl['discount_amount']) : '-' ?></td>
                                    <td class="text-end tabular-nums fw-bold text-dark"><?= format_rupiah($bl['amount']) ?></td>
                                    <td class="text-muted" style="max-width:140px;"><?= esc($bl['notes'] ?? '-') ?></td>
                                    <td class="text-center pe-3">
                                        <?php if ($waDigits !== ''): ?>
                                            <a href="https://wa.me/<?= esc($waDigits) ?>?text=<?= $waText ?>" target="_blank" class="btn btn-outline-success btn-sm rounded-pill px-3">
                                                <i class="bi bi-whatsapp me-1"></i>WA
                                            </a>
                                        <?php else: ?>
                                            <a href="https://wa.me/?text=<?= $waText ?>" target="_blank" class="btn btn-outline-success btn-sm rounded-pill px-3" title="No. HP belum diisi, pilih kontak di WA">
                                                <i class="bi bi-whatsapp me-1"></i>WA
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-white">
                <button type="button" class="btn btn-secondary btn-sm px-4" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal 3: Dashboard Monitor NOC -->
<div class="modal fade" id="modalNocMonitor" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-display text-primary me-2"></i>Dashboard Monitor NOC Server</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 small">
                    <div class="col-6"><div class="p-3 rounded bg-light border"><div class="text-muted">Status Server</div><div class="fw-bold text-emerald fs-6"><i class="bi bi-circle-fill me-1" style="font-size:0.6rem;"></i>ONLINE</div></div></div>
                    <div class="col-6"><div class="p-3 rounded bg-light border"><div class="text-muted">Versi PHP</div><div class="fw-bold fs-6 tabular-nums"><?= esc($nocStats['php_version'] ?? '-') ?></div></div></div>
                    <div class="col-6"><div class="p-3 rounded bg-light border"><div class="text-muted">Tenant Aktif</div><div class="fw-bold fs-6 tabular-nums"><?= (int) ($nocStats['active_tenants'] ?? 0) ?> / <?= (int) ($nocStats['total_tenants'] ?? 0) ?></div></div></div>
                    <div class="col-6"><div class="p-3 rounded bg-light border"><div class="text-muted">Sisa Disk Server</div><div class="fw-bold fs-6 tabular-nums"><?= esc($nocStats['disk_free_gb'] ?? 0) ?> GB</div></div></div>
                    <div class="col-6"><div class="p-3 rounded bg-light border"><div class="text-muted">Tabel Central DB</div><div class="fw-bold fs-6 tabular-nums"><?= (int) ($nocStats['central_tables'] ?? 0) ?> Tabel</div></div></div>
                    <div class="col-6"><div class="p-3 rounded bg-light border"><div class="text-muted">Waktu Server</div><div class="fw-bold tabular-nums"><?= esc($nocStats['server_time'] ?? '-') ?></div></div></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal 4: Bot Alert Server (Telegram & Health Check) -->
<div class="modal fade" id="modalTelegramAlert" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form action="<?= base_url('tenants/telegram/save') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header bg-white">
                <div class="d-flex align-items-center gap-3">
                    <span class="rounded-circle bg-info-subtle text-info d-inline-flex align-items-center justify-content-center" style="width:40px;height:40px;">
                        <i class="bi bi-telegram fs-5"></i>
                    </span>
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <h6 class="modal-title fw-bold mb-0">Pusat Notifikasi &amp; Monitoring Server</h6>
                            <span class="badge rounded-pill bg-primary-subtle text-primary" style="font-size:0.7rem;">SaaS Landlord / Pusat</span>
                        </div>
                        <small class="text-muted">Konfigurasi bot Telegram &amp; URL pemantau uptime otomatis untuk mendeteksi gangguan server &amp; database tenant.</small>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <?php if (! empty($telegram['bot_token']) && ! empty($telegram['chat_id'])): ?>
                        <span class="badge rounded-pill badge-emerald"><i class="bi bi-check-circle-fill me-1"></i>Bot Telegram Terkonfigurasi</span>
                    <?php endif; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
            </div>
            <div class="modal-body p-4">
                <div class="p-3 rounded-3 border bg-light mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <div class="fw-bold small text-dark"><i class="bi bi-shield-check text-primary me-1"></i>Integrasi Uptime Monitoring Eksternal 24/7 (UptimeRobot / Better Stack):</div>
                        <span class="badge bg-white text-muted border" style="font-size:0.7rem;">100% Gratis</span>
                    </div>
                    <p class="small text-muted mb-2">
                        Hubungkan URL Health Check publik di bawah ini ke layanan pemantau eksternal seperti <strong>UptimeRobot.com</strong>. Jika server mati atau database terputus, UptimeRobot langsung mengirim peringatan darurat ke Telegram Anda.
                    </p>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="small fw-semibold text-dark">URL Health Check Publik:</span>
                        <code class="px-2 py-1 rounded bg-white border text-primary"><?= esc(base_url('health')) ?></code>
                        <a href="<?= base_url('health') ?>" target="_blank" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                            <i class="bi bi-box-arrow-up-right me-1"></i>Tes Endpoint JSON
                        </a>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-bold text-uppercase text-muted mb-1">Telegram Bot Token (Pusat)</label>
                        <input type="text" name="bot_token" class="form-control form-control-sm" value="<?= esc($telegram['bot_token'] ?? '') ?>" placeholder="123456:ABC-DEF...">
                        <small class="text-muted" style="font-size:0.72rem;">Dapatkan token ini dari bot resmi <span class="text-danger">@BotFather</span> di Telegram.</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold text-uppercase text-muted mb-1">Telegram Chat ID Admin (Pusat)</label>
                        <div class="input-group input-group-sm">
                            <input type="text" name="chat_id" class="form-control" value="<?= esc($telegram['chat_id'] ?? '') ?>" placeholder="8929115562">
                            <button type="button" class="btn btn-outline-info" id="btnTestTelegram"><i class="bi bi-telegram me-1"></i>Uji Coba Pesan</button>
                        </div>
                        <small class="text-muted" style="font-size:0.72rem;">Ketahui ID Telegram akun Anda melalui bot <span class="text-danger">@userinfobot</span>.</small>
                    </div>
                </div>

                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="enabled" value="1" id="tgEnable" <?= ! empty($telegram['enabled']) ? 'checked' : '' ?>>
                    <label class="form-check-label small fw-semibold" for="tgEnable">
                        Aktifkan pengiriman peringatan darurat ke Telegram saat terdeteksi koneksi database tenant gagal / offline
                    </label>
                </div>
            </div>
            <div class="modal-footer bg-white justify-content-end">
                <button type="button" class="btn btn-light border btn-sm px-3" data-bs-dismiss="modal">Tutup</button>
                <button type="submit" class="btn btn-primary btn-sm px-4"><i class="bi bi-save me-1"></i>Simpan Pengaturan Monitoring Pusat</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Tenant -->
<div class="modal fade" id="modalEditTenant" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="formEditTenant" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header bg-white">
                <div>
                    <h6 class="modal-title fw-bold mb-0"><i class="bi bi-pencil-square text-primary me-2"></i>Edit Profil Tenant</h6>
                    <small class="text-muted">Perbarui data klinik, kode login, pemilik, atau jenis layanan.</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label small fw-semibold mb-1">Database MySQL (Read-Only)</label>
                        <input type="text" id="editTenantDb" class="form-control bg-light" readonly>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Nama Klinik / Tenant <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="editTenantName" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Kode Klinik / Login <span class="text-danger">*</span></label>
                        <input type="text" name="code" id="editTenantCode" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Nama Pemilik</label>
                        <input type="text" name="owner_name" id="editTenantOwner" class="form-control" placeholder="Opsional">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">No. HP / WhatsApp</label>
                        <input type="text" name="phone" id="editTenantPhone" class="form-control" placeholder="08xxxxxxxxxx">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold mb-1">Mode Layanan / Jenis Klinik</label>
                        <select name="clinic_mode" id="editTenantMode" class="form-select">
                            <option value="umum">Klinik Umum / Pratama (Rawat Jalan + IGD)</option>
                            <option value="gigi">Klinik Gigi / Dental (Odontogram + Non-IGD)</option>
                            <option value="spesialis">Klinik Spesialis / Utama</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-white">
                <button type="button" class="btn btn-light border btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm px-4"><i class="bi bi-save me-1"></i>Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Hapus Tenant -->
<div class="modal fade" id="modalDeleteTenant" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="formDeleteTenant" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header bg-white">
                <h6 class="modal-title fw-bold text-danger"><i class="bi bi-archive-fill me-2"></i>Nonaktifkan / Hapus Tenant</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <p class="mb-2">Anda yakin ingin menghapus tenant <strong id="delTenantName">-</strong> (<code id="delTenantCode">-</code>) dari daftar aktif?</p>
                <div class="p-3 rounded-3 bg-light border small text-muted">
                    <div>Database terkait: <code id="delTenantDb">-</code></div>
                    <div class="mt-1">Tenant akan diset <code>is_active = 0</code> dan dipindahkan ke bagian <strong>Arsip Tenant Nonaktif</strong>. Sewaktu-waktu bisa diaktifkan kembali.</div>
                </div>
            </div>
            <div class="modal-footer bg-white">
                <button type="button" class="btn btn-light border btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger btn-sm px-4"><i class="bi bi-trash me-1"></i>Ya, Hapus (Nonaktifkan)</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 5: Versi & Riwayat Migrasi -->
<div class="modal fade" id="modalMigrations" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-git text-teal me-2"></i>Versi &amp; Riwayat Migrasi Skema DB</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0" style="max-height:360px;overflow-y:auto;">
                <div class="list-group list-group-flush small">
                    <?php foreach ($migrations ?? [] as $mg): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <code class="text-dark"><?= esc($mg) ?></code>
                            <span class="badge badge-emerald">Applied</span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(function () {
    let _currTenantExp = '';
    function recalcLicenseModal() {
        const $opt = $('#subPlan option:selected');
        const pkgDays = parseInt($opt.data('days') || 0, 10);
        const bonus   = Math.max(0, parseInt($('#subBonusDays').val() || 0, 10));
        const totalDays = pkgDays + bonus;
        $('#subTotalDaysInput').val(totalDays);

        if (totalDays > 0) {
            const method = $('#subCalcMethod').val();
            const todayStr = '<?= date('Y-m-d') ?>';
            let baseDateStr = todayStr;
            if (method === 'accumulate' && _currTenantExp && _currTenantExp >= todayStr) {
                baseDateStr = _currTenantExp;
            }
            const dt = new Date(baseDateStr + 'T00:00:00');
            dt.setDate(dt.getDate() + totalDays);
            $('#subExp').val(dt.toISOString().slice(0, 10));
        }

        const price = Math.max(0, parseFloat($('#subNormalPrice').val() || 0));
        const dType = $('#subDiscType').val();
        const dVal  = Math.max(0, parseFloat($('#subDiscVal').val() || 0));
        let disc = 0;
        if (dType === 'nominal') disc = dVal;
        else if (dType === 'percent') disc = price * (Math.min(100, dVal) / 100);
        const net = Math.max(0, Math.round(price - disc));
        $('#subTotalInput').val(net);
        $('#subTotalDisp').text(KlinikUI.formatRupiah(net));
    }

    $(document).on('click', '.js-edit-tenant', function () {
        const d = $(this).data();
        $('#editTenantDb').val(d.db || '-');
        $('#editTenantName').val(d.name || '');
        $('#editTenantCode').val(d.code || '');
        $('#editTenantOwner').val(d.owner || '');
        $('#editTenantPhone').val(d.phone || '');
        $('#editTenantMode').val(d.mode || 'umum');
        $('#formEditTenant').attr('action', '<?= base_url('tenants/update/') ?>' + d.id);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditTenant')).show();
    });

    $(document).on('click', '.js-delete-tenant', function () {
        const d = $(this).data();
        $('#delTenantName').text(d.name || '-');
        $('#delTenantCode').text(d.code || '-');
        $('#delTenantDb').text(d.db || '-');
        $('#formDeleteTenant').attr('action', '<?= base_url('tenants/delete/') ?>' + d.id);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDeleteTenant')).show();
    });

    $('.js-edit-sub').on('click', function () {
        const d = $(this).data();
        _currTenantExp = d.exp || '';
        $('#subTenantName').text(d.name);
        $('#subTenantDb').text(d.db || '-');
        $('#subTenantCode').text(d.code || '-');
        $('#subCurrExpDisp').text(d.exp ? d.exp.split('-').reverse().join('-') : 'Unlimited');
        const days = d.days;
        if (days !== '' && days !== undefined) {
            if (days < 0) {
                $('#subCurrDaysBadge').attr('class', 'badge rounded-pill badge-rose').text('Expired ' + Math.abs(days) + ' Hari');
            } else {
                $('#subCurrDaysBadge').attr('class', 'badge rounded-pill badge-emerald').text('Sisa ' + days + ' Hari Lagi');
            }
        } else {
            $('#subCurrDaysBadge').attr('class', 'badge rounded-pill badge-teal').text('Unlimited');
        }
        $('#subPlan').val('');
        $('#subBonusDays').val(0);
        $('#subNormalPrice').val(0);
        $('#subDiscType').val('none');
        $('#subDiscVal').val(0);
        $('#subExp').val(d.exp || '');
        $('#subStatus').val(d.status || 'active');
        $('#formEditSub').attr('action', '<?= base_url('tenants/subscription/') ?>' + d.id);
        recalcLicenseModal();
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditSub')).show();
    });

    $('#subPlan').on('change', function () {
        const price = $(this).find('option:selected').data('price') ?? 0;
        $('#subNormalPrice').val(price);
        recalcLicenseModal();
    });
    $('#subCalcMethod, #subBonusDays, #subNormalPrice, #subDiscType, #subDiscVal').on('input change', recalcLicenseModal);

    // Auto-slug & DB name generator + subscription calculator
    let codeTouched = false;
    let dbTouched = false;
    $('#addTenantCode').on('input', () => { codeTouched = true; });
    $('#addTenantDb').on('input', () => { dbTouched = true; });

    $('#addTenantName').on('input', function () {
        const slug = $(this).val().toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '');
        if (!codeTouched) $('#addTenantCode').val(slug);
        if (!dbTouched) $('#addTenantDb').val(slug ? 'db_klinik_' + slug : '');
    });

    function recalcTenantAdd() {
        const $opt = $('#addTenantPlan option:selected');
        const days = parseInt($opt.data('days') || 30, 10);
        const startVal = $('#addTenantStart').val();
        if (startVal) {
            const dt = new Date(startVal + 'T00:00:00');
            dt.setDate(dt.getDate() + days);
            $('#addTenantExp').val(dt.toISOString().slice(0, 10));
        }
        const price = Math.max(0, parseFloat($('#addTenantPrice').val() || 0));
        const dType = $('#addTenantDiscType').val();
        const dVal  = Math.max(0, parseFloat($('#addTenantDiscVal').val() || 0));
        let disc = 0;
        if (dType === 'nominal') disc = dVal;
        else if (dType === 'percent') disc = price * (Math.min(100, dVal) / 100);
        const total = Math.max(0, Math.round(price - disc));
        $('#addTenantTotalInput').val(total);
        $('#addTenantTotalDisp').text(KlinikUI.formatRupiah(total));
    }

    $('#addTenantPlan').on('change', function () {
        const price = $(this).find('option:selected').data('price') ?? 0;
        $('#addTenantPrice').val(price);
        recalcTenantAdd();
    });
    $('#addTenantStart, #addTenantPrice, #addTenantDiscType, #addTenantDiscVal').on('input change', recalcTenantAdd);

    $('#btnSyncDevOnly').on('click', function (e) {
        e.preventDefault();
        $.post('<?= base_url('tenants/sync-dev') ?>')
            .done(r => KlinikUI.toastSuccess(r.message))
            .fail(x => KlinikUI.toastError(x.responseJSON?.message));
    });

    $('#btnTestTelegram').on('click', function () {
        const $b = $(this);
        const $m = $('#modalTelegramAlert');
        KlinikUI.setBtnLoading($b, true, 'Kirim...');
        $.post('<?= base_url('tenants/telegram/test') ?>', {
            bot_token: $m.find('input[name="bot_token"]').val(),
            chat_id: $m.find('input[name="chat_id"]').val()
        })
            .done(r => KlinikUI.toastSuccess(r.message))
            .fail(x => KlinikUI.toastError(x.responseJSON?.message))
            .always(() => KlinikUI.setBtnLoading($b, false));
    });

    $('.js-edit-plan').on('click', function () {
        const d = $(this).data();
        $('#mpId').val(d.id);
        $('#mpFormTitle').text('Edit Paket: ' + d.name);
        $('#mpName').val(d.name);
        $('#mpDays').val(d.days);
        $('#mpPrice').val(d.price);
        $('#mpDesc').val(d.desc || '');
        $('#mpColor').val(d.color || 'primary');
    });

    $('#btnResetPlan').on('click', function () {
        $('#mpId').val(0);
        $('#mpFormTitle').text('Tambah Paket Baru');
        $('#formMasterPlan')[0].reset();
    });

    $('#btnDropdownMaint').on('click', function (e) {
        e.preventDefault();
        const isCurrentlyOn = <?= ! empty($maintenance['enabled']) ? 'true' : 'false' ?>;
        const currMsg = <?= json_encode($maintenance['message'] ?? 'Sistem sedang dalam pemeliharaan (maintenance) terjadwal.') ?>;
        Swal.fire({
            icon: isCurrentlyOn ? 'success' : 'warning',
            title: isCurrentlyOn ? 'Matikan Mode Maintenance?' : 'Aktifkan Mode Maintenance?',
            html: isCurrentlyOn
                ? '<p class="small text-muted mb-0">Seluruh tenant akan kembali dapat mengakses sistem secara normal.</p>'
                : '<p class="small text-muted mb-2">Seluruh akses tenant akan dikunci sementara (akun <code>dev</code> &amp; Pusat tetap bisa masuk).</p>' +
                  '<input id="swalMaintMsg" type="text" class="form-control form-control-sm" value="' + $('<div>').text(currMsg).html() + '" placeholder="Pesan maintenance...">',
            showCancelButton: true,
            confirmButtonColor: isCurrentlyOn ? '#0f766e' : '#e11d48',
            confirmButtonText: isCurrentlyOn ? 'Ya, Kembalikan Normal' : 'Ya, Aktifkan Maintenance',
            cancelButtonText: 'Batal',
            preConfirm: () => isCurrentlyOn ? '' : document.getElementById('swalMaintMsg').value
        }).then(res => {
            if (!res.isConfirmed) return;
            const $form = $('#cardMaintMode form');
            $form.find('input[name="enabled"]').prop('checked', !isCurrentlyOn);
            if (!isCurrentlyOn && res.value !== undefined) {
                $form.find('input[name="message"]').val(res.value);
            }
            $form.submit();
        });
    });
    $('#btnSyncAllTenants').on('click', function () {
        const $btn = $(this);
        KlinikUI.confirm({
            title: 'Sinkronkan Skema Semua Tenant?',
            text: 'Sistem akan menjalankan migrasi database terbaru ke seluruh database klinik client yang aktif.',
            confirmButtonText: 'Ya, Sinkronkan Sekarang'
        }).then(res => {
            if (!res.isConfirmed) return;
            KlinikUI.setBtnLoading($btn, true, 'Menyinkronkan...');
            $.post('<?= base_url('tenants/sync-all') ?>')
                .done(r => {
                    KlinikUI.toastSuccess(r.message);
                    setTimeout(() => location.reload(), 900);
                })
                .fail(x => KlinikUI.toastError(x.responseJSON?.message || 'Sebagian sinkronisasi gagal.'))
                .always(() => KlinikUI.setBtnLoading($btn, false));
        });
    });
});
</script>
<?= $this->endSection() ?>
