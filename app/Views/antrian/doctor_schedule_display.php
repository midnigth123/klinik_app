<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="refresh" content="60">
    <title>Display Jadwal Dokter — <?= esc($clinicSetting['clinic_name'] ?? 'Klinik Medika Nusantara') ?></title>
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
        body.tv-display {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background:
                radial-gradient(circle at 8% 12%, rgba(13, 148, 136, 0.10) 0%, transparent 38%),
                radial-gradient(circle at 92% 88%, rgba(14, 165, 233, 0.08) 0%, transparent 38%),
                #f1f5f9;
            color: #0f172a;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .tv-hero-header {
            background: linear-gradient(125deg, #071b1e 0%, #0d353a 55%, #0f766e 100%);
            color: #ffffff;
            position: relative;
            overflow: hidden;
            box-shadow: 0 12px 30px -12px rgba(7, 27, 30, 0.45);
        }
        .tv-hero-header::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(255,255,255,0.035) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,0.035) 1px, transparent 1px);
            background-size: 32px 32px;
            pointer-events: none;
        }
        .tv-hero-header > * { position: relative; z-index: 2; }
        .tv-brand-badge {
            width: 56px;
            height: 56px;
            border-radius: 16px;
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.25);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.6rem;
            flex-shrink: 0;
        }
        .tv-live-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(16, 185, 129, 0.2);
            color: #6ee7b7;
            border: 1px solid rgba(110, 231, 183, 0.38);
            border-radius: 999px;
            padding: 3px 11px;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.05em;
        }
        .tv-live-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #34d399;
            animation: tvPulseDot 1.5s infinite;
        }
        @keyframes tvPulseDot {
            0%, 100% { opacity: 1; transform: scale(1); box-shadow: 0 0 0 0 rgba(52, 211, 153, 0.6); }
            50% { opacity: 0.7; transform: scale(1.25); box-shadow: 0 0 0 6px rgba(52, 211, 153, 0); }
        }
        .tv-stat-chip {
            background: rgba(255, 255, 255, 0.09);
            border: 1px solid rgba(255, 255, 255, 0.16);
            border-radius: 14px;
            padding: 8px 14px;
            min-width: 120px;
        }
        .tv-clock-card {
            background: rgba(0, 0, 0, 0.26);
            border: 1px solid rgba(94, 234, 212, 0.28);
            border-radius: 16px;
            padding: 10px 18px;
            text-align: right;
            min-width: 205px;
        }
        .tv-clock-time {
            font-size: 2rem;
            font-weight: 800;
            line-height: 1.05;
            color: #5eead4;
            letter-spacing: 0.03em;
            font-variant-numeric: tabular-nums;
        }
        .doc-tv-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 22px;
            overflow: hidden;
            box-shadow: 0 14px 30px -18px rgba(15, 23, 42, 0.16);
            height: 100%;
            display: flex;
            flex-direction: column;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .doc-tv-card.is-serving {
            border: 1.5px solid #10b981;
            box-shadow: 0 18px 34px -16px rgba(16, 185, 129, 0.30);
        }
        .doc-card-accent {
            height: 6px;
            background: linear-gradient(90deg, #cbd5e1 0%, #94a3b8 100%);
        }
        .doc-tv-card.is-serving .doc-card-accent {
            background: linear-gradient(90deg, #10b981 0%, #0d9488 100%);
        }
        .doc-tv-card.is-upcoming .doc-card-accent {
            background: linear-gradient(90deg, #0ea5e9 0%, #0d9488 100%);
        }
        .doc-avatar {
            width: 88px;
            height: 88px;
            border-radius: 20px;
            object-fit: cover;
            border: 3px solid #e2e8f0;
            box-shadow: 0 8px 18px -8px rgba(15, 23, 42, 0.25);
            flex-shrink: 0;
        }
        .doc-tv-card.is-serving .doc-avatar {
            border-color: #34d399;
        }
        .doc-avatar-fallback {
            width: 88px;
            height: 88px;
            border-radius: 20px;
            background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 1.55rem;
            box-shadow: 0 8px 18px -8px rgba(13, 148, 136, 0.4);
            flex-shrink: 0;
        }
        .doc-time-pill {
            background: #f0fdfa;
            border: 1px solid #99f6e4;
            color: #0f766e;
            border-radius: 12px;
            padding: 8px 12px;
        }
        .tv-ticker-bar {
            background: #071b1e;
            color: #e2e8f0;
            border-top: 1px solid rgba(94, 234, 212, 0.22);
            padding: 10px 0;
            overflow: hidden;
            white-space: nowrap;
        }
        .tv-ticker-track {
            display: inline-block;
            padding-left: 100%;
            animation: tvTickerScroll 32s linear infinite;
            font-size: 0.88rem;
            font-weight: 500;
        }
        @keyframes tvTickerScroll {
            0% { transform: translateX(0); }
            100% { transform: translateX(-100%); }
        }
        .tabular-nums { font-variant-numeric: tabular-nums; }
    </style>
</head>
<body class="tv-display">
<?php
$days      = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
$todayName = $days[$todayDayNum] ?? 'Hari Ini';

$servingCount  = 0;
$upcomingCount = 0;
foreach ($todayDoctors as $item) {
    if ($item['live_status'] === 'sedang_praktik') {
        $servingCount++;
    } elseif ($item['live_status'] === 'akan_praktik') {
        $upcomingCount++;
    }
}
$bookingUrl = base_url('booking' . ($tenantCode !== '' ? '?tenant=' . urlencode($tenantCode) : ''));
$cekUrl     = base_url('antrian/cek' . ($tenantCode !== '' ? '?tenant=' . urlencode($tenantCode) : ''));
?>

<header class="tv-hero-header px-4 py-3">
    <div class="container-fluid d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="d-flex align-items-center gap-3">
            <?php if (! empty($clinicSetting['logo_path'])): ?>
                <div class="tv-brand-badge" style="background:#ffffff;padding:6px;">
                    <img src="<?= base_url($clinicSetting['logo_path']) ?>" alt="Logo" style="width:100%;height:100%;object-fit:contain;border-radius:10px;">
                </div>
            <?php else: ?>
                <div class="tv-brand-badge"><i class="bi bi-hospital"></i></div>
            <?php endif; ?>
            <div>
                <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                    <h4 class="fw-bold mb-0"><?= esc($clinicSetting['clinic_name'] ?? 'Klinik Medika Nusantara') ?></h4>
                    <span class="tv-live-pill"><span class="tv-live-dot"></span>JADWAL DOKTER LIVE</span>
                </div>
                <div class="small" style="color:rgba(255,255,255,0.78);">
                    <i class="bi bi-geo-alt me-1"></i><?= esc($branch['name'] ?? 'Pusat') ?> &bull; Informasi Praktik Dokter &amp; Poliklinik Hari <?= esc($todayName) ?>
                </div>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <div class="d-none d-lg-flex align-items-center gap-2 me-2">
                <div class="tv-stat-chip">
                    <div style="font-size:0.68rem;color:#a7f3d0;text-transform:uppercase;letter-spacing:0.05em;">Sedang Praktik</div>
                    <div class="fs-5 fw-bold tabular-nums text-white"><?= $servingCount ?> Dokter</div>
                </div>
                <div class="tv-stat-chip">
                    <div style="font-size:0.68rem;color:#bae6fd;text-transform:uppercase;letter-spacing:0.05em;">Akan Praktik</div>
                    <div class="fs-5 fw-bold tabular-nums text-white"><?= $upcomingCount ?> Dokter</div>
                </div>
                <div class="tv-stat-chip">
                    <div style="font-size:0.68rem;color:rgba(255,255,255,0.7);text-transform:uppercase;letter-spacing:0.05em;">Total Aktif</div>
                    <div class="fs-5 fw-bold tabular-nums text-white"><?= count($doctors) ?> Dokter</div>
                </div>
            </div>

            <button type="button" onclick="toggleFullscreen()" class="btn btn-outline-light btn-sm px-3" style="border-radius:12px;" title="Layar Penuh TV">
                <i class="bi bi-arrows-fullscreen me-1"></i>Fullscreen
            </button>
            <div class="tv-clock-card">
                <div class="tv-clock-time" id="tvClock">--:--:--</div>
                <div class="small fw-semibold" style="color:rgba(255,255,255,0.82);"><?= esc($todayName) ?>, <?= format_tgl_indo(date('Y-m-d')) ?></div>
            </div>
        </div>
    </div>
</header>

<main class="container-fluid px-4 py-4 flex-grow-1">
    <!-- Section 1: Jadwal Praktik Hari Ini -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h5 class="fw-bold mb-0"><i class="bi bi-heart-pulse-fill text-success me-2"></i>Dokter Praktik Hari Ini (<?= esc($todayName) ?>)</h5>
            <small class="text-muted">Status praktik diperbarui otomatis setiap 60 detik</small>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-white text-dark border px-3 py-2 tabular-nums">
                <i class="bi bi-calendar2-check text-teal me-1" style="color:#0f766e;"></i><?= count($todayDoctors) ?> Jadwal Hari Ini
            </span>
        </div>
    </div>

    <?php if ($todayDoctors === []): ?>
        <div class="bg-white border rounded-4 p-5 text-center text-muted mb-4 shadow-sm">
            <i class="bi bi-calendar-x fs-1 d-block mb-2 text-secondary"></i>
            <div class="fw-semibold">Belum ada jadwal praktik dokter untuk hari <?= esc($todayName) ?>.</div>
            <small>Silakan tambahkan jadwal melalui menu Master Dokter.</small>
        </div>
    <?php else: ?>
        <div class="row g-3 mb-4">
            <?php foreach ($todayDoctors as $item): ?>
                <?php
                $doc      = $item['doctor'];
                $sc       = $item['schedule'];
                $status   = $item['live_status'];
                $initials = mb_strtoupper(mb_substr(preg_replace('/^(dr\.?|drg\.?)\s*/i', '', $doc['full_name']), 0, 2));

                $cardClass = match ($status) {
                    'sedang_praktik' => 'is-serving',
                    'akan_praktik'   => 'is-upcoming',
                    default          => '',
                };

                $badgeHtml = match ($status) {
                    'sedang_praktik' => '<span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1"><i class="bi bi-broadcast me-1"></i>SEDANG PRAKTIK</span>',
                    'akan_praktik'   => '<span class="badge bg-info-subtle text-info-emphasis border border-info-subtle px-2 py-1"><i class="bi bi-clock me-1"></i>AKAN PRAKTIK</span>',
                    default          => '<span class="badge bg-light text-secondary border px-2 py-1">SELESAI</span>',
                };

                $startTs  = strtotime(date('Y-m-d') . ' ' . $sc['start_time']);
                $endTs    = strtotime(date('Y-m-d') . ' ' . $sc['end_time']);
                $nowTs    = time();
                $progress = 0;
                if ($status === 'sedang_praktik' && $endTs > $startTs) {
                    $progress = (int) min(100, max(5, round((($nowTs - $startTs) / ($endTs - $startTs)) * 100)));
                } elseif ($status === 'selesai') {
                    $progress = 100;
                }
                ?>
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="doc-tv-card <?= $cardClass ?>">
                        <div class="doc-card-accent"></div>
                        <div class="p-3 d-flex flex-column justify-content-between flex-grow-1">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <?php if (! empty($doc['photo_path'])): ?>
                                    <img src="<?= base_url($doc['photo_path']) ?>" alt="<?= esc($doc['full_name']) ?>" class="doc-avatar">
                                <?php else: ?>
                                    <div class="doc-avatar-fallback"><?= esc($initials) ?></div>
                                <?php endif; ?>
                                <div class="flex-grow-1 min-w-0">
                                    <div class="d-flex justify-content-between align-items-center gap-2 mb-1 flex-wrap">
                                        <span class="badge border" style="color:#0f766e;background:#f0fdfa;border-color:#99f6e4 !important;">
                                            <?= esc($doc['poly_name']) ?>
                                        </span>
                                        <?= $badgeHtml ?>
                                    </div>
                                    <h5 class="fw-bold mb-0 text-truncate" style="font-size:1.08rem;"><?= esc($doc['full_name']) ?></h5>
                                    <div class="small text-muted text-truncate"><?= esc($doc['specialization']) ?></div>
                                </div>
                            </div>

                            <div>
                                <div class="doc-time-pill d-flex justify-content-between align-items-center mb-2">
                                    <span class="fw-bold tabular-nums" style="font-size:1rem;">
                                        <i class="bi bi-clock-history me-1"></i><?= substr($sc['start_time'], 0, 5) ?> &ndash; <?= substr($sc['end_time'], 0, 5) ?> WIB
                                    </span>
                                    <span class="badge bg-white text-dark border tabular-nums">
                                        Kuota <?= (int) $sc['quota'] ?> Pasien
                                    </span>
                                </div>

                                <div class="progress" style="height:5px;background:#e2e8f0;border-radius:999px;">
                                    <div class="progress-bar <?= $status === 'sedang_praktik' ? 'bg-success' : ($status === 'selesai' ? 'bg-secondary' : 'bg-info') ?>"
                                         role="progressbar" style="width: <?= $progress ?>%;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Section 2: Ringkasan Jadwal Mingguan -->
    <div class="bg-white border rounded-4 p-3 shadow-sm">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h6 class="fw-bold mb-0"><i class="bi bi-calendar3 text-primary me-2"></i>Jadwal Praktik Mingguan Seluruh Dokter</h6>
            <div class="d-flex flex-wrap gap-2 small">
                <span class="badge bg-light text-dark border px-2 py-1"><i class="bi bi-calendar-plus text-success me-1"></i>Booking: <?= esc($bookingUrl) ?></span>
                <span class="badge bg-light text-dark border px-2 py-1"><i class="bi bi-qr-code-scan text-primary me-1"></i>Cek Antrian: <?= esc($cekUrl) ?></span>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Dokter</th>
                        <th>Poliklinik</th>
                        <?php foreach ($days as $dNum => $dName): ?>
                            <th class="text-center" style="<?= $dNum === $todayDayNum ? 'background:#f0fdfa;color:#0f766e;' : '' ?>">
                                <?= $dName ?>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($doctors as $doc): ?>
                        <?php
                        $byDay = [];
                        foreach ($schedMap[(int) $doc['id']] ?? [] as $sc) {
                            $byDay[(int) $sc['day_of_week']][] = substr($sc['start_time'], 0, 5) . '-' . substr($sc['end_time'], 0, 5);
                        }
                        $initials = mb_strtoupper(mb_substr(preg_replace('/^(dr\.?|drg\.?)\s*/i', '', $doc['full_name']), 0, 2));
                        ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <?php if (! empty($doc['photo_path'])): ?>
                                        <img src="<?= base_url($doc['photo_path']) ?>" alt="" class="rounded-circle object-fit-cover border" style="width:34px;height:34px;">
                                    <?php else: ?>
                                        <span class="rounded-circle d-inline-flex align-items-center justify-content-center fw-bold" style="width:34px;height:34px;font-size:0.72rem;background:#f0fdfa;color:#0f766e;border:1px solid #99f6e4;">
                                            <?= esc($initials) ?>
                                        </span>
                                    <?php endif; ?>
                                    <div>
                                        <div class="fw-semibold small"><?= esc($doc['full_name']) ?></div>
                                        <div class="text-muted" style="font-size:0.72rem;"><?= esc($doc['specialization']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="small fw-medium"><?= esc($doc['poly_name']) ?></td>
                            <?php foreach ($days as $dNum => $dName): ?>
                                <td class="text-center small tabular-nums" style="<?= $dNum === $todayDayNum ? 'background:#f0fdfa;' : '' ?>">
                                    <?php if (! empty($byDay[$dNum])): ?>
                                        <?php foreach ($byDay[$dNum] as $slot): ?>
                                            <span class="badge <?= $dNum === $todayDayNum ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-light text-dark border' ?> d-block mb-1">
                                                <?= esc($slot) ?>
                                            </span>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<footer class="tv-ticker-bar">
    <div class="tv-ticker-track">
        <i class="bi bi-hospital text-info me-2"></i>Selamat Datang di <strong><?= esc($clinicSetting['clinic_name'] ?? 'Klinik Medika Nusantara') ?></strong>
        &nbsp;&bull;&nbsp; Mohon hadir 15 menit sebelum jadwal praktik dokter dimulai
        &nbsp;&bull;&nbsp; Daftar antrian tanpa mengantre melalui <strong>Booking Online: <?= esc($bookingUrl) ?></strong>
        &nbsp;&bull;&nbsp; Pantau antrian poli secara real-time di <strong><?= esc($cekUrl) ?></strong>
        &nbsp;&bull;&nbsp; Terima kasih atas kepercayaan Anda.
    </div>
</footer>

<script>
function updateTvClock() {
    const now = new Date();
    const pad = n => String(n).padStart(2, '0');
    const el = document.getElementById('tvClock');
    if (el) el.textContent = pad(now.getHours()) + ':' + pad(now.getMinutes()) + ':' + pad(now.getSeconds());
}
updateTvClock();
setInterval(updateTvClock, 1000);

function toggleFullscreen() {
    if (!document.fullscreenElement) {
        document.documentElement.requestFullscreen?.();
    } else {
        document.exitFullscreen?.();
    }
}
</script>
</body>
</html>
