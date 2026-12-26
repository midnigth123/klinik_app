<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Slip Gaji <?= esc($payroll['period_month']) ?> — <?= esc($payroll['employee_name']) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/img/favicon.svg?v=2') ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f8fafc; font-family: 'Segoe UI', Arial, sans-serif; padding: 24px; color: #0f172a; font-size: 13px; }
        .slip-sheet { max-width: 720px; margin: 0 auto; background: #fff; border: 1px solid #cbd5e1; border-radius: 12px; padding: 28px 32px; }
        .tabular-nums { font-variant-numeric: tabular-nums; }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff; padding: 0; }
            .slip-sheet { border: none; padding: 0; max-width: 100%; }
        }
    </style>
</head>
<body>
<div class="slip-sheet">
    <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
        <div>
            <h5 class="fw-bold mb-0"><?= esc($clinicSetting['clinic_name'] ?? 'Klinik Medika Nusantara') ?></h5>
            <div class="small text-muted"><?= esc($clinicSetting['clinic_address'] ?? '') ?></div>
        </div>
        <div class="text-end">
            <div class="fw-bold text-uppercase" style="color:#0f766e;">SLIP GAJI KARYAWAN</div>
            <div class="small tabular-nums">Periode: <strong><?= esc($payroll['period_month']) ?></strong></div>
        </div>
    </div>

    <div class="row g-2 small mb-3 bg-light p-3 rounded border">
        <div class="col-6"><strong>Nama:</strong> <?= esc($payroll['employee_name']) ?></div>
        <div class="col-6"><strong>Jabatan / Role:</strong> <?= esc($payroll['role_label']) ?></div>
        <div class="col-6"><strong>Kehadiran:</strong> <?= (int) $payroll['present_days'] ?> Hari (Telat <?= (int) $payroll['late_days'] ?>x, Alpa <?= (int) $payroll['absent_days'] ?>x)</div>
        <div class="col-6"><strong>Status:</strong> <?= $payroll['status'] === 'paid' ? 'SUDAH DIBAYAR' : 'DRAFT' ?></div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <h6 class="fw-bold border-bottom pb-1 text-success">A. Penerimaan</h6>
            <table class="table table-sm mb-0 small">
                <tr><td>Gaji Pokok</td><td class="text-end tabular-nums"><?= format_rupiah($payroll['base_salary']) ?></td></tr>
                <tr><td>Tunjangan Tetap</td><td class="text-end tabular-nums"><?= format_rupiah($payroll['allowance_total']) ?></td></tr>
                <tr><td>Uang Duduk / Shift</td><td class="text-end tabular-nums"><?= format_rupiah($payroll['shift_fee_total']) ?></td></tr>
                <tr><td>Lembur (<?= (float) $payroll['overtime_hours'] ?> jam)</td><td class="text-end tabular-nums"><?= format_rupiah($payroll['overtime_total']) ?></td></tr>
                <tr><td>Jasa Medis Dokter</td><td class="text-end tabular-nums"><?= format_rupiah($payroll['medical_fee_total']) ?></td></tr>
                <tr><td>Komisi Asisten</td><td class="text-end tabular-nums"><?= format_rupiah($payroll['commission_total']) ?></td></tr>
                <tr><td>Bonus Lainnya</td><td class="text-end tabular-nums"><?= format_rupiah($payroll['other_bonus']) ?></td></tr>
            </table>
        </div>
        <div class="col-md-6">
            <h6 class="fw-bold border-bottom pb-1 text-danger">B. Potongan</h6>
            <table class="table table-sm mb-0 small">
                <tr><td>Potongan Terlambat / Alpa</td><td class="text-end tabular-nums"><?= format_rupiah($payroll['deduction_total']) ?></td></tr>
                <tr><td>Kasbon / Pinjaman</td><td class="text-end tabular-nums"><?= format_rupiah($payroll['cash_advance']) ?></td></tr>
            </table>
            <?php if (! empty($payroll['notes'])): ?>
                <div class="mt-3 p-2 bg-light rounded border small">
                    <strong>Catatan:</strong> <?= esc($payroll['notes']) ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="p-3 rounded border d-flex justify-content-between align-items-center mb-4" style="background:#f0fdfa;border-color:#99f6e4 !important;">
        <span class="fw-bold">TOTAL GAJI BERSIH (TAKE HOME PAY)</span>
        <span class="fs-4 fw-bold tabular-nums" style="color:#0f766e;"><?= format_rupiah($payroll['net_salary']) ?></span>
    </div>

    <div class="text-end no-print">
        <button type="button" onclick="window.print()" class="btn btn-teal btn-sm px-4" style="background:#0f766e;color:#fff;">Cetak Slip Gaji</button>
    </div>
</div>
</body>
</html>
