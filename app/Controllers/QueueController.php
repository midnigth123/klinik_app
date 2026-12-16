<?php

namespace App\Controllers;

class QueueController extends BaseController
{
    public function index()
    {
        $branchId  = $this->branchId();
        $date      = (string) ($this->request->getGet('date') ?: date('Y-m-d'));
        $polyId    = (int) $this->request->getGet('polyclinic_id');
        $visitType = (string) ($this->request->getGet('type') ?: 'rawat_jalan');
        $setting   = $this->setting();
        $isIgd     = (int) ($setting['is_igd_enabled'] ?? 1) === 1;

        if ($visitType === 'igd' && ! $isIgd) {
            $visitType = 'rawat_jalan';
        }
        if (! in_array($visitType, ['rawat_jalan', 'igd', 'all'], true)) {
            $visitType = 'rawat_jalan';
        }

        $polyQuery = $this->db->table('polyclinics')->where('branch_id', $branchId)->where('is_active', 1);
        if ($visitType === 'igd') {
            $polyQuery->where('specialist_type', 'igd');
        } elseif ($visitType === 'rawat_jalan' || ! $isIgd) {
            $polyQuery->where('specialist_type !=', 'igd');
        }
        $polis = $polyQuery->orderBy('id', 'ASC')->get()->getResultArray();

        $qBuilder = $this->db->table('visits v')
            ->select('v.*, p.no_rm, p.full_name as patient_name, p.gender, p.birth_date, p.has_allergy, p.allergy_notes, pol.name as poly_name, pol.specialist_type, d.full_name as doctor_name')
            ->join('patients p', 'p.id = v.patient_id')
            ->join('polyclinics pol', 'pol.id = v.polyclinic_id')
            ->join('doctors d', 'd.id = v.doctor_id')
            ->where('v.branch_id', $branchId)
            ->where('v.visit_date', $date);

        if ($visitType !== 'all') {
            $qBuilder->where('v.visit_type', $visitType);
        } elseif (! $isIgd) {
            $qBuilder->where('v.visit_type !=', 'igd');
        }
        if ($polyId > 0) {
            $qBuilder->where('v.polyclinic_id', $polyId);
        }

        if ($visitType === 'igd') {
            $qBuilder->orderBy("FIELD(v.triage_level, 'merah', 'kuning', 'hijau', 'hitam')", '', false);
        }
        $visits = $qBuilder
            ->orderBy("FIELD(v.queue_status, 'dipanggil', 'diperiksa', 'menunggu', 'selesai', 'batal')", '', false)
            ->orderBy('v.id', 'ASC')
            ->get()
            ->getResultArray();

        $docQuery = $this->db->table('doctors d')
            ->select('d.*, pol.name as poly_name, pol.specialist_type')
            ->join('polyclinics pol', 'pol.id = d.polyclinic_id')
            ->where('d.branch_id', $branchId)
            ->where('d.is_active', 1);
        if ($visitType === 'igd') {
            $docQuery->where('pol.specialist_type', 'igd');
        } elseif ($visitType === 'rawat_jalan' || ! $isIgd) {
            $docQuery->where('pol.specialist_type !=', 'igd');
        }
        $doctors = $docQuery->orderBy('d.full_name', 'ASC')->get()->getResultArray();

        return view('antrian/index', $this->sharedViewData([
            'pageTitle'    => $visitType === 'igd' ? 'Pasien & Triase IGD' : 'Antrian Poliklinik Rawat Jalan',
            'pageSubtitle' => $visitType === 'igd'
                ? 'Daftar pasien Gawat Darurat diprioritaskan berdasarkan tingkat triase'
                : 'Kelola panggilan antrian poliklinik Rawat Jalan dan mulai pemeriksaan RME',
            'visits'       => $visits,
            'polis'        => $polis,
            'doctors'      => $doctors,
            'filterDate'   => $date,
            'filterPolyId' => $polyId,
            'visitType'    => $visitType,
            'voiceEnabled' => (int) ($setting['queue_voice_enabled'] ?? 1) === 1,
        ]));
    }

    public function updateStatus(int $visitId)
    {
        $newStatus = (string) $this->request->getPost('status');
        $allowed   = ['menunggu', 'dipanggil', 'diperiksa', 'selesai', 'batal'];
        if (! in_array($newStatus, $allowed, true)) {
            return $this->jsonError('Status antrian tidak valid.');
        }

        $visit = $this->db->table('visits v')
            ->select('v.*, p.full_name as patient_name, pol.name as poly_name')
            ->join('patients p', 'p.id = v.patient_id')
            ->join('polyclinics pol', 'pol.id = v.polyclinic_id')
            ->where('v.id', $visitId)
            ->get()
            ->getRowArray();

        if (! $visit) {
            return $this->jsonError('Kunjungan tidak ditemukan.', 404);
        }

        $now    = date('Y-m-d H:i:s');
        $update = ['queue_status' => $newStatus, 'updated_at' => $now];

        if ($newStatus === 'dipanggil') {
            $update['called_at'] = $now;
        } elseif ($newStatus === 'diperiksa') {
            $update['started_at'] = $visit['started_at'] ?: $now;
        } elseif ($newStatus === 'selesai') {
            $update['finished_at'] = $now;
        }

        $this->db->table('visits')->where('id', $visitId)->update($update);
        $this->audit->log(
            'QUEUE_' . strtoupper($newStatus),
            'visits',
            $visitId,
            'Status antrian ' . $visit['queue_number'] . ' diubah menjadi ' . $newStatus,
            ['queue_status' => $visit['queue_status']],
            ['queue_status' => $newStatus]
        );

        return $this->jsonSuccess('Status antrian ' . $visit['queue_number'] . ' diperbarui menjadi ' . strtoupper($newStatus), [
            'queue_number' => $visit['queue_number'],
            'patient_name' => $visit['patient_name'],
            'poly_name'    => $visit['poly_name'],
            'status'       => $newStatus,
        ]);
    }

    public function display()
    {
        $branchId = $this->branchId();
        $setting  = $this->setting();
        $branch   = $this->db->table('branches')->where('id', $branchId)->get()->getRowArray();

        return view('antrian/display', [
            'clinicSetting' => $setting,
            'branch'        => $branch,
            'voiceEnabled'  => (int) ($setting['queue_voice_enabled'] ?? 1) === 1,
        ]);
    }

    public function displayData()
    {
        $branchId = $this->branchId();
        $today    = date('Y-m-d');

        $currentCalls = $this->db->table('visits v')
            ->select('v.id, v.queue_number, v.queue_status, v.called_at, p.full_name as patient_name, pol.name as poly_name, d.full_name as doctor_name')
            ->join('patients p', 'p.id = v.patient_id')
            ->join('polyclinics pol', 'pol.id = v.polyclinic_id')
            ->join('doctors d', 'd.id = v.doctor_id')
            ->where('v.branch_id', $branchId)
            ->where('v.visit_date', $today)
            ->whereIn('v.queue_status', ['dipanggil', 'diperiksa'])
            ->orderBy('v.called_at', 'DESC')
            ->orderBy('v.updated_at', 'DESC')
            ->limit(4)
            ->get()
            ->getResultArray();

        $waitingList = $this->db->table('visits v')
            ->select('v.queue_number, p.full_name as patient_name, pol.name as poly_name')
            ->join('patients p', 'p.id = v.patient_id')
            ->join('polyclinics pol', 'pol.id = v.polyclinic_id')
            ->where('v.branch_id', $branchId)
            ->where('v.visit_date', $today)
            ->where('v.queue_status', 'menunggu')
            ->orderBy('v.id', 'ASC')
            ->limit(12)
            ->get()
            ->getResultArray();

        $pharmacyQueues = $this->db->table('prescriptions pr')
            ->select('pr.prescription_no, pr.status, p.full_name as patient_name, v.queue_number, pol.name as poly_name')
            ->join('patients p', 'p.id = pr.patient_id')
            ->join('visits v', 'v.id = pr.visit_id')
            ->join('polyclinics pol', 'pol.id = v.polyclinic_id')
            ->where('pr.branch_id', $branchId)
            ->where('DATE(pr.created_at)', $today)
            ->whereIn('pr.status', ['menunggu_verifikasi', 'disiapkan', 'siap_serah'])
            ->orderBy("FIELD(pr.status, 'siap_serah', 'disiapkan', 'menunggu_verifikasi')", '', false)
            ->orderBy('pr.id', 'ASC')
            ->limit(10)
            ->get()
            ->getResultArray();

        return $this->response->setJSON([
            'current_calls'    => $currentCalls,
            'waiting_list'     => $waitingList,
            'pharmacy_queues'  => $pharmacyQueues,
            'server_time'      => date('H:i:s'),
            'server_timestamp' => (int) round(microtime(true) * 1000),
            'server_date'      => format_tgl_indo(date('Y-m-d')),
        ]);
    }
}
