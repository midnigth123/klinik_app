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
                `booking_code` VARCHAR(30) NULL,
                `queue_seq` INT UNSIGNED NULL,
                `queue_number` VARCHAR(20) NULL,
                `visit_id` BIGINT UNSIGNED NULL,
                `wa_reminded_at` DATETIME NULL,
                `created_by` INT UNSIGNED NULL,
                `created_at` DATETIME NULL,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                KEY `idx_branch_date_status` (`branch_id`, `appointment_date`, `status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        } else {
            if (! $this->db->fieldExists('booking_code', 'appointments')) {
                $this->db->query("ALTER TABLE `appointments` ADD COLUMN `booking_code` VARCHAR(30) NULL AFTER `status`");
            }
            if (! $this->db->fieldExists('queue_seq', 'appointments')) {
                $this->db->query("ALTER TABLE `appointments` ADD COLUMN `queue_seq` INT UNSIGNED NULL AFTER `booking_code`");
            }
            if (! $this->db->fieldExists('queue_number', 'appointments')) {
                $this->db->query("ALTER TABLE `appointments` ADD COLUMN `queue_number` VARCHAR(20) NULL AFTER `queue_seq`");
            }
            if (! $this->db->fieldExists('patient_nik', 'appointments')) {
                $this->db->query("ALTER TABLE `appointments` ADD COLUMN `patient_nik` VARCHAR(20) NULL AFTER `patient_phone`");
            }
            if (! $this->db->fieldExists('patient_bpjs', 'appointments')) {
                $this->db->query("ALTER TABLE `appointments` ADD COLUMN `patient_bpjs` VARCHAR(30) NULL AFTER `patient_nik`");
            }
        }
    }

    private function computeQueueSummary(int $branchId, array $poly, string $date): array
    {
        $polyId = (int) $poly['id'];
        $prefix = (string) ($poly['queue_prefix'] ?: 'A');
        $today  = date('Y-m-d');

        $currentQueue = '-';
        if ($date === $today) {
            $calling = $this->db->table('visits')
                ->select('queue_number')
                ->where('branch_id', $branchId)
                ->where('polyclinic_id', $polyId)
                ->where('visit_date', $today)
                ->whereIn('queue_status', ['dipanggil', 'diperiksa'])
                ->orderBy('updated_at', 'DESC')
                ->get()
                ->getRowArray();
            if ($calling && ! empty($calling['queue_number'])) {
                $currentQueue = $calling['queue_number'];
            }
        }

        $visitMaxRow = $this->db->table('visits')
            ->selectMax('queue_seq', 'max_seq')
            ->where('branch_id', $branchId)
            ->where('polyclinic_id', $polyId)
            ->where('visit_date', $date)
            ->get()
            ->getRowArray();
        $visitMax = (int) ($visitMaxRow['max_seq'] ?? 0);

        $appMaxRow = $this->db->table('appointments')
            ->selectMax('queue_seq', 'max_seq')
            ->where('branch_id', $branchId)
            ->where('polyclinic_id', $polyId)
            ->where('appointment_date', $date)
            ->where('status !=', 'batal')
            ->get()
            ->getRowArray();
        $appMax = (int) ($appMaxRow['max_seq'] ?? 0);

        $nextSeq         = max($visitMax, $appMax) + 1;
        $nextQueueNumber = $prefix . '-' . str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);

        $visitCount = $this->db->table('visits')
            ->where('branch_id', $branchId)
            ->where('polyclinic_id', $polyId)
            ->where('visit_date', $date)
            ->countAllResults();

        $pendingAppCount = $this->db->table('appointments')
            ->where('branch_id', $branchId)
            ->where('polyclinic_id', $polyId)
            ->where('appointment_date', $date)
            ->where('status !=', 'batal')
            ->where('visit_id IS NULL', null, false)
            ->countAllResults();

        $waitingVisitCount = $this->db->table('visits')
            ->where('branch_id', $branchId)
            ->where('polyclinic_id', $polyId)
            ->where('visit_date', $date)
            ->where('queue_status', 'menunggu')
            ->countAllResults();

        return [
            'polyclinic_id'     => $polyId,
            'poly_name'         => $poly['name'],
            'date'              => $date,
            'current_queue'     => $currentQueue,
            'registered_count'  => $visitCount + $pendingAppCount,
            'waiting_count'     => $waitingVisitCount + $pendingAppCount,
            'next_seq'          => $nextSeq,
            'next_queue_number' => $nextQueueNumber,
        ];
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

    public function checkinPreview(int $id)
    {
        $this->ensureTable();
        $branchId = $this->branchId();
        $app = $this->db->table('appointments a')
            ->select('a.*, pol.name as poly_name, d.full_name as doctor_name')
            ->join('polyclinics pol', 'pol.id = a.polyclinic_id', 'left')
            ->join('doctors d', 'd.id = a.doctor_id', 'left')
            ->where('a.id', $id)
            ->where('a.branch_id', $branchId)
            ->get()
            ->getRowArray();

        if (! $app) {
            return $this->jsonError('Janji temu tidak ditemukan.', 404);
        }

        $patient = null;
        if (! empty($app['patient_id'])) {
            $patient = $this->db->table('patients')
                ->where('id', (int) $app['patient_id'])
                ->where('branch_id', $branchId)
                ->get()
                ->getRowArray();
        }
        if (! $patient && (! empty($app['patient_nik']) || ! empty($app['patient_bpjs']) || ! empty($app['patient_phone']))) {
            $q = $this->db->table('patients')->where('branch_id', $branchId)->groupStart();
            $hasCond = false;
            if (! empty($app['patient_nik'])) {
                $q->where('nik', $app['patient_nik']);
                $hasCond = true;
            }
            if (! empty($app['patient_bpjs'])) {
                $hasCond ? $q->orWhere('no_bpjs', $app['patient_bpjs']) : $q->where('no_bpjs', $app['patient_bpjs']);
                $hasCond = true;
            }
            if (! empty($app['patient_phone']) && ! empty($app['patient_name'])) {
                if ($hasCond) {
                    $q->orGroupStart()->where('phone', $app['patient_phone'])->where('LOWER(full_name)', strtolower($app['patient_name']))->groupEnd();
                } else {
                    $q->where('phone', $app['patient_phone'])->where('LOWER(full_name)', strtolower($app['patient_name']));
                }
                $hasCond = true;
            }
            $q->groupEnd();
            if ($hasCond) {
                $patient = $q->get()->getRowArray();
            }
        }

        $merged = [
            'full_name'              => $patient['full_name'] ?? $app['patient_name'],
            'gender'                 => $patient['gender'] ?? '',
            'birth_date'             => $patient['birth_date'] ?? '',
            'birth_place'            => $patient['birth_place'] ?? '',
            'blood_type'             => $patient['blood_type'] ?? '-',
            'phone'                  => $patient['phone'] ?? $app['patient_phone'] ?? '',
            'nik'                    => ! empty($patient['nik']) ? $patient['nik'] : ($app['patient_nik'] ?? ''),
            'no_bpjs'                => ! empty($patient['no_bpjs']) ? $patient['no_bpjs'] : ($app['patient_bpjs'] ?? ''),
            'address'                => $patient['address'] ?? '',
            'city'                   => $patient['city'] ?? '',
            'allergy_notes'          => $patient['allergy_notes'] ?? '',
            'general_consent_signed' => (int) ($patient['general_consent_signed'] ?? 0),
            'general_consent_signer' => $patient['general_consent_signer'] ?? '',
        ];

        $missing = [];
        if (trim((string) $merged['nik']) === '') {
            $missing[] = 'NIK';
        }
        if (($app['guarantor_type'] ?? '') === 'bpjs' && trim((string) $merged['no_bpjs']) === '') {
            $missing[] = 'No. BPJS';
        }
        if (trim((string) $merged['gender']) === '') {
            $missing[] = 'Jenis Kelamin';
        }
        if (trim((string) $merged['birth_date']) === '' || $merged['birth_date'] === '1990-01-01') {
            $missing[] = 'Tanggal Lahir';
        }
        if (trim((string) $merged['phone']) === '') {
            $missing[] = 'No. HP/WA';
        }
        if (trim((string) $merged['address']) === '') {
            $missing[] = 'Alamat';
        }
        if ((int) $merged['general_consent_signed'] !== 1) {
            $missing[] = 'General Consent';
        }

        return $this->jsonSuccess('OK', [
            'appointment'    => $app,
            'patient'        => $patient,
            'is_new_patient' => $patient === null,
            'form'           => $merged,
            'missing_fields' => $missing,
        ]);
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

        $postFullName = trim((string) $this->request->getPost('full_name'));
        $postGender   = trim((string) $this->request->getPost('gender'));
        $postBirth    = trim((string) $this->request->getPost('birth_date'));
        $postPlace    = trim((string) $this->request->getPost('birth_place'));
        $postBlood    = trim((string) $this->request->getPost('blood_type')) ?: '-';
        $postPhone    = trim((string) $this->request->getPost('phone'));
        $postNik      = trim((string) $this->request->getPost('nik'));
        $postBpjs     = trim((string) $this->request->getPost('no_bpjs'));
        $postAddress  = trim((string) $this->request->getPost('address'));
        $postCity     = trim((string) $this->request->getPost('city'));
        $postAllergy  = trim((string) $this->request->getPost('allergy_notes'));
        $postConsent  = (int) $this->request->getPost('general_consent_signed') === 1 ? 1 : 0;
        $postSigner   = trim((string) $this->request->getPost('general_consent_signer'));

        $this->db->transStart();
        $now = date('Y-m-d H:i:s');
        $today = date('Y-m-d');

        // Ensure patient record exists and complete Master Pasien fields
        $patientId   = (int) ($app['patient_id'] ?? 0);
        $finalName   = $postFullName !== '' ? $postFullName : $app['patient_name'];
        $finalPhone  = $postPhone !== '' ? $postPhone : (string) ($app['patient_phone'] ?? '');
        $finalNik    = $postNik !== '' ? $postNik : (string) ($app['patient_nik'] ?? '');
        $finalBpjs   = $postBpjs !== '' ? $postBpjs : (string) ($app['patient_bpjs'] ?? '');
        $finalGender = in_array($postGender, ['L', 'P'], true) ? $postGender : 'L';
        $finalBirth  = preg_match('/^\d{4}-\d{2}-\d{2}$/', $postBirth) ? $postBirth : '1990-01-01';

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
                'branch_id'              => $branchId,
                'no_rm'                  => $noRm,
                'nik'                    => $finalNik !== '' ? $finalNik : null,
                'no_bpjs'                => $finalBpjs !== '' ? $finalBpjs : null,
                'full_name'              => $finalName,
                'birth_place'            => $postPlace !== '' ? $postPlace : null,
                'birth_date'             => $finalBirth,
                'gender'                 => $finalGender,
                'blood_type'             => in_array($postBlood, ['-', 'A', 'B', 'AB', 'O'], true) ? $postBlood : '-',
                'phone'                  => $finalPhone !== '' ? $finalPhone : null,
                'address'                => $postAddress !== '' ? $postAddress : null,
                'city'                   => $postCity !== '' ? $postCity : null,
                'allergy_notes'          => $postAllergy !== '' ? $postAllergy : null,
                'general_consent_signed' => $postConsent,
                'general_consent_at'     => $postConsent ? $now : null,
                'general_consent_signer' => $postConsent ? ($postSigner !== '' ? $postSigner : $finalName) : null,
                'is_active'              => 1,
                'created_by'             => (int) $this->session->get('user_id'),
                'created_at'             => $now,
                'updated_at'             => $now,
            ]);
            $patientId = (int) $this->db->insertID();
        } else {
            $existingPatient = $this->db->table('patients')->where('id', $patientId)->get()->getRowArray();
            if ($existingPatient) {
                $patchPatient = [
                    'full_name'     => $finalName,
                    'gender'        => in_array($postGender, ['L', 'P'], true) ? $postGender : ($existingPatient['gender'] ?: 'L'),
                    'birth_date'    => preg_match('/^\d{4}-\d{2}-\d{2}$/', $postBirth) ? $postBirth : ($existingPatient['birth_date'] ?: '1990-01-01'),
                    'birth_place'   => $postPlace !== '' ? $postPlace : $existingPatient['birth_place'],
                    'blood_type'    => in_array($postBlood, ['-', 'A', 'B', 'AB', 'O'], true) ? $postBlood : ($existingPatient['blood_type'] ?: '-'),
                    'phone'         => $finalPhone !== '' ? $finalPhone : $existingPatient['phone'],
                    'nik'           => $finalNik !== '' ? $finalNik : $existingPatient['nik'],
                    'no_bpjs'       => $finalBpjs !== '' ? $finalBpjs : $existingPatient['no_bpjs'],
                    'address'       => $postAddress !== '' ? $postAddress : $existingPatient['address'],
                    'city'          => $postCity !== '' ? $postCity : $existingPatient['city'],
                    'allergy_notes' => $postAllergy !== '' ? $postAllergy : $existingPatient['allergy_notes'],
                    'updated_at'    => $now,
                ];
                if ($postConsent === 1 && (int) ($existingPatient['general_consent_signed'] ?? 0) !== 1) {
                    $patchPatient['general_consent_signed'] = 1;
                    $patchPatient['general_consent_at']     = $now;
                    $patchPatient['general_consent_signer'] = $postSigner !== '' ? $postSigner : $finalName;
                }
                $this->db->table('patients')->where('id', $patientId)->update($patchPatient);
            }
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

        $queueSeq    = (int) ($app['queue_seq'] ?? 0);
        $queueNumber = trim((string) ($app['queue_number'] ?? ''));

        $canReuseBookedQueue = false;
        if ($queueSeq > 0 && $queueNumber !== '') {
            $seqTaken = $this->db->table('visits')
                ->where('branch_id', $branchId)
                ->where('polyclinic_id', (int) $poly['id'])
                ->where('visit_date', $today)
                ->where('queue_seq', $queueSeq)
                ->countAllResults() > 0;
            if (! $seqTaken) {
                $canReuseBookedQueue = true;
            }
        }

        if (! $canReuseBookedQueue) {
            $lastQueue = $this->db->table('visits')
                ->selectMax('queue_seq', 'max_seq')
                ->where('branch_id', $branchId)
                ->where('polyclinic_id', (int) $poly['id'])
                ->where('visit_date', $today)
                ->get()
                ->getRowArray();
            $appMaxQueue = $this->db->table('appointments')
                ->selectMax('queue_seq', 'max_seq')
                ->where('branch_id', $branchId)
                ->where('polyclinic_id', (int) $poly['id'])
                ->where('appointment_date', $today)
                ->where('status !=', 'batal')
                ->get()
                ->getRowArray();
            $queueSeq    = max((int) ($lastQueue['max_seq'] ?? 0), (int) ($appMaxQueue['max_seq'] ?? 0)) + 1;
            $queueNumber = ($poly['queue_prefix'] ?: 'A') . '-' . str_pad((string) $queueSeq, 3, '0', STR_PAD_LEFT);
        }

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
            'patient_id'    => $patientId,
            'patient_name'  => $finalName,
            'patient_phone' => $finalPhone !== '' ? $finalPhone : $app['patient_phone'],
            'patient_nik'   => $finalNik !== '' ? $finalNik : $app['patient_nik'],
            'patient_bpjs'  => $finalBpjs !== '' ? $finalBpjs : $app['patient_bpjs'],
            'status'        => 'hadir',
            'visit_id'      => $visitId,
            'updated_at'    => $now,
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

    private function resolvePublicBookingContext(): array
    {
        $tenantCode = strtolower(trim((string) ($this->request->getGet('tenant') ?: $this->request->getPost('tenant_code') ?: session()->get('tenant_code'))));
        if ($tenantCode !== '') {
            \App\Libraries\TenantService::ensureTenantsTable();
            $central = \App\Libraries\TenantService::connectCentral();
            $tenant  = $central->table('tenants')->where('code', $tenantCode)->where('status', 'active')->where('is_active', 1)->get()->getRowArray();
            if ($tenant) {
                \App\Libraries\TenantService::switchToDatabase($tenant['db_name']);
                $this->db = \Config\Database::connect();
            }
        }

        $branchCode = strtoupper(trim((string) ($this->request->getGet('branch') ?: $this->request->getPost('branch_code'))));
        $branch = null;
        if ($branchCode !== '') {
            $branch = $this->db->table('branches')->where('code', $branchCode)->where('is_active', 1)->get()->getRowArray();
        }
        if (! $branch) {
            $branch = $this->db->table('branches')->where('is_active', 1)->orderBy('is_main', 'DESC')->orderBy('id', 'ASC')->get()->getRowArray();
        }
        $branchId = $branch ? (int) $branch['id'] : 1;

        return [
            'tenantCode' => $tenantCode,
            'branchId'   => $branchId,
            'branch'     => $branch ?: ['id' => 1, 'code' => 'PUSAT', 'name' => 'Pusat'],
            'setting'    => clinic_setting($branchId),
        ];
    }

    public function publicBooking()
    {
        $ctx = $this->resolvePublicBookingContext();
        $this->ensureTable();
        $branchId = $ctx['branchId'];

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

        $today = date('Y-m-d');
        $polyQueueSummary = [];
        foreach ($polis as $pol) {
            $polyQueueSummary[] = $this->computeQueueSummary($branchId, $pol, $today);
        }

        return view('janji_temu/public_booking', [
            'clinicSetting'    => $ctx['setting'],
            'branch'           => $ctx['branch'],
            'tenantCode'       => $ctx['tenantCode'],
            'polis'            => $polis,
            'doctors'          => $doctors,
            'polyQueueSummary' => $polyQueueSummary,
            'bookingResult'    => session()->getFlashdata('booking_result'),
        ]);
    }

    public function publicQueueInfo()
    {
        $ctx = $this->resolvePublicBookingContext();
        $this->ensureTable();
        $branchId = $ctx['branchId'];

        $polyclinicId = (int) $this->request->getGet('polyclinic_id');
        $date         = trim((string) ($this->request->getGet('date') ?: date('Y-m-d')));
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = date('Y-m-d');
        }

        if ($polyclinicId <= 0) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Poliklinik belum dipilih.']);
        }

        $poly = $this->db->table('polyclinics')
            ->where('id', $polyclinicId)
            ->where('branch_id', $branchId)
            ->where('is_active', 1)
            ->get()
            ->getRowArray();

        if (! $poly) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Poliklinik tidak ditemukan.']);
        }

        return $this->response->setJSON([
            'status' => 'ok',
            'data'   => $this->computeQueueSummary($branchId, $poly, $date),
        ]);
    }

    public function publicBookingSubmit()
    {
        $throttler = \Config\Services::throttler();
        if (! $throttler->check('pub_booking_' . md5((string) $this->request->getIPAddress()), 5, MINUTE)) {
            return redirect()->back()->withInput()->with('error', 'Terlalu banyak percobaan booking. Silakan tunggu 1 menit.');
        }

        $ctx = $this->resolvePublicBookingContext();
        $this->ensureTable();
        $branchId = $ctx['branchId'];

        $patientName  = trim((string) $this->request->getPost('patient_name'));
        $patientPhone = trim((string) $this->request->getPost('patient_phone'));
        $polyclinicId = (int) $this->request->getPost('polyclinic_id');
        $doctorId     = (int) $this->request->getPost('doctor_id');
        $appDate      = trim((string) $this->request->getPost('appointment_date'));
        $appTime      = trim((string) $this->request->getPost('appointment_time')) ?: '09:00';
        $guarantor    = (string) ($this->request->getPost('guarantor_type') ?: 'umum');
        $notes        = trim((string) $this->request->getPost('notes'));

        if ($patientName === '' || $patientPhone === '' || $polyclinicId <= 0 || $doctorId <= 0 || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $appDate) || $appDate < date('Y-m-d')) {
            return redirect()->back()->withInput()->with('error', 'Mohon lengkapi Nama, No. WhatsApp, Poliklinik, Dokter, dan Tanggal Kunjungan yang valid.');
        }
        if ((int) $this->request->getPost('general_consent') !== 1) {
            return redirect()->back()->withInput()->with('error', 'Mohon centang persetujuan General Consent (UU PDP) sebelum mengirim booking.');
        }

        $poly   = $this->db->table('polyclinics')->where('id', $polyclinicId)->where('branch_id', $branchId)->get()->getRowArray();
        $doctor = $this->db->table('doctors')->where('id', $doctorId)->where('branch_id', $branchId)->get()->getRowArray();
        if (! $poly || ! $doctor) {
            return redirect()->back()->withInput()->with('error', 'Poliklinik atau Dokter tidak valid.');
        }

        // Link existing patient automatically if NIK, No.RM, No.BPJS, or Name+Phone matched
        $nikOrRm     = trim((string) $this->request->getPost('nik_or_rm'));
        $bpjsInput   = preg_replace('/\s+/', '', trim((string) $this->request->getPost('bpjs_number')));
        $patientNik  = '';
        $patientBpjs = $bpjsInput;

        if ($nikOrRm !== '') {
            $cleanId = preg_replace('/\s+/', '', $nikOrRm);
            if (preg_match('/^\d{16}$/', $cleanId)) {
                $patientNik = $cleanId;
            } elseif (preg_match('/^\d{13}$/', $cleanId)) {
                if ($patientBpjs === '') {
                    $patientBpjs = $cleanId;
                }
            } elseif (ctype_digit($cleanId) && strlen($cleanId) >= 12) {
                $patientNik = $cleanId;
            }
        }

        $patientId = null;
        $existing  = null;
        if ($nikOrRm !== '' || $patientBpjs !== '') {
            $q = $this->db->table('patients')->where('branch_id', $branchId)->groupStart();
            if ($nikOrRm !== '') {
                $q->where('no_rm', $nikOrRm)->orWhere('nik', $nikOrRm)->orWhere('no_bpjs', $nikOrRm);
            }
            if ($patientBpjs !== '') {
                $q->orWhere('no_bpjs', $patientBpjs);
            }
            $q->groupEnd();
            $existing = $q->get()->getRowArray();
        }
        if (! $existing && $patientPhone !== '') {
            $existing = $this->db->table('patients')
                ->where('branch_id', $branchId)
                ->where('phone', $patientPhone)
                ->where('LOWER(full_name)', strtolower($patientName))
                ->get()
                ->getRowArray();
        }

        $now = date('Y-m-d H:i:s');
        if ($existing) {
            $patientId = (int) $existing['id'];
            $patch     = [];
            if (empty($existing['nik']) && $patientNik !== '') {
                $patch['nik'] = $patientNik;
            }
            if (empty($existing['no_bpjs']) && $patientBpjs !== '') {
                $patch['no_bpjs'] = $patientBpjs;
            }
            if ($patch !== []) {
                $patch['updated_at'] = $now;
                $this->db->table('patients')->where('id', $patientId)->update($patch);
            }
        }

        $queueInfo   = $this->computeQueueSummary($branchId, $poly, $appDate);
        $queueSeq    = (int) $queueInfo['next_seq'];
        $queueNumber = (string) $queueInfo['next_queue_number'];
        $aheadCount  = (int) $queueInfo['waiting_count'];

        $this->db->table('appointments')->insert([
            'branch_id'        => $branchId,
            'patient_id'       => $patientId,
            'patient_name'     => $patientName,
            'patient_phone'    => $patientPhone,
            'patient_nik'      => $patientNik !== '' ? $patientNik : null,
            'patient_bpjs'     => $patientBpjs !== '' ? $patientBpjs : null,
            'polyclinic_id'    => $polyclinicId,
            'doctor_id'        => $doctorId,
            'appointment_date' => $appDate,
            'appointment_time' => $appTime,
            'guarantor_type'   => in_array($guarantor, ['umum', 'bpjs'], true) ? $guarantor : 'umum',
            'notes'            => '[Booking Online] ' . ($notes ?: 'Pendaftaran online pasien'),
            'status'           => 'terjadwal',
            'queue_seq'        => $queueSeq,
            'queue_number'     => $queueNumber,
            'created_at'       => $now,
            'updated_at'       => $now,
        ]);
        $bookingId   = (int) $this->db->insertID();
        $bookingCode = 'BK-' . str_pad((string) $bookingId, 5, '0', STR_PAD_LEFT);
        $this->db->table('appointments')->where('id', $bookingId)->update(['booking_code' => $bookingCode]);

        $redirectUrl = 'booking' . ($ctx['tenantCode'] !== '' ? ('?tenant=' . urlencode($ctx['tenantCode'])) : '');

        return redirect()->to(base_url($redirectUrl))->with('booking_result', [
            'booking_code'  => $bookingCode,
            'queue_number'  => $queueNumber,
            'queue_seq'     => $queueSeq,
            'ahead_count'   => $aheadCount,
            'current_queue' => $queueInfo['current_queue'],
            'is_today'      => $appDate === date('Y-m-d'),
            'patient_name'  => $patientName,
            'poly_name'     => $poly['name'],
            'doctor_name'   => $doctor['full_name'],
            'date'          => $appDate,
            'time'          => $appTime,
            'guarantor'     => strtoupper($guarantor),
        ]);
    }
}
