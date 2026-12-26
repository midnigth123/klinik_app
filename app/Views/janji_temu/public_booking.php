<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Online Pasien — <?= esc($clinicSetting['clinic_name'] ?? 'Klinik Medika Nusantara') ?></title>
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
                radial-gradient(circle at 12% 15%, rgba(16, 185, 129, 0.24) 0%, transparent 42%),
                radial-gradient(circle at 88% 85%, rgba(14, 165, 233, 0.18) 0%, transparent 44%),
                linear-gradient(135deg, #05181b 0%, #0b2f35 55%, #0f6b63 100%);
            color: #0f172a;
            min-height: 100vh;
            padding: 28px 16px 48px;
            display: flex;
            align-items: center;
            justify-content: center;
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
        .booking-wrapper {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 980px;
            background: #ffffff;
            border-radius: 24px;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.16);
            box-shadow: 0 32px 70px -18px rgba(0, 0, 0, 0.55);
            display: grid;
            grid-template-columns: 0.92fr 1.28fr;
        }
        @media (max-width: 991.98px) {
            .booking-wrapper { grid-template-columns: 1fr; max-width: 560px; }
        }
        .booking-aside {
            background: linear-gradient(155deg, #0b1f24 0%, #0f3a3e 52%, #0f766e 100%);
            color: #ffffff;
            padding: 36px 32px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }
        .booking-aside::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(255,255,255,0.035) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,0.035) 1px, transparent 1px);
            background-size: 30px 30px;
            pointer-events: none;
        }
        .booking-aside > * { position: relative; z-index: 2; }
        .clinic-badge-icon {
            width: 50px;
            height: 50px;
            border-radius: 14px;
            background: rgba(255,255,255,0.14);
            border: 1px solid rgba(255,255,255,0.22);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            flex-shrink: 0;
        }
        .perk-item {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 12px 14px;
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.14);
            margin-bottom: 10px;
        }
        .perk-item i {
            color: #5eead4;
            font-size: 1.15rem;
            margin-top: 2px;
        }
        .booking-main {
            padding: 34px 36px;
            background: #ffffff;
        }
        @media (max-width: 575.98px) {
            .booking-main { padding: 24px 20px; }
            .booking-aside { padding: 26px 22px; }
        }
        .step-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #0f766e;
            background: #f0fdfa;
            border: 1px solid #ccfbf1;
            padding: 4px 10px;
            border-radius: 999px;
            margin-bottom: 10px;
        }
        .form-control, .form-select {
            border-radius: 10px;
            border-color: #cbd5e1;
            font-size: 0.9rem;
            padding: 0.52rem 0.8rem;
        }
        .form-control:focus, .form-select:focus {
            border-color: #0d9488;
            box-shadow: 0 0 0 3.5px rgba(13, 148, 136, 0.14);
        }
        .input-group-text {
            border-radius: 10px 0 0 10px;
            background: #f8fafc;
            border-color: #cbd5e1;
            color: #0f766e;
        }
        .time-slot-pill {
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #334155;
            border-radius: 999px;
            padding: 4px 11px;
            font-size: 0.78rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .time-slot-pill:hover {
            border-color: #0d9488;
            color: #0f766e;
            background: #f0fdfa;
        }
        .time-slot-pill.active {
            background: #0f766e;
            border-color: #0f766e;
            color: #ffffff;
            box-shadow: 0 3px 8px -2px rgba(15, 118, 110, 0.4);
        }
        .btn-book {
            background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);
            border: none;
            color: #fff;
            border-radius: 12px;
            padding: 13px 22px;
            font-weight: 700;
            font-size: 0.96rem;
            box-shadow: 0 10px 22px -8px rgba(13, 148, 136, 0.5);
            transition: transform 0.15s ease, filter 0.15s ease;
        }
        .btn-book:hover {
            filter: brightness(1.06);
            transform: translateY(-1px);
            color: #fff;
        }
        .tabular-nums { font-variant-numeric: tabular-nums; }
        .text-teal { color: #0f766e !important; }
    </style>
</head>
<body>
<div class="booking-wrapper">
    <!-- Left Showcase Panel -->
    <aside class="booking-aside">
        <div>
            <div class="d-flex align-items-center gap-3 mb-4">
                <?php if (! empty($clinicSetting['logo_path'])): ?>
                    <span class="clinic-badge-icon" style="background:#fff;padding:5px;">
                        <img src="<?= base_url($clinicSetting['logo_path']) ?>" alt="Logo" style="width:100%;height:100%;object-fit:contain;border-radius:8px;">
                    </span>
                <?php else: ?>
                    <span class="clinic-badge-icon"><i class="bi bi-hospital"></i></span>
                <?php endif; ?>
                <div>
                    <div class="fw-bold fs-6 lh-sm"><?= esc($clinicSetting['clinic_name'] ?? 'Klinik Medika Nusantara') ?></div>
                    <small style="opacity:0.78;font-size:0.76rem;"><?= esc($clinicSetting['clinic_address'] ?? '') ?></small>
                </div>
            </div>

            <span class="badge rounded-pill mb-3 px-3 py-1" style="background:rgba(94,234,212,0.16);color:#5eead4;border:1px solid rgba(94,234,212,0.3);font-size:0.74rem;">
                <i class="bi bi-stars me-1"></i>Layanan Reservasi Online
            </span>
            <h3 class="fw-bold mb-2" style="letter-spacing:-0.02em;line-height:1.25;">
                Jadwalkan Kunjungan Anda Tanpa Antre.
            </h3>
            <p class="small mb-4" style="color:rgba(255,255,255,0.78);line-height:1.6;">
                Pilih poliklinik, dokter, dan jam kedatangan sesuai waktu luang Anda. Tim kami siap menyambut saat Anda tiba.
            </p>

            <div class="perk-item">
                <i class="bi bi-whatsapp"></i>
                <div>
                    <div class="fw-semibold small">Pengingat via WhatsApp</div>
                    <div style="font-size:0.74rem;color:rgba(255,255,255,0.74);">Konfirmasi jadwal &amp; info antrian langsung ke WA Anda.</div>
                </div>
            </div>
            <div class="perk-item">
                <i class="bi bi-calendar2-check"></i>
                <div>
                    <div class="fw-semibold small">Pilih Jam Kedatangan</div>
                    <div style="font-size:0.74rem;color:rgba(255,255,255,0.74);">Bebas atur jadwal konsultasi Umum, Spesialis, atau Gigi.</div>
                </div>
            </div>
            <div class="perk-item mb-3">
                <i class="bi bi-shield-check"></i>
                <div>
                    <div class="fw-semibold small">Mendukung Umum &amp; BPJS</div>
                    <div style="font-size:0.74rem;color:rgba(255,255,255,0.74);">Terhubung langsung dengan sistem rekam medis klinik.</div>
                </div>
            </div>

            <?php if (! empty($polyQueueSummary)): ?>
                <div class="p-3 rounded-4" style="background:rgba(0,0,0,0.22);border:1px solid rgba(255,255,255,0.14);">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-semibold" style="font-size:0.76rem;color:#5eead4;">
                            <i class="bi bi-broadcast me-1"></i>Antrian Poli Hari Ini
                        </span>
                        <span style="font-size:0.68rem;color:rgba(255,255,255,0.68);">Live</span>
                    </div>
                    <div class="d-flex flex-column gap-1">
                        <?php foreach (array_slice($polyQueueSummary, 0, 4) as $pq): ?>
                            <div class="d-flex justify-content-between align-items-center py-1 border-bottom" style="border-color:rgba(255,255,255,0.08) !important;font-size:0.76rem;">
                                <span style="color:rgba(255,255,255,0.9);"><?= esc($pq['poly_name']) ?></span>
                                <span class="tabular-nums">
                                    <span style="color:rgba(255,255,255,0.65);"><?= (int) $pq['registered_count'] ?> daftar</span>
                                    <span class="mx-1" style="color:rgba(255,255,255,0.35);">&bull;</span>
                                    <strong style="color:#5eead4;"><?= esc($pq['current_queue']) ?></strong>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="pt-3 mt-4 border-top d-flex flex-wrap justify-content-between align-items-center gap-2" style="border-color:rgba(255,255,255,0.16) !important;font-size:0.78rem;">
            <span style="color:rgba(255,255,255,0.75);"><i class="bi bi-telephone me-1"></i><?= esc($clinicSetting['clinic_phone'] ?? '-') ?></span>
            <a href="<?= base_url('antrian/cek') ?>" class="text-decoration-none fw-semibold" style="color:#5eead4;">
                <i class="bi bi-qr-code-scan me-1"></i>Cek Antrian Live &rarr;
            </a>
        </div>
    </aside>

    <!-- Right Booking Form Panel -->
    <main class="booking-main">
        <?php if (! empty($bookingResult)): ?>
            <?php
            $clinicWaDigits = preg_replace('/\D+/', '', (string) ($clinicSetting['clinic_phone'] ?? ''));
            if (str_starts_with($clinicWaDigits, '0')) {
                $clinicWaDigits = '62' . substr($clinicWaDigits, 1);
            }
            $waConfirmMsg = rawurlencode(
                "Halo " . ($clinicSetting['clinic_name'] ?? 'Klinik') . ",\nSaya baru saja melakukan Booking Online:\n"
                . "• Nomor Antrian: " . ($bookingResult['queue_number'] ?? '-') . "\n"
                . "• Kode Booking: " . ($bookingResult['booking_code'] ?? '-') . "\n"
                . "• Nama: " . $bookingResult['patient_name'] . "\n"
                . "• Poli: " . $bookingResult['poly_name'] . "\n"
                . "• Dokter: " . $bookingResult['doctor_name'] . "\n"
                . "• Jadwal: " . format_tgl_indo($bookingResult['date']) . " pukul " . $bookingResult['time'] . " WIB\nMohon konfirmasinya. Terima kasih."
            );
            $cekQueueUrl = base_url('antrian/cek?reg=' . urlencode((string) ($bookingResult['queue_number'] ?? $bookingResult['booking_code'] ?? '')));
            ?>
            <div class="text-center py-2">
                <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-2" style="width:64px;height:64px;background:#ecfdf5;color:#059669;border:2px solid #a7f3d0;">
                    <i class="bi bi-check-lg fs-2"></i>
                </div>
                <h4 class="fw-bold mb-1">Booking Jadwal Berhasil!</h4>
                <p class="text-muted small mb-3">Tunjukkan Nomor Antrian / Kode Booking berikut saat tiba di klinik.</p>

                <div class="p-3 rounded-4 mb-3 text-white" style="background:linear-gradient(135deg,#0f3a3e 0%,#0f766e 100%);box-shadow:0 12px 24px -10px rgba(15,118,110,0.45);">
                    <div class="text-uppercase" style="font-size:0.7rem;letter-spacing:0.08em;color:#99f6e4;">Nomor Antrian Anda</div>
                    <div class="display-4 fw-bold tabular-nums my-1" style="letter-spacing:0.02em;"><?= esc($bookingResult['queue_number'] ?? '-') ?></div>
                    <div class="d-flex justify-content-center flex-wrap gap-2 mt-2" style="font-size:0.76rem;">
                        <span class="badge rounded-pill px-3 py-1 tabular-nums" style="background:rgba(255,255,255,0.16);color:#fff;">
                            Kode Booking: <?= esc($bookingResult['booking_code'] ?? 'TERDAFTAR') ?>
                        </span>
                        <span class="badge rounded-pill px-3 py-1 tabular-nums" style="background:rgba(94,234,212,0.2);color:#5eead4;">
                            <?php $ahead = (int) ($bookingResult['ahead_count'] ?? 0); ?>
                            <?= $ahead === 0 ? 'Antrian Pertama' : $ahead . ' antrian di depan Anda' ?>
                        </span>
                    </div>
                </div>

                <div class="p-3 rounded-4 bg-light border text-start small mb-3">
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Nama Pasien</span>
                        <strong class="text-dark"><?= esc($bookingResult['patient_name']) ?></strong>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Poliklinik</span>
                        <strong class="text-teal"><?= esc($bookingResult['poly_name']) ?></strong>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Dokter</span>
                        <strong><?= esc($bookingResult['doctor_name']) ?></strong>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Tanggal &amp; Jam</span>
                        <strong class="tabular-nums text-primary"><?= format_tgl_indo($bookingResult['date']) ?> &bull; <?= esc($bookingResult['time']) ?> WIB</strong>
                    </div>
                    <div class="d-flex justify-content-between py-2">
                        <span class="text-muted">Penjamin</span>
                        <span class="badge bg-white text-dark border"><?= esc($bookingResult['guarantor']) ?></span>
                    </div>
                </div>

                <div class="d-flex flex-column gap-2">
                    <?php if (! empty($bookingResult['is_today'])): ?>
                        <a href="<?= $cekQueueUrl ?>" class="btn btn-outline-teal fw-semibold py-2" style="border-radius:12px;border-color:#0f766e;color:#0f766e;">
                            <i class="bi bi-broadcast me-1"></i>Pantau Antrian Live Sekarang
                        </a>
                    <?php endif; ?>
                    <?php if ($clinicWaDigits !== ''): ?>
                        <a href="https://wa.me/<?= esc($clinicWaDigits) ?>?text=<?= $waConfirmMsg ?>" target="_blank" class="btn btn-success fw-semibold py-2" style="border-radius:12px;">
                            <i class="bi bi-whatsapp me-1"></i>Kirim Bukti Booking ke WhatsApp Klinik
                        </a>
                    <?php endif; ?>
                    <a href="<?= base_url('booking' . ($tenantCode !== '' ? '?tenant=' . urlencode($tenantCode) : '')) ?>" class="btn btn-book w-100">
                        <i class="bi bi-calendar-plus me-1"></i>Buat Booking Lainnya
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="mb-3">
                <h5 class="fw-bold mb-1">Formulir Pendaftaran Janji Temu</h5>
                <p class="text-muted small mb-0">Lengkapi data di bawah ini untuk mengamankan jadwal kunjungan Anda.</p>
            </div>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger small py-2 mb-3"><i class="bi bi-exclamation-circle me-1"></i><?= esc(session()->getFlashdata('error')) ?></div>
            <?php endif; ?>

            <form action="<?= base_url('booking') ?>" method="post" id="publicBookingForm">
                <?= csrf_field() ?>
                <input type="hidden" name="tenant_code" value="<?= esc($tenantCode) ?>">
                <input type="hidden" name="branch_code" value="<?= esc($branch['code'] ?? 'PUSAT') ?>">

                <div class="step-chip"><i class="bi bi-person-fill"></i>1. Identitas Pasien</div>
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Nama Lengkap <span class="text-danger">*</span></label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                            <input type="text" name="patient_name" class="form-control" value="<?= old('patient_name') ?>" placeholder="Nama sesuai KTP" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">No. HP / WhatsApp <span class="text-danger">*</span></label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text"><i class="bi bi-whatsapp text-success"></i></span>
                            <input type="text" name="patient_phone" class="form-control" value="<?= old('patient_phone') ?>" placeholder="0812xxxxxxxx" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">NIK / No. RM / No. BPJS <span class="text-muted fw-normal">(Opsional)</span></label>
                        <input type="text" name="nik_or_rm" class="form-control form-control-sm" value="<?= old('nik_or_rm') ?>" placeholder="NIK 16 digit, No. BPJS, atau No. RM">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Penjamin</label>
                        <select name="guarantor_type" id="bookingGuarantorSelect" class="form-select form-select-sm">
                            <option value="umum" <?= old('guarantor_type') === 'umum' ? 'selected' : '' ?>>Umum / Pribadi</option>
                            <option value="bpjs" <?= old('guarantor_type') === 'bpjs' ? 'selected' : '' ?>>BPJS Kesehatan</option>
                        </select>
                    </div>
                    <div class="col-12 <?= old('guarantor_type') === 'bpjs' ? '' : 'd-none' ?>" id="bookingBpjsWrap">
                        <label class="form-label small fw-semibold mb-1">No. Kartu BPJS Kesehatan <span class="text-muted fw-normal">(Otomatis tersimpan ke data pasien)</span></label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text"><i class="bi bi-card-heading"></i></span>
                            <input type="text" name="bpjs_number" id="bookingBpjsInput" class="form-control" value="<?= old('bpjs_number') ?>" placeholder="Masukkan 13 digit No. Kartu BPJS">
                        </div>
                    </div>
                </div>

                <div class="step-chip"><i class="bi bi-calendar2-week-fill"></i>2. Pilih Poli, Dokter &amp; Jadwal</div>
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Poliklinik Tujuan <span class="text-danger">*</span></label>
                        <select name="polyclinic_id" id="bookingPolySelect" class="form-select form-select-sm" required>
                            <option value="">-- Pilih Poliklinik --</option>
                            <?php foreach ($polis as $pol): ?>
                                <option value="<?= (int) $pol['id'] ?>"><?= esc($pol['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold mb-1">Dokter <span class="text-danger">*</span></label>
                        <select name="doctor_id" class="form-select form-select-sm" required>
                            <option value="">-- Pilih Dokter --</option>
                            <?php foreach ($doctors as $doc): ?>
                                <option value="<?= (int) $doc['id'] ?>"><?= esc($doc['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold mb-1">Tanggal Kunjungan <span class="text-danger">*</span></label>
                        <input type="date" name="appointment_date" id="bookingDateInput" class="form-control form-control-sm" value="<?= old('appointment_date', date('Y-m-d')) ?>" min="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold mb-1">Jam Kedatangan</label>
                        <input type="time" name="appointment_time" id="bookingTimeInput" class="form-control form-control-sm mb-1" value="<?= old('appointment_time', '09:00') ?>" required>
                        <div class="d-flex flex-wrap gap-1" id="timeSlotPills">
                            <?php foreach (['09:00', '10:30', '13:00', '15:00', '17:00', '19:00'] as $slot): ?>
                                <button type="button" class="time-slot-pill <?= $slot === '09:00' ? 'active' : '' ?>" data-time="<?= $slot ?>"><?= $slot ?></button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Live MJKN Queue Preview Box -->
                <div id="mjknQueuePreview" class="p-3 rounded-3 mb-3 d-none" style="background:#f0fdfa;border:1px solid #99f6e4;">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold small" style="color:#0f766e;">
                            <i class="bi bi-ticket-perforated me-1"></i>Info Antrian Poli (<span id="mjknPolyName">-</span>)
                        </span>
                        <span class="badge bg-white text-teal border tabular-nums" style="color:#0f766e;border-color:#99f6e4 !important;" id="mjknDateLabel">-</span>
                    </div>
                    <div class="row g-2 text-center">
                        <div class="col-4">
                            <div class="p-2 rounded-2 bg-white border">
                                <div class="text-muted" style="font-size:0.68rem;">Sedang Dilayani</div>
                                <div class="fw-bold fs-6 tabular-nums text-dark" id="mjknCurrentQueue">-</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 rounded-2 bg-white border">
                                <div class="text-muted" style="font-size:0.68rem;">Sudah Terdaftar</div>
                                <div class="fw-bold fs-6 tabular-nums text-primary" id="mjknRegisteredCount">0</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 rounded-2 bg-white border" style="border-color:#0d9488 !important;">
                                <div class="text-muted" style="font-size:0.68rem;">Estimasi No. Anda</div>
                                <div class="fw-bold fs-6 tabular-nums" style="color:#0f766e;" id="mjknNextQueue">-</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold mb-1">Keluhan / Rencana Perawatan</label>
                    <textarea name="notes" class="form-control form-control-sm" rows="2" placeholder="Misal: Sakit gigi geraham, kontrol behel, scaling, atau konsultasi umum..."><?= old('notes') ?></textarea>
                </div>

                <div class="form-check p-2 px-3 rounded-3 bg-light border mb-3">
                    <input class="form-check-input ms-0 me-2" type="checkbox" name="general_consent" value="1" id="pubGeneralConsent" required>
                    <label class="form-check-label small" for="pubGeneralConsent" style="font-size:0.78rem;">
                        Saya menyetujui <strong>General Consent</strong> pemrosesan data identitas &amp; jadwal kunjungan untuk layanan klinik dan pengingat WhatsApp sesuai <strong>UU PDP (UU No. 27/2022)</strong>.
                    </label>
                </div>

                <button type="submit" class="btn btn-book w-100" id="btnSubmitBooking">
                    <i class="bi bi-check2-circle me-1"></i>Kirim Booking Janji Temu
                </button>
            </form>
        <?php endif; ?>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
<?php if (! empty($bookingResult)): ?>
Swal.fire({
    icon: 'success',
    title: 'Booking Berhasil! (No. <?= esc($bookingResult['queue_number'] ?? '-', 'js') ?>)',
    html: 'Nomor Antrian Anda: <strong style="font-size:1.25rem;color:#0f766e;"><?= esc($bookingResult['queue_number'] ?? '-', 'js') ?></strong><br>Jadwal di <strong><?= esc($bookingResult['poly_name'], 'js') ?></strong> pada <strong><?= esc(format_tgl_indo($bookingResult['date']) . ' ' . $bookingResult['time'], 'js') ?> WIB</strong> telah tercatat.<br><small class="text-muted">Kode Booking: <strong><?= esc($bookingResult['booking_code'] ?? '', 'js') ?></strong></small>',
    confirmButtonColor: '#0f766e',
    confirmButtonText: 'Lihat Kartu Antrian'
});
<?php endif; ?>
const guarantorSelect = document.getElementById('bookingGuarantorSelect');
const bpjsWrap        = document.getElementById('bookingBpjsWrap');
function toggleBpjsField() {
    if (!guarantorSelect || !bpjsWrap) return;
    bpjsWrap.classList.toggle('d-none', guarantorSelect.value !== 'bpjs');
}
guarantorSelect?.addEventListener('change', toggleBpjsField);
toggleBpjsField();

const polySelect = document.getElementById('bookingPolySelect');
const dateInput  = document.getElementById('bookingDateInput');
const previewBox = document.getElementById('mjknQueuePreview');

async function refreshMjknQueuePreview() {
    if (!polySelect || !dateInput || !previewBox) return;
    const polyId = polySelect.value;
    const dt     = dateInput.value;
    if (!polyId || !dt) {
        previewBox.classList.add('d-none');
        return;
    }
    try {
        const url = '<?= base_url('booking/queue-info') ?>?polyclinic_id=' + encodeURIComponent(polyId)
            + '&date=' + encodeURIComponent(dt)
            + '&tenant=' + encodeURIComponent('<?= esc($tenantCode, 'js') ?>')
            + '&branch=' + encodeURIComponent('<?= esc($branch['code'] ?? 'PUSAT', 'js') ?>');
        const res  = await fetch(url);
        const json = await res.json();
        if (json.status === 'ok' && json.data) {
            document.getElementById('mjknPolyName').textContent        = json.data.poly_name;
            document.getElementById('mjknDateLabel').textContent       = json.data.date;
            document.getElementById('mjknCurrentQueue').textContent    = json.data.current_queue;
            document.getElementById('mjknRegisteredCount').textContent = json.data.registered_count + ' Pasien';
            document.getElementById('mjknNextQueue').textContent       = json.data.next_queue_number;
            previewBox.classList.remove('d-none');
        }
    } catch (e) {}
}
polySelect?.addEventListener('change', refreshMjknQueuePreview);
dateInput?.addEventListener('change', refreshMjknQueuePreview);
if (polySelect && polySelect.value) refreshMjknQueuePreview();
document.querySelectorAll('.time-slot-pill').forEach(btn => {
    btn.addEventListener('click', function () {
        document.querySelectorAll('.time-slot-pill').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        const inp = document.getElementById('bookingTimeInput');
        if (inp) inp.value = this.dataset.time;
    });
});
document.getElementById('publicBookingForm')?.addEventListener('submit', function () {
    const b = document.getElementById('btnSubmitBooking');
    if (b) {
        b.disabled = true;
        b.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Mengirim Booking...';
    }
});
</script>
</body>
</html>
