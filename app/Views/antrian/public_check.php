<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="refresh" content="15">
    <title>Cek Antrian Online — <?= esc($clinicSetting['clinic_name'] ?? 'Klinik Medika Nusantara') ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/img/favicon.svg?v=2') ?>">
    <link rel="icon" type="image/png" sizes="64x64" href="<?= base_url('assets/img/favicon.png?v=2') ?>">
    <link rel="shortcut icon" href="<?= base_url('favicon.ico?v=2') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, sans-serif;
            background:
                radial-gradient(circle at 15% 15%, rgba(16, 185, 129, 0.24) 0%, transparent 42%),
                radial-gradient(circle at 85% 85%, rgba(14, 165, 233, 0.18) 0%, transparent 44%),
                linear-gradient(135deg, #05181b 0%, #0b2f35 55%, #0f6b63 100%);
            color: #0f172a;
            min-height: 100vh;
            position: relative;
        }
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background-image:
                linear-gradient(rgba(255,255,255,0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,0.03) 1px, transparent 1px);
            background-size: 34px 34px;
            pointer-events: none;
        }
        .mobile-shell { position: relative; z-index: 2; max-width: 540px; margin: 0 auto; padding: 24px 16px 44px; }
        .live-card {
            background: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.18);
            border-radius: 18px;
            box-shadow: 0 22px 44px -16px rgba(0, 0, 0, 0.45);
        }
        .tabular-nums { font-variant-numeric: tabular-nums; }
    </style>
</head>
<body>
<div class="mobile-shell">
    <div class="text-center mb-4">
        <span class="d-inline-flex align-items-center justify-content-center rounded-4 text-white mb-2 shadow" style="width:54px;height:54px;background:rgba(255,255,255,0.14);border:1px solid rgba(255,255,255,0.24);">
            <i class="bi bi-hospital fs-4"></i>
        </span>
        <h5 class="fw-bold mb-0 text-white"><?= esc($clinicSetting['clinic_name'] ?? 'Klinik Medika Nusantara') ?></h5>
        <div class="small" style="color:rgba(255,255,255,0.78);">Pantau Antrian Poliklinik Real-Time &bull; <?= format_tgl_indo(date('Y-m-d')) ?></div>
    </div>

    <!-- Form Cari Nomor Antrian / Registrasi -->
    <div class="live-card p-3 mb-3">
        <form method="get" action="<?= base_url('antrian/cek') ?>" class="d-flex gap-2">
            <input type="text" name="reg" class="form-control" value="<?= esc($regQuery) ?>" placeholder="Masukkan No. Antrian (A-001) atau No. Registrasi...">
            <button type="submit" class="btn btn-teal text-white px-3" style="background:#0f766e;">
                <i class="bi bi-search"></i>
            </button>
        </form>
    </div>

    <?php if ($regQuery !== ''): ?>
        <div class="live-card p-3 mb-3 border-2" style="border-color:#0d9488 !important;">
            <?php if ($myVisit): ?>
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="small text-muted">Nomor Antrian Anda</div>
                        <div class="display-5 fw-bold text-teal tabular-nums" style="color:#0f766e;"><?= esc($myVisit['queue_number']) ?></div>
                        <div class="fw-semibold"><?= esc($myVisit['poly_name']) ?></div>
                        <div class="small text-muted"><?= esc($myVisit['doctor_name']) ?></div>
                    </div>
                    <div class="text-end">
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 text-uppercase">
                            <?= esc(str_replace('_', ' ', $myVisit['queue_status'])) ?>
                        </span>
                        <?php if ($aheadCount !== null): ?>
                            <div class="mt-2 small fw-bold text-dark">
                                <?= $aheadCount === 0 ? 'Giliran Anda berikutnya!' : $aheadCount . ' antrian lagi di depan Anda' ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="text-center text-muted small py-2">
                    <i class="bi bi-info-circle me-1"></i>Nomor antrian / registrasi <strong><?= esc($regQuery) ?></strong> tidak ditemukan untuk hari ini.
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- Status Live Semua Poliklinik -->
    <div class="live-card p-3">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-bold mb-0"><i class="bi bi-broadcast text-success me-2"></i>Status Antrian Saat Ini</h6>
            <span class="badge bg-light text-muted border tabular-nums">Auto-refresh 15s</span>
        </div>

        <div class="d-flex flex-column gap-2">
            <?php foreach ($polySummary as $ps): ?>
                <div class="p-3 rounded-3 border bg-light d-flex justify-content-between align-items-center">
                    <div>
                        <div class="fw-bold text-dark"><?= esc($ps['name']) ?></div>
                        <small class="text-muted">Menunggu: <strong class="tabular-nums"><?= (int) $ps['waiting_count'] ?></strong> pasien</small>
                    </div>
                    <div class="text-end">
                        <div class="small text-muted" style="font-size:0.7rem;">Sedang Dilayani</div>
                        <div class="fs-4 fw-bold tabular-nums" style="color:#0f766e;"><?= esc($ps['current_queue']) ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
</body>
</html>
