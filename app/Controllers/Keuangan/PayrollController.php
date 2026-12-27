<?php

namespace App\Controllers\Keuangan;

use App\Controllers\BaseController;

use App\Libraries\ShiftMasterService;

class PayrollController extends BaseController
{
    private function ensureTables(): void
    {
        if (! $this->db->tableExists('hr_employee_profiles')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `hr_employee_profiles` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `branch_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `user_id` INT UNSIGNED NOT NULL,
                `employee_code` VARCHAR(30) NULL,
                `position_type` VARCHAR(40) NOT NULL DEFAULT 'staff',
                `base_salary` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                `allowance_fixed` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                `shift_fee` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                `overtime_rate` DECIMAL(14,2) NOT NULL DEFAULT 25000.00,
                `doctor_fee_pct` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
                `late_penalty` DECIMAL(14,2) NOT NULL DEFAULT 25000.00,
                `absent_penalty` DECIMAL(14,2) NOT NULL DEFAULT 100000.00,
                `bank_info` VARCHAR(120) NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NULL,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_branch_user` (`branch_id`, `user_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }

        if (! $this->db->tableExists('hr_attendances')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `hr_attendances` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `branch_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `user_id` INT UNSIGNED NOT NULL,
                `attendance_date` DATE NOT NULL,
                `shift_name` VARCHAR(80) NULL,
                `clock_in` TIME NULL,
                `clock_out` TIME NULL,
                `status` VARCHAR(20) NOT NULL DEFAULT 'hadir',
                `late_minutes` INT UNSIGNED NOT NULL DEFAULT 0,
                `overtime_hours` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
                `notes` VARCHAR(255) NULL,
                `created_at` DATETIME NULL,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_branch_user_date` (`branch_id`, `user_id`, `attendance_date`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }

        if (! $this->db->fieldExists('clock_in_lat', 'hr_attendances')) {
            $this->db->query("ALTER TABLE `hr_attendances` ADD COLUMN `clock_in_lat` DECIMAL(10,7) NULL AFTER `clock_out`");
        }
        if (! $this->db->fieldExists('clock_in_lng', 'hr_attendances')) {
            $this->db->query("ALTER TABLE `hr_attendances` ADD COLUMN `clock_in_lng` DECIMAL(10,7) NULL AFTER `clock_in_lat`");
        }
        if (! $this->db->fieldExists('clock_in_distance_m', 'hr_attendances')) {
            $this->db->query("ALTER TABLE `hr_attendances` ADD COLUMN `clock_in_distance_m` INT UNSIGNED NULL AFTER `clock_in_lng`");
        }
        if (! $this->db->fieldExists('gps_enabled', 'clinic_settings')) {
            $this->db->query("ALTER TABLE `clinic_settings` ADD COLUMN `gps_enabled` TINYINT(1) NOT NULL DEFAULT 0 AFTER `satusehat_enabled`");
            $this->db->query("ALTER TABLE `clinic_settings` ADD COLUMN `gps_lat` DECIMAL(10,7) NULL AFTER `gps_enabled`");
            $this->db->query("ALTER TABLE `clinic_settings` ADD COLUMN `gps_lng` DECIMAL(10,7) NULL AFTER `gps_lat`");
            $this->db->query("ALTER TABLE `clinic_settings` ADD COLUMN `gps_radius_m` INT UNSIGNED NOT NULL DEFAULT 100 AFTER `gps_lng`");
        }

        if (! $this->db->tableExists('hr_payrolls')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `hr_payrolls` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `branch_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `period_month` VARCHAR(7) NOT NULL,
                `user_id` INT UNSIGNED NOT NULL,
                `employee_name` VARCHAR(150) NOT NULL,
                `role_label` VARCHAR(60) NOT NULL,
                `present_days` INT UNSIGNED NOT NULL DEFAULT 0,
                `late_days` INT UNSIGNED NOT NULL DEFAULT 0,
                `absent_days` INT UNSIGNED NOT NULL DEFAULT 0,
                `overtime_hours` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
                `base_salary` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                `allowance_total` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                `shift_fee_total` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                `overtime_total` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                `medical_fee_total` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                `commission_total` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                `other_bonus` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                `deduction_total` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                `cash_advance` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                `net_salary` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                `status` VARCHAR(20) NOT NULL DEFAULT 'draft',
                `paid_at` DATETIME NULL,
                `expense_id` BIGINT UNSIGNED NULL,
                `notes` VARCHAR(255) NULL,
                `created_by` INT UNSIGNED NULL,
                `created_at` DATETIME NULL,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_branch_period_user` (`branch_id`, `period_month`, `user_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
    }

    private function syncEmployeeProfiles(int $branchId): void
    {
        $users = $this->db->table('users')
            ->where('branch_id', $branchId)
            ->where('is_active', 1)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $existing = array_flip(array_column(
            $this->db->table('hr_employee_profiles')->select('user_id')->where('branch_id', $branchId)->get()->getResultArray(),
            'user_id'
        ));

        $now = date('Y-m-d H:i:s');
        foreach ($users as $u) {
            $uid = (int) $u['id'];
            if (isset($existing[$uid])) {
                continue;
            }
            $role = (string) ($u['role'] ?? 'staff');
            $defaults = match ($role) {
                'dokter'            => ['base' => 0,       'allow' => 500000, 'shift' => 150000, 'pct' => 50.00],
                'perawat'           => ['base' => 2800000, 'allow' => 400000, 'shift' => 0,      'pct' => 0.00],
                'pendaftaran_kasir' => ['base' => 2600000, 'allow' => 350000, 'shift' => 0,      'pct' => 0.00],
                'apoteker'          => ['base' => 3200000, 'allow' => 500000, 'shift' => 0,      'pct' => 0.00],
                default             => ['base' => 3500000, 'allow' => 500000, 'shift' => 0,      'pct' => 0.00],
            };
            $this->db->table('hr_employee_profiles')->insert([
                'branch_id'       => $branchId,
                'user_id'         => $uid,
                'employee_code'   => 'EMP-' . str_pad((string) $uid, 3, '0', STR_PAD_LEFT),
                'position_type'   => $role,
                'base_salary'     => $defaults['base'],
                'allowance_fixed' => $defaults['allow'],
                'shift_fee'       => $defaults['shift'],
                'overtime_rate'   => 25000.00,
                'doctor_fee_pct'  => $defaults['pct'],
                'late_penalty'    => 25000.00,
                'absent_penalty'  => 100000.00,
                'is_active'       => 1,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
        }
    }

    public function index()
    {
        $this->ensureTables();
        $branchId    = $this->branchId();
        $userId      = (int) $this->session->get('user_id');
        $isHrManager = can_menu('hr_payroll');

        $this->syncEmployeeProfiles($branchId);

        $period = (string) ($this->request->getGet('period') ?: date('Y-m'));
        if (! preg_match('/^\d{4}-\d{2}$/', $period)) {
            $period = date('Y-m');
        }
        $today = date('Y-m-d');

        $todayAttendance = $this->db->table('hr_attendances')
            ->where('branch_id', $branchId)
            ->where('user_id', $userId)
            ->where('attendance_date', $today)
            ->get()
            ->getRowArray();

        $shiftMasters = ShiftMasterService::listForBranch($branchId, true);

        $attScope = (string) ($this->request->getGet('att_scope') ?: 'mine');
        if (! $isHrManager) {
            $attScope = 'mine';
        }

        $attQuery = $this->db->table('hr_attendances a')
            ->select('a.*, u.full_name, u.role')
            ->join('users u', 'u.id = a.user_id')
            ->where('a.branch_id', $branchId)
            ->like('a.attendance_date', $period, 'after');
        if ($attScope !== 'all') {
            $attQuery->where('a.user_id', $userId);
        }
        $attendances = $attQuery->orderBy('a.attendance_date', 'DESC')->orderBy('a.id', 'DESC')->get()->getResultArray();

        $payQuery = $this->db->table('hr_payrolls')
            ->where('branch_id', $branchId)
            ->where('period_month', $period);
        if (! $isHrManager) {
            $payQuery->where('user_id', $userId);
        }
        $payrolls = $payQuery->orderBy('id', 'ASC')->get()->getResultArray();

        $profiles = [];
        if ($isHrManager) {
            $profiles = $this->db->table('hr_employee_profiles ep')
                ->select('ep.*, u.full_name, u.username, u.role')
                ->join('users u', 'u.id = ep.user_id')
                ->where('ep.branch_id', $branchId)
                ->orderBy('u.full_name', 'ASC')
                ->get()
                ->getResultArray();
        }

        $totalPayrollNet  = array_sum(array_map(static fn ($r) => (float) $r['net_salary'], $payrolls));
        $totalPayrollPaid = array_sum(array_map(static fn ($r) => $r['status'] === 'paid' ? (float) $r['net_salary'] : 0.0, $payrolls));

        return view('hr_payroll/index', $this->sharedViewData([
            'pageTitle'        => 'Absensi & Penggajian Karyawan',
            'pageSubtitle'     => 'Absensi harian (Clock-In/Out + GPS), komponen gaji per profesi, jasa medis & slip gaji',
            'isHrManager'      => $isHrManager,
            'attScope'         => $attScope,
            'period'           => $period,
            'todayAttendance'  => $todayAttendance,
            'shiftMasters'     => $shiftMasters,
            'attendances'      => $attendances,
            'payrolls'         => $payrolls,
            'profiles'         => $profiles,
            'totalPayrollNet'  => $totalPayrollNet,
            'totalPayrollPaid' => $totalPayrollPaid,
            'gpsSetting'       => $this->setting(),
        ]));
    }

    private function haversineMeters(float $lat1, float $lng1, float $lat2, float $lng2): int
    {
        $earthRadius = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a    = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        return (int) round($earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a)));
    }

    private function validateGpsIfEnabled(int $branchId): array
    {
        $setting = clinic_setting($branchId);
        if ((int) ($setting['gps_enabled'] ?? 0) !== 1) {
            return ['ok' => true, 'lat' => null, 'lng' => null, 'distance' => null];
        }
        $clinicLat = (float) ($setting['gps_lat'] ?? 0);
        $clinicLng = (float) ($setting['gps_lng'] ?? 0);
        $maxRadius = max(10, (int) ($setting['gps_radius_m'] ?? 100));
        if ($clinicLat == 0.0 && $clinicLng == 0.0) {
            return ['ok' => false, 'error' => 'Validasi GPS aktif, namun titik koordinat klinik belum diatur di menu Cabang & Pengaturan.'];
        }

        $latRaw = trim((string) $this->request->getPost('gps_lat'));
        $lngRaw = trim((string) $this->request->getPost('gps_lng'));
        if ($latRaw === '' || $lngRaw === '' || ! is_numeric($latRaw) || ! is_numeric($lngRaw)) {
            return ['ok' => false, 'error' => 'Gagal membaca lokasi GPS Anda. Pastikan izin lokasi browser aktif.'];
        }

        $uLat = (float) $latRaw;
        $uLng = (float) $lngRaw;
        $dist = $this->haversineMeters($uLat, $uLng, $clinicLat, $clinicLng);
        if ($dist > $maxRadius) {
            return ['ok' => false, 'error' => 'Anda berada di luar radius absensi klinik (Jarak Anda: ' . number_format($dist, 0, ',', '.') . ' m, Maksimal: ' . $maxRadius . ' m).'];
        }

        return ['ok' => true, 'lat' => $uLat, 'lng' => $uLng, 'distance' => $dist];
    }

    private function recalculateEmployeePayroll(int $branchId, array $ep, string $period): void
    {
        $uid       = (int) $ep['user_id'];
        $dateStart = $period . '-01';
        $dateEnd   = date('Y-m-t', strtotime($dateStart));
        $now       = date('Y-m-d H:i:s');

        $existing = $this->db->table('hr_payrolls')
            ->where('branch_id', $branchId)
            ->where('period_month', $period)
            ->where('user_id', $uid)
            ->get()
            ->getRowArray();

        if ($existing && $existing['status'] === 'paid') {
            return;
        }

        $atts = $this->db->table('hr_attendances')
            ->where('branch_id', $branchId)
            ->where('user_id', $uid)
            ->where('attendance_date >=', $dateStart)
            ->where('attendance_date <=', $dateEnd)
            ->get()
            ->getResultArray();

        $presentDays   = 0;
        $lateDays      = 0;
        $absentDays    = 0;
        $overtimeHours = 0.0;
        foreach ($atts as $a) {
            if (in_array($a['status'], ['hadir', 'terlambat'], true)) {
                $presentDays++;
            }
            if ($a['status'] === 'terlambat') {
                $lateDays++;
            }
            if ($a['status'] === 'alpa') {
                $absentDays++;
            }
            $overtimeHours += (float) $a['overtime_hours'];
        }

        $baseSalary     = (float) $ep['base_salary'];
        $allowanceTotal = (float) $ep['allowance_fixed'];
        $shiftFeeTotal  = $presentDays * (float) $ep['shift_fee'];
        $overtimeTotal  = $overtimeHours * (float) $ep['overtime_rate'];

        $medicalFeeTotal = 0.0;
        if (($ep['role'] ?? '') === 'dokter' && (float) $ep['doctor_fee_pct'] > 0) {
            $docIds = array_column(
                $this->db->table('doctors')->select('id')->where('branch_id', $branchId)->where('user_id', $uid)->get()->getResultArray(),
                'id'
            );
            if ($docIds !== []) {
                $rowFee = $this->db->table('invoice_items ii')
                    ->selectSum('ii.subtotal', 'total_jasa')
                    ->join('invoices inv', 'inv.id = ii.invoice_id')
                    ->join('visits v', 'v.id = inv.visit_id')
                    ->where('inv.branch_id', $branchId)
                    ->where('inv.status', 'lunas')
                    ->where('DATE(inv.paid_at) >=', $dateStart)
                    ->where('DATE(inv.paid_at) <=', $dateEnd)
                    ->whereIn('v.doctor_id', $docIds)
                    ->whereIn('ii.item_type', ['konsultasi', 'tindakan'])
                    ->get()
                    ->getRowArray();
                $medicalFeeTotal = round(((float) ($rowFee['total_jasa'] ?? 0)) * ((float) $ep['doctor_fee_pct'] / 100), 2);
            }
        }

        $commissionTotal = 0.0;
        if ($this->db->tableExists('staff_commissions')) {
            $rowComm = $this->db->table('staff_commissions')
                ->selectSum('commission_amount', 'total_comm')
                ->where('branch_id', $branchId)
                ->where('commission_date >=', $dateStart)
                ->where('commission_date <=', $dateEnd)
                ->like('staff_name', $ep['full_name'])
                ->get()
                ->getRowArray();
            $commissionTotal = (float) ($rowComm['total_comm'] ?? 0);
        }

        $deductionTotal = ($lateDays * (float) $ep['late_penalty']) + ($absentDays * (float) $ep['absent_penalty']);
        $otherBonus     = $existing ? (float) $existing['other_bonus'] : 0.0;
        $cashAdvance    = $existing ? (float) $existing['cash_advance'] : 0.0;

        $netSalary = max(
            0.0,
            ($baseSalary + $allowanceTotal + $shiftFeeTotal + $overtimeTotal + $medicalFeeTotal + $commissionTotal + $otherBonus)
            - ($deductionTotal + $cashAdvance)
        );

        $payload = [
            'employee_name'     => $ep['full_name'],
            'role_label'        => strtoupper((string) ($ep['role'] ?? 'staff')),
            'present_days'      => $presentDays,
            'late_days'         => $lateDays,
            'absent_days'       => $absentDays,
            'overtime_hours'    => $overtimeHours,
            'base_salary'       => $baseSalary,
            'allowance_total'   => $allowanceTotal,
            'shift_fee_total'   => $shiftFeeTotal,
            'overtime_total'    => $overtimeTotal,
            'medical_fee_total' => $medicalFeeTotal,
            'commission_total'  => $commissionTotal,
            'other_bonus'       => $otherBonus,
            'deduction_total'   => $deductionTotal,
            'cash_advance'      => $cashAdvance,
            'net_salary'        => $netSalary,
            'updated_at'        => $now,
        ];

        if ($existing) {
            $this->db->table('hr_payrolls')->where('id', (int) $existing['id'])->update($payload);
        } else {
            $payload['branch_id']    = $branchId;
            $payload['period_month'] = $period;
            $payload['user_id']      = $uid;
            $payload['status']       = 'draft';
            $payload['created_by']   = (int) $this->session->get('user_id');
            $payload['created_at']   = $now;
            $this->db->table('hr_payrolls')->insert($payload);
        }
    }

    private function syncPayrollForUserMonth(int $branchId, int $userId, string $period): void
    {
        $this->syncEmployeeProfiles($branchId);
        $ep = $this->db->table('hr_employee_profiles ep')
            ->select('ep.*, u.full_name, u.role')
            ->join('users u', 'u.id = ep.user_id')
            ->where('ep.branch_id', $branchId)
            ->where('ep.user_id', $userId)
            ->get()
            ->getRowArray();
        if ($ep) {
            $this->recalculateEmployeePayroll($branchId, $ep, $period);
        }
    }

    public function clockIn()
    {
        $this->ensureTables();
        $branchId = $this->branchId();
        $userId   = (int) $this->session->get('user_id');
        $today    = date('Y-m-d');
        $nowTime  = date('H:i:s');
        $now      = date('Y-m-d H:i:s');

        $existing = $this->db->table('hr_attendances')
            ->where('branch_id', $branchId)
            ->where('user_id', $userId)
            ->where('attendance_date', $today)
            ->get()
            ->getRowArray();
        if ($existing) {
            return redirect()->to('/hr')->with('error', 'Anda sudah melakukan Absen Masuk hari ini pada pukul ' . substr((string) $existing['clock_in'], 0, 5) . '.');
        }

        $gps = $this->validateGpsIfEnabled($branchId);
        if (! $gps['ok']) {
            return redirect()->to('/hr')->with('error', $gps['error']);
        }

        $shiftMasterId = (int) $this->request->getPost('shift_master_id');
        $shiftMaster   = $shiftMasterId > 0
            ? $this->db->table('shift_masters')->where('id', $shiftMasterId)->where('branch_id', $branchId)->get()->getRowArray()
            : null;
        $shiftName = $shiftMaster ? ($shiftMaster['name'] . ' (' . substr($shiftMaster['start_time'], 0, 5) . '-' . substr($shiftMaster['end_time'], 0, 5) . ')') : 'Reguler';

        $status      = 'hadir';
        $lateMinutes = 0;
        if ($shiftMaster && ! empty($shiftMaster['start_time'])) {
            $schedTs = strtotime($today . ' ' . $shiftMaster['start_time']);
            $inTs    = strtotime($today . ' ' . $nowTime);
            if ($inTs > ($schedTs + 15 * 60)) {
                $status      = 'terlambat';
                $lateMinutes = (int) floor(($inTs - $schedTs) / 60);
            }
        }

        $this->db->table('hr_attendances')->insert([
            'branch_id'           => $branchId,
            'user_id'             => $userId,
            'attendance_date'     => $today,
            'shift_name'          => $shiftName,
            'clock_in'            => $nowTime,
            'clock_in_lat'        => $gps['lat'],
            'clock_in_lng'        => $gps['lng'],
            'clock_in_distance_m' => $gps['distance'],
            'status'              => $status,
            'late_minutes'        => $lateMinutes,
            'notes'               => trim((string) $this->request->getPost('notes')) ?: null,
            'created_at'          => $now,
            'updated_at'          => $now,
        ]);

        $this->syncPayrollForUserMonth($branchId, $userId, date('Y-m'));

        $distMsg = $gps['distance'] !== null ? ' (Jarak GPS: ' . $gps['distance'] . ' m)' : '';
        return redirect()->to('/hr')->with('success', 'Absen Masuk berhasil dicatat pukul ' . substr($nowTime, 0, 5) . ' WIB' . $distMsg . ' & rekap gaji bulan ini otomatis terupdate.');
    }

    public function clockOut()
    {
        $this->ensureTables();
        $branchId = $this->branchId();
        $userId   = (int) $this->session->get('user_id');
        $today    = date('Y-m-d');
        $nowTime  = date('H:i:s');

        $att = $this->db->table('hr_attendances')
            ->where('branch_id', $branchId)
            ->where('user_id', $userId)
            ->where('attendance_date', $today)
            ->get()
            ->getRowArray();

        if (! $att) {
            return redirect()->to('/hr')->with('error', 'Anda belum melakukan Absen Masuk hari ini.');
        }

        $gps = $this->validateGpsIfEnabled($branchId);
        if (! $gps['ok']) {
            return redirect()->to('/hr')->with('error', $gps['error']);
        }

        $overtimeHours = max(0.0, (float) $this->request->getPost('overtime_hours'));
        $this->db->table('hr_attendances')->where('id', (int) $att['id'])->update([
            'clock_out'      => $nowTime,
            'overtime_hours' => $overtimeHours,
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);

        $this->syncPayrollForUserMonth($branchId, $userId, date('Y-m'));

        return redirect()->to('/hr')->with('success', 'Absen Pulang berhasil dicatat pukul ' . substr($nowTime, 0, 5) . ' WIB & rekap gaji otomatis terupdate.');
    }

    public function saveProfile()
    {
        $this->ensureTables();
        $id  = (int) $this->request->getPost('profile_id');
        $row = $this->db->table('hr_employee_profiles')->where('id', $id)->where('branch_id', $this->branchId())->get()->getRowArray();
        if (! $row) {
            return redirect()->back()->with('error', 'Profil karyawan tidak ditemukan.');
        }

        $data = [
            'base_salary'     => max(0.0, (float) $this->request->getPost('base_salary')),
            'allowance_fixed' => max(0.0, (float) $this->request->getPost('allowance_fixed')),
            'shift_fee'       => max(0.0, (float) $this->request->getPost('shift_fee')),
            'overtime_rate'   => max(0.0, (float) $this->request->getPost('overtime_rate')),
            'doctor_fee_pct'  => min(100.0, max(0.0, (float) $this->request->getPost('doctor_fee_pct'))),
            'late_penalty'    => max(0.0, (float) $this->request->getPost('late_penalty')),
            'absent_penalty'  => max(0.0, (float) $this->request->getPost('absent_penalty')),
            'bank_info'       => trim((string) $this->request->getPost('bank_info')) ?: null,
            'updated_at'      => date('Y-m-d H:i:s'),
        ];

        $this->db->table('hr_employee_profiles')->where('id', $id)->update($data);
        return redirect()->to('/hr#tabMasterGaji')->with('success', 'Komponen gaji karyawan diperbarui.');
    }

    public function saveAttendance()
    {
        $this->ensureTables();
        $branchId = $this->branchId();
        $userId   = (int) $this->request->getPost('user_id');
        $date     = trim((string) $this->request->getPost('attendance_date')) ?: date('Y-m-d');
        $status   = (string) ($this->request->getPost('status') ?: 'hadir');
        if (! in_array($status, ['hadir', 'terlambat', 'izin', 'sakit', 'cuti', 'alpa'], true) || $userId <= 0) {
            return redirect()->back()->with('error', 'Data absensi tidak valid.');
        }

        $now      = date('Y-m-d H:i:s');
        $existing = $this->db->table('hr_attendances')
            ->where('branch_id', $branchId)
            ->where('user_id', $userId)
            ->where('attendance_date', $date)
            ->get()
            ->getRowArray();

        $payload = [
            'shift_name'     => trim((string) $this->request->getPost('shift_name')) ?: 'Reguler',
            'clock_in'       => trim((string) $this->request->getPost('clock_in')) ?: null,
            'clock_out'      => trim((string) $this->request->getPost('clock_out')) ?: null,
            'status'         => $status,
            'overtime_hours' => max(0.0, (float) $this->request->getPost('overtime_hours')),
            'notes'          => trim((string) $this->request->getPost('notes')) ?: null,
            'updated_at'     => $now,
        ];

        if ($existing) {
            $this->db->table('hr_attendances')->where('id', (int) $existing['id'])->update($payload);
        } else {
            $payload['branch_id']       = $branchId;
            $payload['user_id']         = $userId;
            $payload['attendance_date'] = $date;
            $payload['created_at']      = $now;
            $this->db->table('hr_attendances')->insert($payload);
        }

        $this->syncPayrollForUserMonth($branchId, $userId, substr($date, 0, 7));

        return redirect()->to('/hr?period=' . urlencode(substr($date, 0, 7)))->with('success', 'Data absensi karyawan disimpan & gaji otomatis terupdate.');
    }

    public function generatePayroll()
    {
        $this->ensureTables();
        $branchId = $this->branchId();
        $this->syncEmployeeProfiles($branchId);

        $period = trim((string) ($this->request->getPost('period_month') ?: date('Y-m')));
        if (! preg_match('/^\d{4}-\d{2}$/', $period)) {
            $period = date('Y-m');
        }
        $dateStart = $period . '-01';
        $dateEnd   = date('Y-m-t', strtotime($dateStart));
        $now       = date('Y-m-d H:i:s');

        $profiles = $this->db->table('hr_employee_profiles ep')
            ->select('ep.*, u.full_name, u.role')
            ->join('users u', 'u.id = ep.user_id')
            ->where('ep.branch_id', $branchId)
            ->where('ep.is_active', 1)
            ->get()
            ->getResultArray();

        $generated = 0;
        foreach ($profiles as $ep) {
            $this->recalculateEmployeePayroll($branchId, $ep, $period);
            $generated++;
        }

        return redirect()->to('/hr?period=' . urlencode($period) . '#tabPayroll')
            ->with('success', 'Rekap gaji periode ' . $period . ' berhasil dihitung untuk ' . $generated . ' karyawan.');
    }

    public function updatePayroll(int $id)
    {
        $this->ensureTables();
        $row = $this->db->table('hr_payrolls')->where('id', $id)->where('branch_id', $this->branchId())->get()->getRowArray();
        if (! $row || $row['status'] === 'paid') {
            return redirect()->back()->with('error', 'Data gaji tidak ditemukan atau sudah dibayar.');
        }

        $otherBonus  = max(0.0, (float) $this->request->getPost('other_bonus'));
        $cashAdvance = max(0.0, (float) $this->request->getPost('cash_advance'));
        $notes       = trim((string) $this->request->getPost('notes')) ?: null;

        $gross = (float) $row['base_salary'] + (float) $row['allowance_total'] + (float) $row['shift_fee_total']
               + (float) $row['overtime_total'] + (float) $row['medical_fee_total'] + (float) $row['commission_total'] + $otherBonus;
        $net   = max(0.0, $gross - ((float) $row['deduction_total'] + $cashAdvance));

        $this->db->table('hr_payrolls')->where('id', $id)->update([
            'other_bonus'  => $otherBonus,
            'cash_advance' => $cashAdvance,
            'net_salary'   => $net,
            'notes'        => $notes,
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('/hr?period=' . urlencode($row['period_month']) . '#tabPayroll')
            ->with('success', 'Rincian gaji ' . $row['employee_name'] . ' diperbarui.');
    }

    public function payPayroll(int $id)
    {
        $this->ensureTables();
        $branchId = $this->branchId();
        $row      = $this->db->table('hr_payrolls')->where('id', $id)->where('branch_id', $branchId)->get()->getRowArray();
        if (! $row) {
            return redirect()->back()->with('error', 'Data gaji tidak ditemukan.');
        }
        if ($row['status'] === 'paid') {
            return redirect()->back()->with('error', 'Gaji karyawan ini sudah dibayar.');
        }

        $now       = date('Y-m-d H:i:s');
        $expenseId = null;

        if ($this->db->tableExists('operational_expenses') && (float) $row['net_salary'] > 0) {
            $this->db->table('operational_expenses')->insert([
                'branch_id'    => $branchId,
                'expense_date' => date('Y-m-d'),
                'category'     => 'Gaji & Honor Staf',
                'description'  => 'Pembayaran Gaji ' . $row['period_month'] . ' — ' . $row['employee_name'] . ' (' . $row['role_label'] . ')',
                'amount'       => (float) $row['net_salary'],
                'created_by'   => (int) $this->session->get('user_id'),
                'created_at'   => $now,
            ]);
            $expenseId = (int) $this->db->insertID();
        }

        $this->db->table('hr_payrolls')->where('id', $id)->update([
            'status'     => 'paid',
            'paid_at'    => $now,
            'expense_id' => $expenseId,
            'updated_at' => $now,
        ]);

        $this->audit->log('PAY_SALARY', 'hr_payrolls', $id, 'Membayar gaji ' . $row['employee_name'] . ' periode ' . $row['period_month'] . ' sebesar ' . format_rupiah($row['net_salary']));

        return redirect()->to('/hr?period=' . urlencode($row['period_month']) . '#tabPayroll')
            ->with('success', 'Gaji ' . $row['employee_name'] . ' berhasil dibayar dan tercatat ke Pengeluaran Operasional.');
    }

    public function printSlip(int $id)
    {
        $this->ensureTables();
        $branchId    = $this->branchId();
        $userId      = (int) $this->session->get('user_id');
        $isHrManager = can_menu('hr_payroll');

        $row = $this->db->table('hr_payrolls')
            ->where('id', $id)
            ->where('branch_id', $branchId)
            ->get()
            ->getRowArray();

        if (! $row || (! $isHrManager && (int) $row['user_id'] !== $userId)) {
            return redirect()->to('/hr')->with('error', 'Slip gaji tidak ditemukan atau Anda tidak memiliki akses.');
        }

        return view('hr_payroll/print_slip', [
            'clinicSetting' => $this->setting(),
            'payroll'       => $row,
        ]);
    }
}
