<?php

namespace App\Controllers\Pelayanan;

use App\Controllers\BaseController;

use App\Libraries\BillingService;

class RegistrationController extends BaseController
{
    public function index()
    {
        return redirect()->to('/antrian?type=rawat_jalan&register=1');
    }

    public function igd()
    {
        $setting = $this->setting();
        if ((int) ($setting['is_igd_enabled'] ?? 1) !== 1) {
            return redirect()->to('/antrian?type=rawat_jalan')->with('error', 'Layanan IGD sedang dinonaktifkan pada pengaturan klinik.');
        }
        return redirect()->to('/antrian?type=igd&register=1');
    }

    protected function renderRegistration(string $mode)
    {
        $branchId = $this->branchId();
        $setting = $this->setting();
        $isIgdEnabled = (int) ($setting['is_igd_enabled'] ?? 1) === 1;
        $isIgdMode = ($mode === 'igd');

        $polyQuery = $this->db->table('polyclinics')
            ->where('branch_id', $branchId)
            ->where('is_active', 1);
        if ($isIgdMode) {
            $polyQuery->where('specialist_type', 'igd');
        } else {
            $polyQuery->where('specialist_type !=', 'igd');
        }
        $polis = $polyQuery->orderBy('id', 'ASC')->get()->getResultArray();

        $docQuery = $this->db->table('doctors d')
            ->select('d.*, pol.name as poly_name, pol.specialist_type')
            ->join('polyclinics pol', 'pol.id = d.polyclinic_id')
            ->where('d.branch_id', $branchId)
            ->where('d.is_active', 1);
        if ($isIgdMode) {
            $docQuery->where('pol.specialist_type', 'igd');
        } else {
            $docQuery->where('pol.specialist_type !=', 'igd');
        }
        $doctors = $docQuery->orderBy('d.full_name', 'ASC')->get()->getResultArray();

        $recentVisits = $this->db->table('visits v')
            ->select('v.*, p.no_rm, p.full_name as patient_name, pol.name as poly_name, d.full_name as doctor_name')
            ->join('patients p', 'p.id = v.patient_id')
            ->join('polyclinics pol', 'pol.id = v.polyclinic_id')
            ->join('doctors d', 'd.id = v.doctor_id')
            ->where('v.branch_id', $branchId)
            ->where('v.visit_date', date('Y-m-d'))
            ->where('v.visit_type', $mode)
            ->orderBy('v.id', 'DESC')
            ->limit(10)
            ->get()
            ->getResultArray();

        return view('registrasi/index', $this->sharedViewData([
            'pageTitle'    => $isIgdMode ? 'Registrasi Pasien IGD & Triase' : 'Registrasi Pasien Rawat Jalan',
            'pageSubtitle' => $isIgdMode
                ? 'Pendaftaran Gawat Darurat (terhubung otomatis dengan No. RM & riwayat medis pasien)'
                : 'Pendaftaran Poliklinik Umum/Spesialis (Umum & BPJS)',
            'mode'         => $mode,
            'isIgdEnabled' => $isIgdEnabled,
            'polis'        => $polis,
            'doctors'      => $doctors,
            'recentVisits' => $recentVisits,
        ]));
    }

    public function searchPatient()
    {
        $q = trim((string) $this->request->getGet('q'));
        $builder = $this->db->table('patients')
            ->where('is_active', 1);

        if ($q !== '') {
            $builder->groupStart()
                ->like('no_rm', $q)
                ->orLike('nik', $q)
                ->orLike('no_bpjs', $q)
                ->orLike('full_name', $q)
                ->orLike('phone', $q)
            ->groupEnd();
        }

        $rows = $builder->orderBy('id', 'DESC')->limit(20)->get()->getResultArray();
        $results = [];
        foreach ($rows as $r) {
            $results[] = [
                'id'            => (int) $r['id'],
                'text'          => $r['no_rm'] . ' — ' . $r['full_name'] . ' (' . ($r['nik'] ?: 'Non-NIK') . ')',
                'no_rm'         => $r['no_rm'],
                'full_name'     => $r['full_name'],
                'nik'           => $r['nik'],
                'no_bpjs'       => $r['no_bpjs'],
                'gender'        => $r['gender'],
                'age'           => hitung_umur($r['birth_date']),
                'phone'         => $r['phone'],
                'has_allergy'   => (int) $r['has_allergy'],
                'allergy_notes' => $r['allergy_notes'],
                'consent'       => (int) $r['general_consent_signed'],
            ];
        }

        return $this->response->setJSON(['results' => $results]);
    }

    public function storeQuickPatient()
    {
        $fullName  = trim((string) $this->request->getPost('full_name'));
        $birthDate = (string) $this->request->getPost('birth_date');
        $gender    = (string) $this->request->getPost('gender');

        if ($fullName === '' || $birthDate === '' || ! in_array($gender, ['L', 'P'], true)) {
            return $this->jsonError('Nama lengkap, tanggal lahir, dan jenis kelamin wajib diisi.');
        }

        $setting = $this->setting();
        $prefix  = $setting['rm_prefix'] ?: 'RM';
        $digits  = max(4, (int) ($setting['rm_digits'] ?? 6));

        $this->db->transStart();
        $last = $this->db->query('SELECT `id` FROM `patients` ORDER BY `id` DESC LIMIT 1 FOR UPDATE')->getRowArray();
        $seq  = $last ? ((int) $last['id'] + 1) : 1;
        do {
            $noRm   = $prefix . str_pad((string) $seq, $digits, '0', STR_PAD_LEFT);
            $exists = $this->db->table('patients')->where('no_rm', $noRm)->countAllResults() > 0;
            $seq++;
        } while ($exists);

        $now          = date('Y-m-d H:i:s');
        $allergyNotes = trim((string) $this->request->getPost('allergy_notes'));
        $consent      = (int) $this->request->getPost('general_consent_signed') === 1 ? 1 : 0;

        $data = [
            'branch_id'              => $this->branchId(),
            'no_rm'                  => $noRm,
            'nik'                    => trim((string) $this->request->getPost('nik')) ?: null,
            'no_bpjs'                => trim((string) $this->request->getPost('no_bpjs')) ?: null,
            'full_name'              => $fullName,
            'birth_place'            => trim((string) $this->request->getPost('birth_place')) ?: null,
            'birth_date'             => $birthDate,
            'gender'                 => $gender,
            'blood_type'             => (string) ($this->request->getPost('blood_type') ?: '-'),
            'phone'                  => trim((string) $this->request->getPost('phone')) ?: null,
            'address'                => trim((string) $this->request->getPost('address')) ?: null,
            'has_allergy'            => $allergyNotes !== '' ? 1 : 0,
            'allergy_notes'          => $allergyNotes ?: null,
            'general_consent_signed' => $consent,
            'general_consent_at'     => $consent ? $now : null,
            'general_consent_signer' => $consent ? $fullName : null,
            'is_active'              => 1,
            'created_by'             => (int) $this->session->get('user_id'),
            'created_at'             => $now,
            'updated_at'             => $now,
        ];

        $this->db->table('patients')->insert($data);
        $patientId = (int) $this->db->insertID();
        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            return $this->jsonError('Gagal mendaftarkan pasien baru. Silakan coba lagi.', 500);
        }

        $this->audit->log('CREATE', 'patients', $patientId, 'Daftar pasien baru via Registrasi: ' . $noRm . ' - ' . $fullName, null, $data);

        return $this->jsonSuccess('Pasien baru berhasil didaftarkan.', [
            'id'            => $patientId,
            'text'          => $noRm . ' — ' . $fullName,
            'no_rm'         => $noRm,
            'full_name'     => $fullName,
            'no_bpjs'       => $data['no_bpjs'],
            'age'           => hitung_umur($birthDate),
            'has_allergy'   => $data['has_allergy'],
            'allergy_notes' => $data['allergy_notes'],
        ]);
    }

    public function store()
    {
        $branchId      = $this->branchId();
        $setting       = $this->setting();
        $isIgdEnabled  = (int) ($setting['is_igd_enabled'] ?? 1) === 1;
        $patientId     = (int) $this->request->getPost('patient_id');
        $visitType     = (string) $this->request->getPost('visit_type');
        $guarantorType = (string) $this->request->getPost('guarantor_type');
        $polyclinicId  = (int) $this->request->getPost('polyclinic_id');
        $doctorId      = (int) $this->request->getPost('doctor_id');

        if ($visitType === 'igd' && ! $isIgdEnabled) {
            return redirect()->back()->with('error', 'Layanan IGD sedang dinonaktifkan pada pengaturan klinik.');
        }
        if ($visitType !== 'igd' && (int) $this->request->getPost('general_consent') !== 1) {
            return redirect()->back()->withInput()->with('error', 'Persetujuan General Consent pasien (UU PDP) wajib dicentang.');
        }

        $patient = $this->db->table('patients')->where('id', $patientId)->get()->getRowArray();
        $poly    = $this->db->table('polyclinics')->where('id', $polyclinicId)->where('branch_id', $branchId)->get()->getRowArray();
        $doctor  = $this->db->table('doctors')->where('id', $doctorId)->where('branch_id', $branchId)->get()->getRowArray();
        $branch  = $this->db->table('branches')->where('id', $branchId)->get()->getRowArray();

        if (! $patient || ! $poly || ! $doctor) {
            return redirect()->back()->withInput()->with('error', 'Pasien, Poliklinik, dan Dokter wajib dipilih dengan valid pada cabang aktif.');
        }

        $regIdemKey = 'reg_idem_' . $patientId . '_' . $doctorId . '_' . (int) $this->session->get('user_id');
        if (! \Config\Services::throttler()->check($regIdemKey, 1, 5)) {
            return redirect()->back()->withInput()->with('error', 'Pendaftaran kunjungan pasien ini baru saja dikirim. Mohon tunggu beberapa detik.');
        }

        $today     = date('Y-m-d');
        $visitDate = trim((string) $this->request->getPost('visit_date')) ?: $today;
        if ($visitType === 'igd' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $visitDate) || $visitDate < $today) {
            $visitDate = $today;
        }
        $now = date('Y-m-d H:i:s');
        $visitDatetime = ($visitDate === $today) ? $now : ($visitDate . ' 08:00:00');

        // Validate doctor schedule & daily quota for Rawat Jalan (when schedules are configured)
        if ($visitType !== 'igd') {
            $allDocSchedules = $this->db->table('doctor_schedules')
                ->where('doctor_id', $doctorId)
                ->where('is_active', 1)
                ->get()
                ->getResultArray();

            if ($allDocSchedules !== []) {
                $targetDow     = (int) date('N', strtotime($visitDate));
                $targetScheds  = array_values(array_filter($allDocSchedules, static fn ($s) => (int) $s['day_of_week'] === $targetDow));
                if ($targetScheds === []) {
                    return redirect()->back()->withInput()->with('error', 'Dokter ' . $doctor['full_name'] . ' tidak memiliki jadwal praktik aktif pada tanggal ' . format_tgl_indo($visitDate) . '.');
                }

                $dailyQuota = array_sum(array_map(static fn ($s) => (int) $s['quota'], $targetScheds));
                $usedQuota  = $this->db->table('visits')
                    ->where('branch_id', $branchId)
                    ->where('doctor_id', $doctorId)
                    ->where('visit_date', $visitDate)
                    ->where('queue_status !=', 'batal')
                    ->countAllResults();

                if ($dailyQuota > 0 && $usedQuota >= $dailyQuota) {
                    return redirect()->back()->withInput()->with('error', 'Kuota antrian dokter ' . $doctor['full_name'] . ' pada ' . format_tgl_indo($visitDate) . ' sudah penuh (' . $usedQuota . '/' . $dailyQuota . ').');
                }
            }
        }

        $this->db->transStart();

        // Generate No Registrasi (with FOR UPDATE lock)
        $regPrefix = 'REG-' . ($branch['code'] ?? 'PUSAT') . '-' . date('Ymd', strtotime($visitDate)) . '-';
        $lastVisit = $this->db->query(
            'SELECT `no_registrasi` FROM `visits` WHERE `no_registrasi` LIKE ? ORDER BY `id` DESC LIMIT 1 FOR UPDATE',
            [$regPrefix . '%']
        )->getRowArray();
        $regSeq = 1;
        if ($lastVisit) {
            $parts  = explode('-', $lastVisit['no_registrasi']);
            $regSeq = ((int) end($parts)) + 1;
        }
        $noRegistrasi = $regPrefix . str_pad((string) $regSeq, 4, '0', STR_PAD_LEFT);

        // Generate Queue Number per branch, per poli, per day (with FOR UPDATE lock)
        $lastQueue = $this->db->query(
            'SELECT COALESCE(MAX(`queue_seq`), 0) AS `max_seq` FROM `visits` WHERE `branch_id` = ? AND `visit_date` = ? AND `polyclinic_id` = ? FOR UPDATE',
            [$branchId, $visitDate, $polyclinicId]
        )->getRowArray();
        $queueSeq    = ((int) ($lastQueue['max_seq'] ?? 0)) + 1;
        $queueNumber = ($poly['queue_prefix'] ?: 'A') . '-' . str_pad((string) $queueSeq, 3, '0', STR_PAD_LEFT);

        $visitData = [
            'branch_id'       => $branchId,
            'no_registrasi'   => $noRegistrasi,
            'patient_id'      => $patientId,
            'visit_type'      => in_array($visitType, ['rawat_jalan', 'igd'], true) ? $visitType : 'rawat_jalan',
            'guarantor_type'  => in_array($guarantorType, ['umum', 'bpjs', 'asuransi'], true) ? $guarantorType : 'umum',
            'bpjs_sep_no'     => $guarantorType === 'bpjs' ? (trim((string) $this->request->getPost('bpjs_sep_no')) ?: null) : null,
            'polyclinic_id'   => $polyclinicId,
            'doctor_id'       => $doctorId,
            'visit_date'      => $visitDate,
            'visit_datetime'  => $visitDatetime,
            'queue_number'    => $queueNumber,
            'queue_seq'       => $queueSeq,
            'queue_status'    => 'menunggu',
            'triage_level'    => $visitType === 'igd' ? ((string) $this->request->getPost('triage_level') ?: 'hijau') : null,
            'chief_complaint' => trim((string) $this->request->getPost('chief_complaint')) ?: null,
            'payment_status'  => 'belum_bayar',
            'created_by'      => (int) $this->session->get('user_id'),
            'created_at'      => $now,
            'updated_at'      => $now,
        ];

        $this->db->table('visits')->insert($visitData);
        $visitId = (int) $this->db->insertID();

        // Sync Administration + Consultation fee into Invoice
        $billing = new BillingService();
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
            : (float) $poly['consultation_fee'];

        $billing->syncSourceItems($visitId, 'konsultasi', 'doctors', $doctorId, [[
            'item_code'    => 'KONS-' . $poly['code'],
            'item_name'    => 'Konsultasi ' . $doctor['full_name'] . ' (' . $poly['name'] . ')',
            'qty'          => 1,
            'unit_price'   => $consultFee,
            'bpjs_covered' => 1,
        ]]);

        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan registrasi kunjungan karena gangguan transaksi database. Silakan coba lagi.');
        }

        $this->audit->log('CREATE', 'visits', $visitId, 'Registrasi kunjungan ' . $noRegistrasi . ' antrian ' . $queueNumber, null, $visitData);

        return redirect()->to('/antrian?type=' . $visitData['visit_type'] . '&date=' . $visitDate)
            ->with('success', ($visitDate > $today ? 'Booking berhasil! ' : 'Registrasi berhasil! ') . 'No. Antrian: ' . $queueNumber . ' (' . $noRegistrasi . ')');
    }
}
