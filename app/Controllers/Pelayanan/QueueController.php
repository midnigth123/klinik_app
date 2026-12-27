<?php

namespace App\Controllers\Pelayanan;

use App\Controllers\BaseController;

use App\Libraries\BillingService;

class QueueController extends BaseController
{
    public function index()
    {
        $branchId  = $this->branchId();
        $date      = (string) ($this->request->getGet('date') ?: date('Y-m-d'));
        $polyId    = (int) $this->request->getGet('polyclinic_id');
        $rawType   = (string) $this->request->getGet('type');
        $visitType = $rawType !== '' ? $rawType : 'rawat_jalan';
        $setting   = $this->setting();
        $isIgd     = (int) ($setting['is_igd_enabled'] ?? 1) === 1;

        if ($rawType === '' && ! can_menu('antrian_rj') && can_menu('antrian_igd') && $isIgd) {
            $visitType = 'igd';
        }
        if ($visitType === 'igd' && ! $isIgd) {
            $visitType = 'rawat_jalan';
        }
        if (! in_array($visitType, ['rawat_jalan', 'igd', 'all'], true)) {
            $visitType = 'rawat_jalan';
        }
        if ($visitType === 'igd' && ! can_menu('antrian_igd')) {
            return redirect()->to('/dashboard')->with('error', 'Akses ditolak: peran Anda tidak memiliki hak akses Pasien & Triase IGD.');
        }
        if ($visitType === 'rawat_jalan' && ! can_menu('antrian_rj')) {
            return redirect()->to('/dashboard')->with('error', 'Akses ditolak: peran Anda tidak memiliki hak akses Pasien & Antrian Rawat Jalan.');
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

        $loggedDoctor   = null;
        $showAllDoctors = (string) $this->request->getGet('scope') === 'all';
        if ($this->session->get('role') === 'dokter') {
            $loggedDoctor = $this->db->table('doctors')
                ->where('branch_id', $branchId)
                ->where('user_id', (int) $this->session->get('user_id'))
                ->where('is_active', 1)
                ->get()
                ->getRowArray() ?: null;
            if ($loggedDoctor && ! $showAllDoctors) {
                $qBuilder->where('v.doctor_id', (int) $loggedDoctor['id']);
            }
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

        $todayDow = (int) date('N');
        $todayYmd = date('Y-m-d');
        $docScheduleInfo = [];
        foreach ($doctors as $docItem) {
            $dId = (int) $docItem['id'];
            $allScheds = $this->db->table('doctor_schedules')->where('doctor_id', $dId)->where('is_active', 1)->get()->getResultArray();
            $todayScheds = array_values(array_filter($allScheds, static fn ($s) => (int) $s['day_of_week'] === $todayDow));
            $usedToday = $this->db->table('visits')
                ->where('branch_id', $branchId)
                ->where('doctor_id', $dId)
                ->where('visit_date', $todayYmd)
                ->where('queue_status !=', 'batal')
                ->countAllResults();
            $quotaToday = array_sum(array_map(static fn ($s) => (int) $s['quota'], $todayScheds));
            $times = array_map(static fn ($s) => substr($s['start_time'], 0, 5) . '-' . substr($s['end_time'], 0, 5), $todayScheds);

            $docScheduleInfo[$dId] = [
                'has_schedules' => $allScheds !== [],
                'practicing_today' => $allScheds === [] || $todayScheds !== [],
                'hours' => implode(', ', $times),
                'quota' => $quotaToday,
                'used'  => $usedToday,
            ];
        }

        return view('antrian/index', $this->sharedViewData([
            'pageTitle'       => $visitType === 'igd' ? 'Pasien & Triase IGD' : 'Antrian Poliklinik Rawat Jalan',
            'pageSubtitle'    => $visitType === 'igd'
                ? 'Daftar pasien Gawat Darurat diprioritaskan berdasarkan tingkat triase'
                : 'Kelola panggilan antrian poliklinik Rawat Jalan dan mulai pemeriksaan RME',
            'visits'          => $visits,
            'polis'           => $polis,
            'doctors'         => $doctors,
            'docScheduleInfo' => $docScheduleInfo,
            'filterDate'      => $date,
            'filterPolyId'    => $polyId,
            'visitType'       => $visitType,
            'loggedDoctor'    => $loggedDoctor,
            'showAllDoctors'  => $showAllDoctors,
            'voiceEnabled'    => (int) ($setting['queue_voice_enabled'] ?? 1) === 1,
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
            ->where('v.branch_id', $this->branchId())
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

    protected function resolveDisplayBranch(): array
    {
        $tenantCode = strtolower(trim((string) ($this->request->getGet('tenant') ?: $this->request->getPost('tenant_code') ?: session()->get('tenant_code'))));
        if ($tenantCode !== '') {
            \App\Libraries\TenantService::ensureTenantsTable();
            $central = \App\Libraries\TenantService::connectCentral();
            $tenant  = $central->table('tenants')
                ->where('code', $tenantCode)
                ->where('status', 'active')
                ->where('is_active', 1)
                ->get()
                ->getRowArray();
            if ($tenant) {
                \App\Libraries\TenantService::switchToDatabase($tenant['db_name']);
                $this->db = \Config\Database::connect();
            }
        }

        $branchCode = strtoupper(trim((string) $this->request->getGet('branch')));
        $branchParamId = (int) $this->request->getGet('branch_id');

        $branch = null;
        if ($branchCode !== '') {
            $branch = $this->db->table('branches')->where('code', $branchCode)->where('is_active', 1)->get()->getRowArray();
        } elseif ($branchParamId > 0) {
            $branch = $this->db->table('branches')->where('id', $branchParamId)->where('is_active', 1)->get()->getRowArray();
        }

        if (! $branch) {
            $branchId = $this->branchId();
            $branch   = $this->db->table('branches')->where('id', $branchId)->get()->getRowArray();
        }
        if (! $branch) {
            $branch = $this->db->table('branches')->orderBy('is_main', 'DESC')->orderBy('id', 'ASC')->get()->getRowArray();
        }

        return $branch ?: ['id' => 1, 'code' => 'PUSAT', 'name' => 'Cabang PUSAT'];
    }

    public function display()
    {
        $branch   = $this->resolveDisplayBranch();
        $branchId = (int) $branch['id'];
        $setting  = clinic_setting($branchId);
        $branches = $this->db->table('branches')->where('is_active', 1)->orderBy('is_main', 'DESC')->orderBy('id', 'ASC')->get()->getResultArray();

        return view('antrian/display', [
            'clinicSetting' => $setting,
            'branch'        => $branch,
            'branches'      => $branches,
            'voiceEnabled'  => (int) ($setting['queue_voice_enabled'] ?? 1) === 1,
        ]);
    }

    public function displayData()
    {
        $branch   = $this->resolveDisplayBranch();
        $branchId = (int) $branch['id'];
        $requiredPin = (string) env('kiosk.pin', '');
        if ($requiredPin !== '' && (string) $this->request->getPost('pin') !== $requiredPin) {
            return $this->jsonError('PIN perangkat Kiosk tidak valid.', 403);
        }
        $today     = date('Y-m-d');
        $tenantKey = preg_replace('/[^a-zA-Z0-9_]/', '_', (string) ($this->request->getGet('tenant') ?: session()->get('tenant_code') ?: 'central'));
        $cacheKey  = "display_data_{$tenantKey}_{$branchId}_{$today}";
        $cache     = \Config\Services::cache();
        $cached    = $cache->get($cacheKey);

        if (! is_array($cached)) {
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
                ->join('polyclinics pol', 'pol.id = pr.polyclinic_id')
                ->where('pr.branch_id', $branchId)
                ->where('DATE(pr.created_at)', $today)
                ->whereIn('pr.status', ['menunggu_verifikasi', 'disiapkan', 'siap_serah'])
                ->orderBy("FIELD(pr.status, 'siap_serah', 'disiapkan', 'menunggu_verifikasi')", '', false)
                ->orderBy('pr.id', 'ASC')
                ->limit(10)
                ->get()
                ->getResultArray();

            $cached = [
                'current_calls'   => $currentCalls,
                'waiting_list'    => $waitingList,
                'pharmacy_queues' => $pharmacyQueues,
            ];
            $cache->save($cacheKey, $cached, 3);
        }

        return $this->response->setJSON([
            'current_calls'    => $cached['current_calls'],
            'waiting_list'     => $cached['waiting_list'],
            'pharmacy_queues'  => $cached['pharmacy_queues'],
            'server_time'      => date('H:i:s'),
            'server_timestamp' => (int) round(microtime(true) * 1000),
            'server_date'      => format_tgl_indo($today),
        ]);
    }

    public function printTicket(int $visitId)
    {
        $visit = $this->db->table('visits v')
            ->select('v.*, p.no_rm, p.full_name as patient_name, pol.name as poly_name, d.full_name as doctor_name')
            ->join('patients p', 'p.id = v.patient_id')
            ->join('polyclinics pol', 'pol.id = v.polyclinic_id')
            ->join('doctors d', 'd.id = v.doctor_id')
            ->where('v.id', $visitId)
            ->where('v.branch_id', $this->branchId())
            ->get()
            ->getRowArray();

        if (! $visit) {
            return redirect()->to('/antrian')->with('error', 'Tiket antrian tidak ditemukan.');
        }

        return view('antrian/print_ticket', [
            'clinicSetting' => $this->setting(),
            'visit'         => $visit,
        ]);
    }

    public function publicCheck()
    {
        $branch   = $this->resolveDisplayBranch();
        $branchId = (int) $branch['id'];
        $setting  = clinic_setting($branchId);
        $today    = date('Y-m-d');
        $regQuery = trim((string) $this->request->getGet('reg'));

        $myVisit = null;
        $aheadCount = null;
        if ($regQuery !== '') {
            $myVisit = $this->db->table('visits v')
                ->select('v.*, pol.name as poly_name, d.full_name as doctor_name')
                ->join('polyclinics pol', 'pol.id = v.polyclinic_id')
                ->join('doctors d', 'd.id = v.doctor_id')
                ->where('v.branch_id', $branchId)
                ->where('v.visit_date', $today)
                ->groupStart()
                    ->where('v.no_registrasi', $regQuery)
                    ->orWhere('v.queue_number', $regQuery)
                ->groupEnd()
                ->orderBy('v.id', 'DESC')
                ->get()
                ->getRowArray();

            if ($myVisit && $myVisit['queue_status'] === 'menunggu') {
                $aheadCount = $this->db->table('visits')
                    ->where('branch_id', $branchId)
                    ->where('polyclinic_id', (int) $myVisit['polyclinic_id'])
                    ->where('visit_date', $today)
                    ->where('queue_status', 'menunggu')
                    ->where('id <', (int) $myVisit['id'])
                    ->countAllResults();
            } elseif (! $myVisit && $this->db->tableExists('appointments')) {
                $app = $this->db->table('appointments a')
                    ->select('a.*, pol.name as poly_name, d.full_name as doctor_name')
                    ->join('polyclinics pol', 'pol.id = a.polyclinic_id')
                    ->join('doctors d', 'd.id = a.doctor_id')
                    ->where('a.branch_id', $branchId)
                    ->where('a.appointment_date', $today)
                    ->where('a.status !=', 'batal')
                    ->groupStart()
                        ->where('a.queue_number', $regQuery)
                        ->orWhere('a.booking_code', $regQuery)
                    ->groupEnd()
                    ->orderBy('a.id', 'DESC')
                    ->get()
                    ->getRowArray();

                if ($app && ! empty($app['queue_number'])) {
                    $myVisit = [
                        'queue_number' => $app['queue_number'],
                        'poly_name'    => $app['poly_name'],
                        'doctor_name'  => $app['doctor_name'],
                        'queue_status' => 'terdaftar_online',
                    ];
                    $aheadVisits = $this->db->table('visits')
                        ->where('branch_id', $branchId)
                        ->where('polyclinic_id', (int) $app['polyclinic_id'])
                        ->where('visit_date', $today)
                        ->where('queue_status', 'menunggu')
                        ->countAllResults();
                    $aheadApps = $this->db->table('appointments')
                        ->where('branch_id', $branchId)
                        ->where('polyclinic_id', (int) $app['polyclinic_id'])
                        ->where('appointment_date', $today)
                        ->where('status !=', 'batal')
                        ->where('visit_id IS NULL', null, false)
                        ->where('queue_seq <', (int) ($app['queue_seq'] ?? 0))
                        ->countAllResults();
                    $aheadCount = $aheadVisits + $aheadApps;
                }
            }
        }

        $polis = $this->db->table('polyclinics')
            ->where('branch_id', $branchId)
            ->where('is_active', 1)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        $polySummary = [];
        foreach ($polis as $pol) {
            $calling = $this->db->table('visits')
                ->select('queue_number, queue_status')
                ->where('branch_id', $branchId)
                ->where('polyclinic_id', (int) $pol['id'])
                ->where('visit_date', $today)
                ->whereIn('queue_status', ['dipanggil', 'diperiksa'])
                ->orderBy('called_at', 'DESC')
                ->orderBy('updated_at', 'DESC')
                ->get()
                ->getRowArray();

            $waitingCount = $this->db->table('visits')
                ->where('branch_id', $branchId)
                ->where('polyclinic_id', (int) $pol['id'])
                ->where('visit_date', $today)
                ->where('queue_status', 'menunggu')
                ->countAllResults();

            $polySummary[] = [
                'name'          => $pol['name'],
                'current_queue' => $calling['queue_number'] ?? '-',
                'current_state' => $calling['queue_status'] ?? 'belum_ada',
                'waiting_count' => $waitingCount,
            ];
        }

        return view('antrian/public_check', [
            'clinicSetting' => $setting,
            'branch'        => $branch,
            'regQuery'      => $regQuery,
            'myVisit'       => $myVisit,
            'aheadCount'    => $aheadCount,
            'polySummary'   => $polySummary,
        ]);
    }

    public function doctorScheduleDisplay()
    {
        $tenantCode = strtolower(trim((string) $this->request->getGet('tenant')));
        if ($tenantCode !== '') {
            \App\Libraries\TenantService::ensureTenantsTable();
            $central = \App\Libraries\TenantService::connectCentral();
            $tenant  = $central->table('tenants')->where('code', $tenantCode)->where('status', 'active')->get()->getRowArray();
            if ($tenant) {
                \App\Libraries\TenantService::switchToDatabase($tenant['db_name']);
                $this->db = \Config\Database::connect();
            }
        }

        $branch   = $this->resolveDisplayBranch();
        $branchId = (int) $branch['id'];
        $setting  = clinic_setting($branchId);

        $doctors = $this->db->table('doctors d')
            ->select('d.*, pol.name as poly_name, pol.queue_prefix')
            ->join('polyclinics pol', 'pol.id = d.polyclinic_id')
            ->where('d.branch_id', $branchId)
            ->where('d.is_active', 1)
            ->orderBy('pol.name', 'ASC')
            ->orderBy('d.full_name', 'ASC')
            ->get()
            ->getResultArray();

        $doctorIds = array_map(static fn ($r) => (int) $r['id'], $doctors);
        $schedMap  = [];
        if ($doctorIds !== []) {
            $schedules = $this->db->table('doctor_schedules')
                ->whereIn('doctor_id', $doctorIds)
                ->where('is_active', 1)
                ->orderBy('day_of_week', 'ASC')
                ->orderBy('start_time', 'ASC')
                ->get()
                ->getResultArray();
            foreach ($schedules as $s) {
                $schedMap[(int) $s['doctor_id']][] = $s;
            }
        }

        $todayDayNum = (int) date('N');
        $nowTime     = date('H:i:s');
        $todayDoctors = [];
        foreach ($doctors as $doc) {
            $docScheds = $schedMap[(int) $doc['id']] ?? [];
            foreach ($docScheds as $sc) {
                if ((int) $sc['day_of_week'] === $todayDayNum) {
                    $status = 'akan_praktik';
                    if ($nowTime >= $sc['start_time'] && $nowTime <= $sc['end_time']) {
                        $status = 'sedang_praktik';
                    } elseif ($nowTime > $sc['end_time']) {
                        $status = 'selesai';
                    }
                    $todayDoctors[] = [
                        'doctor'     => $doc,
                        'schedule'   => $sc,
                        'live_status'=> $status,
                    ];
                }
            }
        }

        return view('antrian/doctor_schedule_display', [
            'clinicSetting' => $setting,
            'branch'        => $branch,
            'tenantCode'    => $tenantCode,
            'doctors'       => $doctors,
            'schedMap'      => $schedMap,
            'todayDoctors'  => $todayDoctors,
            'todayDayNum'   => $todayDayNum,
        ]);
    }

    public function kiosk()
    {
        $branch   = $this->resolveDisplayBranch();
        $branchId = (int) $branch['id'];
        $setting  = clinic_setting($branchId);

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

        return view('antrian/kiosk', [
            'clinicSetting' => $setting,
            'branch'        => $branch,
            'polis'         => $polis,
            'doctors'       => $doctors,
        ]);
    }

    public function kioskLookup()
    {
        $throttler = \Config\Services::throttler();
        if (! $throttler->check('kiosk_lookup_' . md5((string) $this->request->getIPAddress()), 15, MINUTE)) {
            return $this->jsonError('Terlalu banyak permintaan. Silakan tunggu 1 menit.', 429);
        }

        $q = trim((string) $this->request->getGet('q'));
        if ($q === '') {
            return $this->jsonError('Masukkan No. RM atau NIK.');
        }

        $branch   = $this->resolveDisplayBranch();
        $branchId = (int) $branch['id'];
        $requiredPin = (string) env('kiosk.pin', '');
        if ($requiredPin !== '' && (string) $this->request->getGet('pin') !== $requiredPin) {
            return $this->jsonError('PIN perangkat Kiosk tidak valid.', 403);
        }

        $patient = $this->db->table('patients')
            ->where('branch_id', $branchId)
            ->where('is_active', 1)
            ->groupStart()
                ->where('no_rm', $q)
                ->orWhere('nik', $q)
                ->orWhere('no_bpjs', $q)
            ->groupEnd()
            ->get()
            ->getRowArray();

        if (! $patient) {
            return $this->jsonError('Data pasien tidak ditemukan. Silakan ke loket pendaftaran untuk pasien baru.');
        }

        // Mask patient name on public kiosk lookup to protect PII (UU PDP)
        $words = preg_split('/\s+/', trim((string) $patient['full_name'])) ?: [];
        $maskedParts = array_map(static function (string $w): string {
            $len = mb_strlen($w);
            if ($len <= 2) {
                return mb_substr($w, 0, 1) . '*';
            }
            return mb_substr($w, 0, 2) . str_repeat('*', min(5, $len - 2));
        }, $words);

        return $this->jsonSuccess('Pasien ditemukan.', [
            'patient' => [
                'id'        => (int) $patient['id'],
                'no_rm'     => $patient['no_rm'],
                'full_name' => implode(' ', $maskedParts),
                'age'       => hitung_umur($patient['birth_date']),
                'gender'    => $patient['gender'] === 'L' ? 'Laki-laki' : 'Perempuan',
            ],
        ]);
    }

    public function kioskRegister()
    {
        $throttler = \Config\Services::throttler();
        if (! $throttler->check('kiosk_reg_' . md5((string) $this->request->getIPAddress()), 6, MINUTE)) {
            return $this->jsonError('Terlalu banyak pendaftaran dari perangkat ini. Tunggu 1 menit.', 429);
        }

        $branch   = $this->resolveDisplayBranch();
        $branchId = (int) $branch['id'];
        $requiredPin = (string) env('kiosk.pin', '');
        if ($requiredPin !== '' && (string) $this->request->getPost('pin') !== $requiredPin) {
            return $this->jsonError('PIN perangkat Kiosk tidak valid.', 403);
        }
        $today    = date('Y-m-d');
        $now      = date('Y-m-d H:i:s');

        $patientId    = (int) $this->request->getPost('patient_id');
        $polyclinicId = (int) $this->request->getPost('polyclinic_id');
        $doctorId     = (int) $this->request->getPost('doctor_id');
        $guarantor    = (string) ($this->request->getPost('guarantor_type') ?: 'umum');

        $patient = $this->db->table('patients')->where('id', $patientId)->get()->getRowArray();
        $poly    = $this->db->table('polyclinics')->where('id', $polyclinicId)->where('branch_id', $branchId)->get()->getRowArray();
        $doctor  = $this->db->table('doctors')->where('id', $doctorId)->where('branch_id', $branchId)->get()->getRowArray();

        if (! $patient || ! $poly || ! $doctor) {
            return $this->jsonError('Data pasien, poliklinik, atau dokter tidak valid.');
        }

        $this->db->transStart();

        $regPrefix = 'REG-' . ($branch['code'] ?? 'PUSAT') . '-' . date('Ymd') . '-';
        $lastVisit = $this->db->query(
            'SELECT `no_registrasi` FROM `visits` WHERE `no_registrasi` LIKE ? ORDER BY `id` DESC LIMIT 1 FOR UPDATE',
            [$regPrefix . '%']
        )->getRowArray();
        $regSeq    = 1;
        if ($lastVisit) {
            $parts  = explode('-', $lastVisit['no_registrasi']);
            $regSeq = ((int) end($parts)) + 1;
        }
        $noRegistrasi = $regPrefix . str_pad((string) $regSeq, 4, '0', STR_PAD_LEFT);

        $lastQueue = $this->db->query(
            'SELECT COALESCE(MAX(`queue_seq`), 0) AS `max_seq` FROM `visits` WHERE `branch_id` = ? AND `polyclinic_id` = ? AND `visit_date` = ? FOR UPDATE',
            [$branchId, $polyclinicId, $today]
        )->getRowArray();
        $queueSeq    = ((int) ($lastQueue['max_seq'] ?? 0)) + 1;
        $queueNumber = ($poly['queue_prefix'] ?: 'A') . '-' . str_pad((string) $queueSeq, 3, '0', STR_PAD_LEFT);

        $this->db->table('visits')->insert([
            'branch_id'       => $branchId,
            'no_registrasi'   => $noRegistrasi,
            'patient_id'      => $patientId,
            'polyclinic_id'   => $polyclinicId,
            'doctor_id'       => $doctorId,
            'visit_type'      => 'rawat_jalan',
            'visit_date'      => $today,
            'visit_datetime'  => $now,
            'queue_seq'       => $queueSeq,
            'queue_number'    => $queueNumber,
            'queue_status'    => 'menunggu',
            'guarantor_type'  => in_array($guarantor, ['umum', 'bpjs'], true) ? $guarantor : 'umum',
            'chief_complaint' => 'Registrasi Mandiri (Kiosk)',
            'payment_status'  => 'belum_bayar',
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);
        $visitId = (int) $this->db->insertID();

        $billing    = new BillingService();
        $admService = $this->db->table('services')->where('branch_id', $branchId)->where('category', 'administrasi')->where('is_active', 1)->get()->getRowArray();
        $billing->syncSourceItems($visitId, 'administrasi', 'visits', $visitId, [[
            'item_code'    => $admService ? $admService['code'] : 'SRV-ADM',
            'item_name'    => $admService ? $admService['name'] : 'Administrasi & Rekam Medis',
            'qty'          => 1,
            'unit_price'   => $admService ? (float) $admService['price'] : 15000.0,
            'bpjs_covered' => 1,
        ]]);

        $consultFee = $doctor['consultation_fee'] !== null ? (float) $doctor['consultation_fee'] : (float) ($poly['consultation_fee'] ?? 0);
        $billing->syncSourceItems($visitId, 'konsultasi', 'doctors', $doctorId, [[
            'item_code'    => 'KONS-' . ($poly['code'] ?? 'POLI'),
            'item_name'    => 'Konsultasi ' . $doctor['full_name'] . ' (' . $poly['name'] . ')',
            'qty'          => 1,
            'unit_price'   => $consultFee,
            'bpjs_covered' => 1,
        ]]);

        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            return $this->jsonError('Gagal menerbitkan nomor antrian karena gangguan transaksi database.', 500);
        }

        return $this->jsonSuccess('Nomor antrian berhasil diterbitkan!', [
            'queue_number'  => $queueNumber,
            'no_registrasi' => $noRegistrasi,
            'poly_name'     => $poly['name'],
            'doctor_name'   => $doctor['full_name'],
            'check_url'     => base_url('antrian/cek?reg=' . urlencode($noRegistrasi)),
        ]);
    }
}
