<?php
$uri = trim((string) service('uri')->getPath(), '/');
$qType = (string) service('request')->getGet('type');
$role = $currentUser['role'] ?? '';
$isIgdEnabled = (int) ($clinicSetting['is_igd_enabled'] ?? 1) === 1;

$isActive = static function (string $prefix) use ($uri): string {
    return str_starts_with($uri, trim($prefix, '/')) ? 'active' : '';
};

$isRajalOpen = ($uri === 'registrasi')
    || ($uri === 'antrian' && $qType !== 'igd')
    || (str_starts_with($uri, 'rme') && $qType !== 'igd' && (($visit['visit_type'] ?? '') !== 'igd'));

$isIgdOpen = $isIgdEnabled && (
    ($uri === 'registrasi/igd')
    || ($uri === 'antrian' && $qType === 'igd')
    || (str_starts_with($uri, 'rme') && ($qType === 'igd' || (($visit['visit_type'] ?? '') === 'igd')))
);

$isFarmasiOpen = str_starts_with($uri, 'farmasi') || str_starts_with($uri, 'master/obat');
$isMasterKlinikOpen = str_starts_with($uri, 'master/poli')
    || str_starts_with($uri, 'master/dokter')
    || str_starts_with($uri, 'master/tindakan')
    || str_starts_with($uri, 'master/lab')
    || str_starts_with($uri, 'master/icd');
$isSistemOpen = str_starts_with($uri, 'master/cabang')
    || str_starts_with($uri, 'master/users')
    || str_starts_with($uri, 'master/rbac')
    || str_starts_with($uri, 'audit-logs');
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <meta name="csrf-name" content="<?= csrf_token() ?>">
    <title><?= esc($pageTitle ?? 'RME Klinik') ?> — <?= esc($clinicSetting['clinic_name'] ?? 'Klinik Medika Nusantara') ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/img/favicon.svg?v=2') ?>">
    <link rel="icon" type="image/png" sizes="64x64" href="<?= base_url('assets/img/favicon.png?v=2') ?>">
    <link rel="shortcut icon" href="<?= base_url('favicon.ico?v=2') ?>">

    <!-- Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- DataTables & Select2 -->
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet">

    <!-- Custom Clinical Light Theme -->
    <link href="<?= base_url('assets/css/klinik.css?v=9') ?>" rel="stylesheet">
    <?= $this->renderSection('styles') ?>
</head>
<body>

<!-- Fixed Left Sidebar -->
<aside class="kl-sidebar no-print">
    <a href="<?= base_url('dashboard') ?>" class="kl-sidebar-brand">
        <span class="kl-brand-icon"><i class="bi bi-hospital"></i></span>
        <div class="kl-brand-text">
            <div class="kl-brand-title text-truncate" style="max-width: 175px;"><?= esc($clinicSetting['clinic_name'] ?? 'Klinik RME') ?></div>
            <div class="kl-brand-sub">RME &amp; SIMKLINIK v2.0</div>
        </div>
    </a>

    <nav class="kl-sidebar-nav">
        <?php if (can_menu('dashboard')): ?>
        <div class="kl-nav-section">Utama</div>
        <a href="<?= base_url('dashboard') ?>" class="kl-nav-link <?= $isActive('dashboard') ?>">
            <i class="bi bi-grid-1x2-fill"></i><span class="kl-nav-text">Dashboard</span>
        </a>
        <?php endif; ?>

        <?php
        $showRajalMenu = can_any_menu(['antrian_rj', 'rme_rj']);
        $showIgdMenu   = $isIgdEnabled && can_any_menu(['antrian_igd', 'rme_igd']);
        ?>
        <?php if ($showRajalMenu || $showIgdMenu || can_menu('laboratorium') || can_menu('display_tv')): ?>
        <div class="kl-nav-section">Pelayanan Pasien</div>
        <?php endif; ?>

        <?php if ($showRajalMenu): ?>
        <!-- Submenu Rawat Jalan -->
        <a href="#submenuRajal" data-bs-toggle="collapse" role="button"
           aria-expanded="<?= $isRajalOpen ? 'true' : 'false' ?>"
           class="kl-nav-link kl-nav-toggle <?= $isRajalOpen ? 'active' : '' ?>">
            <span class="kl-nav-left">
                <i class="bi bi-hospital"></i><span class="kl-nav-text">Rawat Jalan</span>
            </span>
            <i class="bi bi-chevron-down kl-nav-chevron"></i>
        </a>
        <div class="collapse <?= $isRajalOpen ? 'show' : '' ?>" id="submenuRajal">
            <div class="kl-submenu">
                <?php if (can_menu('antrian_rj')): ?>
                <a href="<?= base_url('antrian?type=rawat_jalan') ?>" class="kl-sub-link <?= ($uri === 'antrian' && $qType !== 'igd') ? 'active' : '' ?>"><i class="bi bi-people"></i>Pasien &amp; Antrian RJ</a>
                <?php endif; ?>
                <?php if (can_menu('rme_rj')): ?>
                <a href="<?= base_url('rme?type=rawat_jalan') ?>" class="kl-sub-link <?= ($uri === 'rme' && $qType !== 'igd') ? 'active' : '' ?>"><i class="bi bi-clipboard2-pulse"></i>RME Rawat Jalan</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Submenu IGD (Hanya tampil jika is_igd_enabled = 1) -->
        <?php if ($showIgdMenu): ?>
        <a href="#submenuIgd" data-bs-toggle="collapse" role="button"
           aria-expanded="<?= $isIgdOpen ? 'true' : 'false' ?>"
           class="kl-nav-link kl-nav-toggle <?= $isIgdOpen ? 'active' : '' ?>">
            <span class="kl-nav-left">
                <i class="bi bi-heart-pulse-fill text-rose"></i><span class="kl-nav-text">IGD (Gawat Darurat)</span>
            </span>
            <i class="bi bi-chevron-down kl-nav-chevron"></i>
        </a>
        <div class="collapse <?= $isIgdOpen ? 'show' : '' ?>" id="submenuIgd">
            <div class="kl-submenu">
                <?php if (can_menu('antrian_igd')): ?>
                <a href="<?= base_url('antrian?type=igd') ?>" class="kl-sub-link <?= ($uri === 'antrian' && $qType === 'igd') ? 'active' : '' ?>"><i class="bi bi-exclamation-octagon"></i>Pasien &amp; Triase IGD</a>
                <?php endif; ?>
                <?php if (can_menu('rme_igd')): ?>
                <a href="<?= base_url('rme?type=igd') ?>" class="kl-sub-link <?= ($uri === 'rme' && $qType === 'igd') ? 'active' : '' ?>"><i class="bi bi-clipboard2-pulse"></i>RME IGD</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (can_menu('laboratorium')): ?>
        <a href="<?= base_url('laboratorium') ?>" class="kl-nav-link <?= $isActive('laboratorium') ?>">
            <i class="bi bi-droplet-half"></i><span class="kl-nav-text">Order Laboratorium</span>
        </a>
        <?php endif; ?>

        <?php if (can_menu('display_tv')): ?>
        <a href="<?= base_url('antrian/display') ?>" target="_blank" class="kl-nav-link">
            <i class="bi bi-tv"></i><span class="kl-nav-text">Display Antrian TV</span>
        </a>
        <?php endif; ?>

        <?php
        $farmasiKeys = ['farmasi_resep', 'farmasi_po', 'farmasi_penerimaan', 'farmasi_obat', 'farmasi_kartu_stok', 'farmasi_opname', 'farmasi_retur', 'farmasi_supplier'];
        $showFarmasi = can_any_menu($farmasiKeys);
        ?>
        <?php if ($showFarmasi || can_menu('kasir') || can_menu('laporan')): ?>
        <div class="kl-nav-section">Penunjang, Kasir &amp; Laporan</div>
        <?php endif; ?>

        <?php if ($showFarmasi): ?>
        <a href="#submenuFarmasi" data-bs-toggle="collapse" role="button"
           aria-expanded="<?= $isFarmasiOpen ? 'true' : 'false' ?>"
           class="kl-nav-link kl-nav-toggle <?= $isFarmasiOpen ? 'active' : '' ?>">
            <span class="kl-nav-left">
                <i class="bi bi-capsule"></i><span class="kl-nav-text">Farmasi &amp; Obat</span>
            </span>
            <i class="bi bi-chevron-down kl-nav-chevron"></i>
        </a>
        <div class="collapse <?= $isFarmasiOpen ? 'show' : '' ?>" id="submenuFarmasi">
            <div class="kl-submenu">
                <?php if (can_menu('farmasi_resep')): ?>
                <a href="<?= base_url('farmasi') ?>" class="kl-sub-link <?= $uri === 'farmasi' ? 'active' : '' ?>"><i class="bi bi-prescription2"></i>Antrian E-Resep</a>
                <?php endif; ?>
                <?php if (can_menu('farmasi_po')): ?>
                <a href="<?= base_url('farmasi/po') ?>" class="kl-sub-link <?= $isActive('farmasi/po') ?>"><i class="bi bi-cart-plus"></i>Purchase Order (PO)</a>
                <?php endif; ?>
                <?php if (can_menu('farmasi_penerimaan')): ?>
                <a href="<?= base_url('farmasi/penerimaan') ?>" class="kl-sub-link <?= $isActive('farmasi/penerimaan') ?>"><i class="bi bi-box-arrow-in-down"></i>Penerimaan (FEFO)</a>
                <?php endif; ?>
                <?php if (can_menu('farmasi_obat')): ?>
                <a href="<?= base_url('master/obat') ?>" class="kl-sub-link <?= $isActive('master/obat') ?>"><i class="bi bi-box-seam"></i>Master &amp; Stok Obat</a>
                <?php endif; ?>
                <?php if (can_menu('farmasi_kartu_stok')): ?>
                <a href="<?= base_url('farmasi/kartu-stok') ?>" class="kl-sub-link <?= $isActive('farmasi/kartu-stok') ?>"><i class="bi bi-journal-check"></i>Kartu Stok &amp; ED</a>
                <?php endif; ?>
                <?php if (can_menu('farmasi_opname')): ?>
                <a href="<?= base_url('farmasi/opname') ?>" class="kl-sub-link <?= $isActive('farmasi/opname') ?>"><i class="bi bi-clipboard2-check"></i>Stock Opname</a>
                <?php endif; ?>
                <?php if (can_menu('farmasi_retur')): ?>
                <a href="<?= base_url('farmasi/retur') ?>" class="kl-sub-link <?= $isActive('farmasi/retur') ?>"><i class="bi bi-arrow-return-left"></i>Retur Obat</a>
                <?php endif; ?>
                <?php if (can_menu('farmasi_supplier')): ?>
                <a href="<?= base_url('farmasi/supplier') ?>" class="kl-sub-link <?= $isActive('farmasi/supplier') ?>"><i class="bi bi-truck"></i>Supplier / PBF</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (can_menu('kasir')): ?>
        <a href="<?= base_url('kasir') ?>" class="kl-nav-link <?= $isActive('kasir') ?>">
            <i class="bi bi-cash-coin"></i><span class="kl-nav-text">Pembayaran (Kasir)</span>
        </a>
        <?php endif; ?>

        <?php if (can_menu('laporan')): ?>
        <a href="<?= base_url('laporan') ?>" class="kl-nav-link <?= $isActive('laporan') ?>">
            <i class="bi bi-bar-chart-line"></i><span class="kl-nav-text">Laporan Klinik</span>
        </a>
        <?php endif; ?>

        <?php
        $sistemKeys = ['sistem_cabang', 'sistem_users', 'sistem_rbac', 'audit_logs'];
        $showSistem = can_any_menu($sistemKeys);
        ?>
        <?php if (can_menu('master_pasien') || can_menu('master_klinik') || $showSistem): ?>
        <div class="kl-nav-section">Data &amp; Pengaturan</div>
        <?php endif; ?>

        <?php if (can_menu('master_pasien')): ?>
        <a href="<?= base_url('master/pasien') ?>" class="kl-nav-link <?= $isActive('master/pasien') ?>">
            <i class="bi bi-person-vcard"></i><span class="kl-nav-text">Data Pasien</span>
        </a>
        <?php endif; ?>

        <?php if (can_menu('master_klinik')): ?>
        <a href="#submenuMasterKlinik" data-bs-toggle="collapse" role="button"
           aria-expanded="<?= $isMasterKlinikOpen ? 'true' : 'false' ?>"
           class="kl-nav-link kl-nav-toggle <?= $isMasterKlinikOpen ? 'active' : '' ?>">
            <span class="kl-nav-left">
                <i class="bi bi-hospital"></i><span class="kl-nav-text">Master Klinik</span>
            </span>
            <i class="bi bi-chevron-down kl-nav-chevron"></i>
        </a>
        <div class="collapse <?= $isMasterKlinikOpen ? 'show' : '' ?>" id="submenuMasterKlinik">
            <div class="kl-submenu">
                <a href="<?= base_url('master/poli') ?>" class="kl-sub-link <?= $isActive('master/poli') ?>"><i class="bi bi-building-add"></i>Poli / Spesialis</a>
                <a href="<?= base_url('master/dokter') ?>" class="kl-sub-link <?= $isActive('master/dokter') ?>"><i class="bi bi-heart-pulse"></i>Dokter &amp; Jadwal</a>
                <a href="<?= base_url('master/tindakan') ?>" class="kl-sub-link <?= $isActive('master/tindakan') ?>"><i class="bi bi-bandaid"></i>Tindakan &amp; Tarif</a>
                <a href="<?= base_url('master/lab') ?>" class="kl-sub-link <?= $isActive('master/lab') ?>"><i class="bi bi-eyedropper"></i>Master Lab</a>
                <a href="<?= base_url('master/icd') ?>" class="kl-sub-link <?= $isActive('master/icd') ?>"><i class="bi bi-journal-medical"></i>Master ICD-10 &amp; 9</a>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($showSistem): ?>
        <a href="#submenuSistem" data-bs-toggle="collapse" role="button"
           aria-expanded="<?= $isSistemOpen ? 'true' : 'false' ?>"
           class="kl-nav-link kl-nav-toggle <?= $isSistemOpen ? 'active' : '' ?>">
            <span class="kl-nav-left">
                <i class="bi bi-gear"></i><span class="kl-nav-text">Sistem &amp; RBAC</span>
            </span>
            <i class="bi bi-chevron-down kl-nav-chevron"></i>
        </a>
        <div class="collapse <?= $isSistemOpen ? 'show' : '' ?>" id="submenuSistem">
            <div class="kl-submenu">
                <?php if (can_menu('sistem_cabang')): ?>
                <a href="<?= base_url('master/cabang') ?>" class="kl-sub-link <?= $isActive('master/cabang') ?>"><i class="bi bi-diagram-3"></i>Cabang &amp; Pengaturan</a>
                <?php endif; ?>
                <?php if (can_menu('sistem_users')): ?>
                <a href="<?= base_url('master/users') ?>" class="kl-sub-link <?= $isActive('master/users') ?>"><i class="bi bi-shield-lock"></i>User &amp; RBAC</a>
                <?php endif; ?>
                <?php if (can_menu('sistem_rbac')): ?>
                <a href="<?= base_url('master/rbac') ?>" class="kl-sub-link <?= $isActive('master/rbac') ?>"><i class="bi bi-key"></i>Role Akses</a>
                <?php endif; ?>
                <?php if (can_menu('audit_logs')): ?>
                <a href="<?= base_url('audit-logs') ?>" class="kl-sub-link <?= $isActive('audit-logs') ?>"><i class="bi bi-journal-text"></i>Audit Log Sistem</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </nav>
</aside>

<!-- Main Content -->
<div class="kl-main">
    <!-- Topbar Ringkas -->
    <header class="kl-topbar no-print">
        <div class="d-flex align-items-center gap-3">
            <button type="button" id="btnSidebarToggle" class="btn btn-light btn-sm border" title="Toggle Menu" style="width:36px;height:36px;">
                <i class="bi bi-layout-sidebar-inset fs-6"></i>
            </button>
            <div>
                <h6 class="mb-0 fw-bold text-dark" style="letter-spacing:-0.01em;"><?= esc($pageTitle ?? 'Dashboard') ?></h6>
                <?php if (!empty($pageSubtitle)): ?>
                    <small class="text-muted d-none d-md-inline" style="font-size:0.76rem;"><?= esc($pageSubtitle) ?></small>
                <?php endif; ?>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <!-- Cabang Aktif / Switcher -->
            <?php if ($role === 'admin' && count($branches ?? []) > 1): ?>
                <form action="<?= base_url('switch-branch') ?>" method="post" class="d-inline">
                    <?= csrf_field() ?>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-teal-soft text-teal border-0 fw-semibold">
                            <i class="bi bi-geo-alt-fill me-1"></i>Cabang
                        </span>
                        <select name="branch_id" class="form-select form-select-sm fw-semibold" onchange="this.form.submit()">
                            <?php foreach ($branches as $b): ?>
                                <option value="<?= (int) $b['id'] ?>" <?= ((int) $b['id'] === (int) ($activeBranch['id'] ?? 0)) ? 'selected' : '' ?>>
                                    <?= esc($b['code']) ?> — <?= esc($b['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>
            <?php else: ?>
                <span class="badge badge-teal px-2 py-2 d-none d-sm-inline-flex align-items-center gap-1">
                    <i class="bi bi-geo-alt-fill"></i>
                    <span><?= esc($activeBranch['code'] ?? 'PUSAT') ?></span>
                </span>
            <?php endif; ?>

            <!-- Tombol Cepat + Registrasi Pasien -->
            <?php if (can_menu('registrasi')): ?>
                <?php if ($uri === 'antrian'): ?>
                    <button type="button" class="btn btn-teal btn-sm px-3" data-bs-toggle="modal" data-bs-target="#modalRegistrasi">
                        <i class="bi bi-plus-lg me-1"></i><span class="d-none d-md-inline">Tambah Registrasi</span>
                    </button>
                <?php else: ?>
                    <?php $regQueueUrl = can_menu('antrian_rj') ? 'antrian?type=rawat_jalan&register=1' : (can_menu('antrian_igd') ? 'antrian?type=igd&register=1' : 'registrasi'); ?>
                    <a href="<?= base_url($regQueueUrl) ?>" class="btn btn-teal btn-sm px-3">
                        <i class="bi bi-plus-lg me-1"></i><span class="d-none d-md-inline">Registrasi Pasien</span>
                    </a>
                <?php endif; ?>
            <?php endif; ?>

            <!-- User Profile & Logout -->
            <div class="dropdown">
                <button class="btn btn-white btn-sm border dropdown-toggle d-flex align-items-center gap-2 py-1 px-2" type="button" data-bs-toggle="dropdown" style="background:#ffffff;">
                    <span class="rounded-circle bg-teal-soft text-teal d-inline-flex align-items-center justify-content-center fw-bold" style="width:28px;height:28px;font-size:0.78rem;">
                        <?= strtoupper(substr($currentUser['full_name'] ?? 'U', 0, 1)) ?>
                    </span>
                    <span class="d-none d-lg-inline text-start lh-1">
                        <span class="d-block fw-semibold text-dark" style="font-size:0.8rem;"><?= esc($currentUser['full_name'] ?? '') ?></span>
                        <small class="text-muted" style="font-size:0.68rem;"><?= esc(role_label($role)) ?></small>
                    </span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow border mt-1" style="border-radius:12px;">
                    <li class="px-3 py-2 border-bottom">
                        <div class="fw-semibold small"><?= esc($currentUser['full_name'] ?? '') ?></div>
                        <div class="text-muted" style="font-size:0.75rem;"><?= esc(role_label($role)) ?> &bull; <?= esc($activeBranch['code'] ?? 'PUSAT') ?></div>
                    </li>
                    <li>
                        <a class="dropdown-item py-2 fw-medium" href="<?= base_url('profil') ?>">
                            <i class="bi bi-person-gear text-teal me-2"></i>Profil &amp; Ubah Password
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item text-danger py-2 fw-medium" href="<?= base_url('logout') ?>">
                            <i class="bi bi-box-arrow-right me-2"></i>Keluar Sistem
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </header>

    <!-- Page Content -->
    <main class="kl-content">
        <?= $this->renderSection('content') ?>
    </main>
</div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="<?= base_url('assets/js/klinik.js?v=3') ?>"></script>

<script>
    <?php if (session()->getFlashdata('success')): ?>
        KlinikUI.toastSuccess(<?= json_encode(session()->getFlashdata('success')) ?>);
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
        KlinikUI.toastError(<?= json_encode(session()->getFlashdata('error')) ?>);
    <?php endif; ?>
</script>

<?= $this->renderSection('scripts') ?>
</body>
</html>
