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
    <title>Masuk — SIMKlinik Pro</title>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/img/favicon.svg?v=2') ?>">
    <link rel="icon" type="image/png" sizes="64x64" href="<?= base_url('assets/img/favicon.png?v=2') ?>">
    <link rel="shortcut icon" href="<?= base_url('favicon.ico?v=2') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --kl-primary: #0f766e;
            --kl-primary-dark: #115e59;
            --kl-primary-soft: #f0fdfa;
            --kl-emerald: #059669;
            --kl-bg: #f8fafc;
            --kl-border: #e2e8f0;
            --kl-text: #0f172a;
            --kl-muted: #64748b;
        }

        * { box-sizing: border-box; }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background-color: var(--kl-bg);
            color: var(--kl-text);
            min-height: 100vh;
            margin: 0;
            overflow-x: hidden;
        }

        .login-shell {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1.12fr 0.88fr;
        }

        @media (max-width: 991.98px) {
            .login-shell {
                grid-template-columns: 1fr;
            }
            .login-showcase {
                display: none !important;
            }
        }

        /* Left Showcase Panel */
        .login-showcase {
            position: relative;
            background: linear-gradient(145deg, #0d5c56 0%, #0f766e 48%, #134e4a 100%);
            color: #ffffff;
            padding: 48px 56px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
        }

        .login-showcase::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image:
                radial-gradient(circle at 18% 22%, rgba(94, 234, 212, 0.18) 0%, transparent 42%),
                radial-gradient(circle at 85% 78%, rgba(16, 185, 129, 0.20) 0%, transparent 46%);
            pointer-events: none;
        }

        .showcase-grid-pattern {
            position: absolute;
            inset: 0;
            background-image: linear-gradient(rgba(255, 255, 255, 0.04) 1px, transparent 1px),
                              linear-gradient(90deg, rgba(255, 255, 255, 0.04) 1px, transparent 1px);
            background-size: 36px 36px;
            mask-image: radial-gradient(ellipse at center, black 40%, transparent 85%);
            pointer-events: none;
        }

        .brand-pill {
            position: relative;
            z-index: 2;
            display: inline-flex;
            align-items: center;
            gap: 14px;
        }

        .brand-emblem {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.14);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.24);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.45rem;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
        }

        .showcase-hero {
            position: relative;
            z-index: 2;
            max-width: 560px;
        }

        .showcase-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.2);
            font-size: 0.78rem;
            font-weight: 600;
            letter-spacing: 0.02em;
            margin-bottom: 20px;
        }

        .showcase-badge .dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #5eead4;
            box-shadow: 0 0 0 4px rgba(94, 234, 212, 0.22);
        }

        .showcase-title {
            font-size: clamp(1.85rem, 2.5vw, 2.45rem);
            font-weight: 800;
            line-height: 1.18;
            letter-spacing: -0.02em;
            margin-bottom: 16px;
        }

        .showcase-desc {
            font-size: 0.96rem;
            line-height: 1.65;
            color: rgba(255, 255, 255, 0.82);
            margin-bottom: 32px;
        }

        .feature-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
        }

        .feature-glass {
            background: rgba(255, 255, 255, 0.09);
            border: 1px solid rgba(255, 255, 255, 0.16);
            backdrop-filter: blur(8px);
            border-radius: 14px;
            padding: 16px 14px;
            transition: transform 0.2s ease, background 0.2s ease;
        }

        .feature-glass:hover {
            background: rgba(255, 255, 255, 0.14);
            transform: translateY(-2px);
        }

        .feature-glass i {
            font-size: 1.25rem;
            color: #99f6e4;
            display: block;
            margin-bottom: 8px;
        }

        .feature-glass .fg-title {
            font-weight: 700;
            font-size: 0.84rem;
            margin-bottom: 3px;
        }

        .feature-glass .fg-sub {
            font-size: 0.74rem;
            color: rgba(255, 255, 255, 0.74);
            line-height: 1.4;
        }

        .showcase-footer {
            position: relative;
            z-index: 2;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.15);
            font-size: 0.8rem;
            color: rgba(255, 255, 255, 0.78);
        }

        /* Right Form Panel */
        .login-form-pane {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 24px;
            background-image:
                linear-gradient(135deg, rgba(240, 253, 250, 0.58) 0%, rgba(248, 250, 252, 0.42) 100%),
                url('<?= base_url('assets/img/clinic-login-bg.jpg') ?>');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
        }

        .login-card {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 440px;
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border: 1px solid rgba(255, 255, 255, 0.85);
            border-radius: 22px;
            padding: 36px 34px;
            box-shadow:
                0 24px 48px -12px rgba(15, 23, 42, 0.14),
                0 6px 16px -4px rgba(15, 118, 110, 0.08);
        }

        .mobile-brand {
            display: none;
        }

        @media (max-width: 991.98px) {
            .mobile-brand {
                display: flex;
                align-items: center;
                gap: 12px;
                margin-bottom: 22px;
            }
        }

        .input-elegant-wrap {
            position: relative;
        }

        .input-elegant-wrap .input-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 1.05rem;
            pointer-events: none;
            transition: color 0.15s ease;
        }

        .input-elegant {
            height: 46px;
            padding-left: 42px;
            padding-right: 42px;
            border-radius: 11px;
            border: 1.5px solid #e2e8f0;
            background-color: #f8fafc;
            font-size: 0.92rem;
            color: var(--kl-text);
            transition: all 0.15s ease;
        }

        .input-elegant:focus {
            background-color: #ffffff;
            border-color: var(--kl-primary);
            box-shadow: 0 0 0 4px rgba(15, 118, 110, 0.1);
        }

        .input-elegant:focus + .input-icon,
        .input-elegant-wrap:focus-within .input-icon {
            color: var(--kl-primary);
        }

        .btn-toggle-pass {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: transparent;
            color: #94a3b8;
            padding: 4px 6px;
            cursor: pointer;
        }

        .btn-toggle-pass:hover {
            color: var(--kl-primary);
        }

        .btn-login-submit {
            height: 48px;
            border-radius: 12px;
            background: linear-gradient(135deg, #0f766e 0%, #0d5c56 100%);
            border: none;
            color: #ffffff;
            font-weight: 700;
            font-size: 0.95rem;
            letter-spacing: 0.01em;
            box-shadow: 0 8px 18px -6px rgba(15, 118, 110, 0.45);
            transition: transform 0.15s ease, box-shadow 0.15s ease, filter 0.15s ease;
        }

        .btn-login-submit:hover {
            filter: brightness(1.05);
            transform: translateY(-1px);
            box-shadow: 0 12px 22px -6px rgba(15, 118, 110, 0.55);
            color: #ffffff;
        }

        .btn-login-submit:active {
            transform: translateY(0);
        }

        .alert-soft {
            border-radius: 11px;
            border: 1px solid;
            padding: 10px 14px;
            font-size: 0.84rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .login-card-footer {
            margin-top: 24px;
            padding-top: 16px;
            border-top: 1px solid var(--kl-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.76rem;
            color: var(--kl-muted);
        }
    </style>
</head>
<body>

<div class="login-shell">
    <!-- Left Executive Medical Showcase -->
    <section class="login-showcase">
        <div class="showcase-grid-pattern"></div>

        <div class="brand-pill">
            <?php if (! empty($clinicSetting['logo_path'])): ?>
                <span class="brand-emblem" style="background:#ffffff;padding:5px;"><img src="<?= base_url($clinicSetting['logo_path']) ?>" alt="Logo" style="width:100%;height:100%;object-fit:contain;border-radius:8px;"></span>
            <?php else: ?>
                <span class="brand-emblem"><i class="bi bi-hospital"></i></span>
            <?php endif; ?>
            <div>
                <div class="fw-bold fs-5 lh-sm">SIMKlinik Pro</div>
                <div style="font-size: 0.8rem; opacity: 0.78;">SIMKLINIK &amp; Rekam Medis Elektronik</div>
            </div>
        </div>

        <div class="showcase-hero">
            <div class="showcase-badge">
                <span class="dot"></span>
                <span>Standar RME Indonesia &bull; Siap SATUSEHAT FHIR</span>
            </div>
            <h1 class="showcase-title">
                Pelayanan Klinis Terintegrasi dalam Satu Workspace Modern.
            </h1>
            <p class="showcase-desc">
                Kelola registrasi Rawat Jalan &amp; IGD, antrian poli, assessment multi-spesialis, CPPT SOAP dengan ICD-10/9-CM, E-Resep FEFO, laboratorium, hingga kasir Umum &amp; BPJS secara presisi dan teraudit.
            </p>

            <div class="feature-grid">
                <div class="feature-glass">
                    <i class="bi bi-clipboard2-pulse"></i>
                    <div class="fg-title">RME Terkunci</div>
                    <div class="fg-sub">CPPT SOAP, ICD-10/9 &amp; Addendum terlog</div>
                </div>
                <div class="feature-glass">
                    <i class="bi bi-capsule"></i>
                    <div class="fg-title">Farmasi FEFO</div>
                    <div class="fg-sub">Potong stok otomatis berdasar Expired Date</div>
                </div>
                <div class="feature-glass">
                    <i class="bi bi-shield-check"></i>
                    <div class="fg-title">Umum &amp; BPJS</div>
                    <div class="fg-sub">Sinkron tagihan real-time &amp; multi-cabang</div>
                </div>
            </div>
        </div>

        <div class="showcase-footer justify-content-end">
            <div><i class="bi bi-lock me-1"></i> RBAC &amp; Audit Trail Aktif</div>
        </div>
    </section>

    <!-- Right Clean Login Card -->
    <section class="login-form-pane">
        <div class="login-card">
            <div class="mobile-brand">
                <?php if (! empty($clinicSetting['logo_path'])): ?>
                    <img src="<?= base_url($clinicSetting['logo_path']) ?>" alt="Logo" style="width:42px;height:42px;object-fit:contain;border-radius:10px;border:1px solid #e2e8f0;background:#fff;padding:3px;">
                <?php else: ?>
                    <span class="rounded-3 d-inline-flex align-items-center justify-content-center text-white" style="width:42px;height:42px;background:#0f766e;">
                        <i class="bi bi-hospital fs-5"></i>
                    </span>
                <?php endif; ?>
                <div>
                    <div class="fw-bold">SIMKlinik Pro</div>
                    <small class="text-muted">SIMKLINIK &amp; RME</small>
                </div>
            </div>

            <div class="mb-4">
                <span class="badge rounded-pill mb-2 px-3 py-1" style="background:#f0fdfa;color:#0f766e;border:1px solid #99f6e4;font-weight:600;font-size:0.75rem;">
                    Portal Tenaga Medis &amp; Staf
                </span>
                <h3 class="fw-bold mb-1" style="letter-spacing:-0.02em;">Selamat Datang Kembali</h3>
                <p class="text-muted small mb-0">Masuk ke workspace klinik menggunakan akun resmi Anda.</p>
            </div>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert-soft mb-3" style="background:#fff1f2;border-color:#fecdd3;color:#be123c;">
                    <i class="bi bi-exclamation-circle-fill fs-6"></i>
                    <span><?= esc(session()->getFlashdata('error')) ?></span>
                </div>
            <?php endif; ?>
            <?php if (session()->getFlashdata('success')): ?>
                <div class="alert-soft mb-3" style="background:#ecfdf5;border-color:#a7f3d0;color:#047857;">
                    <i class="bi bi-check-circle-fill fs-6"></i>
                    <span><?= esc(session()->getFlashdata('success')) ?></span>
                </div>
            <?php endif; ?>

            <form action="<?= base_url('login') ?>" method="post" id="loginForm">
                <?= csrf_field() ?>

                <div class="mb-3">
                    <label class="form-label fw-semibold small text-dark mb-1">Kode Klinik / Tenant <span class="text-muted fw-normal">(Opsional)</span></label>
                    <div class="input-elegant-wrap">
                        <input type="text" name="tenant_code" class="form-control input-elegant"
                               value="<?= old('tenant_code') ?>" placeholder="Kosongkan untuk Pusat, atau isi kode klinik">
                        <i class="bi bi-building input-icon"></i>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold small text-dark mb-1">Username atau Email</label>
                    <div class="input-elegant-wrap">
                        <input type="text" name="identity" id="identityInput" class="form-control input-elegant"
                               value="<?= old('identity') ?>" placeholder="contoh: admin atau dokter_umum" required autofocus>
                        <i class="bi bi-person input-icon"></i>
                    </div>
                </div>

                <div class="mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label fw-semibold small text-dark mb-0">Password</label>
                        <span class="text-muted" style="font-size:0.74rem;">Akses terenkripsi</span>
                    </div>
                    <div class="input-elegant-wrap">
                        <input type="password" name="password" id="passwordInput" class="form-control input-elegant"
                               placeholder="Masukkan password" required>
                        <i class="bi bi-lock input-icon"></i>
                        <button type="button" class="btn-toggle-pass" id="btnTogglePass" title="Lihat/Sembunyikan Password">
                            <i class="bi bi-eye" id="eyeIcon"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-login-submit w-100 d-flex align-items-center justify-content-center gap-2" id="btnSubmitLogin">
                    <i class="bi bi-box-arrow-in-right"></i>
                    <span>Masuk ke Sistem</span>
                </button>
            </form>

            <div class="login-card-footer">
                <span><i class="bi bi-shield-lock text-teal me-1"></i>Hak akses otomatis sesuai role akun</span>
                <span>Cabang <strong>PUSAT</strong></span>
            </div>
        </div>
    </section>
</div>

<script>
    const passInput = document.getElementById('passwordInput');
    const eyeIcon   = document.getElementById('eyeIcon');

    document.getElementById('btnTogglePass').addEventListener('click', function () {
        const isPass = passInput.type === 'password';
        passInput.type = isPass ? 'text' : 'password';
        eyeIcon.className = isPass ? 'bi bi-eye-slash' : 'bi bi-eye';
    });

    document.getElementById('loginForm').addEventListener('submit', function () {
        const btn = document.getElementById('btnSubmitLogin');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span><span>Memverifikasi...</span>';
    });
</script>
</body>
</html>
