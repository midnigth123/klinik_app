<?php

namespace App\Controllers;

use App\Libraries\BillingService;

class AppointmentController extends BaseController
{
    private function ensureTable(): void
    {
        if (! $this->db->tableExists('appointments')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `appointments` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `branch_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `patient_id` BIGINT UNSIGNED NULL,
                `patient_name` VARCHAR(150) NOT NULL,
                `patient_phone` VARCHAR(40) NULL,
                `polyclinic_id` INT UNSIGNED NOT NULL,
                `doctor_id` INT UNSIGNED NOT NULL,
                `appointment_date` DATE NOT NULL,
                `appointment_time` VARCHAR(10) NOT NULL DEFAULT '09:00',
                `guarantor_type` VARCHAR(20) NOT NULL DEFAULT 'umum',
                `notes` TEXT NULL,
                `status` VARCHAR(20) NOT NULL DEFAULT 'terjadwal',
                `visit_id` BIGINT UNSIGNED NULL,
                `wa_reminded_at` DATETIME NULL,
                `created_by` INT UNSIGNED NULL,
                `created_at` DATETIME NULL,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                KEY `idx_branch_date_status` (`branch_id`, `appointment_date`, `status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
    }

    public function index()
    {
        $this->ensureTable();

        $branchId     = $this->branchId();
        $filterDate   = (string) ($this->request->getGet('date') ?: date('Y-m-d'));
        $showAllDates = (string) $this->request->getGet('scope') === 'upcoming';
        $filterPolyId = (int) $this->request->getGet('polyclinic_id');

        $builder = $this->db->table('appointments a')
            ->select('a.*, p.no_rm, pol.name as poly_name, d.full_name as doctor_name')
            ->join('patients p', 'p.id = a.patient_id', 'left')
            ->join('polyclinics pol', 'pol.id = a.polyclinic_id', 'left')
            ->join('doctors d', 'd.id = a.doctor_id', 'left')
            ->where('a.branch_id', $branchId);

        if ($showAllDates) {
            $builder->where('a.appointment_date >=', date('Y-m-d'));
        } else {
            $builder->where('a.appointment_date', $filterDate);
        }

        if ($filterPolyId > 0) {
            $builder->where('a.polyclinic_id', $filterPolyId);
        }

        $appointments = $builder
            ->orderBy('a.appointment_date', 'ASC')
            ->orderBy('a.appointment_time', 'ASC')
            ->orderBy('a.id', 'DESC')
            ->get()
            ->getResultArray();

        $polis = $this->db->table('polyclinics')
            ->where('branch_id', $branchId)
            ->where('is_active', 1)
            ->where('specialist_type !=', 'igd')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        $doctors = $this->db->table('doctors')
            ->where('branch_id', $branchId)
            ->where('is_active', 1)
            ->orderBy('full_name', 'ASC')
            ->get()
            ->getResultArray();

        return view('janji_temu/index', $this->sharedViewData([
            'pageTitle'     => 'Janji Temu & Pengingat WhatsApp',
            'pageSubtitle'  => 'Kelola booking jadwal kontrol pasien, pengingat WhatsApp H-1, dan check-in ke antrian',
            'appointments'  => $appointments,
            'polis'         => $polis,
            'doctors'       => $doctors,
            'filterDate'    => $filterDate,
            'showAllDates'  => $showAllDates,
            'filterPolyId'  => $filterPolyId,
        ]));
    }

    public function store()
    {
        $this->ensureTable();
        $branchId = $this->branchId();

        $patientId    = (int) $this->request->getPost('patient_id');
        $manualName   = trim((string) $this->request->getPost('patient_name'));
        $manualPhone  = trim((string) $this->request->getPost('patient_phone'));
        $polyclinicId = (int) $this->request->getPost('polyclinic_id');
        $doctorId     = (int) $this->request->getPost('doctor_id');
        $appDate      = trim((string) $this->request->getPost('appointment_date'));
        $appTime      = trim((string) $this->request->getPost('appointment_time')) ?: '09:00';
        $guarantor    = (string) ($this->request->getPost('guarantor_type') ?: 'umum');
        $notes        = trim((string) $this->request->getPost('notes'));

        $patientName  = $manualName;
        $patientPhone = $manualPhone;

        if ($patientId > 0) {
            $patient = $this->db->table('patients')->where('id', $patientId)->get()->getRowArray();
            if (! $patient) {
                return redirect()->back()->with('error', 'Data pasien tidak ditemukan.');
            }
            $patientName  = $patient['full_name'];
            $patientPhone = $manualPhone !== '' ? $manualPhone : (string) ($patient['phone'] ?? '');
        }

        if ($patientName === '' || $polyclinicId <= 0 || $doctorId <= 0 || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $appDate)) {
            return redirect()->back()->withInput()->with('error', 'Nama pasien, Poliklinik, Dokter, dan Tanggal Janji Temu wajib diisi.');
        }

        $now = date('Y-m-d H:i:s');
        $data = [
            'branch_id'        => $branchId,
            'patient_id'       => $patientId > 0 ? $patientId : null,
            'patient_name'     => $patientName,
            'patient_phone'    => $patientPhone ?: null,
            'polyclinic_id'    => $polyclinicId,
            'doctor_id'        => $doctorId,
            'appointment_date' => $appDate,
            'appointment_time' => $appTime,
            'guarantor_type'   => in_array($guarantor, ['umum', 'bpjs'], true) ? $guarantor : 'umum',
            'notes'            => $notes ?: null,
            'status'           => 'terjadwal',
            'created_by'       => (int) $this->session->get('user_id'),
            'created_at'       => $now,
            'updated_at'       => $now,
        ];

        $this->db->table('appointments')->insert($data);
        $newId = (int) $this->db->insertID();
        $this->audit->log('CREATE', 'appointments', $newId, 'Membuat janji temu untuk ' . $patientName . ' tgl ' . $appDate, null, $data);

        return redirect()->to('/janji-temu?date=' . urlencode($appDate))->with('success', 'Janji temu untuk ' . $patientName . ' berhasil dijadwalkan.');
    }

    public function updateStatus(int $id)
    {
        $this->ensureTable();
        $status = (string) $this->request->getPost('status');
        if (! in_array($status, ['terjadwal', 'dikonfirmasi', 'batal'], true)) {
            return $this->jsonError('Status janji temu tidak valid.');
        }

        $app = $this->db->table('appointments')
            ->where('id', $id)
            ->where('branch_id', $this->branchId())
            ->get()
            ->getRowArray();

        if (! $app) {
            return $this->jsonError('Janji temu tidak ditemukan.', 404);
        }

        $this->db->table('appointments')->where('id', $id)->update([
            'status'     => $status,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $this->audit->log('UPDATE_STATUS', 'appointments', $id, 'Ubah status janji temu menjadi ' . $status);

        return $this->jsonSuccess('Status janji temu diperbarui.');
    }

    public function markWaReminded(int $id)
    {
        $this->ensureTable();
        $app = $this->db->table('appointments')
            ->where('id', $id)
            ->where('branch_id', $this->branchId())
            ->get()
            ->getRowArray();

        if (! $app) {
            return $this->jsonError('Janji temu tidak ditemukan.', 404);
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('appointments')->where('id', $id)->update([
            'wa_reminded_at' => $now,
            'updated_at'     => $now,
        ]);

        return $this->jsonSuccess('Waktu pengingat WhatsApp dicatat.', ['wa_reminded_at' => $now]);
    }

    public function checkin(int $id)
    {
        $this->ensureTable();
        $branchId = $this->branchId();
        $app = $this->db->table('appointments')
            ->where('id', $id)
            ->where('branch_id', $branchId)
            ->get()
            ->getRowArray();

        if (! $app) {
            return $this->jsonError('Janji temu tidak ditemukan.', 404);
        }
        if ($app['status'] === 'hadir' && ! empty($app['visit_id'])) {
            return $this->jsonError('Pasien pada janji temu ini sudah check-in ke antrian.');
        }

        $poly   = $this->db->table('polyclinics')->where('id', (int) $app['polyclinic_id'])->where('branch_id', $branchId)->get()->getRowArray();
        $doctor = $this->db->table('doctors')->where('id', (int) $app['doctor_id'])->where('branch_id', $branchId)->get()->getRowArray();
        $branch = $this->db->table('branches')->where('id', $branchId)->get()->getRowArray();

        if (! $poly || ! $doctor) {
            return $this->jsonError('Poliklinik atau Dokter tidak ditemukan.');
        }

        $this->db->transStart();
        $now = date('Y-m-d H:i:s');
        $today = date('Y-m-d');

        // Ensure patient record exists
        $patientId = (int) ($app['patient_id'] ?? 0);
        if ($patientId <= 0) {
            $setting = $this->setting();
            $prefix  = $setting['rm_prefix'] ?: 'RM';
            $digits  = max(4, (int) ($setting['rm_digits'] ?? 6));
            $last    = $this->db->table('patients')->select('id')->orderBy('id', 'DESC')->get()->getRowArray();
            $seq     = $last ? ((int) $last['id'] + 1) : 1;
            do {
                $noRm   = $prefix . str_pad((string) $seq, $digits, '0', STR_PAD_LEFT);
                $exists = $this->db->table('patients')->where('no_rm', $noRm)->countAllResults() > 0;
                $seq++;
            } while ($exists);

            $this->db->table('patients')->insert([
                'branch_id'  => $branchId,
                'no_rm'      => $noRm,
                'full_name'  => $app['patient_name'],
                'birth_date' => '1990-01-01',
                'gender'     => 'L',
                'phone'      => $app['patient_phone'],
                'is_active'  => 1,
                'created_by' => (int) $this->session->get('user_id'),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $patientId = (int) $this->db->insertID();
        }

        // Generate No Registrasi & Queue Number
        $regPrefix = 'REG-' . ($branch['code'] ?? 'PUSAT') . '-' . date('Ymd') . '-';
        $lastVisit = $this->db->table('visits')->like('no_registrasi', $regPrefix, 'after')->orderBy('id', 'DESC')->get()->getRowArray();
        $regSeq = 1;
        if ($lastVisit) {
            $parts  = explode('-', $lastVisit['no_registrasi']);
            $regSeq = ((int) end($parts)) + 1;
        }
        $noRegistrasi = $regPrefix . str_pad((string) $regSeq, 4, '0', STR_PAD_LEFT);

        $lastQueue = $this->db->table('visits')
            ->selectMax('queue_seq', 'max_seq')
            ->where('branch_id', $branchId)
            ->where('polyclinic_id', (int) $poly['id'])
            ->where('visit_date', $today)
            ->get()
            ->getRowArray();
        $queueSeq    = ((int) ($lastQueue['max_seq'] ?? 0)) + 1;
        $queueNumber = ($poly['queue_prefix'] ?: 'A') . '-' . str_pad((string) $queueSeq, 3, '0', STR_PAD_LEFT);

        $visitData = [
            'branch_id'       => $branchId,
            'no_registrasi'   => $noRegistrasi,
            'patient_id'      => $patientId,
            'polyclinic_id'   => (int) $poly['id'],
            'doctor_id'       => (int) $doctor['id'],
            'visit_type'      => 'rawat_jalan',
            'visit_date'      => $today,
            'visit_datetime'  => $now,
            'queue_seq'       => $queueSeq,
            'queue_number'    => $queueNumber,
            'queue_status'    => 'menunggu',
            'guarantor_type'  => $app['guarantor_type'] ?: 'umum',
            'chief_complaint' => $app['notes'] ?: 'Kunjungan sesuai janji temu',
            'payment_status'  => 'belum_bayar',
            'created_by'      => (int) $this->session->get('user_id'),
            'created_at'      => $now,
            'updated_at'      => $now,
        ];
        $this->db->table('visits')->insert($visitData);
        $visitId = (int) $this->db->insertID();

        // Sync Administration + Consultation fee into Invoice
        $billing    = new BillingService();
        $admService = $this->db->table('services')
            ->where('branch_id', $branchId)
            ->where('category', 'administrasi')
            ->where('is_active', 1)
            ->get()
            ->getRowArray();
        $admPrice = $admService ? (float) $admService['price'] : 15000.0;
        $admName  = $admService ? $admService['name'] : 'Administrasi & Rekam Medis';
        $admCode  = $admService ? $admService['code'] : 'SRV-ADM';

        $billing->syncSourceItems($visitId, 'administrasi', 'visits', $visitId, [[
            'item_code'    => $admCode,
            'item_name'    => $admName,
            'qty'          => 1,
            'unit_price'   => $admPrice,
            'bpjs_covered' => 1,
        ]]);

        $consultFee = $doctor['consultation_fee'] !== null
            ? (float) $doctor['consultation_fee']
            : (float) ($poly['consultation_fee'] ?? 0);

        $billing->syncSourceItems($visitId, 'konsultasi', 'doctors', (int) $doctor['id'], [[
            'item_code'    => 'KONS-' . ($poly['code'] ?? 'POLI'),
            'item_name'    => 'Konsultasi ' . $doctor['full_name'] . ' (' . $poly['name'] . ')',
            'qty'          => 1,
            'unit_price'   => $consultFee,
            'bpjs_covered' => 1,
        ]]);

        $this->db->table('appointments')->where('id', $id)->update([
            'patient_id' => $patientId,
            'status'     => 'hadir',
            'visit_id'   => $visitId,
            'updated_at' => $now,
        ]);

        $this->db->transComplete();
        if (! $this->db->transStatus()) {
            return $this->jsonError('Gagal memproses check-in antrian.');
        }

        $this->audit->log('CHECKIN_APPOINTMENT', 'appointments', $id, 'Check-in janji temu menjadi antrian ' . $queueNumber);

        return $this->jsonSuccess('Pasien berhasil check-in ke Antrian ' . $queueNumber, [
            'visit_id'     => $visitId,
            'queue_number' => $queueNumber,
            'redirect_url' => base_url('antrian?type=rawat_jalan'),
        ]);
    }
}
