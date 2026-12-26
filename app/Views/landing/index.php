<!DOCTYPE html>
<html lang="id" data-bs-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#0f766e">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <link rel="manifest" href="<?= base_url('manifest.json') ?>">
    <link rel="apple-touch-icon" href="<?= base_url('assets/img/pwa-icon-192.png') ?>">
    <title>SIMKLINIK &amp; RME Pro — Sistem Informasi Klinik Umum, Pratama &amp; Dental Multi-Tenant</title>
    <meta name="description"
        content="Platform RME & Manajemen Klinik All-in-One: Booking Online MJKN, Display TV, Odontogram Dental FDI, Farmasi FEFO, Kasir Shift, Absensi GPS & Payroll.">
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/img/favicon.svg?v=2') ?>">
    <link rel="icon" type="image/png" sizes="64x64" href="<?= base_url('assets/img/favicon.png?v=2') ?>">
    <link rel="shortcut icon" href="<?= base_url('favicon.ico?v=2') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
    :root {
        --ink: #0b192c;
        --muted: #5b6b7f;
        --teal: #0f766e;
        --emerald: #059669;
        --surface: #f8fafc;
        --line: rgba(15, 23, 42, 0.08);
    }

    * {
        box-sizing: border-box;
    }

    html {
        scroll-behavior: smooth;
    }

    body {
        font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
        color: var(--ink);
        background: #ffffff;
        overflow-x: hidden;
        -webkit-font-smoothing: antialiased;
    }

    .tabular-nums {
        font-variant-numeric: tabular-nums;
    }

    /* Navbar */
    .lp-nav {
        background: rgba(255, 255, 255, 0.9);
        backdrop-filter: blur(16px);
        border-bottom: 1px solid var(--line);
        position: sticky;
        top: 0;
        z-index: 1030;
    }

    .lp-logo-mark {
        width: 38px;
        height: 38px;
        border-radius: 11px;
        background: linear-gradient(135deg, #10b981 0%, #0f766e 100%);
        color: #fff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        box-shadow: 0 8px 20px -6px rgba(15, 118, 110, 0.45);
    }

    .lp-nav-link {
        font-size: 0.88rem;
        font-weight: 600;
        color: #334155;
        padding: 7px 13px !important;
        border-radius: 8px;
        transition: all 0.2s ease;
    }

    .lp-nav-link:hover {
        color: var(--teal);
        background: #f0fdfa;
    }

    /* Hero Split */
    .lp-hero {
        padding: 60px 0 64px;
        background:
            radial-gradient(circle at 14% 18%, rgba(16, 185, 129, 0.25) 0%, transparent 42%),
            radial-gradient(circle at 86% 82%, rgba(14, 165, 233, 0.18) 0%, transparent 44%),
            linear-gradient(135deg, #05181b 0%, #0b2f35 55%, #0f6b63 100%);
        color: #ffffff;
        position: relative;
        overflow: hidden;
    }

    .lp-hero::before {
        content: '';
        position: absolute;
        inset: 0;
        background-image:
            linear-gradient(rgba(255, 255, 255, 0.03) 1px, transparent 1px),
            linear-gradient(90deg, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
        background-size: 36px 36px;
        pointer-events: none;
    }

    .lp-hero>* {
        position: relative;
        z-index: 2;
    }

    .lp-hero-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 5px 13px;
        border-radius: 999px;
        background: rgba(94, 234, 212, 0.14);
        border: 1px solid rgba(94, 234, 212, 0.34);
        color: #5eead4;
        font-size: 0.76rem;
        font-weight: 700;
    }

    .lp-hero-title {
        font-size: clamp(2rem, 3.6vw, 2.95rem);
        font-weight: 800;
        letter-spacing: -0.03em;
        line-height: 1.14;
        color: #ffffff;
    }

    .lp-hero-title span {
        background: linear-gradient(120deg, #5eead4 0%, #34d399 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .lp-hero-stat {
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.16);
        border-radius: 12px;
        padding: 10px 8px;
        text-align: center;
        backdrop-filter: blur(8px);
    }

    .lp-btn-cta {
        background: linear-gradient(135deg, #10b981 0%, #0d9488 100%);
        color: #fff;
        border: none;
        border-radius: 12px;
        padding: 12px 24px;
        font-weight: 700;
        font-size: 0.92rem;
        box-shadow: 0 14px 28px -10px rgba(16, 185, 129, 0.5);
        transition: all 0.2s ease;
    }

    .lp-btn-cta:hover {
        transform: translateY(-2px);
        filter: brightness(1.06);
        color: #fff;
    }

    .lp-btn-ghost {
        background: rgba(255, 255, 255, 0.1);
        color: #ffffff;
        border: 1px solid rgba(255, 255, 255, 0.28);
        border-radius: 12px;
        padding: 12px 22px;
        font-weight: 700;
        font-size: 0.92rem;
        transition: all 0.2s ease;
    }

    .lp-btn-ghost:hover {
        border-color: #5eead4;
        color: #5eead4;
        background: rgba(94, 234, 212, 0.12);
    }

    /* Hero Interactive Browser */
    .lp-browser {
        background: #061c20;
        border-radius: 20px;
        padding: 12px;
        box-shadow: 0 32px 64px -22px rgba(6, 28, 32, 0.36);
        border: 1px solid rgba(15, 118, 110, 0.28);
    }

    .lp-browser-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 2px 8px 10px;
        color: rgba(255, 255, 255, 0.72);
        font-size: 0.73rem;
    }

    .lp-browser-dots {
        display: flex;
        gap: 5px;
    }

    .lp-browser-dots span {
        width: 9px;
        height: 9px;
        border-radius: 50%;
    }

    .lp-browser-screen {
        background: #f8fafc;
        border-radius: 14px;
        padding: 16px;
        color: var(--ink);
    }

    .lp-role-switcher {
        background: #e2e8f0;
        padding: 3px;
        border-radius: 10px;
        display: flex;
        gap: 3px;
        width: 100%;
    }

    .lp-role-btn {
        flex: 1;
        border: none;
        background: transparent;
        padding: 6px 10px;
        border-radius: 8px;
        font-size: 0.75rem;
        font-weight: 700;
        color: #475569;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .lp-role-btn.active {
        background: #ffffff;
        color: #0f766e;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.08);
    }

    /* Sections */
    .lp-section {
        padding: 56px 0;
    }

    .lp-kicker {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.72rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: var(--teal);
        background: #f0fdfa;
        border: 1px solid #ccfbf1;
        padding: 4px 12px;
        border-radius: 999px;
        margin-bottom: 10px;
    }

    .lp-module-card {
        background: #ffffff;
        border: 1px solid var(--line);
        border-radius: 16px;
        padding: 20px;
        height: 100%;
        transition: all 0.22s ease;
    }

    .lp-module-card:hover {
        transform: translateY(-3px);
        border-color: #99f6e4;
        box-shadow: 0 18px 32px -18px rgba(15, 118, 110, 0.24);
    }

    .lp-icon-sm {
        width: 42px;
        height: 42px;
        border-radius: 11px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.18rem;
        margin-bottom: 12px;
    }

    /* Regulation Banner */
    .lp-reg-band {
        background: linear-gradient(125deg, #061c20 0%, #0d3b3e 60%, #0f766e 100%);
        color: #ffffff;
        padding: 42px 0;
    }

    .lp-reg-pill {
        background: rgba(255, 255, 255, 0.09);
        border: 1px solid rgba(255, 255, 255, 0.16);
        border-radius: 14px;
        padding: 14px 16px;
        height: 100%;
    }

    /* Comparison */
    .lp-compare-bad {
        background: #fff1f2;
        border: 1px solid #fecdd3;
        border-radius: 18px;
        padding: 24px;
        height: 100%;
    }

    .lp-compare-good {
        background: linear-gradient(155deg, #062125 0%, #0f524c 100%);
        color: #ffffff;
        border-radius: 18px;
        padding: 24px;
        height: 100%;
    }

    /* Demo Tiles */
    .lp-demo-tile {
        background: #ffffff;
        border: 1px solid var(--line);
        border-radius: 15px;
        padding: 16px 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        text-decoration: none;
        color: inherit;
        transition: all 0.2s ease;
    }

    .lp-demo-tile:hover {
        border-color: #0d9488;
        background: #f0fdfa;
        transform: translateY(-2px);
    }

    /* Pricing */
    .lp-price-card {
        background: #ffffff;
        border: 1px solid var(--line);
        border-radius: 20px;
        overflow: hidden;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        transition: transform 0.22s ease, box-shadow 0.22s ease;
    }

    .lp-price-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 20px 36px -18px rgba(15, 23, 42, 0.14);
    }

    .lp-price-card.is-popular {
        border: 2px solid #059669;
        box-shadow: 0 24px 42px -18px rgba(5, 150, 105, 0.30);
    }

    .lp-price-stripe {
        height: 5px;
        background: #e2e8f0;
    }

    .lp-price-card.is-popular .lp-price-stripe {
        background: linear-gradient(90deg, #10b981, #0f766e);
    }

    /* Floating WA */
    .lp-wa-float {
        position: fixed;
        right: 20px;
        bottom: 20px;
        z-index: 1040;
        background: linear-gradient(135deg, #22c55e, #16a34a);
        color: #fff;
        border-radius: 999px;
        padding: 11px 18px;
        font-weight: 700;
        font-size: 0.86rem;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 14px 28px -8px rgba(22, 163, 74, 0.55);
        transition: transform 0.2s ease;
    }

    .lp-wa-float:hover {
        transform: translateY(-2px);
        color: #fff;
    }
    </style>
</head>

<body>

    <?php
$waDemoText = rawurlencode(
    "Halo SimKlinik & RME, saya siap berlangganan dan ingin aktivasi\n"
    . "Nama Klinik: \n"
    . "Lokasi / Kota : \n"
    . "Owner : \n"
    . "No. WA / Email : \n"
    . "Paket Pilihan : (Free Trial 1 Bulan / 1 Bulan / 6 Bulan / 1 Tahun / 2 Tahun)\n"
    . "Bantu Migrasi Data : (Ya / Tidak)"
);
$waDemoUrl  = "https://wa.me/{$contactWa}?text={$waDemoText}";
?>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg lp-nav py-2">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="<?= base_url('/') ?>">
                <span class="lp-logo-mark"><i class="bi bi-hospital"></i></span>
                <span style="letter-spacing:-0.02em;">SIMKLINIK <span style="color:#059669;">Pro</span></span>
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#lpNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="lpNav">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link lp-nav-link" href="#modul">12 Modul</a></li>
                    <li class="nav-item"><a class="nav-link lp-nav-link" href="#regulasi">Regulasi</a></li>
                    <li class="nav-item"><a class="nav-link lp-nav-link" href="#demo">Demo Publik</a></li>
                    <li class="nav-item"><a class="nav-link lp-nav-link" href="#harga">Harga Paket</a></li>
                    <li class="nav-item"><a class="nav-link lp-nav-link" href="#faq">FAQ</a></li>
                    <li class="nav-item"><a class="nav-link lp-nav-link" href="#kontak">Kontak</a></li>
                </ul>
                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= $isLoggedIn ? base_url('dashboard') : base_url('login') ?>"
                        class="btn btn-outline-dark btn-sm px-3 fw-semibold" style="border-radius:9px;">
                        <i class="bi bi-box-arrow-in-right me-1"></i>Login
                    </a>
                    <a href="<?= esc($waDemoUrl) ?>" target="_blank" class="btn btn-success btn-sm px-3 fw-semibold"
                        style="border-radius:9px;">
                        <i class="bi bi-whatsapp me-1"></i>Coba Demo Gratis
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Split: Value Prop + Dense Interactive Showcase -->
    <section class="lp-hero">
        <div class="container">
            <div class="row align-items-center g-4">
                <div class="col-lg-6">
                    <span class="lp-hero-badge mb-3">
                        <i class="bi bi-shield-check"></i>PMK 24/2022 &bull; SATUSEHAT &amp; BPJS &bull; Multi-Tenant
                        SaaS
                    </span>
                    <h1 class="lp-hero-title mb-3">
                        Platform RME &amp; Operasional <span>Klinik Umum, Pratama &amp; Dental.</span>
                    </h1>
                    <p class="mb-4" style="color:rgba(255,255,255,0.82);font-size:1rem;line-height:1.65;">
                        Satu sistem lengkap tanpa aplikasi terpisah: mulai dari <strong>Booking Online Pasien</strong>,
                        <strong>Kiosk QR</strong>, <strong>Display TV Antrian &amp; Jadwal Dokter</strong>, <strong>RME
                            + Odontogram FDI</strong>, <strong>Farmasi FEFO</strong>, <strong>Kasir Shift &amp;
                            Cicilan</strong>, hingga <strong>Absensi GPS &amp; Slip Gaji</strong>.
                    </p>

                    <div class="d-flex flex-wrap gap-2 mb-4">
                        <a href="<?= esc($waDemoUrl) ?>" target="_blank" class="btn lp-btn-cta">
                            <i class="bi bi-whatsapp me-2"></i>Jadwalkan Demo Gratis
                        </a>
                        <a href="<?= base_url('booking') ?>" target="_blank" class="btn lp-btn-ghost">
                            <i class="bi bi-calendar2-check me-2"></i>Tes Booking Online
                        </a>
                    </div>

                    <div class="row g-2">
                        <div class="col-6 col-sm-3">
                            <div class="lp-hero-stat">
                                <div class="fw-bold fs-5 tabular-nums" style="color:#5eead4;">12+</div>
                                <div style="font-size:0.7rem;color:rgba(255,255,255,0.75);">Modul Klinik</div>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="lp-hero-stat">
                                <div class="fw-bold fs-5 tabular-nums" style="color:#7dd3fc;">141+</div>
                                <div style="font-size:0.7rem;color:rgba(255,255,255,0.75);">ICD-10 &amp; ICD-9</div>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="lp-hero-stat">
                                <div class="fw-bold fs-5 text-white tabular-nums">Multi-DB</div>
                                <div style="font-size:0.7rem;color:rgba(255,255,255,0.75);">SaaS Terisolasi</div>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="lp-hero-stat">
                                <div class="fw-bold fs-5 tabular-nums" style="color:#fca5a5;">24/7</div>
                                <div style="font-size:0.7rem;color:rgba(255,255,255,0.75);">NOC + Telegram</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="lp-browser">
                        <div class="lp-browser-bar">
                            <div class="lp-browser-dots">
                                <span style="background:#ef4444;"></span>
                                <span style="background:#f59e0b;"></span>
                                <span style="background:#10b981;"></span>
                            </div>
                            <span class="fw-semibold">Preview Interaktif SIMKLINIK Pro</span>
                            <span class="badge bg-success">Online</span>
                        </div>

                        <div class="lp-browser-screen">
                            <div class="lp-role-switcher mb-3">
                                <button type="button" class="lp-role-btn active" data-role="dokter"><i
                                        class="bi bi-heart-pulse me-1"></i>Dokter &amp; Dental</button>
                                <button type="button" class="lp-role-btn" data-role="kasir"><i
                                        class="bi bi-cash-coin me-1"></i>Kasir &amp; Farmasi</button>
                                <button type="button" class="lp-role-btn" data-role="owner"><i
                                        class="bi bi-buildings me-1"></i>HR GPS &amp; SaaS</button>
                            </div>

                            <!-- Role 1: Dokter & Dental -->
                            <div class="lp-role-pane" id="role-dokter">
                                <div class="p-3 rounded-3 bg-white border mb-2">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="fw-bold small"><i
                                                class="bi bi-clipboard2-pulse text-success me-1"></i>Odontogram FDI
                                            &amp; RME Pasien</span>
                                        <span class="badge bg-warning-subtle text-warning-emphasis border"
                                            style="font-size:0.68rem;">Mode Baca-Saja Dokter Lain</span>
                                    </div>
                                    <div class="d-flex flex-wrap gap-1 mb-2">
                                        <?php foreach (['18','17','16 CAR','15','14','13','12','11','21','22','23','24','25','26 FIL','27','28'] as $tooth): ?>
                                        <span
                                            class="badge <?= str_contains($tooth, 'CAR') ? 'bg-danger-subtle text-danger border-danger-subtle' : (str_contains($tooth, 'FIL') ? 'bg-primary-subtle text-primary border-primary-subtle' : 'bg-light text-dark') ?> border tabular-nums"
                                            style="font-size:0.68rem;">
                                            <?= $tooth ?>
                                        </span>
                                        <?php endforeach; ?>
                                    </div>
                                    <div class="row g-2 text-center small">
                                        <div class="col-4">
                                            <div class="p-2 rounded bg-light border"><strong>CPPT SOAP</strong>
                                                <div class="text-muted" style="font-size:0.68rem;">101+ ICD-10</div>
                                            </div>
                                        </div>
                                        <div class="col-4">
                                            <div class="p-2 rounded bg-light border"><strong>E-Resep</strong>
                                                <div class="text-muted" style="font-size:0.68rem;">Sync Farmasi</div>
                                            </div>
                                        </div>
                                        <div class="col-4">
                                            <div class="p-2 rounded bg-light border"><strong>TTD Digital</strong>
                                                <div class="text-muted" style="font-size:0.68rem;">Informed Consent
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div
                                    class="p-2 px-3 rounded-3 bg-white border d-flex justify-content-between align-items-center small">
                                    <span><i class="bi bi-tv text-primary me-1"></i>Display TV Jadwal Dokter &amp;
                                        Antrian Suara</span>
                                    <span class="badge bg-success-subtle text-success">Auto-Call</span>
                                </div>
                            </div>

                            <!-- Role 2: Kasir & Farmasi -->
                            <div class="lp-role-pane d-none" id="role-kasir">
                                <div class="row g-2 mb-2">
                                    <div class="col-6">
                                        <div class="p-2 rounded bg-white border">
                                            <div class="text-muted" style="font-size:0.68rem;">Shift Kasir</div>
                                            <div class="fw-bold text-success small">Shift Pagi (07:00-14:00)</div>
                                            <div class="text-muted" style="font-size:0.68rem;">Wajib buka shift dulu
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="p-2 rounded bg-white border">
                                            <div class="text-muted" style="font-size:0.68rem;">Pembayaran</div>
                                            <div class="fw-bold text-warning small">Lunas &amp; Cicilan DP</div>
                                            <div class="text-muted" style="font-size:0.68rem;">Auto status Cicilan</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="p-2 px-3 rounded bg-white border mb-2 small d-flex justify-content-between">
                                    <span><i class="bi bi-capsule text-warning me-1"></i>Farmasi FEFO, PO Master
                                        Supplier &amp; Opname</span>
                                    <span class="badge bg-primary-subtle text-primary">Batch ED</span>
                                </div>
                                <div class="p-2 px-3 rounded bg-white border small d-flex justify-content-between">
                                    <span><i class="bi bi-file-earmark-excel text-success me-1"></i>Laporan Per Shift
                                        Kasir &amp; Export Excel</span>
                                    <span class="badge bg-light text-dark border">.XLSX</span>
                                </div>
                            </div>

                            <!-- Role 3: HR GPS & SaaS -->
                            <div class="lp-role-pane d-none" id="role-owner">
                                <div class="row g-2 mb-2">
                                    <div class="col-6">
                                        <div class="p-2 rounded bg-white border">
                                            <div class="text-muted" style="font-size:0.68rem;">Absensi GPS</div>
                                            <div class="fw-bold text-success small">Radius Klinik 100 m</div>
                                            <div class="text-muted" style="font-size:0.68rem;">1-klik set koordinat
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="p-2 rounded bg-white border">
                                            <div class="text-muted" style="font-size:0.68rem;">Auto-Payroll</div>
                                            <div class="fw-bold text-primary small">Gaji + Jasa Medis</div>
                                            <div class="text-muted" style="font-size:0.68rem;">Cetak Slip Gaji</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="p-2 px-3 rounded bg-white border mb-2 small d-flex justify-content-between">
                                    <span><i class="bi bi-buildings text-danger me-1"></i>Multi-Tenant Database Terpisah
                                        &amp; Billing</span>
                                    <span class="badge bg-dark">Landlord</span>
                                </div>
                                <div class="p-2 px-3 rounded bg-white border small d-flex justify-content-between">
                                    <span><i class="bi bi-telegram text-info me-1"></i>NOC Server Monitor &amp; Bot
                                        Alert Telegram</span>
                                    <span class="badge bg-success-subtle text-success">24/7</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 12 Complete Modules Grid -->
    <section class="lp-section" style="background:var(--surface);" id="modul">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
                <div>
                    <span class="lp-kicker"><i class="bi bi-grid-3x3-gap-fill"></i>Ekosistem Lengkap</span>
                    <h2 class="fw-bold mb-1" style="letter-spacing:-0.02em;">12 Modul Utama Siap Pakai di Klinik Anda
                    </h2>
                    <p class="text-muted small mb-0">Tidak ada lagi celah operasional — semua alur dari pasien datang
                        sampai tutup buku tersedia.</p>
                </div>
                <a href="<?= esc($waDemoUrl) ?>" target="_blank" class="btn btn-outline-teal btn-sm fw-semibold"
                    style="border-color:#0f766e;color:#0f766e;">
                    Minta Penjelasan Detail <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>

            <div class="row g-3">
                <?php
            $modules = [
                ['bi-calendar2-check', 'bg-success-subtle text-success', 'Booking Online Pasien', 'Pasien daftar dari HP, pilih poli & dokter, input NIK/BPJS, dan langsung dapat nomor antrian poli.'],
                ['bi-tablet-landscape', 'bg-primary-subtle text-primary', 'Kiosk & Cek Antrian QR', 'Mesin cetak tiket antrian mandiri ber-QR Code di lobi + halaman cek antrian live dari HP pasien.'],
                ['bi-tv', 'bg-info-subtle text-info-emphasis', 'Display TV Antrian & Dokter', 'Panggilan suara otomatis (Web Speech API) & Display TV Jadwal Praktik Dokter lengkap dengan foto.'],
                ['bi-clipboard2-pulse', 'bg-danger-subtle text-danger', 'RME & Odontogram FDI', 'Assessment TTV, Odontogram gigi dewasa & anak, galeri foto klinis/rontgen, serta Mode Baca-Saja.'],
                ['bi-journal-medical', 'bg-warning-subtle text-warning-emphasis', 'CPPT SOAP & 141+ ICD', 'Catatan terstruktur dengan 101+ ICD-10 & 40+ ICD-9-CM standar Kemenkes, penguncian final & Addendum.'],
                ['bi-pen', 'bg-secondary-subtle text-secondary', 'E-Resep, Lab & TTD Digital', 'E-Resep terhubung ke farmasi, order lab otomatis masuk tagihan, plus surat medis & tanda tangan layar.'],
                ['bi-capsule', 'bg-success-subtle text-success', 'Farmasi FEFO & Supplier', 'Potong stok batch ED terdekat, PO dari Master Supplier, Penerimaan Barang, Kartu Stok, Opname & Retur.'],
                ['bi-tools', 'bg-primary-subtle text-primary', 'BMHP & Kalibrasi Alkes', 'Kontrol stok Bahan Medis Habis Pakai serta jadwal perawatan dan kalibrasi peralatan medis klinik.'],
                ['bi-cash-coin', 'bg-warning-subtle text-warning-emphasis', 'Kasir Wajib Shift & Cicilan', 'Wajib Buka Shift Kasir (Master Shift), support DP/Cicilan bertahap, kwitansi & Laporan Per Shift Excel.'],
                ['bi-award', 'bg-info-subtle text-info-emphasis', 'Paket Perawatan & Member', 'Kelola paket tindakan berulang (seperti kontrol behel/scaling/facial) dan sisa kuota sesi pasien.'],
                ['bi-fingerprint', 'bg-danger-subtle text-danger', 'Absensi GPS & Payroll Staf', 'Clock-in/out validasi radius GPS klinik, otomatis hitung uang shift, lembur, jasa medis & cetak slip gaji.'],
                ['bi-buildings', 'bg-dark-subtle text-dark', 'SaaS Multi-Tenant & NOC', 'Database terpisah per klinik, White-Label logo/nama, billing paket, NOC Monitor & Bot Alert Telegram.'],
            ];
            ?>
                <?php foreach ($modules as $m): ?>
                <div class="col-sm-6 col-lg-3">
                    <div class="lp-module-card">
                        <div class="lp-icon-sm <?= $m[1] ?>"><i class="bi <?= $m[0] ?>"></i></div>
                        <h6 class="fw-bold mb-1"><?= $m[2] ?></h6>
                        <p class="text-muted small mb-0" style="line-height:1.5;"><?= $m[3] ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Regulation & Interoperability Band -->
    <section class="lp-reg-band" id="regulasi">
        <div class="container">
            <div class="row align-items-center g-3 mb-3">
                <div class="col-lg-8">
                    <h4 class="fw-bold mb-1"><i class="bi bi-patch-check-fill text-info me-2"></i>Kepatuhan Regulasi
                        Kesehatan &amp; Interoperabilitas</h4>
                    <p class="small mb-0" style="color:rgba(255,255,255,0.78);">Dirancang mengikuti standar resmi
                        Kementerian Kesehatan RI dan perlindungan data pasien.</p>
                </div>
            </div>
            <div class="row g-3">
                <div class="col-6 col-lg-3">
                    <div class="lp-reg-pill">
                        <div class="fw-bold small text-info">PMK No. 24 / 2022</div>
                        <div class="small" style="color:rgba(255,255,255,0.78);">Integritas RME, penguncian catatan
                            final, Addendum &amp; Audit Trail.</div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="lp-reg-pill">
                        <div class="fw-bold small text-info">KMK 1186 &amp; 1423 / 2022</div>
                        <div class="small" style="color:rgba(255,255,255,0.78);">Katalog 101+ ICD-10 &amp; 40+ ICD-9-CM
                            standar PPK Dokter FKTP.</div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="lp-reg-pill">
                        <div class="fw-bold small text-info">SATUSEHAT &amp; BPJS PCare</div>
                        <div class="small" style="color:rgba(255,255,255,0.78);">Struktur data &amp; modul simulasi
                            siap integrasi (Bridging Ready) saat kredensial faskes tersedia.</div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="lp-reg-pill">
                        <div class="fw-bold small text-info">UU PDP No. 27 / 2022</div>
                        <div class="small" style="color:rgba(255,255,255,0.78);">RBAC dinamis, isolasi database per
                            tenant &amp; proteksi file unggahan.</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Comparison & Live Demo Split -->
    <section class="lp-section bg-white" id="demo">
        <div class="container">
            <div class="row g-4 mb-5">
                <div class="col-lg-6">
                    <div class="lp-compare-bad">
                        <h5 class="fw-bold text-danger mb-3"><i class="bi bi-x-circle-fill me-2"></i>Kendala Cara Manual
                            / Software Terpisah</h5>
                        <div class="row g-2 small text-dark">
                            <div class="col-12"><i class="bi bi-dash-circle text-danger me-2"></i>Pasien menumpuk di
                                loket karena tidak ada booking antrian online.</div>
                            <div class="col-12"><i class="bi bi-dash-circle text-danger me-2"></i>Rekam medis
                                kertas/Excel sulit dilacak dan rawan melanggar PMK 24/2022.</div>
                            <div class="col-12"><i class="bi bi-dash-circle text-danger me-2"></i>Stok obat kedaluwarsa
                                tidak terdeteksi dan selisih kasir sulit diaudit.</div>
                            <div class="col-12"><i class="bi bi-dash-circle text-danger me-2"></i>Rekap absensi, jasa
                                medis dokter &amp; gaji staf masih hitung manual tiap bulan.</div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="lp-compare-good">
                        <h5 class="fw-bold mb-3" style="color:#5eead4;"><i
                                class="bi bi-check-circle-fill me-2"></i>Keunggulan Pakai SIMKLINIK Pro</h5>
                        <div class="row g-2 small" style="color:rgba(255,255,255,0.9);">
                            <div class="col-12"><i class="bi bi-check2 text-info me-2"></i>Booking Online, Kiosk QR
                                &amp; Display TV membuat antrian rapi &amp; profesional.</div>
                            <div class="col-12"><i class="bi bi-check2 text-info me-2"></i>RME lengkap dengan Odontogram
                                FDI, TTD Digital &amp; penguncian catatan.</div>
                            <div class="col-12"><i class="bi bi-check2 text-info me-2"></i>Farmasi FEFO, Kasir wajib
                                Shift, Cicilan DP &amp; Laporan Shift instan.</div>
                            <div class="col-12"><i class="bi bi-check2 text-info me-2"></i>Absensi GPS otomatis
                                menghitung uang shift, jasa medis &amp; slip gaji.</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
                <div>
                    <span class="lp-kicker"><i class="bi bi-play-circle-fill"></i>Live Demo Publik</span>
                    <h3 class="fw-bold mb-0">Coba Langsung Layar Publik &amp; Pasien</h3>
                </div>
                <a href="<?= base_url('login') ?>" class="btn btn-dark btn-sm px-3 fw-semibold"
                    style="border-radius:10px;">
                    <i class="bi bi-box-arrow-in-right me-1"></i>Login
                </a>
            </div>

            <div class="row g-3">
                <div class="col-md-6 col-lg-4">
                    <a href="<?= base_url('booking') ?>" target="_blank" class="lp-demo-tile">
                        <div>
                            <div class="fw-bold small"><i class="bi bi-calendar-plus text-success me-2"></i>Booking
                                Online Pasien</div><small class="text-muted">Reservasi jadwal &amp; nomor antrian
                                otomatis</small>
                        </div>
                        <i class="bi bi-arrow-up-right-circle fs-5 text-success"></i>
                    </a>
                </div>
                <div class="col-md-6 col-lg-4">
                    <a href="<?= base_url('antrian/display') ?>" target="_blank" class="lp-demo-tile">
                        <div>
                            <div class="fw-bold small"><i class="bi bi-tv text-primary me-2"></i>Display TV Antrian
                                Suara</div><small class="text-muted">Panggilan suara antrian poli otomatis</small>
                        </div>
                        <i class="bi bi-arrow-up-right-circle fs-5 text-primary"></i>
                    </a>
                </div>
                <div class="col-md-6 col-lg-4">
                    <a href="<?= base_url('jadwal-dokter/display') ?>" target="_blank" class="lp-demo-tile">
                        <div>
                            <div class="fw-bold small"><i class="bi bi-calendar-week text-info me-2"></i>Display TV
                                Jadwal Dokter</div><small class="text-muted">Foto dokter, jam praktik &amp; status
                                live</small>
                        </div>
                        <i class="bi bi-arrow-up-right-circle fs-5 text-info"></i>
                    </a>
                </div>
                <div class="col-md-6 col-lg-4">
                    <a href="<?= base_url('antrian/kiosk') ?>" target="_blank" class="lp-demo-tile">
                        <div>
                            <div class="fw-bold small"><i class="bi bi-tablet-landscape text-warning me-2"></i>Anjungan
                                Mandiri (Kiosk)</div><small class="text-muted">Cetak tiket antrian mandiri
                                ber-QR</small>
                        </div>
                        <i class="bi bi-arrow-up-right-circle fs-5 text-warning"></i>
                    </a>
                </div>
                <div class="col-md-6 col-lg-4">
                    <a href="<?= base_url('antrian/cek') ?>" target="_blank" class="lp-demo-tile">
                        <div>
                            <div class="fw-bold small"><i class="bi bi-qr-code-scan text-danger me-2"></i>Cek Antrian
                                Live Mobile</div><small class="text-muted">Pantau sisa antrian langsung dari HP</small>
                        </div>
                        <i class="bi bi-arrow-up-right-circle fs-5 text-danger"></i>
                    </a>
                </div>
                <div class="col-md-6 col-lg-4">
                    <a href="<?= esc($waDemoUrl) ?>" target="_blank" class="lp-demo-tile">
                        <div>
                            <div class="fw-bold small"><i class="bi bi-whatsapp text-success me-2"></i>Minta Akun Demo
                                Lengkap</div><small class="text-muted">Hubungi <?= esc($contactPhone) ?> untuk akses
                                penuh</small>
                        </div>
                        <i class="bi bi-chat-dots-fill fs-5 text-success"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Pricing (Synced with saas_plans) -->
    <section class="lp-section" style="background:var(--surface);" id="harga">
        <div class="container">
            <div class="text-center mx-auto mb-4" style="max-width:640px;">
                <span class="lp-kicker"><i class="bi bi-tag-fill"></i>Paket Langganan</span>
                <h2 class="fw-bold mb-1">Pilih Paket Sesuai Skala Klinik Anda</h2>
                <p class="text-muted small mb-0">Harga &amp; durasi tersinkron langsung dari Master Paket Langganan
                    SaaS.</p>
            </div>

            <div class="row g-3 justify-content-center">
                <?php
            $displayPlans = $plans !== [] ? $plans : [
                ['name' => 'Paket 1 Bulan', 'duration_days' => 30, 'price' => 150000, 'badge_color' => 'primary', 'description' => 'Cocok untuk klinik baru yang ingin mencoba efisiensi sistem.'],
                ['name' => 'Paket 3 Bulan', 'duration_days' => 90, 'price' => 400000, 'badge_color' => 'warning', 'description' => 'Hemat Rp 50.000 untuk kelancaran operasional triwulan.'],
                ['name' => 'Paket 1 Tahun', 'duration_days' => 365, 'price' => 1500000, 'badge_color' => 'success', 'description' => 'Paling Populer! Hemat Rp 300.000 untuk klinik berkembang.'],
            ];
            $colClass = count($displayPlans) >= 4 ? 'col-md-6 col-lg-3' : 'col-md-6 col-lg-4';
            ?>
                <?php
            $includedFeatures = [
                'RME Lengkap + Odontogram Dental FDI',
                'Booking Online, Kiosk QR & Display TV',
                '101+ ICD-10 & 40+ ICD-9-CM Kemenkes',
                'Farmasi FEFO, PO Supplier & BMHP',
                'Kasir Wajib Shift, Cicilan DP & Laporan',
                'Absensi GPS & Hitung Gaji + Slip Gaji',
                'Siap Integrasi SATUSEHAT & BPJS PCare',
                'Database Terpisah + White-Label Klinik',
            ];
            ?>
                <?php foreach ($displayPlans as $pl): ?>
                <?php
                $badgeCol  = (string) ($pl['badge_color'] ?? 'primary');
                $descText  = (string) ($pl['description'] ?? 'Akses penuh seluruh modul klinik.');
                $priceVal  = (float) ($pl['price'] ?? 0);
                $isTrial   = $priceVal <= 0 || stripos((string) $pl['name'], 'trial') !== false;
                $isPopular = ! $isTrial && ($badgeCol === 'success' || stripos($descText, 'populer') !== false || (int) ($pl['duration_days'] ?? 0) >= 365);
                $waPlanMsg = rawurlencode(
                    "Halo SimKlinik & RME, saya siap berlangganan dan ingin aktivasi\n"
                    . "Nama Klinik: \n"
                    . "Lokasi / Kota : \n"
                    . "Owner : \n"
                    . "No. WA / Email : \n"
                    . "Paket Pilihan : " . $pl['name'] . " (" . (int) ($pl['duration_days'] ?? 30) . " Hari)\n"
                    . "Bantu Migrasi Data : (Ya / Tidak)"
                );
                ?>
                <div class="<?= $colClass ?>">
                    <div class="lp-price-card <?= $isPopular ? 'is-popular' : '' ?>">
                        <div class="lp-price-stripe"></div>
                        <div class="p-4 d-flex flex-column justify-content-between flex-grow-1">
                            <div>
                                <?php if ($isTrial): ?>
                                <span
                                    class="badge bg-info-subtle text-info-emphasis border border-info-subtle mb-2 px-3 py-1">Free
                                    Trial 14 Hari</span>
                                <?php elseif ($isPopular): ?>
                                <span class="badge bg-success mb-2 px-3 py-1">Paling Populer &amp; Hemat</span>
                                <?php else: ?>
                                <span
                                    class="badge bg-<?= esc($badgeCol) ?>-subtle text-<?= esc($badgeCol === 'dark' ? 'dark' : $badgeCol) ?> border mb-2 px-3 py-1">
                                    <?= (int) ($pl['duration_days'] ?? 30) ?> Hari
                                </span>
                                <?php endif; ?>
                                <h5 class="fw-bold mb-1"><?= esc($pl['name']) ?></h5>
                                <div class="small text-muted mb-2">Masa aktif <?= (int) ($pl['duration_days'] ?? 30) ?>
                                    hari</div>
                                <div class="fs-3 fw-bold tabular-nums mb-2" style="color:var(--teal);">
                                    <?= $priceVal <= 0 ? 'Gratis' : ('Rp ' . number_format($priceVal, 0, ',', '.')) ?>
                                </div>
                                <p class="small text-muted mb-3"><?= esc($descText) ?></p>

                                <div class="border-top pt-3 mb-3">
                                    <div class="small fw-bold mb-2 text-dark">Fitur yang didapatkan:</div>
                                    <ul class="list-unstyled d-flex flex-column gap-1 mb-0" style="font-size:0.78rem;">
                                        <?php foreach ($includedFeatures as $feat): ?>
                                        <li class="text-secondary"><i
                                                class="bi bi-check-circle-fill text-success me-1"></i><?= esc($feat) ?>
                                        </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            </div>
                            <a href="https://wa.me/<?= esc($contactWa) ?>?text=<?= $waPlanMsg ?>" target="_blank"
                                class="btn <?= $isPopular ? 'lp-btn-cta py-2' : ($isTrial ? 'btn-outline-success fw-semibold py-2' : 'btn-outline-dark fw-semibold py-2') ?> w-100"
                                style="border-radius:11px;">
                                <i
                                    class="bi bi-whatsapp me-1"></i><?= $isTrial ? 'Coba Free Trial 14 Hari' : 'Pilih Paket Ini' ?>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- FAQ -->
    <section class="lp-section bg-white" id="faq">
        <div class="container">
            <div class="row g-4 align-items-start">
                <div class="col-lg-4">
                    <span class="lp-kicker"><i class="bi bi-question-circle-fill"></i>FAQ</span>
                    <h3 class="fw-bold mb-2">Pertanyaan yang Sering Diajukan</h3>
                    <p class="small text-muted mb-3">Masih ada pertanyaan teknis atau permintaan kustomisasi untuk
                        klinik Anda? Langsung hubungi kami.</p>
                    <a href="<?= esc($waDemoUrl) ?>" target="_blank" class="btn btn-success btn-sm px-3 fw-semibold"
                        style="border-radius:10px;">
                        <i class="bi bi-whatsapp me-1"></i>Tanya Langsung: <?= esc($contactPhone) ?>
                    </a>
                </div>
                <div class="col-lg-8">
                    <div class="accordion" id="lpFaq">
                        <div class="accordion-item rounded-3 mb-2 border">
                            <h2 class="accordion-header"><button class="accordion-button fw-semibold" type="button"
                                    data-bs-toggle="collapse" data-bs-target="#fq1">Apakah cocok untuk Klinik Gigi
                                    (Dental) maupun Klinik Umum?</button></h2>
                            <div id="fq1" class="accordion-collapse collapse show" data-bs-parent="#lpFaq">
                                <div class="accordion-body small text-muted">Ya. Dilengkapi Odontogram Visual FDI (gigi
                                    dewasa &amp; anak), galeri foto Before–After/Rontgen, Paket Perawatan kontrol
                                    berulang, serta form poli Umum, Anak, Kandungan, Penyakit Dalam, dan IGD.</div>
                            </div>
                        </div>
                        <div class="accordion-item rounded-3 mb-2 border">
                            <h2 class="accordion-header"><button class="accordion-button collapsed fw-semibold"
                                    type="button" data-bs-toggle="collapse" data-bs-target="#fq2">Apakah data antar
                                    klinik pembeli terpisah dan bisa pakai nama klinik sendiri?</button></h2>
                            <div id="fq2" class="accordion-collapse collapse" data-bs-parent="#lpFaq">
                                <div class="accordion-body small text-muted">Ya. Setiap klinik klien mendapat database
                                    terpisah (Multi-Tenant Database-per-Tenant) dan bisa mengatur nama klinik, alamat,
                                    serta logo sendiri (White-Label).</div>
                            </div>
                        </div>
                        <div class="accordion-item rounded-3 mb-2 border">
                            <h2 class="accordion-header"><button class="accordion-button collapsed fw-semibold"
                                    type="button" data-bs-toggle="collapse" data-bs-target="#fq3">Bagaimana cara hitung
                                    gaji staf &amp; jasa medis dokter?</button></h2>
                            <div id="fq3" class="accordion-collapse collapse" data-bs-parent="#lpFaq">
                                <div class="accordion-body small text-muted">Saat staf melakukan Absen Masuk/Pulang
                                    (dengan validasi radius GPS), sistem langsung menghitung uang shift, lembur, jasa
                                    medis dokter dari tagihan lunas, komisi asisten, serta menerbitkan Slip Gaji.</div>
                            </div>
                        </div>
                        <div class="accordion-item rounded-3 border">
                            <h2 class="accordion-header"><button class="accordion-button collapsed fw-semibold"
                                    type="button" data-bs-toggle="collapse" data-bs-target="#fq4">Apakah sudah mendukung
                                    SATUSEHAT &amp; BPJS PCare?</button></h2>
                            <div id="fq4" class="accordion-collapse collapse" data-bs-parent="#lpFaq">
                                <div class="accordion-body small text-muted">Aplikasi sudah <strong>siap integrasi
                                        (Bridging Ready)</strong> dengan standar kode ICD-10, ICD-9-CM, kolom IHS ID,
                                    serta modul simulasi SATUSEHAT &amp; BPJS PCare. Koneksi ke server Production dapat
                                    diaktifkan bertahap setelah klinik memiliki kredensial resmi dari Kemenkes/BPJS.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Person CTA -->
    <section class="py-5" id="kontak"
        style="background:linear-gradient(135deg,#041316 0%,#0b2e33 55%,#0f6b63 100%);color:#ffffff;">
        <div class="container">
            <div class="row align-items-center g-4">
                <div class="col-lg-7">
                    <span class="badge rounded-pill px-3 py-2 mb-2"
                        style="background:rgba(94,234,212,0.16);color:#5eead4;border:1px solid rgba(94,234,212,0.3);">
                        <i class="bi bi-headset me-1"></i>Konsultasi &amp; Demo Gratis
                    </span>
                    <h2 class="fw-bold mb-2">Siap Menggunakan SIMKLINIK Pro di Klinik Anda?</h2>
                    <p class="mb-0 small" style="color:rgba(255,255,255,0.82);">
                        Hubungi Contact Person resmi kami untuk jadwal demo live, konsultasi kebutuhan klinik, atau
                        penawaran paket berlangganan SaaS &amp; instalasi mandiri.
                    </p>
                </div>
                <div class="col-lg-5">
                    <div class="p-4 rounded-4"
                        style="background:rgba(255,255,255,0.09);border:1px solid rgba(255,255,255,0.2);">
                        <div class="small text-uppercase mb-1" style="color:#5eead4;letter-spacing:0.06em;">Contact
                            Person / WhatsApp</div>
                        <div class="fs-2 fw-bold tabular-nums mb-3">
                            <i class="bi bi-whatsapp text-success me-2"></i><?= esc($contactPhone) ?>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="<?= esc($waDemoUrl) ?>" target="_blank"
                                class="btn btn-success fw-bold px-4 py-2 flex-grow-1" style="border-radius:11px;">
                                <i class="bi bi-whatsapp me-1"></i>Chat WhatsApp Sekarang
                            </a>
                            <a href="tel:<?= esc($contactPhone) ?>" class="btn btn-outline-light fw-semibold px-3 py-2"
                                style="border-radius:11px;">
                                <i class="bi bi-telephone"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Rich Multi-Column Footer -->
    <footer class="py-5 bg-dark text-white-50 small">
        <div class="container">
            <div class="row g-4 pb-4 border-bottom border-secondary-subtle">
                <div class="col-lg-4">
                    <div class="d-flex align-items-center gap-2 text-white fw-bold fs-6 mb-2">
                        <span class="lp-logo-mark" style="width:32px;height:32px;font-size:1rem;"><i
                                class="bi bi-hospital"></i></span>
                        SIMKLINIK &amp; RME Pro
                    </div>
                    <p class="mb-0" style="line-height:1.6;">Platform Rekam Medis Elektronik &amp; Manajemen Operasional
                        Klinik Umum, Pratama, dan Dental berbasis SaaS Multi-Tenant.</p>
                </div>
                <div class="col-6 col-lg-2">
                    <div class="text-white fw-bold mb-2">Navigasi</div>
                    <ul class="list-unstyled d-flex flex-column gap-1 mb-0">
                        <li><a href="#modul" class="text-white-50 text-decoration-none">12 Modul</a></li>
                        <li><a href="#regulasi" class="text-white-50 text-decoration-none">Regulasi</a></li>
                        <li><a href="#harga" class="text-white-50 text-decoration-none">Paket Harga</a></li>
                        <li><a href="#faq" class="text-white-50 text-decoration-none">FAQ</a></li>
                    </ul>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="text-white fw-bold mb-2">Akses Demo</div>
                    <ul class="list-unstyled d-flex flex-column gap-1 mb-0">
                        <li><a href="<?= base_url('booking') ?>" target="_blank"
                                class="text-white-50 text-decoration-none">Booking Online Pasien</a></li>
                        <li><a href="<?= base_url('antrian/display') ?>" target="_blank"
                                class="text-white-50 text-decoration-none">Display TV Antrian</a></li>
                        <li><a href="<?= base_url('jadwal-dokter/display') ?>" target="_blank"
                                class="text-white-50 text-decoration-none">Display TV Jadwal Dokter</a></li>
                        <li><a href="<?= base_url('login') ?>" class="text-white-50 text-decoration-none">Login
                                Aplikasi</a></li>
                    </ul>
                </div>
                <div class="col-lg-3">
                    <div class="text-white fw-bold mb-2">Hubungi Kami</div>
                    <div class="mb-1 text-white fw-semibold tabular-nums"><i
                            class="bi bi-whatsapp text-success me-1"></i><?= esc($contactPhone) ?></div>
                    <div>Dukungan Demo, Implementasi &amp; Support Teknis Klinik.</div>
                </div>
            </div>
            <div class="pt-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>&copy; <?= date('Y') ?> <strong class="text-white">SIMKLINIK &amp; RME Pro</strong>. All rights
                    reserved.</div>
                <div>Contact Person: <a href="<?= esc($waDemoUrl) ?>" target="_blank"
                        class="text-white text-decoration-none fw-semibold"><?= esc($contactPhone) ?></a></div>
            </div>
        </div>
    </footer>

    <a href="<?= esc($waDemoUrl) ?>" target="_blank" class="lp-wa-float" title="Chat WhatsApp Sales">
        <i class="bi bi-whatsapp fs-5"></i>
        <span>Contact Person: <?= esc($contactPhone) ?></span>
    </a>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.querySelectorAll('.lp-role-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.lp-role-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            const role = this.dataset.role;
            document.querySelectorAll('.lp-role-pane').forEach(p => p.classList.add('d-none'));
            document.getElementById('role-' + role)?.classList.remove('d-none');
        });
    });
    </script>
</body>

</html>