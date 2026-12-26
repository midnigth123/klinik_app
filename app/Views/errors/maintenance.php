<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemeliharaan Sistem — SIMKLINIK</title>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/img/favicon.svg?v=2') ?>">
    <link rel="icon" type="image/png" sizes="64x64" href="<?= base_url('assets/img/favicon.png?v=2') ?>">
    <link rel="shortcut icon" href="<?= base_url('favicon.ico?v=2') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, sans-serif;
            background: radial-gradient(circle at 18% 20%, rgba(20, 184, 166, 0.22) 0%, transparent 45%),
                        radial-gradient(circle at 82% 80%, rgba(245, 158, 11, 0.16) 0%, transparent 45%),
                        linear-gradient(145deg, #07191d 0%, #0b2930 55%, #092026 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            margin: 0;
            position: relative;
            overflow: hidden;
        }
        .bg-grid {
            position: fixed;
            inset: 0;
            background-image: linear-gradient(rgba(255,255,255,0.035) 1px, transparent 1px),
                              linear-gradient(90deg, rgba(255,255,255,0.035) 1px, transparent 1px);
            background-size: 38px 38px;
            pointer-events: none;
        }
        .maint-card {
            position: relative;
            z-index: 2;
            max-width: 520px;
            width: 100%;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(18px);
            border: 1px solid rgba(255, 255, 255, 0.85);
            border-radius: 26px;
            padding: 40px 34px 34px;
            text-align: center;
            box-shadow: 0 32px 70px -15px rgba(0, 0, 0, 0.55);
            animation: cardUp 0.45s cubic-bezier(0.22, 1, 0.36, 1) both;
        }
        @keyframes cardUp {
            from { opacity: 0; transform: translateY(16px) scale(0.98); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
        }
        .icon-halo {
            width: 84px;
            height: 84px;
            margin: 0 auto 18px;
            border-radius: 24px;
            background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
            border: 1.5px solid #fde68a;
            color: #d97706;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.25rem;
            box-shadow: 0 12px 28px -10px rgba(217, 119, 6, 0.35);
            position: relative;
        }
        .icon-halo i.spin-gear {
            animation: slowSpin 7s linear infinite;
        }
        @keyframes slowSpin {
            from { transform: rotate(0deg); }
            to   { transform: rotate(360deg); }
        }
        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 5px 14px;
            border-radius: 999px;
            background: #fffbeb;
            border: 1px solid #fde68a;
            color: #b45309;
            font-size: 0.76rem;
            font-weight: 700;
            letter-spacing: 0.02em;
            margin-bottom: 14px;
        }
        .pulse-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #f59e0b;
            box-shadow: 0 0 0 4px rgba(245, 158, 11, 0.25);
            animation: pulse 1.6s infinite;
        }
        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.25); opacity: 0.65; }
        }
        .progress-track {
            height: 6px;
            background: #e2e8f0;
            border-radius: 999px;
            overflow: hidden;
            margin: 22px 0 24px;
        }
        .progress-bar-indeterminate {
            height: 100%;
            width: 42%;
            border-radius: 999px;
            background: linear-gradient(90deg, #0d9488, #14b8a6, #f59e0b);
            animation: slideLoad 1.8s ease-in-out infinite;
        }
        @keyframes slideLoad {
            0%   { transform: translateX(-110%); }
            100% { transform: translateX(260%); }
        }
        .btn-maint-primary {
            background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);
            border: none;
            color: #fff;
            border-radius: 11px;
            padding: 10px 20px;
            font-weight: 600;
            font-size: 0.88rem;
            box-shadow: 0 8px 18px -6px rgba(13, 148, 136, 0.45);
        }
        .btn-maint-primary:hover { filter: brightness(1.06); color: #fff; }
        .btn-maint-ghost {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            color: #334155;
            border-radius: 11px;
            padding: 10px 18px;
            font-weight: 600;
            font-size: 0.88rem;
        }
        .btn-maint-ghost:hover { background: #f1f5f9; color: #0f172a; }
    </style>
</head>
<body>
<div class="bg-grid"></div>

<div class="maint-card">
    <div class="icon-halo">
        <i class="bi bi-gear-wide-connected spin-gear"></i>
    </div>

    <div class="status-pill">
        <span class="pulse-dot"></span>
        <span>PEMELIHARAAN SISTEM TERJADWAL</span>
    </div>

    <h3 class="fw-bold text-dark mb-2" style="letter-spacing:-0.02em;">Kami Segera Kembali</h3>
    <p class="text-muted mb-0" style="font-size:0.94rem;line-height:1.6;">
        <?= esc($maint['message'] ?? 'Sistem sedang dalam pemeliharaan (maintenance) terjadwal untuk peningkatan performa dan keamanan data klinik Anda.') ?>
    </p>

    <div class="progress-track">
        <div class="progress-bar-indeterminate"></div>
    </div>

    <div class="p-3 rounded-3 bg-light border text-start small text-muted mb-4">
        <div class="d-flex align-items-center gap-2 mb-1 text-dark fw-semibold">
            <i class="bi bi-shield-lock-fill text-success"></i>
            <span>Data Rekam Medis &amp; Transaksi Anda Aman</span>
        </div>
        <div>Seluruh database klinik tetap terlindungi dan tidak terpengaruh selama proses pembaruan berlangsung.</div>
    </div>

    <div class="d-flex flex-wrap justify-content-center gap-2">
        <button type="button" onclick="location.reload()" class="btn btn-maint-primary">
            <i class="bi bi-arrow-clockwise me-1"></i>Muat Ulang Halaman
        </button>
        <a href="<?= base_url('logout') ?>" class="btn btn-maint-ghost">
            <i class="bi bi-box-arrow-in-right me-1"></i>Login Admin / Dev
        </a>
    </div>

    <?php if (! empty($maint['updated_at'])): ?>
        <div class="text-muted mt-4 pt-3 border-top" style="font-size:0.74rem;">
            Dimulai pada <?= esc(date('d M Y, H:i', strtotime($maint['updated_at']))) ?> WIB
        </div>
    <?php endif; ?>
</div>
</body>
</html>
