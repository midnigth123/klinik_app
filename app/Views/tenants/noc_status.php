<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NOC Server &amp; Database Status Monitor — SIMKLINIK</title>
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
            background:
                radial-gradient(circle at 12% 14%, rgba(16, 185, 129, 0.14) 0%, transparent 42%),
                radial-gradient(circle at 88% 84%, rgba(56, 189, 248, 0.12) 0%, transparent 42%),
                #070d16;
            color: #e2e8f0;
            min-height: 100vh;
            padding: 28px 16px 56px;
            position: relative;
        }
        .noc-grid-bg {
            position: fixed;
            inset: 0;
            background-image:
                linear-gradient(rgba(255, 255, 255, 0.025) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.025) 1px, transparent 1px);
            background-size: 36px 36px;
            pointer-events: none;
        }
        .noc-shell { max-width: 1160px; margin: 0 auto; position: relative; z-index: 2; }
        .noc-card {
            background: rgba(15, 24, 38, 0.88);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 18px;
            box-shadow: 0 18px 42px -16px rgba(0, 0, 0, 0.55);
            transition: transform 0.18s ease, border-color 0.18s ease;
        }
        .noc-card:hover {
            border-color: rgba(56, 189, 248, 0.25);
        }
        .noc-hero {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.16) 0%, rgba(15, 24, 38, 0.94) 65%);
            border: 1px solid rgba(16, 185, 129, 0.34);
            border-radius: 22px;
            padding: 26px 30px;
            box-shadow: 0 20px 50px -20px rgba(16, 185, 129, 0.25);
        }
        .noc-hero.is-degraded {
            background: linear-gradient(135deg, rgba(244, 63, 94, 0.18) 0%, rgba(15, 24, 38, 0.94) 65%);
            border-color: rgba(244, 63, 94, 0.4);
            box-shadow: 0 20px 50px -20px rgba(244, 63, 94, 0.25);
        }
        .pulse-dot {
            width: 11px;
            height: 11px;
            border-radius: 50%;
            display: inline-block;
            background: #10b981;
            box-shadow: 0 0 0 5px rgba(16, 185, 129, 0.24);
            animation: nocPulse 1.6s infinite;
            flex-shrink: 0;
        }
        .pulse-dot.is-red {
            background: #f43f5e;
            box-shadow: 0 0 0 5px rgba(244, 63, 94, 0.24);
        }
        @keyframes nocPulse {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.28); opacity: 0.65; }
        }
        .uptime-strip {
            display: flex;
            align-items: center;
            gap: 3px;
        }
        .uptime-bar {
            width: 6px;
            height: 20px;
            border-radius: 3px;
            background: linear-gradient(180deg, #34d399 0%, #059669 100%);
            opacity: 0.9;
        }
        .uptime-bar.is-down {
            background: #f43f5e;
        }
        .noc-icon-box {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            flex-shrink: 0;
        }
        .noc-plan-pill {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 700;
            background: rgba(56, 189, 248, 0.14);
            color: #38bdf8;
            border: 1px solid rgba(56, 189, 248, 0.28);
        }
        .noc-online-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 12px;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 700;
            background: rgba(16, 185, 129, 0.15);
            color: #34d399;
            border: 1px solid rgba(16, 185, 129, 0.32);
        }
        .noc-offline-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 12px;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 700;
            background: rgba(244, 63, 94, 0.16);
            color: #fb7185;
            border: 1px solid rgba(244, 63, 94, 0.32);
        }
        .tabular-nums { font-variant-numeric: tabular-nums; }
        .table-noc { --bs-table-bg: transparent; --bs-table-color: #cbd5e1; --bs-table-border-color: rgba(255,255,255,0.07); }
        .table-noc thead th { color: #94a3b8; font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.06em; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 12px; }
        .table-noc tbody td { padding: 14px 10px; }
    </style>
</head>
<body>
<div class="noc-grid-bg"></div>
<div class="noc-shell">
    <!-- Top Bar -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <span class="rounded-3 d-inline-flex align-items-center justify-content-center text-white" style="width:46px;height:46px;background:linear-gradient(135deg,#14b8a6,#0f766e);box-shadow:0 8px 20px -6px rgba(20,184,166,0.5);">
                <i class="bi bi-activity fs-4"></i>
            </span>
            <div>
                <h5 class="fw-bold text-white mb-0">NOC Server &amp; Database Status</h5>
                <small class="text-secondary">
                    SIMKLINIK SaaS Infrastructure Monitor &bull; Refresh dalam <strong class="text-info tabular-nums" id="nocCountdown">15</strong>s
                </small>
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <button type="button" id="btnToggleAlarm" class="btn btn-outline-warning btn-sm" title="Aktifkan/Matikan Suara Alarm Gangguan">
                <i class="bi bi-volume-up-fill me-1"></i><span id="alarmLabel">Alarm: ON</span>
            </button>
            <a href="<?= base_url('health') ?>" target="_blank" class="btn btn-outline-light btn-sm opacity-75">
                <i class="bi bi-braces me-1"></i>JSON Health
            </a>
            <button type="button" onclick="location.reload()" class="btn btn-outline-info btn-sm">
                <i class="bi bi-arrow-clockwise me-1"></i>Refresh
            </button>
            <a href="<?= base_url('tenants') ?>" class="btn btn-success btn-sm px-3">
                <i class="bi bi-arrow-left me-1"></i>Panel Tenant
            </a>
        </div>
    </div>

    <!-- Overall Status Banner -->
    <div class="noc-hero <?= $allOperational ? '' : 'is-degraded' ?> mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-3">
                <span class="pulse-dot <?= $allOperational ? '' : 'is-red' ?>"></span>
                <div>
                    <h4 class="fw-bold text-white mb-1">
                        <?= $allOperational ? 'Semua Sistem &amp; Database Operasional' : 'Terdeteksi Gangguan Koneksi Database' ?>
                    </h4>
                    <div class="small text-secondary">
                        Pemeriksaan terakhir: <strong class="text-light tabular-nums"><?= date('d M Y, H:i:s') ?> WIB</strong>
                        <?php if (! empty($maintenance['enabled'])): ?>
                            &bull; <span class="badge bg-warning text-dark ms-1">Maintenance Mode AKTIF</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-4">
                <div class="d-none d-md-block">
                    <div class="small text-secondary mb-1">Uptime Status (24 Checks)</div>
                    <div class="uptime-strip">
                        <?php for ($i = 0; $i < 24; $i++): ?>
                            <span class="uptime-bar <?= (! $allOperational && $i === 23) ? 'is-down' : '' ?>"></span>
                        <?php endfor; ?>
                    </div>
                </div>
                <div class="text-end">
                    <div class="small text-secondary">Central DB Latency</div>
                    <div class="fs-3 fw-bold text-success tabular-nums lh-1"><?= esc($centralLatencyMs) ?> <span class="fs-6 fw-normal">ms</span></div>
                </div>
            </div>
        </div>
    </div>

    <!-- 4 Infrastructure Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-3">
            <div class="noc-card p-3 h-100 d-flex align-items-center justify-content-between gap-2">
                <div>
                    <div class="small text-secondary mb-1">Central Database</div>
                    <div class="fs-5 fw-bold text-white mb-1"><code><?= esc($centralDb) ?></code></div>
                    <div class="small">
                        <span class="<?= $centralOk ? 'noc-online-pill' : 'noc-offline-pill' ?> py-0 px-2">
                            <?= $centralOk ? 'ONLINE' : 'OFFLINE' ?>
                        </span>
                        <span class="text-secondary ms-1 tabular-nums"><?= (int) $centralTables ?> tabel</span>
                    </div>
                </div>
                <span class="noc-icon-box" style="background:rgba(16,185,129,0.14);color:#34d399;"><i class="bi bi-database-check"></i></span>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="noc-card p-3 h-100 d-flex align-items-center justify-content-between gap-2">
                <div>
                    <div class="small text-secondary mb-1">PHP Engine &amp; Memory</div>
                    <div class="fs-5 fw-bold text-white tabular-nums mb-1">PHP <?= esc(PHP_VERSION) ?></div>
                    <div class="small text-secondary tabular-nums">Memory: <strong class="text-info"><?= esc($memUsageMb) ?> MB</strong></div>
                </div>
                <span class="noc-icon-box" style="background:rgba(56,189,248,0.14);color:#38bdf8;"><i class="bi bi-cpu"></i></span>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="noc-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-start mb-1">
                    <div>
                        <div class="small text-secondary">Disk Storage Server</div>
                        <div class="fs-5 fw-bold text-white tabular-nums"><?= esc($diskFreeGb) ?> GB Free</div>
                    </div>
                    <span class="noc-icon-box" style="background:rgba(167,139,250,0.14);color:#a78bfa;"><i class="bi bi-hdd"></i></span>
                </div>
                <div class="progress bg-dark mt-2" style="height:6px;">
                    <div class="progress-bar bg-info" style="width:<?= esc($diskUsedPct) ?>%"></div>
                </div>
                <div class="small text-secondary mt-1 tabular-nums" style="font-size:0.74rem;">Terpakai <?= esc($diskUsedPct) ?>% dari <?= esc($diskTotalGb) ?> GB</div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="noc-card p-3 h-100 d-flex align-items-center justify-content-between gap-2">
                <div>
                    <div class="small text-secondary mb-1">Layanan Global SaaS</div>
                    <div class="d-flex flex-column gap-1 small">
                        <div>Maintenance: <strong class="<?= ! empty($maintenance['enabled']) ? 'text-warning' : 'text-success' ?>"><?= ! empty($maintenance['enabled']) ? 'AKTIF' : 'NORMAL' ?></strong></div>
                        <div>Bot Telegram: <strong class="<?= ! empty($telegram['enabled']) ? 'text-info' : 'text-secondary' ?>"><?= ! empty($telegram['enabled']) ? 'AKTIF' : 'NONAKTIF' ?></strong></div>
                        <div>Broadcast: <strong class="<?= ! empty($broadcast['enabled']) ? 'text-warning' : 'text-secondary' ?>"><?= ! empty($broadcast['enabled']) ? 'TAYANG' : 'OFF' ?></strong></div>
                    </div>
                </div>
                <span class="noc-icon-box" style="background:rgba(251,191,36,0.14);color:#fbbf24;"><i class="bi bi-shield-check"></i></span>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <!-- Live Tenant Database Matrix -->
        <div class="col-lg-8">
            <div class="noc-card p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3 px-2">
                    <h6 class="fw-bold text-white mb-0"><i class="bi bi-hdd-rack text-info me-2"></i>Status Koneksi Database Tenant (<?= count($tenantHealth) ?> Klinik)</h6>
                </div>
                <div class="table-responsive">
                    <table class="table table-noc align-middle mb-0 small">
                        <thead>
                            <tr>
                                <th class="ps-3">Klinik / Tenant</th>
                                <th>Database</th>
                                <th>Paket</th>
                                <th>Tabel</th>
                                <th>Latency</th>
                                <th class="text-end pe-3">Koneksi DB</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($tenantHealth === []): ?>
                                <tr><td colspan="6" class="text-center text-secondary py-4">Belum ada tenant terdaftar.</td></tr>
                            <?php else: foreach ($tenantHealth as $th): ?>
                                <tr>
                                    <td class="ps-3">
                                        <div class="fw-bold text-white"><?= esc($th['name']) ?></div>
                                        <small class="text-secondary"><?= esc($th['code']) ?></small>
                                    </td>
                                    <td><code class="text-info"><?= esc($th['db_name']) ?></code></td>
                                    <td><span class="noc-plan-pill"><?= esc($th['plan_name'] ?? 'Pro') ?></span></td>
                                    <td class="tabular-nums"><?= (int) $th['tables_count'] ?></td>
                                    <td class="tabular-nums text-info fw-semibold"><?= esc($th['latency_ms']) ?> ms</td>
                                    <td class="text-end pe-3">
                                        <?php if ($th['db_ok']): ?>
                                            <span class="noc-online-pill"><span class="pulse-dot" style="width:6px;height:6px;box-shadow:none;"></span>ONLINE</span>
                                        <?php else: ?>
                                            <span class="noc-offline-pill" title="<?= esc($th['error']) ?>">OFFLINE</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Latency Chart -->
        <div class="col-lg-4">
            <div class="noc-card p-3 h-100">
                <h6 class="fw-bold text-white mb-3 px-1"><i class="bi bi-bar-chart-fill text-success me-2"></i>Grafik Latency DB (ms)</h6>
                <div style="height:230px;">
                    <canvas id="chartNocLatency"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
let sec = 15;
setInterval(function () {
    sec--;
    if (sec <= 0) {
        location.reload();
        return;
    }
    const el = document.getElementById('nocCountdown');
    if (el) el.textContent = sec;
}, 1000);

// Emergency 2-tone NOC Alarm (Web Audio API) when DB/Tenant is offline
let alarmEnabled = localStorage.getItem('noc_alarm_enabled') !== '0';
function updateAlarmBtn() {
    const lbl = document.getElementById('alarmLabel');
    const btn = document.getElementById('btnToggleAlarm');
    if (!lbl || !btn) return;
    lbl.textContent = alarmEnabled ? 'Alarm: ON' : 'Alarm: OFF';
    btn.className = alarmEnabled ? 'btn btn-outline-warning btn-sm' : 'btn btn-outline-secondary btn-sm';
}
updateAlarmBtn();

function playNocAlarm() {
    if (!alarmEnabled) return;
    try {
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!AudioCtx) return;
        const ctx = new AudioCtx();
        const pattern = [
            { freq: 980, start: 0.0, dur: 0.22 },
            { freq: 720, start: 0.24, dur: 0.24 },
            { freq: 980, start: 0.62, dur: 0.22 },
            { freq: 720, start: 0.86, dur: 0.28 }
        ];
        pattern.forEach(p => {
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sawtooth';
            osc.frequency.setValueAtTime(p.freq, ctx.currentTime + p.start);
            gain.gain.setValueAtTime(0.18, ctx.currentTime + p.start);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + p.start + p.dur);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start(ctx.currentTime + p.start);
            osc.stop(ctx.currentTime + p.start + p.dur);
        });
    } catch (e) {}
}

document.getElementById('btnToggleAlarm')?.addEventListener('click', function () {
    alarmEnabled = !alarmEnabled;
    localStorage.setItem('noc_alarm_enabled', alarmEnabled ? '1' : '0');
    updateAlarmBtn();
    if (alarmEnabled) playNocAlarm();
});

<?php if (! $allOperational): ?>
window.addEventListener('DOMContentLoaded', playNocAlarm);
<?php endif; ?>

const labels = ['Central (<?= esc($centralDb) ?>)'<?php foreach ($tenantHealth as $th) { echo ', ' . json_encode($th['code']); } ?>];
const values = [<?= (float) $centralLatencyMs ?><?php foreach ($tenantHealth as $th) { echo ', ' . (float) $th['latency_ms']; } ?>];

new Chart(document.getElementById('chartNocLatency'), {
    type: 'bar',
    data: {
        labels: labels,
        datasets: [{
            label: 'Latency (ms)',
            data: values,
            backgroundColor: ['#10b981', '#38bdf8', '#a78bfa', '#fbbf24', '#34d399'],
            borderRadius: 8
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, ticks: { color: '#94a3b8' }, grid: { color: 'rgba(255,255,255,0.06)' } },
            x: { ticks: { color: '#94a3b8' }, grid: { display: false } }
        }
    }
});
</script>
</body>
</html>
