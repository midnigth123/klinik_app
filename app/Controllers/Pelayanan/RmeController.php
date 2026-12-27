<?php

namespace App\Controllers\Pelayanan;

use App\Controllers\BaseController;

use App\Libraries\BillingService;

class RmeController extends BaseController
{
    private function isReadOnlyForVisit(array $visit): bool
    {
        if ($this->session->get('role') !== 'dokter') {
            return false;
        }
        $myDocs = $this->db->table('doctors')
            ->select('id')
            ->where('branch_id', $this->branchId())
            ->where('user_id', (int) $this->session->get('user_id'))
            ->where('is_active', 1)
            ->get()
            ->getResultArray();
        if ($myDocs === []) {
            return true;
        }
        $myIds = array_map(static fn ($r) => (int) $r['id'], $myDocs);
        return ! in_array((int) ($visit['doctor_id'] ?? 0), $myIds, true);
    }

    private function denyIfReadOnly(array $visit)
    {
        if ($this->isReadOnlyForVisit($visit)) {
            return $this->jsonError('Mode Baca-Saja: Anda hanya dapat melihat RME pasien milik dokter lain.', 403);
        }
        return null;
    }

    private function denyIfReadOnlyByVisitId(int $visitId)
    {
        $v = $this->db->table('visits')
            ->select('id, doctor_id')
            ->where('id', $visitId)
            ->where('branch_id', $this->branchId())
            ->get()
            ->getRowArray();
        if ($v && $this->isReadOnlyForVisit($v)) {
            return $this->jsonError('Mode Baca-Saja: Anda hanya dapat melihat RME pasien milik dokter lain.', 403);
        }
        return null;
    }

    public function index()
    {
        $branchId  = $this->branchId();
        $date      = (string) ($this->request->getGet('date') ?: date('Y-m-d'));
        $rawType   = (string) $this->request->getGet('type');
        $visitType = $rawType !== '' ? $rawType : 'rawat_jalan';
        $setting   = $this->setting();
        $isIgd     = (int) ($setting['is_igd_enabled'] ?? 1) === 1;

        if ($rawType === '' && ! can_menu('rme_rj') && can_menu('rme_igd') && $isIgd) {
            $visitType = 'igd';
        }
        if ($visitType === 'igd' && ! $isIgd) {
            $visitType = 'rawat_jalan';
        }
        if (! in_array($visitType, ['rawat_jalan', 'igd', 'all'], true)) {
            $visitType = 'rawat_jalan';
        }
        if ($visitType === 'igd' && ! can_menu('rme_igd')) {
            return redirect()->to('/dashboard')->with('error', 'Akses ditolak: peran Anda tidak memiliki hak akses RME IGD.');
        }
        if ($visitType === 'rawat_jalan' && ! can_menu('rme_rj')) {
            return redirect()->to('/dashboard')->with('error', 'Akses ditolak: peran Anda tidak memiliki hak akses RME Rawat Jalan.');
        }

        $builder = $this->db->table('visits v')
            ->select('v.*, p.no_rm, p.full_name as patient_name, p.gender, p.birth_date, p.has_allergy, pol.name as poly_name, pol.specialist_type, d.full_name as doctor_name, (SELECT status FROM rme_assessments a WHERE a.visit_id = v.id LIMIT 1) as assessment_status, (SELECT COUNT(*) FROM rme_cppt c WHERE c.visit_id = v.id) as cppt_count')
            ->join('patients p', 'p.id = v.patient_id')
            ->join('polyclinics pol', 'pol.id = v.polyclinic_id')
            ->join('doctors d', 'd.id = v.doctor_id')
            ->where('v.branch_id', $branchId)
            ->where('v.visit_date', $date)
            ->where('v.queue_status !=', 'batal');

        if ($visitType !== 'all') {
            $builder->where('v.visit_type', $visitType);
        } elseif (! $isIgd) {
            $builder->where('v.visit_type !=', 'igd');
        }

        if ($this->session->get('role') === 'dokter' && (string) $this->request->getGet('scope') !== 'all') {
            $loggedDoctor = $this->db->table('doctors')
                ->where('branch_id', $branchId)
                ->where('user_id', (int) $this->session->get('user_id'))
                ->where('is_active', 1)
                ->get()
                ->getRowArray();
            if ($loggedDoctor) {
                $builder->where('v.doctor_id', (int) $loggedDoctor['id']);
            }
        }

        if ($visitType === 'igd') {
            $builder->orderBy("FIELD(v.triage_level, 'merah', 'kuning', 'hijau', 'hitam')", '', false);
        }

        $visits = $builder
            ->orderBy("FIELD(v.queue_status, 'diperiksa', 'dipanggil', 'menunggu', 'selesai')", '', false)
            ->orderBy('v.id', 'ASC')
            ->get()
            ->getResultArray();

        return view('rme/index', $this->sharedViewData([
            'pageTitle'    => $visitType === 'igd' ? 'Pemeriksaan RME — IGD' : 'Pemeriksaan RME — Rawat Jalan',
            'pageSubtitle' => 'Pilih pasien untuk membuka Workspace RME (riwayat kunjungan RJ & IGD tetap terhubung per No. RM)',
            'visits'       => $visits,
            'filterDate'   => $date,
            'visitType'    => $visitType,
        ]));
    }

    public function visit(int $visitId)
    {
        $visit = $this->db->table('visits v')
            ->select('v.*, p.no_rm, p.nik, p.no_bpjs, p.ihs_patient_id, p.full_name as patient_name, p.birth_date, p.gender, p.blood_type, p.phone, p.address, p.has_allergy, p.allergy_notes, pol.name as poly_name, pol.specialist_type, pol.code as poly_code, d.full_name as doctor_name, d.specialization')
            ->join('patients p', 'p.id = v.patient_id')
            ->join('polyclinics pol', 'pol.id = v.polyclinic_id')
            ->join('doctors d', 'd.id = v.doctor_id')
            ->where('v.id', $visitId)
            ->where('v.branch_id', $this->branchId())
            ->get()
            ->getRowArray();

        if (! $visit) {
            return redirect()->to('/rme')->with('error', 'Data kunjungan tidak ditemukan.');
        }

        $neededPerm = ($visit['visit_type'] ?? 'rawat_jalan') === 'igd' ? 'rme_igd' : 'rme_rj';
        if (! can_menu($neededPerm)) {
            return redirect()->to('/dashboard')->with('error', 'Akses ditolak: peran Anda tidak memiliki hak akses RME untuk jenis layanan ini.');
        }

        $isReadOnly = $this->isReadOnlyForVisit($visit);

        // Auto transition status from menunggu/dipanggil to diperiksa when clinical staff opens RME (not in read-only mode)
        if (! $isReadOnly && in_array($visit['queue_status'], ['menunggu', 'dipanggil'], true)) {
            $now = date('Y-m-d H:i:s');
            $this->db->table('visits')->where('id', $visitId)->update([
                'queue_status' => 'diperiksa',
                'started_at'   => $visit['started_at'] ?: $now,
                'updated_at'   => $now,
            ]);
            $visit['queue_status'] = 'diperiksa';
            $this->audit->log('START_EXAM', 'visits', $visitId, 'Memulai pemeriksaan RME untuk ' . $visit['no_registrasi']);
        }

        $this->audit->log('VIEW_RME', 'visits', $visitId, 'Membuka Workspace RME pasien ' . $visit['no_registrasi']);

        $assessment = $this->db->table('rme_assessments')->where('visit_id', $visitId)->get()->getRowArray();
        $assessmentAddendums = [];
        if ($assessment) {
            $assessmentAddendums = $this->db->table('rme_addendums')
                ->where('target_table', 'rme_assessments')
                ->where('target_id', $assessment['id'])
                ->orderBy('created_at', 'ASC')
                ->get()
                ->getResultArray();
        }

        $cpptList = $this->db->table('rme_cppt')
            ->where('visit_id', $visitId)
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $cpptAddendums = [];
        foreach ($cpptList as $c) {
            $cpptAddendums[(int) $c['id']] = $this->db->table('rme_addendums')
                ->where('target_table', 'rme_cppt')
                ->where('target_id', $c['id'])
                ->orderBy('created_at', 'ASC')
                ->get()
                ->getResultArray();
        }

        // Prescriptions for this visit
        $prescriptions = $this->db->table('prescriptions')
            ->where('visit_id', $visitId)
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();
        foreach ($prescriptions as &$rx) {
            $rx['items'] = $this->db->table('prescription_items')
                ->where('prescription_id', $rx['id'])
                ->get()
                ->getResultArray();
        }
        unset($rx);

        // Lab Orders for this visit
        $labOrders = $this->db->table('lab_orders')
            ->where('visit_id', $visitId)
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();
        foreach ($labOrders as &$lo) {
            $lo['items'] = $this->db->table('lab_order_items')
                ->where('lab_order_id', $lo['id'])
                ->get()
                ->getResultArray();
        }
        unset($lo);

        // Patient Visit History (excluding current visit) - includes full Assessment (RJ & IGD connected)
        $historyVisits = $this->db->table('visits v')
            ->select('v.*, pol.name as poly_name, d.full_name as doctor_name,
                a.id as assessment_id, a.chief_complaint as assess_complaint,
                a.history_present_illness, a.history_past_illness, a.family_history,
                a.allergy_history, a.medication_history,
                a.bp_systolic, a.bp_diastolic, a.heart_rate, a.temperature,
                a.respiratory_rate, a.spo2, a.weight_kg, a.height_cm, a.bmi,
                a.physical_exam, a.specialist_type as assess_specialist_type,
                a.specialist_data_json, a.status as assess_status')
            ->join('polyclinics pol', 'pol.id = v.polyclinic_id')
            ->join('doctors d', 'd.id = v.doctor_id')
            ->join('rme_assessments a', 'a.visit_id = v.id', 'left')
            ->where('v.patient_id', $visit['patient_id'])
            ->where('v.id !=', $visitId)
            ->orderBy('v.visit_datetime', 'DESC')
            ->limit(15)
            ->get()
            ->getResultArray();

        $previousAssessments = [];
        foreach ($historyVisits as &$hv) {
            if (! empty($hv['assessment_id'])) {
                $previousAssessments[] = $hv;
            }
            $hv['cppts'] = $this->db->table('rme_cppt')->where('visit_id', $hv['id'])->get()->getResultArray();
            $hv['labs']  = $this->db->table('lab_order_items loi')
                ->select('loi.*')
                ->join('lab_orders lo', 'lo.id = loi.lab_order_id')
                ->where('lo.visit_id', $hv['id'])
                ->get()
                ->getResultArray();
        }
        unset($hv);

        // Master catalogs for RME tabs
        $branchId = (int) $visit['branch_id'];
        $services = $this->db->table('services')
            ->where('branch_id', $branchId)
            ->where('is_active', 1)
            ->where('category !=', 'administrasi')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        $medicines = $this->db->table('medicines m')
            ->select('m.*, COALESCE(SUM(CASE WHEN mb.expired_date >= CURDATE() THEN mb.qty_remaining ELSE 0 END), 0) as available_stock')
            ->join('medicine_batches mb', 'mb.medicine_id = m.id', 'left')
            ->where('m.branch_id', $branchId)
            ->where('m.is_active', 1)
            ->groupBy('m.id')
            ->orderBy('m.name', 'ASC')
            ->get()
            ->getResultArray();

        $labTests = $this->db->table('lab_tests')
            ->where('branch_id', $branchId)
            ->where('is_active', 1)
            ->orderBy('category', 'ASC')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        $letters = $this->db->table('clinic_letters cl')
            ->select('cl.*, d.full_name as doctor_name')
            ->join('doctors d', 'd.id = cl.doctor_id', 'left')
            ->where('cl.visit_id', $visitId)
            ->where('cl.branch_id', $branchId)
            ->orderBy('cl.id', 'DESC')
            ->get()
            ->getResultArray();

        return view('rme/workspace', $this->sharedViewData([
            'pageTitle'           => 'RME Pasien — ' . $visit['patient_name'],
            'pageSubtitle'        => $visit['no_registrasi'] . ' • ' . $visit['poly_name'],
            'visit'               => $visit,
            'assessment'          => $assessment,
            'assessmentAddendums' => $assessmentAddendums,
            'cpptList'            => $cpptList,
            'cpptAddendums'       => $cpptAddendums,
            'prescriptions'       => $prescriptions,
            'labOrders'           => $labOrders,
            'historyVisits'       => $historyVisits,
            'previousAssessments' => $previousAssessments,
            'services'            => $services,
            'medicines'           => $medicines,
            'labTests'            => $labTests,
            'letters'             => $letters,
            'mediaList'           => $this->getPatientMedia((int) $visit['patient_id']),
            'isReadOnly'          => $isReadOnly,
        ]));
    }

    public function searchIcd10()
    {
        $q = trim((string) $this->request->getGet('q'));
        $builder = $this->db->table('icd10_codes')->where('is_active', 1);
        if ($q !== '') {
            $builder->groupStart()
                ->like('code', $q)
                ->orLike('name_id', $q)
                ->orLike('name_en', $q)
            ->groupEnd();
        }
        $rows = $builder->orderBy('code', 'ASC')->limit(25)->get()->getResultArray();
        $results = [];
        foreach ($rows as $r) {
            $results[] = [
                'id'      => $r['code'],
                'text'    => $r['code'] . ' — ' . $r['name_id'],
                'name_id' => $r['name_id'],
            ];
        }
        return $this->response->setJSON(['results' => $results]);
    }

    public function searchIcd9()
    {
        $q = trim((string) $this->request->getGet('q'));
        $builder = $this->db->table('icd9cm_codes')->where('is_active', 1);
        if ($q !== '') {
            $builder->groupStart()
                ->like('code', $q)
                ->orLike('name_id', $q)
                ->orLike('name_en', $q)
            ->groupEnd();
        }
        $rows = $builder->orderBy('code', 'ASC')->limit(25)->get()->getResultArray();
        $results = [];
        foreach ($rows as $r) {
            $results[] = [
                'id'      => $r['code'],
                'text'    => $r['code'] . ' — ' . $r['name_id'],
                'name_id' => $r['name_id'],
            ];
        }
        return $this->response->setJSON(['results' => $results]);
    }

    public function saveAssessment(int $visitId)
    {
        $visit = $this->db->table('visits v')
            ->select('v.*, pol.specialist_type')
            ->join('polyclinics pol', 'pol.id = v.polyclinic_id')
            ->where('v.id', $visitId)
            ->where('v.branch_id', $this->branchId())
            ->get()
            ->getRowArray();

        if (! $visit) {
            return $this->jsonError('Kunjungan tidak ditemukan.', 404);
        }
        if ($resp = $this->denyIfReadOnly($visit)) {
            return $resp;
        }

        $existing = $this->db->table('rme_assessments')->where('visit_id', $visitId)->get()->getRowArray();
        if ($existing && $existing['status'] === 'final') {
            return $this->jsonError('Assessment sudah berstatus FINAL dan terkunci. Gunakan fitur Addendum untuk revisi terlog.', 403);
        }

        $actionMode = (string) $this->request->getPost('action_mode');
        $status     = $actionMode === 'final' ? 'final' : 'draft';
        $now        = date('Y-m-d H:i:s');
        $userId     = (int) $this->session->get('user_id');

        $weight = $this->request->getPost('weight_kg') !== '' ? (float) $this->request->getPost('weight_kg') : null;
        $height = $this->request->getPost('height_cm') !== '' ? (float) $this->request->getPost('height_cm') : null;
        $bmi    = null;
        if ($weight && $height && $height > 0) {
            $hMeter = $height / 100;
            $bmi    = round($weight / ($hMeter * $hMeter), 2);
        }

        $specialistData = $this->request->getPost('specialist');
        if (! is_array($specialistData)) {
            $specialistData = [];
        }

        // Preserve & manage USG / clinical attachments stored in specialist_data_json
        $existingSpecData = $existing ? (json_decode((string) $existing['specialist_data_json'], true) ?: []) : [];
        $existingFiles    = is_array($existingSpecData['obg_usg_files'] ?? null) ? $existingSpecData['obg_usg_files'] : [];
        $keepPresent      = $this->request->getPost('keep_usg_files_present') === '1';
        $keepIds          = $this->request->getPost('keep_usg_files');
        if (! is_array($keepIds)) {
            $keepIds = [];
        }

        $uploadDir = WRITEPATH . 'uploads/rme/' . $visitId . '/';
        $keptFiles = [];
        foreach ($existingFiles as $ef) {
            $efId = (string) ($ef['id'] ?? '');
            if (! $keepPresent || in_array($efId, $keepIds, true)) {
                $keptFiles[] = $ef;
            } else {
                $oldPath = $uploadDir . basename((string) ($ef['stored_name'] ?? ''));
                if ($oldPath !== $uploadDir && is_file($oldPath)) {
                    @unlink($oldPath);
                }
            }
        }

        $uploadedFiles = $this->request->getFileMultiple('usg_files');
        if (is_array($uploadedFiles)) {
            $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
            $mimeMap    = [
                'jpg'  => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png'  => 'image/png',
                'webp' => 'image/webp',
                'pdf'  => 'application/pdf',
            ];

            foreach ($uploadedFiles as $file) {
                if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                if (! $file->isValid() || $file->hasMoved()) {
                    return $this->jsonError('Salah satu file lampiran USG tidak valid atau gagal diunggah.', 422);
                }
                $ext = strtolower($file->getExtension() ?: $file->guessExtension());
                if (! in_array($ext, $allowedExt, true)) {
                    return $this->jsonError('Format file lampiran harus JPG, PNG, WEBP, atau PDF.', 422);
                }
                if ($file->getSize() > 5 * 1024 * 1024) {
                    return $this->jsonError('Ukuran file lampiran maksimal 5 MB per file.', 422);
                }
                if (! is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $storedName = $file->getRandomName();
                $file->move($uploadDir, $storedName);
                $keptFiles[] = [
                    'id'            => bin2hex(random_bytes(8)),
                    'original_name' => $file->getClientName(),
                    'stored_name'   => $storedName,
                    'ext'           => $ext,
                    'mime'          => $mimeMap[$ext] ?? 'application/octet-stream',
                    'size'          => $file->getSize(),
                    'uploaded_at'   => $now,
                ];
            }
        }

        if ($keptFiles !== []) {
            $specialistData['obg_usg_files'] = $keptFiles;
        }

        $allergyRaw     = trim((string) $this->request->getPost('allergy_history'));
        $allergyHistory = in_array(strtolower($allergyRaw), ['', '-', 'tidak ada', 'tidak ada alergi', 'none', 'null'], true)
            ? ''
            : $allergyRaw;

        $data = [
            'visit_id'                => $visitId,
            'branch_id'               => (int) $visit['branch_id'],
            'patient_id'              => (int) $visit['patient_id'],
            'assessed_by'             => $userId,
            'assessed_role'           => (string) $this->session->get('role'),
            'chief_complaint'         => trim((string) $this->request->getPost('chief_complaint')) ?: null,
            'history_present_illness' => trim((string) $this->request->getPost('history_present_illness')) ?: null,
            'history_past_illness'    => trim((string) $this->request->getPost('history_past_illness')) ?: null,
            'family_history'          => trim((string) $this->request->getPost('family_history')) ?: null,
            'allergy_history'         => $allergyHistory ?: null,
            'medication_history'      => trim((string) $this->request->getPost('medication_history')) ?: null,
            'bp_systolic'             => $this->request->getPost('bp_systolic') !== '' ? (int) $this->request->getPost('bp_systolic') : null,
            'bp_diastolic'            => $this->request->getPost('bp_diastolic') !== '' ? (int) $this->request->getPost('bp_diastolic') : null,
            'heart_rate'              => $this->request->getPost('heart_rate') !== '' ? (int) $this->request->getPost('heart_rate') : null,
            'temperature'             => $this->request->getPost('temperature') !== '' ? (float) $this->request->getPost('temperature') : null,
            'respiratory_rate'        => $this->request->getPost('respiratory_rate') !== '' ? (int) $this->request->getPost('respiratory_rate') : null,
            'spo2'                    => $this->request->getPost('spo2') !== '' ? (int) $this->request->getPost('spo2') : null,
            'weight_kg'               => $weight,
            'height_cm'               => $height,
            'bmi'                     => $bmi,
            'gcs'                     => trim((string) $this->request->getPost('gcs')) ?: null,
            'pain_scale'              => $this->request->getPost('pain_scale') !== '' ? (int) $this->request->getPost('pain_scale') : null,
            'physical_exam'           => trim((string) $this->request->getPost('physical_exam')) ?: null,
            'specialist_type'         => $visit['specialist_type'],
            'specialist_data_json'    => json_encode($specialistData, JSON_UNESCAPED_UNICODE),
            'status'                  => $status,
            'finalized_at'            => $status === 'final' ? $now : null,
            'finalized_by'            => $status === 'final' ? $userId : null,
            'updated_at'              => $now,
        ];

        // Sync allergy notes back to patient master if newly documented
        if ($allergyHistory !== '') {
            $this->db->table('patients')->where('id', $visit['patient_id'])->update([
                'has_allergy'   => 1,
                'allergy_notes' => $allergyHistory,
                'updated_at'    => $now,
            ]);
        }

        if ($existing) {
            $this->db->table('rme_assessments')->where('id', $existing['id'])->update($data);
            $recordId = (int) $existing['id'];
            $this->audit->log($status === 'final' ? 'FINALIZE' : 'UPDATE', 'rme_assessments', $recordId, 'Simpan Assessment (' . $status . ') kunjungan ' . $visit['no_registrasi'], $existing, $data);
        } else {
            $data['created_at'] = $now;
            $this->db->table('rme_assessments')->insert($data);
            $recordId = (int) $this->db->insertID();
            $this->audit->log($status === 'final' ? 'FINALIZE' : 'CREATE', 'rme_assessments', $recordId, 'Buat Assessment (' . $status . ') kunjungan ' . $visit['no_registrasi'], null, $data);
        }

        return $this->jsonSuccess(
            $status === 'final' ? 'Assessment difinalisasi & dikunci permanen.' : 'Draft Assessment berhasil disimpan.',
            ['id' => $recordId, 'status' => $status, 'bmi' => $bmi]
        );
    }

    public function saveCppt(int $visitId)
    {
        $visit = $this->db->table('visits')
            ->where('id', $visitId)
            ->where('branch_id', $this->branchId())
            ->get()
            ->getRowArray();
        if (! $visit) {
            return $this->jsonError('Kunjungan tidak ditemukan.', 404);
        }
        if ($resp = $this->denyIfReadOnly($visit)) {
            return $resp;
        }

        $cpptId = (int) $this->request->getPost('cppt_id');
        $existing = null;
        if ($cpptId > 0) {
            $existing = $this->db->table('rme_cppt')->where('id', $cpptId)->where('visit_id', $visitId)->get()->getRowArray();
            if (! $existing) {
                return $this->jsonError('Catatan CPPT tidak ditemukan.', 404);
            }
            if ($existing['status'] === 'final') {
                return $this->jsonError('CPPT ini berstatus FINAL dan tidak boleh diedit. Gunakan Addendum untuk revisi terlog.', 403);
            }
        }

        $actionMode = (string) $this->request->getPost('action_mode');
        $status     = $actionMode === 'final' ? 'final' : 'draft';
        $now        = date('Y-m-d H:i:s');
        $userId     = (int) $this->session->get('user_id');

        // Parse diagnoses array
        $diagCodes = (array) $this->request->getPost('diag_code');
        $diagNames = (array) $this->request->getPost('diag_name');
        $diagTypes = (array) $this->request->getPost('diag_type');
        $diagnoses = [];
        foreach ($diagCodes as $idx => $code) {
            $code = trim((string) $code);
            if ($code === '') {
                continue;
            }
            $diagnoses[] = [
                'icd10_code' => $code,
                'icd10_name' => trim((string) ($diagNames[$idx] ?? '')),
                'type'       => ($diagTypes[$idx] ?? 'primer') === 'sekunder' ? 'sekunder' : 'primer',
            ];
        }

        // Parse procedures array (Tindakan + ICD-9-CM)
        $procServiceIds = (array) $this->request->getPost('proc_service_id');
        $procIcd9s      = (array) $this->request->getPost('proc_icd9');
        $procQtys       = (array) $this->request->getPost('proc_qty');
        $procedures     = [];
        foreach ($procServiceIds as $idx => $sid) {
            $sid = (int) $sid;
            if ($sid <= 0) {
                continue;
            }
            $srv = $this->db->table('services')->where('id', $sid)->get()->getRowArray();
            if (! $srv) {
                continue;
            }
            $qty = max(1, (int) ($procQtys[$idx] ?? 1));
            $icd9 = trim((string) ($procIcd9s[$idx] ?? '')) ?: ($srv['icd9cm_code'] ?? '');
            $procedures[] = [
                'service_id'   => $sid,
                'service_code' => $srv['code'],
                'service_name' => $srv['name'],
                'icd9_code'    => $icd9,
                'qty'          => $qty,
                'unit_price'   => (float) $srv['price'],
                'bpjs_covered' => (int) $srv['bpjs_covered'],
            ];
        }

        $data = [
            'visit_id'         => $visitId,
            'branch_id'        => (int) $visit['branch_id'],
            'patient_id'       => (int) $visit['patient_id'],
            'created_by'       => $userId,
            'ppa_role'         => (string) $this->session->get('role'),
            'ppa_name'         => (string) $this->session->get('full_name'),
            'subjective'       => trim((string) $this->request->getPost('subjective')),
            'objective'        => trim((string) $this->request->getPost('objective')),
            'assessment_text'  => trim((string) $this->request->getPost('assessment_text')),
            'plan_text'        => trim((string) $this->request->getPost('plan_text')),
            'instruction_text' => trim((string) $this->request->getPost('instruction_text')) ?: null,
            'diagnoses_json'   => json_encode($diagnoses, JSON_UNESCAPED_UNICODE),
            'procedures_json'  => json_encode($procedures, JSON_UNESCAPED_UNICODE),
            'status'           => $status,
            'finalized_at'     => $status === 'final' ? $now : null,
            'finalized_by'     => $status === 'final' ? $userId : null,
            'updated_at'       => $now,
        ];

        $this->db->transStart();
        if ($existing) {
            $this->db->table('rme_cppt')->where('id', $existing['id'])->update($data);
            $recordId = (int) $existing['id'];
            $this->audit->log($status === 'final' ? 'FINALIZE' : 'UPDATE', 'rme_cppt', $recordId, 'Simpan CPPT (' . $status . ') kunjungan ' . $visit['no_registrasi'], $existing, $data);
        } else {
            $data['created_at'] = $now;
            $this->db->table('rme_cppt')->insert($data);
            $recordId = (int) $this->db->insertID();
            $this->audit->log($status === 'final' ? 'FINALIZE' : 'CREATE', 'rme_cppt', $recordId, 'Buat CPPT (' . $status . ') kunjungan ' . $visit['no_registrasi'], null, $data);
        }

        // Sync procedures from this CPPT to invoice_items (protected if invoice already settled)
        $billingItems = [];
        foreach ($procedures as $pr) {
            $label = $pr['service_name'] . ($pr['icd9_code'] !== '' ? ' [ICD-9: ' . $pr['icd9_code'] . ']' : '');
            $billingItems[] = [
                'item_code'    => $pr['service_code'],
                'item_name'    => $label,
                'qty'          => $pr['qty'],
                'unit_price'   => $pr['unit_price'],
                'bpjs_covered' => $pr['bpjs_covered'],
            ];
        }
        $billing = new BillingService();
        if ($billing->isInvoiceSettled($visitId)) {
            $hasExistingProc = $existing && ! empty(json_decode((string) $existing['procedures_json'], true));
            if ($billingItems !== [] || $hasExistingProc) {
                $this->db->transRollback();
                return $this->jsonError('Tagihan kunjungan ini sudah berstatus LUNAS / KLAIM BPJS. Lakukan Void Pembayaran di Kasir terlebih dahulu jika ada perubahan tindakan.', 403);
            }
        } else {
            $billing->syncSourceItems($visitId, 'tindakan', 'rme_cppt', $recordId, $billingItems);
        }

        $this->db->transComplete();

        return $this->jsonSuccess(
            $status === 'final' ? 'CPPT difinalisasi, dikunci, dan tindakan disinkronkan ke tagihan.' : 'Draft CPPT disimpan & tindakan disinkronkan ke tagihan.',
            ['id' => $recordId, 'status' => $status]
        );
    }

    public function deleteCppt(int $cpptId)
    {
        $cppt = $this->db->table('rme_cppt')
            ->where('id', $cpptId)
            ->where('branch_id', $this->branchId())
            ->get()
            ->getRowArray();
        if (! $cppt) {
            return $this->jsonError('CPPT tidak ditemukan.', 404);
        }
        if ($resp = $this->denyIfReadOnlyByVisitId((int) $cppt['visit_id'])) {
            return $resp;
        }
        if ($cppt['status'] === 'final') {
            return $this->jsonError('CPPT berstatus FINAL tidak boleh dihapus! Gunakan Addendum untuk revisi.', 403);
        }
        $billing = new BillingService();
        if ($billing->isInvoiceSettled((int) $cppt['visit_id'])) {
            $hasProc = ! empty(json_decode((string) $cppt['procedures_json'], true));
            if ($hasProc) {
                return $this->jsonError('Tagihan kunjungan ini sudah LUNAS / KLAIM BPJS. Void pembayaran di Kasir terlebih dahulu untuk menghapus tindakan CPPT.', 403);
            }
        }

        $this->db->transStart();
        if (! $billing->isInvoiceSettled((int) $cppt['visit_id'])) {
            $billing->syncSourceItems((int) $cppt['visit_id'], 'tindakan', 'rme_cppt', $cpptId, []);
        }
        $this->db->table('rme_cppt')->where('id', $cpptId)->delete();
        $this->db->transComplete();

        $this->audit->log('DELETE', 'rme_cppt', $cpptId, 'Menghapus draft CPPT', $cppt, null);

        return $this->jsonSuccess('Draft CPPT berhasil dihapus.');
    }

    public function addAddendum(int $visitId)
    {
        if ($resp = $this->denyIfReadOnlyByVisitId($visitId)) {
            return $resp;
        }
        $targetTable = (string) $this->request->getPost('target_table');
        $targetId    = (int) $this->request->getPost('target_id');
        $reason      = trim((string) $this->request->getPost('reason'));
        $note        = trim((string) $this->request->getPost('addendum_note'));

        if (! in_array($targetTable, ['rme_assessments', 'rme_cppt'], true) || $targetId <= 0 || $reason === '' || $note === '') {
            return $this->jsonError('Alasan revisi dan catatan addendum wajib diisi.');
        }

        $target = $this->db->table($targetTable)
            ->where('id', $targetId)
            ->where('visit_id', $visitId)
            ->where('branch_id', $this->branchId())
            ->get()
            ->getRowArray();
        if (! $target || $target['status'] !== 'final') {
            return $this->jsonError('Addendum hanya dapat dibuat untuk catatan klinis yang sudah berstatus FINAL.');
        }

        $now = date('Y-m-d H:i:s');
        $addendumData = [
            'branch_id'     => (int) $target['branch_id'],
            'visit_id'      => $visitId,
            'target_table'  => $targetTable,
            'target_id'     => $targetId,
            'author_id'     => (int) $this->session->get('user_id'),
            'author_name'   => (string) $this->session->get('full_name'),
            'author_role'   => (string) $this->session->get('role'),
            'reason'        => $reason,
            'addendum_note' => $note,
            'created_at'    => $now,
        ];

        $this->db->table('rme_addendums')->insert($addendumData);
        $addendumId = (int) $this->db->insertID();

        $this->audit->log('ADDENDUM', $targetTable, $targetId, 'Menambahkan addendum revisi terlog: ' . $reason, null, $addendumData);

        return $this->jsonSuccess('Addendum berhasil ditambahkan dan tercatat dalam log audit.', ['id' => $addendumId]);
    }

    public function savePrescription(int $visitId)
    {
        $visit = $this->db->table('visits v')
            ->select('v.*, p.has_allergy, p.allergy_notes, b.code as branch_code')
            ->join('patients p', 'p.id = v.patient_id')
            ->join('branches b', 'b.id = v.branch_id')
            ->where('v.id', $visitId)
            ->where('v.branch_id', $this->branchId())
            ->get()
            ->getRowArray();

        if (! $visit) {
            return $this->jsonError('Kunjungan tidak ditemukan.', 404);
        }
        if ($resp = $this->denyIfReadOnly($visit)) {
            return $resp;
        }

        $itemsInput = $this->request->getPost('items');
        if (! is_array($itemsInput) || $itemsInput === []) {
            return $this->jsonError('Minimal 1 item obat atau racikan harus ditambahkan ke E-Resep.');
        }

        $allergyAck = (int) $this->request->getPost('allergy_warning_ack') === 1;
        if ((int) $visit['has_allergy'] === 1 && ! $allergyAck) {
            return $this->jsonError('Pasien memiliki riwayat alergi (' . ($visit['allergy_notes'] ?: 'Ya') . '). Centang konfirmasi keamanan alergi terlebih dahulu.');
        }

        $now = date('Y-m-d H:i:s');
        $prefix = 'RSP-' . ($visit['branch_code'] ?? 'PUSAT') . '-' . date('Ymd') . '-';
        $last = $this->db->table('prescriptions')->like('prescription_no', $prefix, 'after')->orderBy('id', 'DESC')->get()->getRowArray();
        $seq = 1;
        if ($last) {
            $parts = explode('-', $last['prescription_no']);
            $seq = ((int) end($parts)) + 1;
        }
        $rxNo = $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);

        $this->db->transStart();
        $rxData = [
            'branch_id'           => (int) $visit['branch_id'],
            'visit_id'            => $visitId,
            'patient_id'          => (int) $visit['patient_id'],
            'doctor_id'           => (int) $visit['doctor_id'],
            'prescription_no'     => $rxNo,
            'status'              => 'menunggu_verifikasi',
            'allergy_warning_ack' => $allergyAck ? 1 : 0,
            'notes'               => trim((string) $this->request->getPost('notes')) ?: null,
            'created_at'          => $now,
            'updated_at'          => $now,
        ];
        $this->db->table('prescriptions')->insert($rxData);
        $rxId = (int) $this->db->insertID();

        $rxItems = [];
        foreach ($itemsInput as $it) {
            $isRacikan = (int) ($it['is_racikan'] ?? 0) === 1;
            $qty       = max(1, (int) ($it['qty'] ?? 1));
            $signa     = trim((string) ($it['signa'] ?? '3x1 sesudah makan'));
            $instr     = trim((string) ($it['instruction'] ?? ''));

            if (! $isRacikan) {
                $medId = (int) ($it['medicine_id'] ?? 0);
                $med   = $this->db->table('medicines')->where('id', $medId)->get()->getRowArray();
                if (! $med) {
                    continue;
                }
                $unitPrice = (float) $med['sell_price'];
                $rxItems[] = [
                    'prescription_id'      => $rxId,
                    'medicine_id'          => $medId,
                    'is_racikan'           => 0,
                    'racikan_name'         => null,
                    'racikan_details_json' => null,
                    'item_name'            => $med['name'],
                    'qty_requested'        => $qty,
                    'qty_dispensed'        => $qty,
                    'unit'                 => $med['unit'],
                    'signa'                => $signa,
                    'instruction'          => $instr ?: null,
                    'unit_price'           => $unitPrice,
                    'subtotal'             => $unitPrice * $qty,
                    'bpjs_covered'         => (int) $med['bpjs_covered'],
                    'created_at'           => $now,
                    'updated_at'           => $now,
                ];
            } else {
                $racikanName = trim((string) ($it['racikan_name'] ?? 'Obat Racikan'));
                $components  = $it['components'] ?? [];
                $racikanTotal = 0.0;
                $compSaved   = [];
                if (is_array($components)) {
                    foreach ($components as $comp) {
                        $cMedId = (int) ($comp['medicine_id'] ?? 0);
                        $cQty   = max(1, (int) ($comp['qty'] ?? 1));
                        $cMed   = $this->db->table('medicines')->where('id', $cMedId)->get()->getRowArray();
                        if (! $cMed) {
                            continue;
                        }
                        $racikanTotal += ((float) $cMed['sell_price'] * $cQty);
                        $compSaved[] = [
                            'medicine_id' => $cMedId,
                            'name'        => $cMed['name'],
                            'qty'         => $cQty,
                            'unit'        => $cMed['unit'],
                            'sell_price'  => (float) $cMed['sell_price'],
                        ];
                    }
                }
                $unitPrice = $qty > 0 ? round($racikanTotal / $qty, 2) : $racikanTotal;
                $rxItems[] = [
                    'prescription_id'      => $rxId,
                    'medicine_id'          => null,
                    'is_racikan'           => 1,
                    'racikan_name'         => $racikanName,
                    'racikan_details_json' => json_encode($compSaved, JSON_UNESCAPED_UNICODE),
                    'item_name'            => '[Racikan] ' . $racikanName,
                    'qty_requested'        => $qty,
                    'qty_dispensed'        => $qty,
                    'unit'                 => trim((string) ($it['unit'] ?? 'Bungkus')) ?: 'Bungkus',
                    'signa'                => $signa,
                    'instruction'          => $instr ?: null,
                    'unit_price'           => $unitPrice,
                    'subtotal'             => $racikanTotal,
                    'bpjs_covered'         => 1,
                    'created_at'           => $now,
                    'updated_at'           => $now,
                ];
            }
        }

        if ($rxItems === []) {
            $this->db->transRollback();
            return $this->jsonError('Item E-Resep tidak valid.');
        }

        $this->db->table('prescription_items')->insertBatch($rxItems);
        $this->db->transComplete();

        $this->audit->log('CREATE', 'prescriptions', $rxId, 'Mengirim E-Resep ' . $rxNo . ' ke Farmasi', null, ['rx' => $rxData, 'items' => $rxItems]);

        return $this->jsonSuccess('E-Resep ' . $rxNo . ' berhasil dikirim ke Farmasi!', ['prescription_no' => $rxNo]);
    }

    public function saveLabOrder(int $visitId)
    {
        $visit = $this->db->table('visits v')
            ->select('v.*, b.code as branch_code')
            ->join('branches b', 'b.id = v.branch_id')
            ->where('v.id', $visitId)
            ->where('v.branch_id', $this->branchId())
            ->get()
            ->getRowArray();

        if (! $visit) {
            return $this->jsonError('Kunjungan tidak ditemukan.', 404);
        }
        if ($resp = $this->denyIfReadOnly($visit)) {
            return $resp;
        }
        if ((new BillingService())->isInvoiceSettled($visitId)) {
            return $this->jsonError('Tagihan kunjungan ini sudah LUNAS / KLAIM BPJS. Lakukan Void Pembayaran di Kasir terlebih dahulu sebelum menambah order laboratorium baru.', 403);
        }

        $testIds = (array) $this->request->getPost('lab_test_ids');
        $testIds = array_values(array_unique(array_map('intval', $testIds)));
        if ($testIds === []) {
            return $this->jsonError('Pilih minimal 1 pemeriksaan laboratorium.');
        }

        $tests = $this->db->table('lab_tests')->whereIn('id', $testIds)->get()->getResultArray();
        if ($tests === []) {
            return $this->jsonError('Parameter pemeriksaan laboratorium tidak ditemukan.');
        }

        $now    = date('Y-m-d H:i:s');
        $prefix = 'LAB-' . ($visit['branch_code'] ?? 'PUSAT') . '-' . date('Ymd') . '-';
        $last   = $this->db->table('lab_orders')->like('order_no', $prefix, 'after')->orderBy('id', 'DESC')->get()->getRowArray();
        $seq    = 1;
        if ($last) {
            $parts = explode('-', $last['order_no']);
            $seq   = ((int) end($parts)) + 1;
        }
        $orderNo = $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);

        $this->db->transStart();
        $orderData = [
            'branch_id'      => (int) $visit['branch_id'],
            'visit_id'       => $visitId,
            'patient_id'     => (int) $visit['patient_id'],
            'doctor_id'      => (int) $visit['doctor_id'],
            'order_no'       => $orderNo,
            'clinical_notes' => trim((string) $this->request->getPost('clinical_notes')) ?: null,
            'status'         => 'ordered',
            'ordered_at'     => $now,
            'created_at'     => $now,
            'updated_at'     => $now,
        ];
        $this->db->table('lab_orders')->insert($orderData);
        $orderId = (int) $this->db->insertID();

        $orderItems   = [];
        $billingItems = [];
        foreach ($tests as $t) {
            $orderItems[] = [
                'lab_order_id'    => $orderId,
                'lab_test_id'     => (int) $t['id'],
                'test_code'       => $t['code'],
                'test_name'       => $t['name'],
                'unit'            => $t['unit'],
                'reference_range' => $t['reference_range'],
                'price'           => (float) $t['price'],
                'bpjs_covered'    => (int) $t['bpjs_covered'],
                'created_at'      => $now,
                'updated_at'      => $now,
            ];
            $billingItems[] = [
                'item_code'    => $t['code'],
                'item_name'    => 'Lab: ' . $t['name'],
                'qty'          => 1,
                'unit_price'   => (float) $t['price'],
                'bpjs_covered' => (int) $t['bpjs_covered'],
            ];
        }

        $this->db->table('lab_order_items')->insertBatch($orderItems);
        (new BillingService())->syncSourceItems($visitId, 'laboratorium', 'lab_orders', $orderId, $billingItems);
        $this->db->transComplete();

        $this->audit->log('CREATE', 'lab_orders', $orderId, 'Mengirim Order Lab ' . $orderNo, null, $orderData);

        return $this->jsonSuccess('Order Laboratorium ' . $orderNo . ' berhasil dikirim & masuk ke tagihan!', ['order_no' => $orderNo]);
    }

    public function finishVisit(int $visitId)
    {
        $visit = $this->db->table('visits')
            ->where('id', $visitId)
            ->where('branch_id', $this->branchId())
            ->get()
            ->getRowArray();
        if (! $visit) {
            return $this->jsonError('Kunjungan tidak ditemukan.', 404);
        }
        if ($resp = $this->denyIfReadOnly($visit)) {
            return $resp;
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('visits')->where('id', $visitId)->update([
            'queue_status' => 'selesai',
            'finished_at'  => $now,
            'updated_at'   => $now,
        ]);

        $this->audit->log('FINISH_EXAM', 'visits', $visitId, 'Menyelesaikan pemeriksaan pasien ' . $visit['no_registrasi']);

        $redirectUrl = base_url('antrian?type=' . ($visit['visit_type'] === 'igd' ? 'igd' : 'rawat_jalan'));

        return $this->jsonSuccess('Pemeriksaan selesai. Pasien diarahkan ke Farmasi / Kasir.', [
            'redirect_url' => $redirectUrl,
        ]);
    }

    public function attachment(int $visitId, string $fileId)
    {
        $assessment = $this->db->table('rme_assessments')
            ->where('visit_id', $visitId)
            ->where('branch_id', $this->branchId())
            ->get()
            ->getRowArray();
        if (! $assessment) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Lampiran tidak ditemukan.');
        }

        $specData = json_decode((string) $assessment['specialist_data_json'], true) ?: [];
        $files    = is_array($specData['obg_usg_files'] ?? null) ? $specData['obg_usg_files'] : [];
        $target   = null;
        foreach ($files as $f) {
            if (($f['id'] ?? '') === $fileId) {
                $target = $f;
                break;
            }
        }

        if (! $target) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('File lampiran tidak ditemukan.');
        }

        $path = WRITEPATH . 'uploads/rme/' . $visitId . '/' . basename((string) ($target['stored_name'] ?? ''));
        if (! is_file($path)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Berkas lampiran tidak tersedia di server.');
        }

        $mime     = (string) ($target['mime'] ?? 'application/octet-stream');
        $safeName = str_replace(['"', "\r", "\n"], '', (string) ($target['original_name'] ?? 'lampiran'));

        $this->audit->log('VIEW_RME_ATTACHMENT', 'rme_assessments', (int) $assessment['id'], 'Membuka lampiran RME: ' . $safeName);

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="' . $safeName . '"')
            ->setBody((string) file_get_contents($path));
    }

    public function resume(int $visitId)
    {
        $visit = $this->db->table('visits v')
            ->select('v.*, p.no_rm, p.nik, p.no_bpjs, p.full_name as patient_name, p.birth_date, p.gender, p.has_allergy, p.allergy_notes, pol.name as poly_name, d.full_name as doctor_name')
            ->join('patients p', 'p.id = v.patient_id')
            ->join('polyclinics pol', 'pol.id = v.polyclinic_id')
            ->join('doctors d', 'd.id = v.doctor_id')
            ->where('v.id', $visitId)
            ->where('v.branch_id', $this->branchId())
            ->get()
            ->getRowArray();

        if (! $visit) {
            return redirect()->to('/rme')->with('error', 'Kunjungan tidak ditemukan.');
        }

        $this->audit->log('VIEW_RME', 'visits', $visitId, 'Membuka Workspace RME pasien ' . $visit['no_registrasi']);

        $assessment = $this->db->table('rme_assessments')->where('visit_id', $visitId)->get()->getRowArray();
        $cpptList   = $this->db->table('rme_cppt')->where('visit_id', $visitId)->orderBy('id', 'ASC')->get()->getResultArray();
        $prescriptions = $this->db->table('prescriptions')->where('visit_id', $visitId)->get()->getResultArray();
        if ($prescriptions !== []) {
            $rxIds   = array_map(static fn ($r) => (int) $r['id'], $prescriptions);
            $allRxIt = $this->db->table('prescription_items')->whereIn('prescription_id', $rxIds)->get()->getResultArray();
            $rxMap   = [];
            foreach ($allRxIt as $it) {
                $rxMap[(int) $it['prescription_id']][] = $it;
            }
            foreach ($prescriptions as &$rx) {
                $rx['items'] = $rxMap[(int) $rx['id']] ?? [];
            }
            unset($rx);
        }

        $labOrders = $this->db->table('lab_orders')->where('visit_id', $visitId)->get()->getResultArray();
        if ($labOrders !== []) {
            $loIds   = array_map(static fn ($l) => (int) $l['id'], $labOrders);
            $allLoIt = $this->db->table('lab_order_items')->whereIn('lab_order_id', $loIds)->get()->getResultArray();
            $loMap   = [];
            foreach ($allLoIt as $it) {
                $loMap[(int) $it['lab_order_id']][] = $it;
            }
            foreach ($labOrders as &$lo) {
                $lo['items'] = $loMap[(int) $lo['id']] ?? [];
            }
            unset($lo);
        }

        $this->audit->log('PRINT_RESUME', 'visits', $visitId, 'Mencetak Resume Medis kunjungan ' . $visit['no_registrasi']);

        return view('rme/prints/resume', [
            'clinicSetting' => $this->setting(),
            'visit'         => $visit,
            'assessment'    => $assessment,
            'cpptList'      => $cpptList,
            'prescriptions' => $prescriptions,
            'labOrders'     => $labOrders,
        ]);
    }

    public function storeLetter(int $visitId)
    {
        $branchId = $this->branchId();
        $visit = $this->db->table('visits v')
            ->select('v.*, b.code as branch_code')
            ->join('branches b', 'b.id = v.branch_id')
            ->where('v.id', $visitId)
            ->where('v.branch_id', $branchId)
            ->get()
            ->getRowArray();

        if (! $visit) {
            return $this->jsonError('Kunjungan tidak ditemukan.', 404);
        }
        if ($resp = $this->denyIfReadOnly($visit)) {
            return $resp;
        }

        $type = (string) $this->request->getPost('letter_type');
        if (! in_array($type, ['sakit', 'sehat', 'rujukan', 'informed_consent'], true)) {
            return $this->jsonError('Jenis surat medis tidak valid.');
        }

        $prefixMap = ['sakit' => 'SKT', 'sehat' => 'SHT', 'rujukan' => 'RJK', 'informed_consent' => 'IC'];
        $prefix = $prefixMap[$type] . '-' . ($visit['branch_code'] ?? 'PUSAT') . '-' . date('Ymd') . '-';
        $last = $this->db->table('clinic_letters')->like('letter_no', $prefix, 'after')->orderBy('id', 'DESC')->get()->getRowArray();
        $seq = 1;
        if ($last) {
            $parts = explode('-', $last['letter_no']);
            $seq = ((int) end($parts)) + 1;
        }
        $letterNo = $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);

        $dataJson = [];
        if ($type === 'sakit') {
            $days = max(1, (int) ($this->request->getPost('rest_days') ?: 1));
            $start = (string) ($this->request->getPost('start_date') ?: date('Y-m-d'));
            $end = date('Y-m-d', strtotime($start . ' +' . ($days - 1) . ' days'));
            $dataJson = ['rest_days' => $days, 'start_date' => $start, 'end_date' => $end];
        } elseif ($type === 'sehat') {
            $dataJson = [
                'bp'            => trim((string) $this->request->getPost('bp')) ?: '-',
                'weight_height' => trim((string) $this->request->getPost('weight_height')) ?: '-',
                'color_blind'   => (string) ($this->request->getPost('color_blind') ?: 'Tidak'),
                'purpose'       => trim((string) $this->request->getPost('purpose')) ?: 'Administrasi',
            ];
        } elseif ($type === 'rujukan') {
            $dataJson = [
                'referral_to'   => trim((string) $this->request->getPost('referral_to')) ?: '-',
                'referral_poli' => trim((string) $this->request->getPost('referral_poli')) ?: '-',
                'diagnosis'     => trim((string) $this->request->getPost('diagnosis')) ?: '-',
            ];
        } else {
            $sigData = trim((string) $this->request->getPost('signature_data'));
            if ($sigData !== '' && ! str_starts_with($sigData, 'data:image/png;base64,')) {
                $sigData = '';
            }
            $dataJson = [
                'action_name'      => trim((string) $this->request->getPost('action_name')) ?: '-',
                'risk_info'        => trim((string) $this->request->getPost('risk_info')) ?: '-',
                'consent_decision' => (string) ($this->request->getPost('consent_decision') ?: 'SETUJU DILAKUKAN TINDAKAN'),
                'signer_name'      => trim((string) $this->request->getPost('signer_name')) ?: '-',
                'signer_relation'  => trim((string) $this->request->getPost('signer_relation')) ?: 'Pasien Sendiri',
                'signature_data'   => $sigData ?: null,
            ];
        }

        $now = date('Y-m-d H:i:s');
        $row = [
            'branch_id'   => $branchId,
            'visit_id'    => $visitId,
            'patient_id'  => (int) $visit['patient_id'],
            'doctor_id'   => (int) $visit['doctor_id'],
            'letter_type' => $type,
            'letter_no'   => $letterNo,
            'letter_date' => date('Y-m-d'),
            'data_json'   => json_encode($dataJson, JSON_UNESCAPED_UNICODE),
            'notes'       => trim((string) $this->request->getPost('notes')) ?: null,
            'created_by'  => (int) $this->session->get('user_id'),
            'created_at'  => $now,
            'updated_at'  => $now,
        ];

        $this->db->table('clinic_letters')->insert($row);
        $letterId = (int) $this->db->insertID();
        $this->audit->log('CREATE', 'clinic_letters', $letterId, 'Membuat surat ' . $type . ' ' . $letterNo, null, $row);

        return $this->jsonSuccess('Surat medis ' . $letterNo . ' berhasil dibuat.', ['id' => $letterId, 'letter_no' => $letterNo]);
    }

    public function printLetter(int $letterId)
    {
        $letter = $this->db->table('clinic_letters cl')
            ->select('cl.*, p.no_rm, p.nik, p.full_name as patient_name, p.birth_date, p.gender, p.address, d.full_name as doctor_name, d.sip_number')
            ->join('patients p', 'p.id = cl.patient_id')
            ->join('doctors d', 'd.id = cl.doctor_id')
            ->where('cl.id', $letterId)
            ->where('cl.branch_id', $this->branchId())
            ->get()
            ->getRowArray();

        if (! $letter) {
            return redirect()->to('/rme')->with('error', 'Surat medis tidak ditemukan.');
        }

        $titleMap = [
            'sakit'            => 'Surat Keterangan Sakit',
            'sehat'            => 'Surat Keterangan Sehat',
            'rujukan'          => 'Surat Rujukan Pasien',
            'informed_consent' => 'Persetujuan Tindakan Medis (Informed Consent)',
        ];

        $this->audit->log('PRINT_LETTER', 'clinic_letters', $letterId, 'Mencetak surat ' . $letter['letter_no']);

        return view('rme/prints/letter', [
            'clinicSetting' => $this->setting(),
            'letter'        => $letter,
            'letterTitle'   => $titleMap[$letter['letter_type']] ?? 'Surat Medis',
        ]);
    }

    private function ensureMediaTable(): void
    {
        if (! $this->db->tableExists('rme_media')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `rme_media` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `branch_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `visit_id` BIGINT UNSIGNED NOT NULL,
                `patient_id` BIGINT UNSIGNED NOT NULL,
                `category` VARCHAR(40) NOT NULL DEFAULT 'penunjang',
                `title` VARCHAR(160) NOT NULL,
                `file_path` VARCHAR(255) NOT NULL,
                `mime_type` VARCHAR(80) NOT NULL,
                `file_size` INT UNSIGNED NOT NULL DEFAULT 0,
                `notes` TEXT NULL,
                `uploaded_by` INT UNSIGNED NULL,
                `uploaded_by_name` VARCHAR(120) NULL,
                `created_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                KEY `idx_visit_patient` (`visit_id`, `patient_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
    }

    private function getPatientMedia(int $patientId): array
    {
        $this->ensureMediaTable();

        return $this->db->table('rme_media m')
            ->select('m.*, v.visit_date, v.no_registrasi')
            ->join('visits v', 'v.id = m.visit_id', 'left')
            ->where('m.patient_id', $patientId)
            ->orderBy('m.id', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function uploadMedia(int $visitId)
    {
        $this->ensureMediaTable();
        $branchId = $this->branchId();

        $visit = $this->db->table('visits')
            ->where('id', $visitId)
            ->where('branch_id', $branchId)
            ->get()
            ->getRowArray();

        if (! $visit) {
            return $this->jsonError('Data kunjungan tidak ditemukan.', 404);
        }
        if ($resp = $this->denyIfReadOnly($visit)) {
            return $resp;
        }

        $file = $this->request->getFile('media_file');
        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return $this->jsonError('File gambar/radiologi tidak valid atau gagal diunggah.');
        }

        $ext  = strtolower($file->getExtension());
        $mime = (string) $file->getMimeType();
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'pdf'], true) || ! in_array($mime, $allowedMimes, true)) {
            return $this->jsonError('Format file tidak valid. Harus JPG, PNG, WEBP, atau PDF asli.');
        }
        if ($file->getSizeByUnit('mb') > 8) {
            return $this->jsonError('Ukuran file maksimal 8 MB.');
        }

        $category = (string) ($this->request->getPost('category') ?: 'penunjang');
        if (! in_array($category, ['before', 'after', 'panoramic', 'periapical', 'penunjang'], true)) {
            $category = 'penunjang';
        }

        $title = trim((string) $this->request->getPost('title'));
        if ($title === '') {
            $title = $file->getClientName();
        }

        $tenantPrefix = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($this->session->get('tenant_code') ?: 'central'));
        $subDir       = $tenantPrefix . '/rme_media/' . date('Ym');
        $targetDir    = WRITEPATH . 'uploads/' . $subDir;
        if (! is_dir($targetDir)) {
            mkdir($targetDir, 0775, true);
        }

        $newName = $file->getRandomName();
        $file->move($targetDir, $newName);

        $now = date('Y-m-d H:i:s');
        $row = [
            'branch_id'        => $branchId,
            'visit_id'         => $visitId,
            'patient_id'       => (int) $visit['patient_id'],
            'category'         => $category,
            'title'            => $title,
            'file_path'        => $subDir . '/' . $newName,
            'mime_type'        => $mime,
            'file_size'        => (int) $file->getSize(),
            'notes'            => trim((string) $this->request->getPost('notes')) ?: null,
            'uploaded_by'      => (int) $this->session->get('user_id'),
            'uploaded_by_name' => (string) $this->session->get('full_name'),
            'created_at'       => $now,
        ];

        $this->db->table('rme_media')->insert($row);
        $mediaId = (int) $this->db->insertID();
        $this->audit->log('UPLOAD_MEDIA', 'rme_media', $mediaId, 'Upload foto/radiologi: ' . $title);

        return $this->jsonSuccess('Foto / berkas radiologi berhasil diunggah.', ['id' => $mediaId]);
    }

    public function viewMedia(int $mediaId)
    {
        $this->ensureMediaTable();
        $media = $this->db->table('rme_media')
            ->where('id', $mediaId)
            ->where('branch_id', $this->branchId())
            ->get()
            ->getRowArray();

        if (! $media) {
            return $this->response->setStatusCode(404)->setBody('File tidak ditemukan.');
        }

        $fullPath = WRITEPATH . 'uploads/' . ltrim($media['file_path'], '/');
        if (! is_file($fullPath)) {
            return $this->response->setStatusCode(404)->setBody('Berkas fisik tidak ditemukan.');
        }

        $this->audit->log('VIEW_RME_MEDIA', 'rme_media', $mediaId, 'Melihat media RME: ' . ($media['title'] ?? $mediaId));

        return $this->response
            ->setHeader('Content-Type', $media['mime_type'] ?: 'application/octet-stream')
            ->setHeader('Content-Disposition', 'inline; filename="' . basename($fullPath) . '"')
            ->setBody((string) file_get_contents($fullPath));
    }

    public function deleteMedia(int $mediaId)
    {
        $this->ensureMediaTable();
        $media = $this->db->table('rme_media')
            ->where('id', $mediaId)
            ->where('branch_id', $this->branchId())
            ->get()
            ->getRowArray();

        if (! $media) {
            return $this->jsonError('Media tidak ditemukan.', 404);
        }
        if (! empty($media['visit_id']) && ($resp = $this->denyIfReadOnlyByVisitId((int) $media['visit_id']))) {
            return $resp;
        }
        if (! empty($media['visit_id'])) {
            $visitLock = $this->db->table('visits')
                ->select('queue_status')
                ->where('id', (int) $media['visit_id'])
                ->where('branch_id', $this->branchId())
                ->get()
                ->getRowArray();
            $assessLock = $this->db->table('rme_assessments')
                ->select('status')
                ->where('visit_id', (int) $media['visit_id'])
                ->get()
                ->getRowArray();
            if (($visitLock && ($visitLock['queue_status'] ?? '') === 'selesai') || ($assessLock && ($assessLock['status'] ?? '') === 'final')) {
                return $this->jsonError('Media pada kunjungan yang sudah selesai atau berstatus FINAL tidak dapat dihapus demi integritas rekam medis (PMK 24/2022).', 403);
            }
        }
        if ($this->session->get('role') === 'dokter' && empty($media['visit_id'])) {
            return $this->jsonError('Mode Baca-Saja: Anda tidak memiliki izin menghapus media ini.', 403);
        }

        $fullPath = WRITEPATH . 'uploads/' . ltrim($media['file_path'], '/');
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }

        $this->db->table('rme_media')->where('id', $mediaId)->delete();
        $this->audit->log('DELETE_MEDIA', 'rme_media', $mediaId, 'Hapus foto/radiologi: ' . $media['title']);

        return $this->jsonSuccess('Foto / berkas berhasil dihapus.');
    }
}
