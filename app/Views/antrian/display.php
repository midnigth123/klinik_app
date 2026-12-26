<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Display Antrian — <?= esc($clinicSetting['clinic_name'] ?? 'Klinik Medika Nusantara') ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/img/favicon.svg?v=2') ?>">
    <link rel="icon" type="image/png" sizes="64x64" href="<?= base_url('assets/img/favicon.png?v=2') ?>">
    <link rel="shortcut icon" href="<?= base_url('favicon.ico?v=2') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/klinik.css') ?>" rel="stylesheet">
    <style>
        body.tv-display {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: radial-gradient(circle at 12% 10%, rgba(15, 118, 110, 0.06) 0%, transparent 40%),
                        radial-gradient(circle at 90% 88%, rgba(5, 150, 105, 0.05) 0%, transparent 40%),
                        #f8fafc;
            color: #0f172a;
        }
        .tv-header {
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(8px);
            border-bottom: 1px solid #e2e8f0;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
        }
        .tv-brand-badge {
            width: 50px;
            height: 50px;
            border-radius: 14px;
            background: linear-gradient(135deg, #0f766e 0%, #0d9488 100%);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.45rem;
            box-shadow: 0 6px 16px rgba(15, 118, 110, 0.22);
        }
        .tv-live-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
            border-radius: 999px;
            padding: 2px 10px;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.04em;
        }
        .tv-live-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #10b981;
            animation: tvPulseDot 1.6s infinite;
        }
        .tv-clock-card {
            background: #f0fdfa;
            border: 1px solid #ccfbf1;
            border-radius: 14px;
            padding: 8px 18px;
            text-align: right;
            min-width: 190px;
        }
        .tv-clock-time {
            font-size: 1.85rem;
            font-weight: 800;
            line-height: 1.05;
            color: #0f766e;
            letter-spacing: 0.02em;
            font-variant-numeric: tabular-nums;
        }
        .tv-clock-date {
            font-size: 0.78rem;
            font-weight: 600;
            color: #475569;
            margin-top: 2px;
        }
        .tv-panel {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.04);
            overflow: hidden;
        }
        .tv-panel-hero {
            border-top: 4px solid #0f766e;
        }
        .tv-panel-header {
            padding: 14px 20px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .tv-spotlight {
            position: relative;
            background: linear-gradient(145deg, #f0fdfa 0%, #ffffff 65%, #ecfdf5 100%);
            border: 1.5px solid #99f6e4;
            border-radius: 18px;
            padding: 32px 24px;
            text-align: center;
            box-shadow: 0 10px 26px rgba(15, 118, 110, 0.08);
        }
        .tv-spotlight.is-calling {
            border-color: #f59e0b;
            background: linear-gradient(145deg, #fffbeb 0%, #ffffff 65%, #f0fdfa 100%);
            box-shadow: 0 12px 30px rgba(217, 119, 6, 0.14);
        }
        .tv-spotlight-number {
            font-size: clamp(4.2rem, 6.2vw, 6.2rem);
            font-weight: 800;
            line-height: 1;
            color: #0f766e;
            letter-spacing: -0.02em;
            font-variant-numeric: tabular-nums;
            margin: 10px 0 8px;
        }
        .tv-spotlight-poly {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 999px;
            padding: 5px 16px;
            font-size: 0.86rem;
            font-weight: 700;
            color: #0f766e;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }
        .tv-subcall-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-left: 4px solid #0f766e;
            border-radius: 12px;
            padding: 12px 14px;
            transition: transform 0.2s ease;
        }
        .tv-subcall-card.is-calling {
            border-left-color: #d97706;
            background: #fffbeb;
        }
        .tv-queue-pill {
            display: inline-block;
            min-width: 78px;
            text-align: center;
            padding: 4px 10px;
            border-radius: 10px;
            font-weight: 800;
            font-size: 1.05rem;
            font-variant-numeric: tabular-nums;
            background: #f0fdfa;
            color: #0f766e;
            border: 1px solid #99f6e4;
        }
        .tv-status-calling {
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fcd34d;
            animation: tvBadgePulse 1.8s infinite;
        }
        .tv-status-exam {
            background: #dbeafe;
            color: #1e40af;
            border: 1px solid #bfdbfe;
        }
        .tv-footer {
            background: #ffffff;
            border-top: 1px solid #e2e8f0;
            font-size: 0.82rem;
            color: #64748b;
        }
        @keyframes tvPulseDot {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.45; transform: scale(0.8); }
        }
        @keyframes tvBadgePulse {
            0%, 100% { box-shadow: 0 0 0 0 rgba(217, 119, 6, 0.35); }
            50% { box-shadow: 0 0 0 8px rgba(217, 119, 6, 0); }
        }
    </style>
</head>
<body class="tv-display min-vh-100 d-flex flex-column">
<header class="tv-header px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div class="d-flex align-items-center gap-3">
        <span class="tv-brand-badge"><i class="bi bi-hospital"></i></span>
        <div>
            <div class="d-flex align-items-center gap-2">
                <h4 class="mb-0 fw-bold text-dark"><?= esc($clinicSetting['clinic_name'] ?? 'Klinik Medika Nusantara') ?></h4>
                <span class="tv-live-pill"><span class="tv-live-dot"></span>LIVE</span>
            </div>
            <div class="text-muted small fw-medium mt-1">
                <i class="bi bi-geo-alt text-teal me-1"></i><?= esc($branch['name'] ?? 'Cabang PUSAT') ?>
                <span class="mx-1">&bull;</span>Display Antrian Ruang Tunggu &amp; Farmasi
            </div>
        </div>
    </div>

    <div class="d-flex align-items-center gap-2">
        <?php if (! empty($branches) && count($branches) > 1): ?>
            <select class="form-select form-select-sm rounded-3" style="width:auto;" onchange="if(this.value) location.href='<?= base_url('antrian/display') ?>?branch=' + encodeURIComponent(this.value)" title="Pilih Cabang Display">
                <?php foreach ($branches as $b): ?>
                    <option value="<?= esc($b['code']) ?>" <?= ((int) $b['id'] === (int) ($branch['id'] ?? 0)) ? 'selected' : '' ?>>
                        <?= esc($b['code']) ?> — <?= esc($b['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>
        <?php if ($voiceEnabled): ?>
            <select id="tvChimeStyle" class="form-select form-select-sm rounded-3" style="width:auto;" title="Pilih Nada Bel Panggilan">
                <option value="elegan">Nada: Klinik Elegan (Hall Reverb)</option>
                <option value="tingtung">Nada: Ting-Tung RS Klasik</option>
                <option value="bandara" selected>Nada: Chime Bandara (4-Nada)</option>
                <option value="tegas">Nada: Bel Tegas (Ruang Ramai)</option>
            </select>
            <button type="button" class="btn btn-light border btn-sm rounded-3 px-3 py-2" id="btnTvAudioToggle" title="Aktifkan / Tes Suara Panggilan">
                <i class="bi bi-volume-up-fill text-teal me-1"></i><span class="small fw-semibold" id="tvAudioLabel">Suara Aktif</span>
            </button>
        <?php endif; ?>
        <button type="button" class="btn btn-light border btn-sm rounded-3 px-2 py-2" id="btnTvFullscreen" title="Mode Layar Penuh">
            <i class="bi bi-arrows-fullscreen"></i>
        </button>
        <div class="tv-clock-card">
            <div class="tv-clock-time" id="clockDisplay"><?= date('H:i:s') ?></div>
            <div class="tv-clock-date" id="dateDisplay"><?= format_tgl_indo(date('Y-m-d')) ?></div>
        </div>
    </div>
</header>

<main class="container-fluid p-4 flex-grow-1">
    <div class="row g-4 h-100">
        <!-- Panggilan Utama -->
        <div class="col-lg-7 d-flex">
            <div class="tv-panel tv-panel-hero w-100 d-flex flex-column">
                <div class="tv-panel-header bg-teal-soft">
                    <h5 class="mb-0 fw-bold text-teal d-flex align-items-center gap-2">
                        <i class="bi bi-megaphone-fill"></i>
                        <span>SEDANG DIPANGGIL / DIPERIKSA</span>
                    </h5>
                    <span class="badge bg-white text-teal border tabular-nums" id="activeCallCount">0 Aktif</span>
                </div>
                <div class="p-4 flex-grow-1 d-flex flex-column justify-content-center" id="currentCallsContainer">
                    <div class="kl-empty-state">
                        <i class="bi bi-broadcast"></i>
                        <div class="fs-5 fw-semibold">Menunggu Panggilan Antrian</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Daftar Antrian Menunggu & Farmasi -->
        <div class="col-lg-5 d-flex flex-column gap-4">
            <div class="tv-panel flex-fill d-flex flex-column">
                <div class="tv-panel-header">
                    <h5 class="mb-0 fw-bold text-dark d-flex align-items-center gap-2">
                        <i class="bi bi-hourglass-split text-amber"></i>
                        <span>ANTRIAN POLI MENUNGGU</span>
                    </h5>
                    <span class="badge badge-amber tabular-nums" id="waitingCount">0 Menunggu</span>
                </div>
                <div class="flex-grow-1" id="waitingListContainer">
                    <div class="kl-empty-state">
                        <i class="bi bi-check2-circle text-emerald"></i>
                        <div>Tidak ada antrian menunggu</div>
                    </div>
                </div>
            </div>

            <div class="tv-panel flex-fill d-flex flex-column">
                <div class="tv-panel-header bg-emerald-soft">
                    <h5 class="mb-0 fw-bold text-emerald d-flex align-items-center gap-2">
                        <i class="bi bi-capsule"></i>
                        <span>ANTRIAN OBAT (FARMASI)</span>
                    </h5>
                    <span class="badge badge-emerald tabular-nums" id="pharmacyCount">0 Resep</span>
                </div>
                <div class="flex-grow-1" id="pharmacyListContainer">
                    <div class="kl-empty-state py-4">
                        <i class="bi bi-capsule"></i>
                        <div>Belum ada antrian obat aktif</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<footer class="tv-footer px-4 py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div>
        <i class="bi bi-info-circle text-teal me-1"></i>
        Harap memperhatikan nomor antrian Anda di layar. Terima kasih atas kesabaran Anda.
    </div>
    <div class="d-flex align-items-center gap-2">
        <span class="tv-live-dot"></span>
        <span>Sinkronisasi otomatis setiap 5 detik</span>
    </div>
</footer>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
let lastSpokenKey = '';
let tvAudioMuted = false;
let serverClockOffsetMs = <?= (int) round(microtime(true) * 1000) ?> - Date.now();
const voiceEnabled = <?= $voiceEnabled ? 'true' : 'false' ?>;

const HARI_ID  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const BULAN_ID = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

function tickRealtimeClock() {
    const now = new Date(Date.now() + serverClockOffsetMs);
    const pad = n => String(n).padStart(2, '0');
    $('#clockDisplay').text(`${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`);
    $('#dateDisplay').text(`${HARI_ID[now.getDay()]}, ${now.getDate()} ${BULAN_ID[now.getMonth()]} ${now.getFullYear()}`);
}

tickRealtimeClock();
setInterval(tickRealtimeClock, 1000);

function createHallReverb(ctx) {
    if (ctx._hallReverb) return ctx._hallReverb;
    const rate = ctx.sampleRate;
    const len = Math.floor(rate * 1.15);
    const impulse = ctx.createBuffer(2, len, rate);
    for (let ch = 0; ch < 2; ch++) {
        const data = impulse.getChannelData(ch);
        for (let i = 0; i < len; i++) {
            data[i] = (Math.random() * 2 - 1) * Math.pow(1 - i / len, 2.8);
        }
    }
    const conv = ctx.createConvolver();
    conv.buffer = impulse;
    ctx._hallReverb = conv;
    return conv;
}

function playQueueChime(onDone) {
    let called = false;
    const finish = () => { if (!called) { called = true; onDone(); } };
    try {
        const style = (document.getElementById('tvChimeStyle')?.value) || localStorage.getItem('simklinik_chime_style') || 'bandara';
        if (style === 'bandara') {
            if (!window._tvAirportAudio) {
                window._tvAirportAudio = new Audio('<?= base_url('assets/audio/bandara-chime.mp3') ?>');
            }
            const audio = window._tvAirportAudio;
            audio.currentTime = 0;
            audio.onended = finish;
            audio.onerror = finish;
            const safetyTimer = setTimeout(finish, 4000);
            const p = audio.play();
            if (p && typeof p.catch === 'function') {
                p.catch(() => { clearTimeout(safetyTimer); finish(); });
            }
            return;
        }

        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!AudioCtx) { finish(); return; }
        if (!window._tvChimeCtx) window._tvChimeCtx = new AudioCtx();
        const ctx = window._tvChimeCtx;
        if (ctx.state === 'suspended') ctx.resume();

        const presets = {
            elegan:   { freqs: [587.33, 739.99, 880.00, 1318.51], step: 0.25, dur: 1.45, wait: 1450 }, // D5-F#5-A5-E6 (Maj9 lobby bell)
            tingtung: { freqs: [783.99, 587.33], step: 0.36, dur: 1.35, wait: 1250 },                   // G5 -> D5 (Classic RS)
            bandara:  { freqs: [392.00, 523.25, 659.25, 783.99], step: 0.33, dur: 1.75, wait: 1850 }, // G4-C5-E5-G5 (Chime PA Bandara)
            tegas:    { freqs: [880.00, 1108.73, 1318.51, 1760.00], step: 0.19, dur: 1.15, wait: 1200 } // A5-C#6-E6-A6
        };
        const cfg = presets[style] || presets.bandara;
        const now = ctx.currentTime;

        const comp = ctx.createDynamicsCompressor();
        comp.threshold.setValueAtTime(-12, now);
        comp.knee.setValueAtTime(16, now);
        comp.ratio.setValueAtTime(5, now);
        comp.connect(ctx.destination);

        const dryGain = ctx.createGain();
        dryGain.gain.setValueAtTime(0.85, now);
        dryGain.connect(comp);

        const wetGain = ctx.createGain();
        wetGain.gain.setValueAtTime(0.32, now);
        const reverb = createHallReverb(ctx);
        reverb.connect(wetGain);
        wetGain.connect(comp);

        cfg.freqs.forEach((freq, idx) => {
            const t = now + idx * cfg.step;
            const dur = idx === cfg.freqs.length - 1 ? cfg.dur : 0.9;

            // Acoustic vibraphone/bell partials (fundamental decays slowly, overtones decay fast)
            const partials = [
                { mult: 1.0, peak: 0.52, decay: dur,       type: 'sine' },
                { mult: 2.0, peak: 0.18, decay: dur * 0.48, type: 'sine' },
                { mult: 3.0, peak: 0.07, decay: dur * 0.24, type: 'triangle' },
                { mult: 4.0, peak: 0.03, decay: 0.12,       type: 'sine' }
            ];
            partials.forEach(p => {
                const osc = ctx.createOscillator();
                const g = ctx.createGain();
                osc.type = p.type;
                osc.frequency.setValueAtTime(freq * p.mult, t);

                g.gain.setValueAtTime(0.0001, t);
                g.gain.linearRampToValueAtTime(p.peak, t + 0.008);
                g.gain.exponentialRampToValueAtTime(0.0001, t + p.decay);

                osc.connect(g);
                g.connect(dryGain);
                g.connect(reverb);
                osc.start(t);
                osc.stop(t + p.decay + 0.06);
            });
        });

        setTimeout(onDone, cfg.wait);
    } catch (e) {
        onDone();
    }
}

function speakTvCall(text, withChime = true) {
    if (!voiceEnabled || tvAudioMuted || !('speechSynthesis' in window)) return;
    const synth = window.speechSynthesis;
    const u = new SpeechSynthesisUtterance(text);
    u.lang = 'id-ID';
    u.rate = 0.92;
    const voices = synth.getVoices ? synth.getVoices() : [];
    const idVoice = voices.find(v => (v.lang || '').toLowerCase().startsWith('id'));
    if (idVoice) u.voice = idVoice;
    window._displayUtterance = u;

    const runSpeak = () => {
        if (synth.speaking || synth.pending) {
            synth.cancel();
            setTimeout(() => synth.speak(u), 80);
        } else {
            synth.speak(u);
        }
    };

    if (withChime) {
        playQueueChime(runSpeak);
    } else {
        runSpeak();
    }
}

const savedChime = localStorage.getItem('simklinik_chime_style') || 'bandara';
$('#tvChimeStyle').val(savedChime).on('change', function () {
    localStorage.setItem('simklinik_chime_style', this.value);
    playQueueChime(() => {});
});

$('#btnTvAudioToggle').on('click', function () {
    tvAudioMuted = !tvAudioMuted;
    if (tvAudioMuted) {
        if ('speechSynthesis' in window) window.speechSynthesis.cancel();
        $(this).find('i').attr('class', 'bi bi-volume-mute-fill text-muted me-1');
        $('#tvAudioLabel').text('Suara Nonaktif');
    } else {
        $(this).find('i').attr('class', 'bi bi-volume-up-fill text-teal me-1');
        $('#tvAudioLabel').text('Suara Aktif');
        speakTvCall('Suara panggilan antrian aktif.');
    }
});

$('#btnTvFullscreen').on('click', function () {
    if (!document.fullscreenElement) {
        document.documentElement.requestFullscreen?.();
    } else {
        document.exitFullscreen?.();
    }
});

function refreshDisplay() {
    $.getJSON('<?= base_url('antrian/display-data') ?>?branch=<?= urlencode((string) ($branch['code'] ?? 'PUSAT')) ?>', function (res) {
        if (res.server_timestamp) {
            serverClockOffsetMs = Number(res.server_timestamp) - Date.now();
        }

        const activeCount = (res.current_calls || []).length;
        const waitingCount = (res.waiting_list || []).length;
        const pharmaCount = (res.pharmacy_queues || []).length;
        $('#activeCallCount').text(`${activeCount} Aktif`);
        $('#waitingCount').text(`${waitingCount} Menunggu`);
        $('#pharmacyCount').text(`${pharmaCount} Resep`);

        if (activeCount > 0) {
            const top = res.current_calls[0];
            const key = top.queue_number + '_' + (top.called_at || '');
            if (top.queue_status === 'dipanggil' && lastSpokenKey && lastSpokenKey !== key) {
                speakTvCall(`Nomor antrian ${top.queue_number.replace('-', ' ')}, atas nama ${top.patient_name}, silakan menuju ${top.poly_name}`);
            }
            lastSpokenKey = key;

            const isCalling = top.queue_status === 'dipanggil';
            let html = `
                <div class="tv-spotlight ${isCalling ? 'is-calling' : ''} mb-3">
                    <div class="tv-spotlight-poly">
                        <i class="bi bi-hospital"></i>
                        <span>${top.poly_name}</span>
                        <span class="text-muted">&bull;</span>
                        <span class="text-dark">${top.doctor_name}</span>
                    </div>
                    <div class="tv-spotlight-number">${top.queue_number}</div>
                    <div class="fs-2 fw-bold text-dark mb-2">${top.patient_name}</div>
                    <span class="badge rounded-pill px-4 py-2 fs-6 ${isCalling ? 'tv-status-calling' : 'tv-status-exam'}">
                        <i class="bi ${isCalling ? 'bi-megaphone-fill' : 'bi-clipboard2-pulse'} me-1"></i>
                        ${isCalling ? 'SEDANG DIPANGGIL' : 'SEDANG DIPERIKSA'}
                    </span>
                </div>
            `;
            if (activeCount > 1) {
                html += '<div class="row g-2">';
                res.current_calls.slice(1).forEach(c => {
                    const subCalling = c.queue_status === 'dipanggil';
                    html += `
                        <div class="col-md-4">
                            <div class="tv-subcall-card ${subCalling ? 'is-calling' : ''} h-100">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-extrabold fs-4 tabular-nums text-teal">${c.queue_number}</span>
                                    <span class="badge ${subCalling ? 'bg-warning text-dark' : 'bg-primary-subtle text-primary'}" style="font-size:0.65rem;">
                                        ${subCalling ? 'DIPANGGIL' : 'DIPERIKSA'}
                                    </span>
                                </div>
                                <div class="fw-bold small text-dark text-truncate">${c.patient_name}</div>
                                <div class="text-muted text-truncate" style="font-size:0.74rem;">${c.poly_name}</div>
                            </div>
                        </div>
                    `;
                });
                html += '</div>';
            }
            $('#currentCallsContainer').html(html);
        } else {
            $('#currentCallsContainer').html('<div class="kl-empty-state"><i class="bi bi-broadcast"></i><div class="fs-5 fw-semibold">Belum Ada Antrian Dipanggil</div><small>Nomor antrian berikutnya akan muncul otomatis di sini.</small></div>');
        }

        if (waitingCount > 0) {
            let wHtml = '<div class="list-group list-group-flush">';
            res.waiting_list.forEach(w => {
                wHtml += `
                    <div class="list-group-item d-flex justify-content-between align-items-center px-4 py-3">
                        <div class="d-flex align-items-center gap-3 min-w-0">
                            <span class="tv-queue-pill">${w.queue_number}</span>
                            <span class="fw-bold fs-6 text-dark text-truncate">${w.patient_name}</span>
                        </div>
                        <span class="badge badge-teal fs-6 text-nowrap">${w.poly_name}</span>
                    </div>
                `;
            });
            wHtml += '</div>';
            $('#waitingListContainer').html(wHtml);
        } else {
            $('#waitingListContainer').html('<div class="kl-empty-state py-4"><i class="bi bi-check2-circle text-emerald"></i><div class="fw-semibold">Tidak ada antrian menunggu</div></div>');
        }

        if (pharmaCount > 0) {
            let pHtml = '<div class="list-group list-group-flush">';
            res.pharmacy_queues.forEach(pq => {
                const badge = pq.status === 'siap_serah'
                    ? '<span class="badge badge-emerald fs-6 px-3 py-1"><i class="bi bi-check-circle me-1"></i>SIAP DIAMBIL</span>'
                    : (pq.status === 'disiapkan'
                        ? '<span class="badge badge-teal px-2 py-1">DISIAPKAN</span>'
                        : '<span class="badge badge-amber px-2 py-1">ANTRIAN RESEP</span>');
                pHtml += `
                    <div class="list-group-item d-flex justify-content-between align-items-center px-4 py-2">
                        <div class="min-w-0 pe-2">
                            <div class="d-flex align-items-center gap-2">
                                <span class="fw-bold tabular-nums text-teal">${pq.queue_number}</span>
                                <span class="fw-semibold text-dark text-truncate">${pq.patient_name}</span>
                            </div>
                            <div class="text-muted tabular-nums" style="font-size:0.75rem;">${pq.prescription_no} &bull; ${pq.poly_name}</div>
                        </div>
                        ${badge}
                    </div>
                `;
            });
            pHtml += '</div>';
            $('#pharmacyListContainer').html(pHtml);
        } else {
            $('#pharmacyListContainer').html('<div class="kl-empty-state py-4"><i class="bi bi-capsule"></i><div class="fw-semibold">Belum ada antrian obat aktif</div></div>');
        }
    });
}

setInterval(refreshDisplay, 5000);
refreshDisplay();
</script>
</body>
</html>
