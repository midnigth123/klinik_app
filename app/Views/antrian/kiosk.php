<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <title>Anjungan Mandiri (Kiosk) — <?= esc($clinicSetting['clinic_name'] ?? 'Klinik Medika Nusantara') ?></title>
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
            background: linear-gradient(135deg, #0b1f24 0%, #0f3a42 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .kiosk-card {
            width: 100%;
            max-width: 720px;
            background: #ffffff;
            border-radius: 24px;
            padding: 32px;
            box-shadow: 0 28px 60px -15px rgba(0, 0, 0, 0.45);
        }
        .btn-kiosk {
            background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);
            color: #fff;
            border: none;
            border-radius: 14px;
            padding: 14px 22px;
            font-weight: 700;
            font-size: 1.05rem;
        }
        .btn-kiosk:hover { filter: brightness(1.06); color: #fff; }
        .tabular-nums { font-variant-numeric: tabular-nums; }
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; padding: 0 !important; min-height: auto !important; }
            .kiosk-card { box-shadow: none !important; border: none !important; padding: 12px !important; }
        }
    </style>
</head>
<body>
<div class="kiosk-card">
    <div class="text-center mb-4">
        <?php if (! empty($clinicSetting['logo_path'])): ?>
            <img src="<?= base_url($clinicSetting['logo_path']) ?>" alt="Logo" style="height:56px;object-fit:contain;" class="mb-2">
        <?php else: ?>
            <div class="d-inline-flex align-items-center justify-content-center rounded-4 text-white mb-2" style="width:56px;height:56px;background:#0f766e;">
                <i class="bi bi-hospital fs-3"></i>
            </div>
        <?php endif; ?>
        <h4 class="fw-bold mb-1"><?= esc($clinicSetting['clinic_name'] ?? 'Klinik Medika Nusantara') ?></h4>
        <div class="text-muted">Anjungan Pendaftaran Mandiri &bull; <?= format_tgl_indo(date('Y-m-d')) ?></div>
    </div>

    <!-- Step 1: Cari Pasien -->
    <div id="kioskStep1">
        <label class="form-label fw-bold">Masukkan No. Rekam Medis / NIK / No. BPJS Anda</label>
        <div class="input-group input-group-lg mb-3">
            <input type="text" id="kioskQuery" class="form-control" placeholder="Contoh: RM000001 atau 16 digit NIK..." autofocus>
            <button type="button" class="btn btn-kiosk" id="btnKioskLookup"><i class="bi bi-search me-1"></i>Cari</button>
        </div>
        <div id="kioskLookupErr" class="text-danger small"></div>
    </div>

    <!-- Step 2: Pilih Poli & Dokter -->
    <div id="kioskStep2" class="d-none">
        <div class="p-3 rounded-3 bg-light border mb-3 d-flex justify-content-between align-items-center">
            <div>
                <div class="small text-muted">Pasien Terverifikasi</div>
                <h5 class="fw-bold mb-0" id="kioskPatientName">-</h5>
                <small class="text-muted" id="kioskPatientMeta">-</small>
            </div>
            <button type="button" class="btn btn-outline-secondary btn-sm" id="btnKioskReset">Ganti Pasien</button>
        </div>

        <input type="hidden" id="kioskPatientId">
        <div class="row g-3 mb-4">
            <div class="col-md-5">
                <label class="form-label fw-semibold">Poliklinik Tujuan</label>
                <select id="kioskPoly" class="form-select form-select-lg">
                    <?php foreach ($polis as $pol): ?>
                        <option value="<?= (int) $pol['id'] ?>"><?= esc($pol['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Dokter</label>
                <select id="kioskDoctor" class="form-select form-select-lg">
                    <?php foreach ($doctors as $doc): ?>
                        <option value="<?= (int) $doc['id'] ?>"><?= esc($doc['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Penjamin</label>
                <select id="kioskGuarantor" class="form-select form-select-lg">
                    <option value="umum">Umum</option>
                    <option value="bpjs">BPJS</option>
                </select>
            </div>
        </div>

        <button type="button" class="btn btn-kiosk w-100" id="btnKioskSubmit">
            <i class="bi bi-ticket-perforated me-2"></i>Ambil Nomor Antrian Sekarang
        </button>
    </div>

    <!-- Step 3: Tiket Antrian -->
    <div id="kioskStep3" class="d-none text-center">
        <div class="p-4 rounded-4 border-2 border-success bg-light">
            <div class="small text-muted text-uppercase fw-bold">Nomor Antrian Anda</div>
            <div class="display-1 fw-bold tabular-nums my-2" style="color:#0f766e;" id="kioskTicketNo">-</div>
            <div class="fw-bold fs-5" id="kioskTicketPoly">-</div>
            <div class="text-muted mb-3" id="kioskTicketDoc">-</div>
            <div id="kioskQr" class="d-inline-block p-2 bg-white rounded border mb-2"></div>
            <div class="small text-muted">Scan QR untuk pantau antrian dari HP Anda</div>
        </div>
        <div class="d-flex gap-2 justify-content-center mt-3 no-print">
            <button type="button" onclick="window.print()" class="btn btn-outline-success px-4"><i class="bi bi-printer me-1"></i>Cetak Tiket</button>
            <button type="button" onclick="location.reload()" class="btn btn-kiosk px-4">Selesai / Pasien Berikutnya</button>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
$.ajaxSetup({
    beforeSend: function (xhr, settings) {
        if (!/^(GET|HEAD|OPTIONS|TRACE)$/i.test(settings.type)) {
            xhr.setRequestHeader('X-CSRF-TOKEN', $('meta[name="csrf-token"]').attr('content'));
        }
    }
});

$('#btnKioskLookup').on('click', function () {
    const q = $('#kioskQuery').val().trim();
    $('#kioskLookupErr').text('');
    if (!q) return;
    $.get('<?= base_url('antrian/kiosk/lookup') ?>', { q: q })
        .done(r => {
            const p = r.data.patient;
            $('#kioskPatientId').val(p.id);
            $('#kioskPatientName').text(p.full_name);
            $('#kioskPatientMeta').text(p.no_rm + ' • ' + p.gender + ' • ' + p.age);
            $('#kioskStep1').addClass('d-none');
            $('#kioskStep2').removeClass('d-none');
        })
        .fail(x => $('#kioskLookupErr').text(x.responseJSON?.message || 'Pasien tidak ditemukan.'));
});

$('#btnKioskReset').on('click', () => {
    $('#kioskStep2').addClass('d-none');
    $('#kioskStep1').removeClass('d-none');
    $('#kioskQuery').val('').focus();
});

$('#btnKioskSubmit').on('click', function () {
    $.post('<?= base_url('antrian/kiosk/register') ?>', {
        patient_id: $('#kioskPatientId').val(),
        polyclinic_id: $('#kioskPoly').val(),
        doctor_id: $('#kioskDoctor').val(),
        guarantor_type: $('#kioskGuarantor').val()
    }).done(r => {
        const d = r.data;
        $('#kioskTicketNo').text(d.queue_number);
        $('#kioskTicketPoly').text(d.poly_name);
        $('#kioskTicketDoc').text(d.doctor_name + ' (' + d.no_registrasi + ')');
        $('#kioskQr').empty();
        new QRCode(document.getElementById('kioskQr'), { text: d.check_url, width: 110, height: 110, colorDark: '#0f766e' });
        $('#kioskStep2').addClass('d-none');
        $('#kioskStep3').removeClass('d-none');
    }).fail(x => alert(x.responseJSON?.message || 'Gagal mendaftar.'));
});
</script>
</body>
</html>
