<?php

namespace App\Controllers;

class MasterController extends BaseController
{
    // =========================================================================
    // 1. PASIEN
    // =========================================================================
    public function pasien()
    {
        $patients = $this->db->table('patients p')
            ->select('p.*, b.code as branch_code')
            ->join('branches b', 'b.id = p.branch_id', 'left')
            ->orderBy('p.id', 'DESC')
            ->get()
            ->getResultArray();

        return view('master/pasien', $this->sharedViewData([
            'pageTitle'    => 'Master Data Pasien',
            'pageSubtitle' => 'Identitas pasien terstandar RME Indonesia & SATUSEHAT',
            'patients'     => $patients,
        ]));
    }

    public function generateNoRm(): string
    {
        $setting = $this->setting();
        $prefix = $setting['rm_prefix'] ?: 'RM';
        $digits = max(4, (int) ($setting['rm_digits'] ?? 6));

        $last = $this->db->table('patients')
            ->select('id, no_rm')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        $nextSeq = $last ? ((int) $last['id'] + 1) : 1;
        do {
            $candidate = $prefix . str_pad((string) $nextSeq, $digits, '0', STR_PAD_LEFT);
            $exists = $this->db->table('patients')->where('no_rm', $candidate)->countAllResults() > 0;
            $nextSeq++;
        } while ($exists);

        return $candidate;
    }

    public function pasienStore()
    {
        $fullName = trim((string) $this->request->getPost('full_name'));
        $birthDate = (string) $this->request->getPost('birth_date');
        $gender = (string) $this->request->getPost('gender');

        if ($fullName === '' || $birthDate === '' || ! in_array($gender, ['L', 'P'], true)) {
            return redirect()->back()->withInput()->with('error', 'Nama Lengkap, Tanggal Lahir, dan Jenis Kelamin wajib diisi.');
        }

        $now = date('Y-m-d H:i:s');
        $consentSigned = (int) $this->request->getPost('general_consent_signed') === 1 ? 1 : 0;
        $allergyNotes = trim((string) $this->request->getPost('allergy_notes'));

        $data = [
            'branch_id'                  => $this->branchId(),
            'no_rm'                      => $this->generateNoRm(),
            'nik'                        => trim((string) $this->request->getPost('nik')) ?: null,
            'no_bpjs'                    => trim((string) $this->request->getPost('no_bpjs')) ?: null,
            'ihs_patient_id'             => trim((string) $this->request->getPost('ihs_patient_id')) ?: null,
            'full_name'                  => $fullName,
            'birth_place'                => trim((string) $this->request->getPost('birth_place')) ?: null,
            'birth_date'                 => $birthDate,
            'gender'                     => $gender,
            'blood_type'                 => (string) ($this->request->getPost('blood_type') ?: '-'),
            'marital_status'             => trim((string) $this->request->getPost('marital_status')) ?: null,
            'religion'                   => trim((string) $this->request->getPost('religion')) ?: null,
            'occupation'                 => trim((string) $this->request->getPost('occupation')) ?: null,
            'phone'                      => trim((string) $this->request->getPost('phone')) ?: null,
            'email'                      => trim((string) $this->request->getPost('email')) ?: null,
            'address'                    => trim((string) $this->request->getPost('address')) ?: null,
            'kelurahan'                  => trim((string) $this->request->getPost('kelurahan')) ?: null,
            'kecamatan'                  => trim((string) $this->request->getPost('kecamatan')) ?: null,
            'city'                       => trim((string) $this->request->getPost('city')) ?: null,
            'province'                   => trim((string) $this->request->getPost('province')) ?: null,
            'emergency_contact_name'     => trim((string) $this->request->getPost('emergency_contact_name')) ?: null,
            'emergency_contact_relation' => trim((string) $this->request->getPost('emergency_contact_relation')) ?: null,
            'emergency_contact_phone'    => trim((string) $this->request->getPost('emergency_contact_phone')) ?: null,
            'has_allergy'                => ($allergyNotes !== '' || (int) $this->request->getPost('has_allergy') === 1) ? 1 : 0,
            'allergy_notes'              => $allergyNotes ?: null,
            'general_consent_signed'     => $consentSigned,
            'general_consent_at'         => $consentSigned ? $now : null,
            'general_consent_signer'     => $consentSigned ? (trim((string) $this->request->getPost('general_consent_signer')) ?: $fullName) : null,
            'is_active'                  => 1,
            'created_by'                 => (int) $this->session->get('user_id'),
            'created_at'                 => $now,
            'updated_at'                 => $now,
        ];

        $this->db->table('patients')->insert($data);
        $id = (int) $this->db->insertID();

        $this->audit->log('CREATE', 'patients', $id, 'Menambahkan pasien baru: ' . $data['no_rm'] . ' - ' . $fullName, null, $data);

        return redirect()->to('/master/pasien')->with('success', 'Pasien ' . $fullName . ' (' . $data['no_rm'] . ') berhasil disimpan.');
    }

    public function pasienUpdate(int $id)
    {
        $old = $this->db->table('patients')->where('id', $id)->get()->getRowArray();
        if (! $old) {
            return redirect()->back()->with('error', 'Data pasien tidak ditemukan.');
        }

        $now = date('Y-m-d H:i:s');
        $consentSigned = (int) $this->request->getPost('general_consent_signed') === 1 ? 1 : 0;
        $allergyNotes = trim((string) $this->request->getPost('allergy_notes'));

        $data = [
            'nik'                        => trim((string) $this->request->getPost('nik')) ?: null,
            'no_bpjs'                    => trim((string) $this->request->getPost('no_bpjs')) ?: null,
            'ihs_patient_id'             => trim((string) $this->request->getPost('ihs_patient_id')) ?: null,
            'full_name'                  => trim((string) $this->request->getPost('full_name')),
            'birth_place'                => trim((string) $this->request->getPost('birth_place')) ?: null,
            'birth_date'                 => (string) $this->request->getPost('birth_date'),
            'gender'                     => (string) $this->request->getPost('gender'),
            'blood_type'                 => (string) ($this->request->getPost('blood_type') ?: '-'),
            'marital_status'             => trim((string) $this->request->getPost('marital_status')) ?: null,
            'religion'                   => trim((string) $this->request->getPost('religion')) ?: null,
            'occupation'                 => trim((string) $this->request->getPost('occupation')) ?: null,
            'phone'                      => trim((string) $this->request->getPost('phone')) ?: null,
            'email'                      => trim((string) $this->request->getPost('email')) ?: null,
            'address'                    => trim((string) $this->request->getPost('address')) ?: null,
            'city'                       => trim((string) $this->request->getPost('city')) ?: null,
            'emergency_contact_name'     => trim((string) $this->request->getPost('emergency_contact_name')) ?: null,
            'emergency_contact_relation' => trim((string) $this->request->getPost('emergency_contact_relation')) ?: null,
            'emergency_contact_phone'    => trim((string) $this->request->getPost('emergency_contact_phone')) ?: null,
            'has_allergy'                => ($allergyNotes !== '' || (int) $this->request->getPost('has_allergy') === 1) ? 1 : 0,
            'allergy_notes'              => $allergyNotes ?: null,
            'general_consent_signed'     => $consentSigned,
            'general_consent_at'         => $consentSigned ? ($old['general_consent_at'] ?: $now) : null,
            'general_consent_signer'     => $consentSigned ? (trim((string) $this->request->getPost('general_consent_signer')) ?: $old['full_name']) : null,
            'updated_at'                 => $now,
        ];

        $this->db->table('patients')->where('id', $id)->update($data);
        $this->audit->log('UPDATE', 'patients', $id, 'Memperbarui data pasien: ' . $old['no_rm'], $old, $data);

        return redirect()->to('/master/pasien')->with('success', 'Data pasien ' . $data['full_name'] . ' berhasil diperbarui.');
    }

    // =========================================================================
    // 2. POLIKLINIK / SPESIALIS
    // =========================================================================
    public function poli()
    {
        $branchId = $this->branchId();
        $polis = $this->db->table('polyclinics')
            ->where('branch_id', $branchId)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        return view('master/poli', $this->sharedViewData([
            'pageTitle'    => 'Master Poli & Spesialis',
            'pageSubtitle' => 'Pengaturan poliklinik, kode antrian, dan tarif konsultasi default',
            'polis'        => $polis,
        ]));
    }

    public function poliStore()
    {
        $branchId = $this->branchId();
        $now = date('Y-m-d H:i:s');
        $data = [
            'branch_id'             => $branchId,
            'code'                  => strtoupper(trim((string) $this->request->getPost('code'))),
            'name'                  => trim((string) $this->request->getPost('name')),
            'specialist_type'       => (string) $this->request->getPost('specialist_type'),
            'queue_prefix'          => strtoupper(trim((string) $this->request->getPost('queue_prefix'))),
            'consultation_fee'      => (float) $this->request->getPost('consultation_fee'),
            'satusehat_location_id' => trim((string) $this->request->getPost('satusehat_location_id')) ?: null,
            'is_active'             => 1,
            'created_at'            => $now,
            'updated_at'            => $now,
        ];

        $this->db->table('polyclinics')->insert($data);
        $id = (int) $this->db->insertID();
        $this->audit->log('CREATE', 'polyclinics', $id, 'Menambah poliklinik: ' . $data['name'], null, $data);

        return redirect()->to('/master/poli')->with('success', 'Poliklinik ' . $data['name'] . ' berhasil ditambahkan.');
    }

    public function poliUpdate(int $id)
    {
        $old = $this->db->table('polyclinics')->where('id', $id)->get()->getRowArray();
        if (! $old) {
            return redirect()->back()->with('error', 'Poliklinik tidak ditemukan.');
        }

        $data = [
            'code'                  => strtoupper(trim((string) $this->request->getPost('code'))),
            'name'                  => trim((string) $this->request->getPost('name')),
            'specialist_type'       => (string) $this->request->getPost('specialist_type'),
            'queue_prefix'          => strtoupper(trim((string) $this->request->getPost('queue_prefix'))),
            'consultation_fee'      => (float) $this->request->getPost('consultation_fee'),
            'satusehat_location_id' => trim((string) $this->request->getPost('satusehat_location_id')) ?: null,
            'is_active'             => (int) $this->request->getPost('is_active') === 1 ? 1 : 0,
            'updated_at'            => date('Y-m-d H:i:s'),
        ];

        $this->db->table('polyclinics')->where('id', $id)->update($data);
        $this->audit->log('UPDATE', 'polyclinics', $id, 'Mengubah poliklinik: ' . $data['name'], $old, $data);

        return redirect()->to('/master/poli')->with('success', 'Data poliklinik berhasil diperbarui.');
    }

    // =========================================================================
    // 3. DOKTER & JADWAL PRAKTIK
    // =========================================================================
    public function dokter()
    {
        $branchId = $this->branchId();
        $doctors = $this->db->table('doctors d')
            ->select('d.*, pol.name as poly_name, u.username')
            ->join('polyclinics pol', 'pol.id = d.polyclinic_id')
            ->join('users u', 'u.id = d.user_id', 'left')
            ->where('d.branch_id', $branchId)
            ->orderBy('d.id', 'ASC')
            ->get()
            ->getResultArray();

        $schedules = $this->db->table('doctor_schedules')->orderBy('day_of_week', 'ASC')->get()->getResultArray();
        $schedMap = [];
        foreach ($schedules as $s) {
            $schedMap[(int) $s['doctor_id']][] = $s;
        }

        $polis = $this->db->table('polyclinics')->where('branch_id', $branchId)->where('is_active', 1)->get()->getResultArray();
        $doctorUsers = $this->db->table('users')->where('role', 'dokter')->where('is_active', 1)->get()->getResultArray();

        return view('master/dokter', $this->sharedViewData([
            'pageTitle'   => 'Master Dokter & Jadwal Praktik',
            'pageSubtitle'=> 'Data dokter spesialis, SIP/STR, IHS Practitioner, dan jadwal harian',
            'doctors'     => $doctors,
            'schedMap'    => $schedMap,
            'polis'       => $polis,
            'doctorUsers' => $doctorUsers,
        ]));
    }

    public function dokterStore()
    {
        $branchId = $this->branchId();
        $now = date('Y-m-d H:i:s');
        $feeRaw = $this->request->getPost('consultation_fee');

        $data = [
            'branch_id'           => $branchId,
            'user_id'             => $this->request->getPost('user_id') ? (int) $this->request->getPost('user_id') : null,
            'polyclinic_id'       => (int) $this->request->getPost('polyclinic_id'),
            'code'                => strtoupper(trim((string) $this->request->getPost('code'))),
            'full_name'           => trim((string) $this->request->getPost('full_name')),
            'specialization'      => trim((string) $this->request->getPost('specialization')),
            'sip_number'          => trim((string) $this->request->getPost('sip_number')) ?: null,
            'str_number'          => trim((string) $this->request->getPost('str_number')) ?: null,
            'ihs_practitioner_id' => trim((string) $this->request->getPost('ihs_practitioner_id')) ?: null,
            'phone'               => trim((string) $this->request->getPost('phone')) ?: null,
            'consultation_fee'    => ($feeRaw !== null && $feeRaw !== '') ? (float) $feeRaw : null,
            'is_active'           => 1,
            'created_at'          => $now,
            'updated_at'          => $now,
        ];

        $this->db->table('doctors')->insert($data);
        $id = (int) $this->db->insertID();
        $this->audit->log('CREATE', 'doctors', $id, 'Menambah dokter: ' . $data['full_name'], null, $data);

        return redirect()->to('/master/dokter')->with('success', 'Data dokter ' . $data['full_name'] . ' berhasil ditambahkan.');
    }

    public function dokterUpdate(int $id)
    {
        $old = $this->db->table('doctors')->where('id', $id)->get()->getRowArray();
        if (! $old) {
            return redirect()->back()->with('error', 'Dokter tidak ditemukan.');
        }
        $feeRaw = $this->request->getPost('consultation_fee');

        $data = [
            'user_id'             => $this->request->getPost('user_id') ? (int) $this->request->getPost('user_id') : null,
            'polyclinic_id'       => (int) $this->request->getPost('polyclinic_id'),
            'code'                => strtoupper(trim((string) $this->request->getPost('code'))),
            'full_name'           => trim((string) $this->request->getPost('full_name')),
            'specialization'      => trim((string) $this->request->getPost('specialization')),
            'sip_number'          => trim((string) $this->request->getPost('sip_number')) ?: null,
            'str_number'          => trim((string) $this->request->getPost('str_number')) ?: null,
            'ihs_practitioner_id' => trim((string) $this->request->getPost('ihs_practitioner_id')) ?: null,
            'phone'               => trim((string) $this->request->getPost('phone')) ?: null,
            'consultation_fee'    => ($feeRaw !== null && $feeRaw !== '') ? (float) $feeRaw : null,
            'is_active'           => (int) $this->request->getPost('is_active') === 1 ? 1 : 0,
            'updated_at'          => date('Y-m-d H:i:s'),
        ];

        $this->db->table('doctors')->where('id', $id)->update($data);
        $this->audit->log('UPDATE', 'doctors', $id, 'Memperbarui data dokter: ' . $data['full_name'], $old, $data);

        return redirect()->to('/master/dokter')->with('success', 'Data dokter berhasil diperbarui.');
    }

    public function dokterScheduleStore(int $doctorId)
    {
        $now = date('Y-m-d H:i:s');
        $data = [
            'doctor_id'   => $doctorId,
            'day_of_week' => (int) $this->request->getPost('day_of_week'),
            'start_time'  => (string) $this->request->getPost('start_time'),
            'end_time'    => (string) $this->request->getPost('end_time'),
            'quota'       => max(1, (int) $this->request->getPost('quota')),
            'is_active'   => 1,
            'created_at'  => $now,
            'updated_at'  => $now,
        ];

        $this->db->table('doctor_schedules')->insert($data);
        $this->audit->log('CREATE', 'doctor_schedules', $this->db->insertID(), 'Menambah jadwal dokter ID ' . $doctorId, null, $data);

        return redirect()->to('/master/dokter')->with('success', 'Jadwal praktik dokter ditambahkan.');
    }

    public function dokterScheduleDelete(int $scheduleId)
    {
        $old = $this->db->table('doctor_schedules')->where('id', $scheduleId)->get()->getRowArray();
        if ($old) {
            $this->db->table('doctor_schedules')->where('id', $scheduleId)->delete();
            $this->audit->log('DELETE', 'doctor_schedules', $scheduleId, 'Menghapus jadwal dokter', $old, null);
        }
        return redirect()->to('/master/dokter')->with('success', 'Jadwal praktik dihapus.');
    }

    // =========================================================================
    // 4. TINDAKAN & LAYANAN
    // =========================================================================
    public function tindakan()
    {
        $branchId = $this->branchId();
        $services = $this->db->table('services s')
            ->select('s.*, pol.name as poly_name')
            ->join('polyclinics pol', 'pol.id = s.polyclinic_id', 'left')
            ->where('s.branch_id', $branchId)
            ->orderBy('s.category', 'ASC')
            ->orderBy('s.name', 'ASC')
            ->get()
            ->getResultArray();
        $polis = $this->db->table('polyclinics')->where('branch_id', $branchId)->where('is_active', 1)->get()->getResultArray();

        return view('master/tindakan', $this->sharedViewData([
            'pageTitle'    => 'Master Tindakan & Tarif Layanan',
            'pageSubtitle' => 'Daftar tindakan medis, kode ICD-9-CM, dan tarif Umum/BPJS',
            'services'     => $services,
            'polis'        => $polis,
        ]));
    }

    public function tindakanStore()
    {
        $now = date('Y-m-d H:i:s');
        $data = [
            'branch_id'     => $this->branchId(),
            'code'          => strtoupper(trim((string) $this->request->getPost('code'))),
            'name'          => trim((string) $this->request->getPost('name')),
            'category'      => (string) $this->request->getPost('category'),
            'polyclinic_id' => $this->request->getPost('polyclinic_id') ? (int) $this->request->getPost('polyclinic_id') : null,
            'icd9cm_code'   => trim((string) $this->request->getPost('icd9cm_code')) ?: null,
            'price'         => (float) $this->request->getPost('price'),
            'bpjs_covered'  => (int) $this->request->getPost('bpjs_covered') === 1 ? 1 : 0,
            'is_active'     => 1,
            'created_at'    => $now,
            'updated_at'    => $now,
        ];

        $this->db->table('services')->insert($data);
        $this->audit->log('CREATE', 'services', $this->db->insertID(), 'Menambah tindakan: ' . $data['name'], null, $data);

        return redirect()->to('/master/tindakan')->with('success', 'Tindakan ' . $data['name'] . ' berhasil ditambahkan.');
    }

    public function tindakanUpdate(int $id)
    {
        $old = $this->db->table('services')->where('id', $id)->get()->getRowArray();
        if (! $old) {
            return redirect()->back()->with('error', 'Tindakan tidak ditemukan.');
        }

        $data = [
            'code'          => strtoupper(trim((string) $this->request->getPost('code'))),
            'name'          => trim((string) $this->request->getPost('name')),
            'category'      => (string) $this->request->getPost('category'),
            'polyclinic_id' => $this->request->getPost('polyclinic_id') ? (int) $this->request->getPost('polyclinic_id') : null,
            'icd9cm_code'   => trim((string) $this->request->getPost('icd9cm_code')) ?: null,
            'price'         => (float) $this->request->getPost('price'),
            'bpjs_covered'  => (int) $this->request->getPost('bpjs_covered') === 1 ? 1 : 0,
            'is_active'     => (int) $this->request->getPost('is_active') === 1 ? 1 : 0,
            'updated_at'    => date('Y-m-d H:i:s'),
        ];

        $this->db->table('services')->where('id', $id)->update($data);
        $this->audit->log('UPDATE', 'services', $id, 'Mengubah tindakan: ' . $data['name'], $old, $data);

        return redirect()->to('/master/tindakan')->with('success', 'Data tindakan berhasil diperbarui.');
    }

    // =========================================================================
    // 5. MASTER PEMERIKSAAN LAB
    // =========================================================================
    public function lab()
    {
        $labs = $this->db->table('lab_tests')
            ->where('branch_id', $this->branchId())
            ->orderBy('category', 'ASC')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        return view('master/lab', $this->sharedViewData([
            'pageTitle'    => 'Master Pemeriksaan Laboratorium',
            'pageSubtitle' => 'Parameter lab, nilai rujukan, LOINC SATUSEHAT, dan tarif',
            'labs'         => $labs,
        ]));
    }

    public function labStore()
    {
        $now = date('Y-m-d H:i:s');
        $data = [
            'branch_id'       => $this->branchId(),
            'code'            => strtoupper(trim((string) $this->request->getPost('code'))),
            'name'            => trim((string) $this->request->getPost('name')),
            'category'        => trim((string) $this->request->getPost('category')),
            'unit'            => trim((string) $this->request->getPost('unit')) ?: null,
            'reference_range' => trim((string) $this->request->getPost('reference_range')) ?: null,
            'loinc_code'      => trim((string) $this->request->getPost('loinc_code')) ?: null,
            'price'           => (float) $this->request->getPost('price'),
            'bpjs_covered'    => (int) $this->request->getPost('bpjs_covered') === 1 ? 1 : 0,
            'is_active'       => 1,
            'created_at'      => $now,
            'updated_at'      => $now,
        ];

        $this->db->table('lab_tests')->insert($data);
        $this->audit->log('CREATE', 'lab_tests', $this->db->insertID(), 'Menambah pemeriksaan lab: ' . $data['name'], null, $data);

        return redirect()->to('/master/lab')->with('success', 'Pemeriksaan lab ' . $data['name'] . ' berhasil ditambahkan.');
    }

    public function labUpdate(int $id)
    {
        $old = $this->db->table('lab_tests')->where('id', $id)->get()->getRowArray();
        if (! $old) {
            return redirect()->back()->with('error', 'Data lab tidak ditemukan.');
        }

        $data = [
            'code'            => strtoupper(trim((string) $this->request->getPost('code'))),
            'name'            => trim((string) $this->request->getPost('name')),
            'category'        => trim((string) $this->request->getPost('category')),
            'unit'            => trim((string) $this->request->getPost('unit')) ?: null,
            'reference_range' => trim((string) $this->request->getPost('reference_range')) ?: null,
            'loinc_code'      => trim((string) $this->request->getPost('loinc_code')) ?: null,
            'price'           => (float) $this->request->getPost('price'),
            'bpjs_covered'    => (int) $this->request->getPost('bpjs_covered') === 1 ? 1 : 0,
            'is_active'       => (int) $this->request->getPost('is_active') === 1 ? 1 : 0,
            'updated_at'      => date('Y-m-d H:i:s'),
        ];

        $this->db->table('lab_tests')->where('id', $id)->update($data);
        $this->audit->log('UPDATE', 'lab_tests', $id, 'Mengubah pemeriksaan lab: ' . $data['name'], $old, $data);

        return redirect()->to('/master/lab')->with('success', 'Data pemeriksaan lab berhasil diperbarui.');
    }

    // =========================================================================
    // 6. MASTER & STOK OBAT (FEFO BATCHES)
    // =========================================================================
    public function obat()
    {
        $branchId = $this->branchId();
        $medicines = $this->db->table('medicines m')
            ->select('m.*, COALESCE(SUM(CASE WHEN mb.expired_date >= CURDATE() THEN mb.qty_remaining ELSE 0 END), 0) as total_stock, MIN(CASE WHEN mb.qty_remaining > 0 AND mb.expired_date >= CURDATE() THEN mb.expired_date ELSE NULL END) as nearest_exp')
            ->join('medicine_batches mb', 'mb.medicine_id = m.id', 'left')
            ->where('m.branch_id', $branchId)
            ->groupBy('m.id')
            ->orderBy('m.name', 'ASC')
            ->get()
            ->getResultArray();

        $batches = $this->db->table('medicine_batches mb')
            ->select('mb.*, m.code as medicine_code, m.name as medicine_name, m.unit')
            ->join('medicines m', 'm.id = mb.medicine_id')
            ->where('mb.branch_id', $branchId)
            ->where('mb.qty_remaining >', 0)
            ->orderBy('mb.expired_date', 'ASC')
            ->get()
            ->getResultArray();

        $batchesByMed = [];
        foreach ($batches as $b) {
            $mid = (int) $b['medicine_id'];
            $b['total_value'] = (int) $b['qty_remaining'] * (float) $b['buy_price'];
            $batchesByMed[$mid][] = $b;
        }

        return view('master/obat', $this->sharedViewData([
            'pageTitle'    => 'Master & Stok Obat (FEFO)',
            'pageSubtitle' => 'Manajemen katalog obat, kode KFA SATUSEHAT, dan rincian batch FEFO',
            'medicines'    => $medicines,
            'batches'      => $batches,
            'batchesByMed' => $batchesByMed,
        ]));
    }

    public function obatStore()
    {
        $now = date('Y-m-d H:i:s');
        $data = [
            'branch_id'    => $this->branchId(),
            'code'         => strtoupper(trim((string) $this->request->getPost('code'))),
            'name'         => trim((string) $this->request->getPost('name')),
            'generic_name' => trim((string) $this->request->getPost('generic_name')) ?: null,
            'category'     => trim((string) $this->request->getPost('category')),
            'unit'         => trim((string) $this->request->getPost('unit')),
            'kfa_code'     => trim((string) $this->request->getPost('kfa_code')) ?: null,
            'buy_price'    => (float) $this->request->getPost('buy_price'),
            'sell_price'   => (float) $this->request->getPost('sell_price'),
            'min_stock'    => max(1, (int) $this->request->getPost('min_stock')),
            'bpjs_covered' => (int) $this->request->getPost('bpjs_covered') === 1 ? 1 : 0,
            'is_active'    => 1,
            'created_at'   => $now,
            'updated_at'   => $now,
        ];

        $this->db->table('medicines')->insert($data);
        $id = (int) $this->db->insertID();
        $this->audit->log('CREATE', 'medicines', $id, 'Menambah obat: ' . $data['name'], null, $data);

        return redirect()->to('/master/obat')->with('success', 'Obat ' . $data['name'] . ' berhasil ditambahkan.');
    }

    public function obatUpdate(int $id)
    {
        $old = $this->db->table('medicines')->where('id', $id)->get()->getRowArray();
        if (! $old) {
            return redirect()->back()->with('error', 'Obat tidak ditemukan.');
        }

        $data = [
            'code'         => strtoupper(trim((string) $this->request->getPost('code'))),
            'name'         => trim((string) $this->request->getPost('name')),
            'generic_name' => trim((string) $this->request->getPost('generic_name')) ?: null,
            'category'     => trim((string) $this->request->getPost('category')),
            'unit'         => trim((string) $this->request->getPost('unit')),
            'kfa_code'     => trim((string) $this->request->getPost('kfa_code')) ?: null,
            'buy_price'    => (float) $this->request->getPost('buy_price'),
            'sell_price'   => (float) $this->request->getPost('sell_price'),
            'min_stock'    => max(1, (int) $this->request->getPost('min_stock')),
            'bpjs_covered' => (int) $this->request->getPost('bpjs_covered') === 1 ? 1 : 0,
            'is_active'    => (int) $this->request->getPost('is_active') === 1 ? 1 : 0,
            'updated_at'   => date('Y-m-d H:i:s'),
        ];

        $this->db->table('medicines')->where('id', $id)->update($data);
        $this->audit->log('UPDATE', 'medicines', $id, 'Mengubah obat: ' . $data['name'], $old, $data);

        return redirect()->to('/master/obat')->with('success', 'Data obat berhasil diperbarui.');
    }

    public function obatBatchStore()
    {
        $branchId = $this->branchId();
        $medicineId = (int) $this->request->getPost('medicine_id');
        $qty = max(1, (int) $this->request->getPost('qty_initial'));
        $now = date('Y-m-d H:i:s');

        $batch = [
            'branch_id'     => $branchId,
            'medicine_id'   => $medicineId,
            'batch_no'      => strtoupper(trim((string) $this->request->getPost('batch_no'))),
            'expired_date'  => (string) $this->request->getPost('expired_date'),
            'qty_initial'   => $qty,
            'qty_remaining' => $qty,
            'buy_price'     => (float) $this->request->getPost('buy_price'),
            'received_at'   => (string) ($this->request->getPost('received_at') ?: date('Y-m-d')),
            'supplier'      => trim((string) $this->request->getPost('supplier')) ?: null,
            'created_at'    => $now,
            'updated_at'    => $now,
        ];

        $this->db->transStart();
        $this->db->table('medicine_batches')->insert($batch);
        $batchId = (int) $this->db->insertID();

        $this->db->table('medicine_stock_movements')->insert([
            'branch_id'      => $branchId,
            'medicine_id'    => $medicineId,
            'batch_id'       => $batchId,
            'movement_type'  => 'in',
            'qty_change'     => $qty,
            'qty_after'      => $qty,
            'reference_type' => 'batch_receive',
            'reference_id'   => $batchId,
            'notes'          => 'Penerimaan stok batch ' . $batch['batch_no'],
            'created_by'     => (int) $this->session->get('user_id'),
            'created_at'     => $now,
        ]);
        $this->db->transComplete();

        $this->audit->log('CREATE', 'medicine_batches', $batchId, 'Menambah batch stok obat: ' . $batch['batch_no'] . ' (' . $qty . ')', null, $batch);

        return redirect()->to('/master/obat')->with('success', 'Batch stok obat berhasil ditambahkan.');
    }

    public function obatTemplate()
    {
        $format = strtolower((string) ($this->request->getGet('format') ?: 'xlsx'));

        $headers = [
            'kode_obat*',
            'nama_obat*',
            'nama_generik',
            'kategori',
            'satuan*',
            'kode_kfa',
            'harga_beli',
            'harga_jual',
            'stok_minimal',
            'bpjs_covered',
        ];

        $sampleRows = [
            ['OBT-EX01', 'Paracetamol 500 mg Tablet (Contoh)', 'Paracetamol', 'Tablet', 'Tablet', '93001001', 350, 800, 50, '1'],
            ['OBT-EX02', 'Amoxicillin 500 mg Kaplet (Contoh)', 'Amoxicillin', 'Kaplet', 'Kaplet', '93001002', 650, 1500, 40, '1'],
        ];

        if ($format === 'csv') {
            $fh = fopen('php://temp', 'r+');
            fwrite($fh, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel Windows compatibility
            fputcsv($fh, $headers);
            foreach ($sampleRows as $row) {
                fputcsv($fh, $row);
            }
            rewind($fh);
            $csvContent = stream_get_contents($fh);
            fclose($fh);

            return $this->response
                ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
                ->setHeader('Content-Disposition', 'attachment; filename="template_master_obat_klinik.csv"')
                ->setBody($csvContent);
        }

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template_Master_Obat');

        // Header row
        foreach ($headers as $colIdx => $hText) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx + 1);
            $sheet->setCellValue($colLetter . '1', $hText);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        $sheet->getStyle('A1:J1')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
            'fill'      => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F766E']],
            'alignment' => ['vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(26);
        $sheet->freezePane('A2');

        // Sample rows
        $rowNum = 2;
        foreach ($sampleRows as $sRow) {
            foreach ($sRow as $colIdx => $val) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx + 1);
                $sheet->setCellValueExplicit($colLetter . $rowNum, (string) $val, in_array($colIdx, [6, 7, 8], true)
                    ? \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC
                    : \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            }
            $rowNum++;
        }

        // Second sheet: Mapping Guide
        $guide = $spreadsheet->createSheet();
        $guide->setTitle('Panduan_Mapping');
        $guideHeaders = ['Nama Kolom Template', 'Wajib / Opsional', 'Contoh Nilai', 'Keterangan Mapping'];
        foreach ($guideHeaders as $i => $gh) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1);
            $guide->setCellValue($col . '1', $gh);
            $guide->getColumnDimension($col)->setAutoSize(true);
        }
        $guide->getStyle('A1:D1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F766E']],
        ]);

        $guideRows = [
            ['kode_obat*', 'Wajib', 'OBT-PCT500', 'Kode unik obat per cabang (otomatis diubah ke HURUF BESAR).'],
            ['nama_obat*', 'Wajib', 'Paracetamol 500 mg Tablet', 'Nama dagang/produk beserta kekuatan sediaan.'],
            ['nama_generik', 'Opsional', 'Paracetamol', 'Nama zat aktif / generik obat.'],
            ['kategori', 'Opsional', 'Tablet', 'Contoh: Tablet, Kaplet, Kapsul, Sirup, Salep, Injeksi, Alkes. Default: Tablet.'],
            ['satuan*', 'Wajib', 'Tablet', 'Satuan terkecil saat dispensing (Tablet, Kapsul, Botol, Tube, Ampul, Pcs).'],
            ['kode_kfa', 'Opsional', '93001001', 'Kode KFA SATUSEHAT (boleh dikosongkan jika belum ada).'],
            ['harga_beli', 'Opsional', '350', 'Angka saja tanpa Rp/titik, atau angka desimal. Default: 0.'],
            ['harga_jual', 'Opsional', '800', 'Harga jual satuan ke pasien. Default: 0.'],
            ['stok_minimal', 'Opsional', '50', 'Batas peringatan stok menipis di dashboard. Default: 10.'],
            ['bpjs_covered', 'Opsional', '1', 'Isi 1 / Ya jika ditanggung BPJS, atau 0 / Tidak jika Non-BPJS. Default: 1.'],
        ];
        $gRowNum = 2;
        foreach ($guideRows as $gr) {
            foreach ($gr as $ci => $gv) {
                $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($ci + 1);
                $guide->setCellValue($col . $gRowNum, $gv);
            }
            $gRowNum++;
        }

        $spreadsheet->setActiveSheetIndex(0);

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        $xlsxBinary = ob_get_clean();

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="template_master_obat_klinik.xlsx"')
            ->setBody($xlsxBinary);
    }

    public function obatImport()
    {
        $file = $this->request->getFile('import_file');
        if (! $file || ! $file->isValid()) {
            return redirect()->back()->with('error', 'File Excel/CSV tidak valid atau gagal diunggah.');
        }

        $ext = strtolower((string) $file->getClientExtension());
        if (! in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
            return redirect()->back()->with('error', 'Format file harus .xlsx, .xls, atau .csv.');
        }

        $duplicateMode = (string) ($this->request->getPost('duplicate_mode') ?: 'upsert');
        $skipExamples  = (int) $this->request->getPost('skip_examples') === 1;

        try {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file->getTempName());
            $rows        = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Gagal membaca file Excel/CSV: ' . $e->getMessage());
        }

        if (count($rows) < 2) {
            return redirect()->back()->with('error', 'File kosong atau hanya berisi baris header.');
        }

        // Map flexible column headers
        $rawHeaders = $rows[0];
        $aliasMap = [
            'kode_obat'    => 'code', 'kode' => 'code', 'code' => 'code',
            'nama_obat'    => 'name', 'nama' => 'name', 'name' => 'name',
            'nama_generik' => 'generic_name', 'generik' => 'generic_name', 'generic_name' => 'generic_name',
            'kategori'     => 'category', 'category' => 'category',
            'satuan'       => 'unit', 'unit' => 'unit',
            'kode_kfa'     => 'kfa_code', 'kfa' => 'kfa_code', 'kfa_code' => 'kfa_code',
            'harga_beli'   => 'buy_price', 'buy_price' => 'buy_price',
            'harga_jual'   => 'sell_price', 'sell_price' => 'sell_price',
            'stok_minimal' => 'min_stock', 'stok_min' => 'min_stock', 'min_stock' => 'min_stock',
            'bpjs_covered' => 'bpjs_covered', 'bpjs' => 'bpjs_covered',
        ];

        $colIndex = [];
        foreach ($rawHeaders as $idx => $hName) {
            $norm = strtolower(trim(str_replace(['*', ' '], ['', '_'], (string) $hName)));
            if (isset($aliasMap[$norm])) {
                $colIndex[$aliasMap[$norm]] = $idx;
            }
        }

        if (! isset($colIndex['code'], $colIndex['name'])) {
            return redirect()->back()->with('error', 'Kolom wajib kode_obat dan nama_obat tidak ditemukan di baris header.');
        }

        $parseMoney = static function (mixed $val): float {
            if (is_numeric($val)) {
                return max(0.0, (float) $val);
            }
            $str = preg_replace('/[^0-9.,-]/', '', (string) $val);
            if ($str === '' || $str === null) {
                return 0.0;
            }
            // Handle Indonesian thousands separator like 1.500 or 1.500,00
            if (str_contains($str, '.') && ! str_contains($str, ',') && preg_match('/\.\d{3}$/', $str)) {
                $str = str_replace('.', '', $str);
            } else {
                $str = str_replace(',', '', $str);
            }
            return max(0.0, (float) $str);
        };

        $branchId = $this->branchId();
        $now      = date('Y-m-d H:i:s');
        $inserted = 0;
        $updated  = 0;
        $skipped  = 0;
        $errors   = [];

        $this->db->transStart();
        for ($i = 1; $i < count($rows); $i++) {
            $r = $rows[$i];
            $code = strtoupper(trim((string) ($r[$colIndex['code']] ?? '')));
            $name = trim((string) ($r[$colIndex['name']] ?? ''));

            if ($code === '' && $name === '') {
                continue; // Blank row
            }
            if ($skipExamples && in_array($code, ['OBT-EX01', 'OBT-EX02'], true)) {
                $skipped++;
                continue;
            }
            if ($code === '' || $name === '') {
                $errors[] = 'Baris ' . ($i + 1) . ': kode_obat dan nama_obat wajib diisi.';
                $skipped++;
                continue;
            }

            $bpjsRaw = strtolower(trim((string) ($r[$colIndex['bpjs_covered'] ?? -1] ?? '1')));
            $bpjsVal = in_array($bpjsRaw, ['0', 'tidak', 'no', 'false', 'non', 'non-bpjs'], true) ? 0 : 1;

            $payload = [
                'branch_id'    => $branchId,
                'code'         => $code,
                'name'         => $name,
                'generic_name' => isset($colIndex['generic_name']) ? (trim((string) ($r[$colIndex['generic_name']] ?? '')) ?: null) : null,
                'category'     => isset($colIndex['category']) ? (trim((string) ($r[$colIndex['category']] ?? '')) ?: 'Tablet') : 'Tablet',
                'unit'         => isset($colIndex['unit']) ? (trim((string) ($r[$colIndex['unit']] ?? '')) ?: 'Tablet') : 'Tablet',
                'kfa_code'     => isset($colIndex['kfa_code']) ? (trim((string) ($r[$colIndex['kfa_code']] ?? '')) ?: null) : null,
                'buy_price'    => isset($colIndex['buy_price']) ? $parseMoney($r[$colIndex['buy_price']] ?? 0) : 0.0,
                'sell_price'   => isset($colIndex['sell_price']) ? $parseMoney($r[$colIndex['sell_price']] ?? 0) : 0.0,
                'min_stock'    => isset($colIndex['min_stock']) ? max(1, (int) ($r[$colIndex['min_stock']] ?? 10)) : 10,
                'bpjs_covered' => $bpjsVal,
                'is_active'    => 1,
                'updated_at'   => $now,
            ];

            $existing = $this->db->table('medicines')
                ->where('branch_id', $branchId)
                ->where('code', $code)
                ->get()
                ->getRowArray();

            if ($existing) {
                if ($duplicateMode === 'skip') {
                    $skipped++;
                    continue;
                }
                $this->db->table('medicines')->where('id', $existing['id'])->update($payload);
                $updated++;
            } else {
                $payload['created_at'] = $now;
                $this->db->table('medicines')->insert($payload);
                $inserted++;
            }
        }
        $this->db->transComplete();

        $summary = "Import selesai: {$inserted} obat baru ditambahkan, {$updated} diperbarui, {$skipped} dilewati.";
        $this->audit->log('IMPORT', 'medicines', $branchId, $summary, null, [
            'filename' => $file->getClientName(),
            'inserted' => $inserted,
            'updated'  => $updated,
            'skipped'  => $skipped,
        ]);

        if ($errors !== []) {
            $summary .= ' Catatan: ' . implode(' | ', array_slice($errors, 0, 3));
        }

        return redirect()->to('/master/obat')->with('success', $summary);
    }

    // =========================================================================
    // 7. CABANG & PENGATURAN KLINIK (termasuk toggle is_igd_enabled)
    // =========================================================================
    public function cabang()
    {
        $branches = $this->db->table('branches')->orderBy('is_main', 'DESC')->orderBy('id', 'ASC')->get()->getResultArray();
        $setting = $this->setting();

        return view('master/cabang', $this->sharedViewData([
            'pageTitle'    => 'Cabang & Pengaturan Klinik',
            'pageSubtitle' => 'Multi-cabang db_klinik serta toggle fitur IGD & integrasi SATUSEHAT',
            'allBranches'  => $branches,
            'setting'      => $setting,
        ]));
    }

    public function cabangStore()
    {
        $now = date('Y-m-d H:i:s');
        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));

        if ($this->db->table('branches')->where('code', $code)->countAllResults() > 0) {
            return redirect()->back()->with('error', 'Kode cabang ' . $code . ' sudah digunakan.');
        }

        $branchData = [
            'code'             => $code,
            'name'             => $name,
            'address'          => trim((string) $this->request->getPost('address')) ?: null,
            'city'             => trim((string) $this->request->getPost('city')) ?: null,
            'phone'            => trim((string) $this->request->getPost('phone')) ?: null,
            'email'            => trim((string) $this->request->getPost('email')) ?: null,
            'satusehat_org_id' => trim((string) $this->request->getPost('satusehat_org_id')) ?: null,
            'is_main'          => 0,
            'is_active'        => 1,
            'created_at'       => $now,
            'updated_at'       => $now,
        ];

        $this->db->transStart();
        $this->db->table('branches')->insert($branchData);
        $newBranchId = (int) $this->db->insertID();

        // Create default clinic_settings for new branch
        $this->db->table('clinic_settings')->insert([
            'branch_id'           => $newBranchId,
            'clinic_name'         => $name,
            'clinic_tagline'      => 'Cabang ' . $code . ' — RME Klinik Terpadu',
            'clinic_address'      => $branchData['address'],
            'clinic_phone'        => $branchData['phone'],
            'clinic_email'        => $branchData['email'],
            'is_igd_enabled'      => 0,
            'rm_prefix'           => 'RM',
            'rm_digits'           => 6,
            'queue_voice_enabled' => 1,
            'bpjs_bridging_mode'  => 'manual',
            'satusehat_enabled'   => 0,
            'updated_at'          => $now,
        ]);

        // Seed default Poli Umum for the new branch so it is immediately usable
        $this->db->table('polyclinics')->insert([
            'branch_id'        => $newBranchId,
            'code'             => 'UMUM',
            'name'             => 'Poli Umum',
            'specialist_type'  => 'umum',
            'queue_prefix'     => 'A',
            'consultation_fee' => 50000,
            'is_active'        => 1,
            'created_at'       => $now,
            'updated_at'       => $now,
        ]);
        $this->db->transComplete();

        $this->audit->log('CREATE', 'branches', $newBranchId, 'Menambah cabang baru: ' . $code . ' - ' . $name, null, $branchData);

        return redirect()->to('/master/cabang')->with('success', 'Cabang baru ' . $code . ' berhasil ditambahkan.');
    }

    public function cabangSettingsUpdate()
    {
        $branchId = $this->branchId();
        $old = $this->db->table('clinic_settings')->where('branch_id', $branchId)->get()->getRowArray();

        $data = [
            'clinic_name'         => trim((string) $this->request->getPost('clinic_name')),
            'clinic_tagline'      => trim((string) $this->request->getPost('clinic_tagline')) ?: null,
            'clinic_address'      => trim((string) $this->request->getPost('clinic_address')) ?: null,
            'clinic_phone'        => trim((string) $this->request->getPost('clinic_phone')) ?: null,
            'clinic_email'        => trim((string) $this->request->getPost('clinic_email')) ?: null,
            'clinic_npwp'         => trim((string) $this->request->getPost('clinic_npwp')) ?: null,
            'is_igd_enabled'      => (int) $this->request->getPost('is_igd_enabled') === 1 ? 1 : 0,
            'rm_prefix'           => strtoupper(trim((string) ($this->request->getPost('rm_prefix') ?: 'RM'))),
            'rm_digits'           => max(4, min(10, (int) ($this->request->getPost('rm_digits') ?: 6))),
            'queue_voice_enabled' => (int) $this->request->getPost('queue_voice_enabled') === 1 ? 1 : 0,
            'bpjs_bridging_mode'  => (string) ($this->request->getPost('bpjs_bridging_mode') ?: 'manual'),
            'satusehat_enabled'   => (int) $this->request->getPost('satusehat_enabled') === 1 ? 1 : 0,
            'updated_at'          => date('Y-m-d H:i:s'),
        ];

        if ($old) {
            $this->db->table('clinic_settings')->where('branch_id', $branchId)->update($data);
        } else {
            $data['branch_id'] = $branchId;
            $this->db->table('clinic_settings')->insert($data);
        }

        $this->audit->log('UPDATE', 'clinic_settings', $branchId, 'Memperbarui pengaturan klinik (IGD=' . $data['is_igd_enabled'] . ')', $old, $data);

        return redirect()->to('/master/cabang')->with('success', 'Pengaturan klinik cabang aktif berhasil disimpan.');
    }

    // =========================================================================
    // 8. USERS & RBAC
    // =========================================================================
    public function users()
    {
        $users = $this->db->table('users u')
            ->select('u.*, b.code as branch_code, b.name as branch_name')
            ->join('branches b', 'b.id = u.branch_id', 'left')
            ->orderBy('u.id', 'ASC')
            ->get()
            ->getResultArray();
        $branches = $this->db->table('branches')->where('is_active', 1)->get()->getResultArray();

        return view('master/users', $this->sharedViewData([
            'pageTitle'    => 'Manajemen User & RBAC',
            'pageSubtitle' => 'Kelola akun petugas klinik dan hak akses berbasis peran',
            'users'        => $users,
            'allBranches'  => $branches,
        ]));
    }

    public function usersStore()
    {
        $username = trim((string) $this->request->getPost('username'));
        $email    = trim((string) $this->request->getPost('email'));
        $password = (string) $this->request->getPost('password');

        if ($this->db->table('users')->where('username', $username)->orWhere('email', $email)->countAllResults() > 0) {
            return redirect()->back()->with('error', 'Username atau Email sudah terdaftar.');
        }

        $now = date('Y-m-d H:i:s');
        $data = [
            'branch_id'           => (int) ($this->request->getPost('branch_id') ?: $this->branchId()),
            'username'            => $username,
            'email'               => $email,
            'password_hash'       => password_hash($password ?: 'Klinik2026!', PASSWORD_BCRYPT),
            'full_name'           => trim((string) $this->request->getPost('full_name')),
            'role'                => (string) $this->request->getPost('role'),
            'phone'               => trim((string) $this->request->getPost('phone')) ?: null,
            'nip_sip'             => trim((string) $this->request->getPost('nip_sip')) ?: null,
            'ihs_practitioner_id' => trim((string) $this->request->getPost('ihs_practitioner_id')) ?: null,
            'is_active'           => 1,
            'created_at'          => $now,
            'updated_at'          => $now,
        ];

        $this->db->table('users')->insert($data);
        $id = (int) $this->db->insertID();
        unset($data['password_hash']);
        $this->audit->log('CREATE', 'users', $id, 'Menambah user: ' . $username . ' (' . $data['role'] . ')', null, $data);

        return redirect()->to('/master/users')->with('success', 'User ' . $data['full_name'] . ' berhasil ditambahkan.');
    }

    public function usersUpdate(int $id)
    {
        $old = $this->db->table('users')->where('id', $id)->get()->getRowArray();
        if (! $old) {
            return redirect()->back()->with('error', 'User tidak ditemukan.');
        }

        $data = [
            'branch_id'           => (int) ($this->request->getPost('branch_id') ?: $this->branchId()),
            'full_name'           => trim((string) $this->request->getPost('full_name')),
            'email'               => trim((string) $this->request->getPost('email')),
            'role'                => (string) $this->request->getPost('role'),
            'phone'               => trim((string) $this->request->getPost('phone')) ?: null,
            'nip_sip'             => trim((string) $this->request->getPost('nip_sip')) ?: null,
            'ihs_practitioner_id' => trim((string) $this->request->getPost('ihs_practitioner_id')) ?: null,
            'is_active'           => (int) $this->request->getPost('is_active') === 1 ? 1 : 0,
            'updated_at'          => date('Y-m-d H:i:s'),
        ];

        $newPass = (string) $this->request->getPost('password');
        if ($newPass !== '') {
            $data['password_hash'] = password_hash($newPass, PASSWORD_BCRYPT);
        }

        $this->db->table('users')->where('id', $id)->update($data);
        unset($old['password_hash'], $data['password_hash']);
        $this->audit->log('UPDATE', 'users', $id, 'Memperbarui user: ' . $old['username'], $old, $data);

        return redirect()->to('/master/users')->with('success', 'Data user berhasil diperbarui.');
    }
}
