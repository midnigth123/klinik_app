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
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#0f766e">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="SIMKlinik Pro">
    <link rel="manifest" href="<?= base_url('manifest.json') ?>">
    <link rel="apple-touch-icon" href="<?= base_url('assets/img/pwa-icon-192.png') ?>">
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
    <link href="<?= base_url('assets/css/klinik.css?v=17') ?>" rel="stylesheet">
    <?= $this->renderSection('styles') ?>
</head>
<body>
<a href="#mainContent" class="visually-hidden-focusable btn btn-teal btn-sm position-fixed top-0 start-0 m-2" style="z-index:2000;">Lewati ke konten utama</a>
<div id="a11yLiveRegion" class="visually-hidden" aria-live="polite" aria-atomic="true"></div>

<!-- Fixed Left Sidebar -->
<aside class="kl-sidebar no-print">
    <a href="<?= base_url('dashboard') ?>" class="kl-sidebar-brand">
        <?php if (! empty($clinicSetting['logo_path'])): ?>
            <span class="kl-brand-icon" style="background:#ffffff;padding:4px;"><img src="<?= base_url($clinicSetting['logo_path']) ?>" alt="Logo" style="width:100%;height:100%;object-fit:contain;border-radius:8px;"></span>
        <?php else: ?>
            <span class="kl-brand-icon"><i class="bi bi-hospital"></i></span>
        <?php endif; ?>
        <div class="kl-brand-text">
            <div class="kl-brand-title text-truncate" style="max-width: 175px;"><?= esc($clinicSetting['clinic_name'] ?? 'Klinik RME') ?></div>
            <div class="kl-brand-sub">RME &amp; SIMKLINIK v2.0</div>
        </div>
    </a>

    <nav class="kl-sidebar-nav">
        <?php if (can_menu('dashboard')): ?>
        <div class="kl-nav-section">Utama</div>
        <a href="<?= base_url('dashboard') ?>" class="kl-nav-link <?= $isActive('dashboard') ?>">
            <i class="bi bi-grid-1x2-fill kl-ic-sky"></i><span class="kl-nav-text">Dashboard</span>
        </a>
        <?php endif; ?>

        <?php
        $showRajalMenu = can_any_menu(['antrian_rj', 'rme_rj']);
        $showIgdMenu   = $isIgdEnabled && can_any_menu(['antrian_igd', 'rme_igd']);
        ?>
        <?php if ($showRajalMenu || $showIgdMenu || can_menu('janji_temu') || can_menu('laboratorium') || can_menu('display_tv') || can_menu('antrian_publik')): ?>
        <div class="kl-nav-section">Pelayanan Pasien</div>
        <?php endif; ?>

        <?php if ($showRajalMenu): ?>
        <!-- Submenu Rawat Jalan -->
        <a href="#submenuRajal" data-bs-toggle="collapse" role="button"
           aria-expanded="<?= $isRajalOpen ? 'true' : 'false' ?>"
           class="kl-nav-link kl-nav-toggle <?= $isRajalOpen ? 'active' : '' ?>">
            <span class="kl-nav-left">
                <i class="bi bi-hospital kl-ic-teal"></i><span class="kl-nav-text">Rawat Jalan</span>
            </span>
            <i class="bi bi-chevron-down kl-nav-chevron"></i>
        </a>
        <div class="collapse <?= $isRajalOpen ? 'show' : '' ?>" id="submenuRajal">
            <div class="kl-submenu">
                <?php if (can_menu('antrian_rj')): ?>
                <a href="<?= base_url('antrian?type=rawat_jalan') ?>" class="kl-sub-link <?= ($uri === 'antrian' && $qType !== 'igd') ? 'active' : '' ?>"><i class="bi bi-people kl-ic-teal"></i>Pasien &amp; Antrian RJ</a>
                <?php endif; ?>
                <?php if (can_menu('rme_rj')): ?>
                <a href="<?= base_url('rme?type=rawat_jalan') ?>" class="kl-sub-link <?= ($uri === 'rme' && $qType !== 'igd') ? 'active' : '' ?>"><i class="bi bi-clipboard2-pulse kl-ic-cyan"></i>RME Rawat Jalan</a>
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
                <i class="bi bi-heart-pulse-fill kl-ic-rose"></i><span class="kl-nav-text">IGD (Gawat Darurat)</span>
            </span>
            <i class="bi bi-chevron-down kl-nav-chevron"></i>
        </a>
        <div class="collapse <?= $isIgdOpen ? 'show' : '' ?>" id="submenuIgd">
            <div class="kl-submenu">
                <?php if (can_menu('antrian_igd')): ?>
                <a href="<?= base_url('antrian?type=igd') ?>" class="kl-sub-link <?= ($uri === 'antrian' && $qType === 'igd') ? 'active' : '' ?>"><i class="bi bi-exclamation-octagon kl-ic-rose"></i>Pasien &amp; Triase IGD</a>
                <?php endif; ?>
                <?php if (can_menu('rme_igd')): ?>
                <a href="<?= base_url('rme?type=igd') ?>" class="kl-sub-link <?= ($uri === 'rme' && $qType === 'igd') ? 'active' : '' ?>"><i class="bi bi-clipboard2-pulse kl-ic-orange"></i>RME IGD</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (can_menu('janji_temu')): ?>
        <a href="<?= base_url('janji-temu') ?>" class="kl-nav-link <?= $isActive('janji-temu') ?>">
            <i class="bi bi-calendar2-check kl-ic-emerald"></i><span class="kl-nav-text">Janji Temu &amp; WA</span>
        </a>
        <?php endif; ?>

        <?php if (can_menu('laboratorium')): ?>
        <a href="<?= base_url('laboratorium') ?>" class="kl-nav-link <?= $isActive('laboratorium') ?>">
            <i class="bi bi-droplet-half kl-ic-violet"></i><span class="kl-nav-text">Order Laboratorium</span>
        </a>
        <?php endif; ?>

        <?php if (can_any_menu(['display_tv', 'antrian_publik'])): ?>
        <a href="#submenuDisplayPublik" data-bs-toggle="collapse" role="button"
           aria-expanded="false"
           class="kl-nav-link kl-nav-toggle">
            <span class="kl-nav-left">
                <i class="bi bi-tv kl-ic-blue"></i><span class="kl-nav-text">Display &amp; Layanan Publik</span>
            </span>
            <i class="bi bi-chevron-down kl-nav-chevron"></i>
        </a>
        <div class="collapse" id="submenuDisplayPublik">
            <div class="kl-submenu">
                <?php if (can_menu('display_tv')): ?>
                <a href="<?= base_url('antrian/display') ?>" target="_blank" class="kl-sub-link"><i class="bi bi-tv kl-ic-blue"></i>Display Antrian TV</a>
                <a href="<?= base_url('jadwal-dokter/display') ?>" target="_blank" class="kl-sub-link"><i class="bi bi-calendar-week kl-ic-emerald"></i>Display Jadwal Dokter</a>
                <?php endif; ?>
                <?php if (can_menu('antrian_publik')): ?>
                <a href="<?= base_url('antrian/cek') ?>" target="_blank" class="kl-sub-link"><i class="bi bi-qr-code-scan kl-ic-cyan"></i>Cek Antrian Online</a>
                <a href="<?= base_url('antrian/kiosk') ?>" target="_blank" class="kl-sub-link"><i class="bi bi-tablet-landscape kl-ic-teal"></i>Anjungan Kiosk</a>
                <a href="<?= base_url('booking') ?>" target="_blank" class="kl-sub-link"><i class="bi bi-calendar-plus kl-ic-sky"></i>Booking Online Pasien</a>
                <?php endif; ?>
            </div>
        </div>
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
                <i class="bi bi-capsule kl-ic-emerald"></i><span class="kl-nav-text">Farmasi &amp; Obat</span>
            </span>
            <i class="bi bi-chevron-down kl-nav-chevron"></i>
        </a>
        <div class="collapse <?= $isFarmasiOpen ? 'show' : '' ?>" id="submenuFarmasi">
            <div class="kl-submenu">
                <?php if (can_menu('farmasi_resep')): ?>
                <a href="<?= base_url('farmasi') ?>" class="kl-sub-link <?= $uri === 'farmasi' ? 'active' : '' ?>"><i class="bi bi-prescription2 kl-ic-emerald"></i>Antrian E-Resep</a>
                <?php endif; ?>
                <?php if (can_menu('farmasi_po')): ?>
                <a href="<?= base_url('farmasi/po') ?>" class="kl-sub-link <?= $isActive('farmasi/po') ?>"><i class="bi bi-cart-plus kl-ic-sky"></i>Purchase Order (PO)</a>
                <?php endif; ?>
                <?php if (can_menu('farmasi_penerimaan')): ?>
                <a href="<?= base_url('farmasi/penerimaan') ?>" class="kl-sub-link <?= $isActive('farmasi/penerimaan') ?>"><i class="bi bi-box-arrow-in-down kl-ic-teal"></i>Penerimaan (FEFO)</a>
                <?php endif; ?>
                <?php if (can_menu('farmasi_obat')): ?>
                <a href="<?= base_url('master/obat') ?>" class="kl-sub-link <?= $isActive('master/obat') ?>"><i class="bi bi-box-seam kl-ic-amber"></i>Master &amp; Stok Obat</a>
                <?php endif; ?>
                <?php if (can_menu('farmasi_kartu_stok')): ?>
                <a href="<?= base_url('farmasi/kartu-stok') ?>" class="kl-sub-link <?= $isActive('farmasi/kartu-stok') ?>"><i class="bi bi-journal-check kl-ic-cyan"></i>Kartu Stok &amp; ED</a>
                <?php endif; ?>
                <?php if (can_menu('farmasi_opname')): ?>
                <a href="<?= base_url('farmasi/opname') ?>" class="kl-sub-link <?= $isActive('farmasi/opname') ?>"><i class="bi bi-clipboard2-check kl-ic-indigo"></i>Stock Opname</a>
                <?php endif; ?>
                <?php if (can_menu('farmasi_retur')): ?>
                <a href="<?= base_url('farmasi/retur') ?>" class="kl-sub-link <?= $isActive('farmasi/retur') ?>"><i class="bi bi-arrow-return-left kl-ic-rose"></i>Retur Obat</a>
                <?php endif; ?>
                <?php if (can_menu('farmasi_supplier')): ?>
                <a href="<?= base_url('farmasi/supplier') ?>" class="kl-sub-link <?= $isActive('farmasi/supplier') ?>"><i class="bi bi-truck kl-ic-orange"></i>Supplier / PBF</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (can_menu('kasir')): ?>
        <a href="<?= base_url('kasir') ?>" class="kl-nav-link <?= $isActive('kasir') ?>">
            <i class="bi bi-cash-coin kl-ic-amber"></i><span class="kl-nav-text">Pembayaran (Kasir)</span>
        </a>
        <?php endif; ?>

        <?php if (can_menu('laporan')): ?>
        <a href="<?= base_url('laporan') ?>" class="kl-nav-link <?= $isActive('laporan') ?>">
            <i class="bi bi-bar-chart-line kl-ic-orange"></i><span class="kl-nav-text">Laporan Klinik</span>
        </a>
        <?php endif; ?>

        <?php if (can_menu('keuangan_operasional')): ?>
        <a href="<?= base_url('keuangan-operasional') ?>" class="kl-nav-link <?= $isActive('keuangan-operasional') ?>">
            <i class="bi bi-wallet2 kl-ic-pink"></i><span class="kl-nav-text">Keuangan &amp; Shift</span>
        </a>
        <?php endif; ?>

        <?php if (can_any_menu(['hr_absensi', 'hr_payroll'])): ?>
        <a href="<?= base_url('hr') ?>" class="kl-nav-link <?= $isActive('hr') ?>">
            <i class="bi bi-fingerprint kl-ic-teal"></i><span class="kl-nav-text">Absensi &amp; Penggajian</span>
        </a>
        <?php endif; ?>

        <?php if (can_menu('inventaris_medis')): ?>
        <a href="<?= base_url('inventaris-medis') ?>" class="kl-nav-link <?= $isActive('inventaris-medis') ?>">
            <i class="bi bi-tools kl-ic-violet"></i><span class="kl-nav-text">BMHP &amp; Alat Medis</span>
        </a>
        <?php endif; ?>

        <?php
        $sistemKeys = ['sistem_cabang', 'bridging', 'sistem_users', 'sistem_rbac', 'audit_logs'];
        $showSistem = can_any_menu($sistemKeys);
        ?>
        <?php if (can_menu('master_pasien') || can_menu('paket_perawatan') || can_menu('master_klinik') || $showSistem): ?>
        <div class="kl-nav-section">Data &amp; Pengaturan</div>
        <?php endif; ?>

        <?php if (can_menu('master_pasien')): ?>
        <a href="<?= base_url('master/pasien') ?>" class="kl-nav-link <?= $isActive('master/pasien') ?>">
            <i class="bi bi-person-vcard kl-ic-cyan"></i><span class="kl-nav-text">Data Pasien</span>
        </a>
        <?php endif; ?>

        <?php if (can_menu('paket_perawatan')): ?>
        <a href="<?= base_url('paket-perawatan') ?>" class="kl-nav-link <?= $isActive('paket-perawatan') ?>">
            <i class="bi bi-award kl-ic-amber"></i><span class="kl-nav-text">Paket &amp; Membership</span>
        </a>
        <?php endif; ?>

        <?php if (can_menu('master_klinik')): ?>
        <a href="#submenuMasterKlinik" data-bs-toggle="collapse" role="button"
           aria-expanded="<?= $isMasterKlinikOpen ? 'true' : 'false' ?>"
           class="kl-nav-link kl-nav-toggle <?= $isMasterKlinikOpen ? 'active' : '' ?>">
            <span class="kl-nav-left">
                <i class="bi bi-hospital kl-ic-indigo"></i><span class="kl-nav-text">Master Klinik</span>
            </span>
            <i class="bi bi-chevron-down kl-nav-chevron"></i>
        </a>
        <div class="collapse <?= $isMasterKlinikOpen ? 'show' : '' ?>" id="submenuMasterKlinik">
            <div class="kl-submenu">
                <a href="<?= base_url('master/poli') ?>" class="kl-sub-link <?= $isActive('master/poli') ?>"><i class="bi bi-building-add kl-ic-teal"></i>Poli / Spesialis</a>
                <a href="<?= base_url('master/dokter') ?>" class="kl-sub-link <?= $isActive('master/dokter') ?>"><i class="bi bi-heart-pulse kl-ic-rose"></i>Dokter &amp; Jadwal</a>
                <a href="<?= base_url('master/tindakan') ?>" class="kl-sub-link <?= $isActive('master/tindakan') ?>"><i class="bi bi-bandaid kl-ic-amber"></i>Tindakan &amp; Tarif</a>
                <a href="<?= base_url('master/lab') ?>" class="kl-sub-link <?= $isActive('master/lab') ?>"><i class="bi bi-eyedropper kl-ic-violet"></i>Master Lab</a>
                <a href="<?= base_url('master/icd') ?>" class="kl-sub-link <?= $isActive('master/icd') ?>"><i class="bi bi-journal-medical kl-ic-sky"></i>Master ICD-10 &amp; 9</a>
                <a href="<?= base_url('master/shift') ?>" class="kl-sub-link <?= $isActive('master/shift') ?>"><i class="bi bi-clock-history kl-ic-emerald"></i>Master Shift Kasir</a>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($showSistem): ?>
        <a href="#submenuSistem" data-bs-toggle="collapse" role="button"
           aria-expanded="<?= $isSistemOpen ? 'true' : 'false' ?>"
           class="kl-nav-link kl-nav-toggle <?= $isSistemOpen ? 'active' : '' ?>">
            <span class="kl-nav-left">
                <i class="bi bi-gear kl-ic-pink"></i><span class="kl-nav-text">Sistem &amp; RBAC</span>
            </span>
            <i class="bi bi-chevron-down kl-nav-chevron"></i>
        </a>
        <div class="collapse <?= $isSistemOpen ? 'show' : '' ?>" id="submenuSistem">
            <div class="kl-submenu">
                <?php if (can_menu('sistem_cabang')): ?>
                <a href="<?= base_url('master/cabang') ?>" class="kl-sub-link <?= $isActive('master/cabang') ?>"><i class="bi bi-diagram-3 kl-ic-teal"></i>Cabang &amp; Pengaturan</a>
                <?php if ($role === 'admin' && (string) session()->get('tenant_db') === ''): ?>
                <a href="<?= base_url('tenants') ?>" class="kl-sub-link <?= $isActive('tenants') ?>"><i class="bi bi-buildings kl-ic-amber"></i>Manajemen Tenant (SaaS)</a>
                <?php endif; ?>
                <?php endif; ?>
                <?php if (can_menu('bridging')): ?>
                <a href="<?= base_url('bridging') ?>" class="kl-sub-link <?= $isActive('bridging') ?>"><i class="bi bi-cloud-check kl-ic-cyan"></i>Bridging SATUSEHAT &amp; BPJS</a>
                <?php endif; ?>
                <?php if (can_menu('sistem_users')): ?>
                <a href="<?= base_url('master/users') ?>" class="kl-sub-link <?= $isActive('master/users') ?>"><i class="bi bi-shield-lock kl-ic-amber"></i>User &amp; RBAC</a>
                <?php endif; ?>
                <?php if (can_menu('sistem_rbac')): ?>
                <a href="<?= base_url('master/rbac') ?>" class="kl-sub-link <?= $isActive('master/rbac') ?>"><i class="bi bi-key kl-ic-pink"></i>Role Akses</a>
                <?php endif; ?>
                <?php if (can_menu('audit_logs')): ?>
                <a href="<?= base_url('audit-logs') ?>" class="kl-sub-link <?= $isActive('audit-logs') ?>"><i class="bi bi-journal-text kl-ic-sky"></i>Audit Log Sistem</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </nav>

    <div class="kl-sidebar-footer">
        <div class="d-flex align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2 min-width-0">
                <span class="kl-sidebar-status-dot"></span>
                <div class="text-truncate" style="font-size:0.74rem;color:#cbd5e1;">
                    <span class="fw-semibold text-white">Sistem Aktif</span>
                    <span class="d-block text-truncate" style="font-size:0.68rem;color:#94a3b8;"><?= esc($activeBranch['name'] ?? 'Cabang Pusat') ?></span>
                </div>
            </div>
            <span class="badge rounded-pill" style="background:rgba(20,184,166,0.18);color:#5eead4;border:1px solid rgba(94,234,212,0.25);font-size:0.66rem;">v2.0</span>
        </div>
    </div>
</aside>

<!-- Mobile Sidebar Backdrop -->
<div class="kl-sidebar-backdrop no-print" id="klSidebarBackdrop"></div>

<!-- Main Content -->
<div class="kl-main">
    <!-- Topbar Ringkas -->
    <header class="kl-topbar no-print">
        <div class="d-flex align-items-center gap-3" style="min-width:0;">
            <button type="button" id="btnSidebarToggle" class="kl-topbar-toggle" title="Toggle Menu" aria-label="Toggle menu navigasi">
                <i class="bi bi-layout-sidebar-inset fs-6"></i>
            </button>
            <div>
                <h6 class="mb-0 fw-bold text-dark" style="letter-spacing:-0.01em;"><?= esc($pageTitle ?? 'Dashboard') ?></h6>
                <?php if (!empty($pageSubtitle)): ?>
                    <small class="text-muted d-none d-md-inline" style="font-size:0.75rem;"><?= esc($pageSubtitle) ?></small>
                <?php endif; ?>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap justify-content-end">
            <button type="button" id="btnPwaInstall" class="btn btn-outline-teal btn-sm d-none" title="Install Aplikasi (PWA)">
                <i class="bi bi-download me-1"></i><span class="d-none d-sm-inline">Install App</span>
            </button>
            <?php if ((string) session()->get('tenant_db') !== '' && strtolower((string) session()->get('username')) === 'dev'): ?>
                <a href="<?= base_url('tenants/exit') ?>" class="btn btn-outline-danger btn-sm px-2" title="Kembali ke Database Pusat">
                    <i class="bi bi-box-arrow-left me-1"></i><span class="d-none d-xl-inline">Tenant: <?= esc(session()->get('tenant_code')) ?> (Pusat)</span>
                </a>
            <?php endif; ?>
            <button type="button" id="btnQuickJump" class="kl-quick-jump-btn d-none d-xl-inline-flex" data-bs-toggle="modal" data-bs-target="#modalQuickJump" title="Cari Menu Cepat (Ctrl+K)">
                <i class="bi bi-search text-teal"></i>
                <span>Cari Menu...</span>
                <kbd class="kl-kbd">Ctrl K</kbd>
            </button>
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

            <!-- Notifikasi Real-Time -->
            <div class="dropdown">
                <button type="button" id="btnNotifBell" class="kl-topbar-toggle position-relative" data-bs-toggle="dropdown" title="Notifikasi Klinik" aria-label="Notifikasi Klinik">
                    <i class="bi bi-bell"></i>
                    <span id="notifBadgeCount" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger d-none" style="font-size:0.62rem;">0</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow border mt-1 p-0" style="width:310px;border-radius:14px;overflow:hidden;">
                    <li class="px-3 py-2 bg-light border-bottom d-flex justify-content-between align-items-center">
                        <span class="fw-bold small">Notifikasi Klinik</span>
                        <span class="badge badge-teal" style="font-size:0.68rem;">Live</span>
                    </li>
                    <div id="notifDropdownList" style="max-height:280px;overflow-y:auto;">
                        <li class="px-3 py-3 text-center text-muted small">Memuat notifikasi...</li>
                    </div>
                </ul>
            </div>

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

    <?php $globalBroadcast = \App\Libraries\TenantService::getBroadcastState(); ?>
    <?php if (! empty($globalBroadcast['enabled']) && $globalBroadcast['message'] !== ''): ?>
        <div class="kl-broadcast-bar kl-broadcast-<?= esc($globalBroadcast['level'] ?? 'warning') ?> no-print">
            <span class="kl-broadcast-badge">
                <i class="bi bi-megaphone-fill me-1"></i>PENGUMUMAN
            </span>
            <div class="kl-broadcast-track">
                <div class="kl-broadcast-text">
                    <strong>INFO PUSAT :</strong> <?= esc($globalBroadcast['message']) ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Page Content -->
    <main id="mainContent" tabindex="-1" class="kl-content">
        <?php if (session()->get('must_change_password') && $uri !== 'profil'): ?>
            <div class="alert alert-warning border-warning d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
                <div class="small fw-semibold">
                    <i class="bi bi-shield-exclamation me-1 text-danger"></i>
                    Akun Anda masih menggunakan password bawaan/default. Demi keamanan data RME, segera ganti password Anda.
                </div>
                <a href="<?= base_url('profil') ?>" class="btn btn-warning btn-sm fw-bold">Ganti Password Sekarang</a>
            </div>
        <?php endif; ?>
        <?= $this->renderSection('content') ?>
    </main>
</div>

<!-- Quick Jump Command Palette Modal -->
<div class="modal fade no-print" id="modalQuickJump" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-3">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-teal"></i></span>
                    <input type="text" id="quickJumpInput" class="form-control border-start-0 ps-0" placeholder="Ketik nama menu atau modul (mis: Antrian, Kasir, Obat, RME)..." autocomplete="off">
                </div>
            </div>
            <div class="modal-body p-2" style="max-height:360px;overflow-y:auto;" id="quickJumpList">
                <?php if (can_menu('dashboard')): ?>
                    <a href="<?= base_url('dashboard') ?>" class="kl-cmd-item"><span class="d-flex align-items-center gap-2"><i class="bi bi-grid-1x2-fill kl-cmd-icon"></i><span class="fw-semibold">Dashboard Utama</span></span><small class="text-muted">Ringkasan</small></a>
                <?php endif; ?>
                <?php if (can_menu('janji_temu')): ?>
                    <a href="<?= base_url('janji-temu') ?>" class="kl-cmd-item"><span class="d-flex align-items-center gap-2"><i class="bi bi-calendar2-check kl-cmd-icon"></i><span class="fw-semibold">Janji Temu &amp; Pengingat WA</span></span><small class="text-muted">Pelayanan</small></a>
                <?php endif; ?>
                <?php if (can_menu('antrian_rj')): ?>
                    <a href="<?= base_url('antrian?type=rawat_jalan') ?>" class="kl-cmd-item"><span class="d-flex align-items-center gap-2"><i class="bi bi-people kl-cmd-icon"></i><span class="fw-semibold">Pasien &amp; Antrian Rawat Jalan</span></span><small class="text-muted">Pelayanan</small></a>
                <?php endif; ?>
                <?php if (can_menu('rme_rj')): ?>
                    <a href="<?= base_url('rme?type=rawat_jalan') ?>" class="kl-cmd-item"><span class="d-flex align-items-center gap-2"><i class="bi bi-clipboard2-pulse kl-cmd-icon"></i><span class="fw-semibold">RME Rawat Jalan</span></span><small class="text-muted">Pelayanan</small></a>
                <?php endif; ?>
                <?php if ($isIgdEnabled && can_menu('antrian_igd')): ?>
                    <a href="<?= base_url('antrian?type=igd') ?>" class="kl-cmd-item"><span class="d-flex align-items-center gap-2"><i class="bi bi-heart-pulse-fill kl-cmd-icon text-rose"></i><span class="fw-semibold">Pasien &amp; Triase IGD</span></span><small class="text-muted">IGD</small></a>
                <?php endif; ?>
                <?php if (can_menu('laboratorium')): ?>
                    <a href="<?= base_url('laboratorium') ?>" class="kl-cmd-item"><span class="d-flex align-items-center gap-2"><i class="bi bi-droplet-half kl-cmd-icon"></i><span class="fw-semibold">Order Laboratorium</span></span><small class="text-muted">Penunjang</small></a>
                <?php endif; ?>
                <?php if (can_menu('farmasi_resep')): ?>
                    <a href="<?= base_url('farmasi') ?>" class="kl-cmd-item"><span class="d-flex align-items-center gap-2"><i class="bi bi-prescription2 kl-cmd-icon"></i><span class="fw-semibold">Antrian E-Resep Farmasi</span></span><small class="text-muted">Farmasi</small></a>
                <?php endif; ?>
                <?php if (can_menu('farmasi_obat')): ?>
                    <a href="<?= base_url('master/obat') ?>" class="kl-cmd-item"><span class="d-flex align-items-center gap-2"><i class="bi bi-box-seam kl-cmd-icon"></i><span class="fw-semibold">Master &amp; Stok Obat</span></span><small class="text-muted">Farmasi</small></a>
                <?php endif; ?>
                <?php if (can_menu('kasir')): ?>
                    <a href="<?= base_url('kasir') ?>" class="kl-cmd-item"><span class="d-flex align-items-center gap-2"><i class="bi bi-cash-coin kl-cmd-icon"></i><span class="fw-semibold">Pembayaran (Kasir)</span></span><small class="text-muted">Kasir</small></a>
                <?php endif; ?>
                <?php if (can_menu('laporan')): ?>
                    <a href="<?= base_url('laporan') ?>" class="kl-cmd-item"><span class="d-flex align-items-center gap-2"><i class="bi bi-bar-chart-line kl-cmd-icon"></i><span class="fw-semibold">Laporan Klinik</span></span><small class="text-muted">Laporan</small></a>
                <?php endif; ?>
                <?php if (can_menu('master_pasien')): ?>
                    <a href="<?= base_url('master/pasien') ?>" class="kl-cmd-item"><span class="d-flex align-items-center gap-2"><i class="bi bi-person-vcard kl-cmd-icon"></i><span class="fw-semibold">Data Pasien</span></span><small class="text-muted">Master</small></a>
                <?php endif; ?>
                <?php if (can_menu('master_klinik')): ?>
                    <a href="<?= base_url('master/dokter') ?>" class="kl-cmd-item"><span class="d-flex align-items-center gap-2"><i class="bi bi-heart-pulse kl-cmd-icon"></i><span class="fw-semibold">Dokter &amp; Jadwal</span></span><small class="text-muted">Master</small></a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="<?= base_url('assets/js/klinik.js?v=8') ?>"></script>

<script>
    <?php if (session()->getFlashdata('success')): ?>
        KlinikUI.toastSuccess(<?= json_encode(session()->getFlashdata('success')) ?>);
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
        KlinikUI.toastError(<?= json_encode(session()->getFlashdata('error')) ?>);
    <?php endif; ?>

    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('<?= base_url('sw.js') ?>').catch(function () {});
        });
    }

    let _deferredPwaPrompt = null;
    const _btnInstall = document.getElementById('btnPwaInstall');
    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        _deferredPwaPrompt = e;
        if (_btnInstall) _btnInstall.classList.remove('d-none');
    });
    if (_btnInstall) {
        _btnInstall.addEventListener('click', async function () {
            if (!_deferredPwaPrompt) return;
            _deferredPwaPrompt.prompt();
            await _deferredPwaPrompt.userChoice;
            _deferredPwaPrompt = null;
            _btnInstall.classList.add('d-none');
        });
    }
    window.addEventListener('appinstalled', function () {
        if (_btnInstall) _btnInstall.classList.add('d-none');
    });
</script>

<?= $this->renderSection('scripts') ?>
</body>
</html>
