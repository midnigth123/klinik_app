<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masa Langganan Berakhir — SIMKLINIK</title>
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
            background: radial-gradient(circle at 20% 20%, rgba(225, 29, 72, 0.18) 0%, transparent 45%),
                        linear-gradient(145deg, #0b1f24 0%, #1a1f2e 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            margin: 0;
        }
        .exp-card {
            max-width: 500px;
            width: 100%;
            background: rgba(255, 255, 255, 0.97);
            border: 1px solid #fecdd3;
            border-radius: 26px;
            padding: 40px 34px 34px;
            text-align: center;
            box-shadow: 0 32px 70px -15px rgba(0, 0, 0, 0.5);
        }
        .icon-halo {
            width: 80px;
            height: 80px;
            margin: 0 auto 18px;
            border-radius: 22px;
            background: linear-gradient(135deg, #fff1f2 0%, #ffe4e6 100%);
            border: 1.5px solid #fecdd3;
            color: #e11d48;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.1rem;
        }
    </style>
</head>
<body>
<div class="exp-card">
    <div class="icon-halo">
        <i class="bi bi-calendar2-x"></i>
    </div>
    <span class="badge rounded-pill mb-2 px-3 py-1" style="background:#fff1f2;color:#be123c;border:1px solid #fecdd3;font-weight:700;font-size:0.74rem;">
        AKSES DITANGGUHKAN
    </span>
    <h3 class="fw-bold text-dark mb-2" style="letter-spacing:-0.02em;">Masa Langganan Berakhir</h3>
    <p class="text-muted mb-3" style="font-size:0.93rem;line-height:1.6;">
        Masa aktif langganan untuk <strong><?= esc($tenantName ?: 'Klinik Anda') ?></strong> telah berakhir pada
        <strong class="text-danger"><?= esc($expiredAt ? format_tgl_indo($expiredAt) : '-') ?></strong>.
    </p>
    <div class="p-3 rounded-3 bg-light border text-start small text-muted mb-4">
        <i class="bi bi-info-circle-fill text-danger me-1"></i>
        Data klinik Anda tetap tersimpan aman. Silakan hubungi penyedia layanan / administrator pusat untuk melakukan perpanjangan paket langganan.
    </div>
    <a href="<?= base_url('logout') ?>" class="btn btn-danger px-4 fw-semibold" style="border-radius:11px;">
        <i class="bi bi-box-arrow-right me-1"></i>Keluar Sistem
    </a>
</div>
</body>
</html>
