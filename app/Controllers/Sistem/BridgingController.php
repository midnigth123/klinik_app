<?php

namespace App\Controllers\Sistem;

use App\Controllers\BaseController;

use App\Libraries\BpjsPcareService;
use App\Libraries\SatuSehatService;

class BridgingController extends BaseController
{
    private function ensureTables(): void
    {
        if (! $this->db->tableExists('integration_configs')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `integration_configs` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `branch_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `provider` VARCHAR(30) NOT NULL,
                `environment` VARCHAR(20) NOT NULL DEFAULT 'sandbox',
                `is_enabled` TINYINT(1) NOT NULL DEFAULT 0,
                `config_json` TEXT NULL,
                `last_tested_at` DATETIME NULL,
                `last_test_status` VARCHAR(40) NULL,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_branch_provider` (`branch_id`, `provider`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }

        if (! $this->db->tableExists('bridging_logs')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `bridging_logs` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `branch_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `provider` VARCHAR(30) NOT NULL,
                `resource_type` VARCHAR(50) NOT NULL,
                `visit_id` BIGINT UNSIGNED NULL,
                `patient_id` BIGINT UNSIGNED NULL,
                `endpoint` VARCHAR(255) NOT NULL,
                `http_method` VARCHAR(10) NOT NULL DEFAULT 'POST',
                `request_payload` LONGTEXT NULL,
                `response_code` INT NULL,
                `response_body` LONGTEXT NULL,
                `external_id` VARCHAR(100) NULL,
                `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
                `error_message` TEXT NULL,
                `created_at` DATETIME NULL,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                KEY `idx_branch_provider_status` (`branch_id`, `provider`, `status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
    }

    public function index()
    {
        $this->ensureTables();
        $branchId = $this->branchId();

        $ssService   = new SatuSehatService($branchId);
        $bpjsService = new BpjsPcareService($branchId);

        $recentVisits = $this->db->table('visits v')
            ->select('v.*, p.no_rm, p.full_name as patient_name, p.nik, p.no_bpjs, p.ihs_patient_id, pol.name as poly_name, d.full_name as doctor_name')
            ->join('patients p', 'p.id = v.patient_id')
            ->join('polyclinics pol', 'pol.id = v.polyclinic_id')
            ->join('doctors d', 'd.id = v.doctor_id')
            ->where('v.branch_id', $branchId)
            ->where('v.queue_status !=', 'batal')
            ->orderBy('v.id', 'DESC')
            ->limit(30)
            ->get()
            ->getResultArray();

        $logs = $this->db->table('bridging_logs')
            ->where('branch_id', $branchId)
            ->orderBy('id', 'DESC')
            ->limit(50)
            ->get()
            ->getResultArray();

        return view('bridging/index', $this->sharedViewData([
            'pageTitle'    => 'Bridging SATUSEHAT & BPJS PCare',
            'pageSubtitle' => 'Konfigurasi kredensial API (Sandbox/Production), test koneksi, dan monitoring sinkronisasi',
            'ssConfig'     => $ssService->getConfig(),
            'bpjsConfig'   => $bpjsService->getConfig(),
            'recentVisits' => $recentVisits,
            'logs'         => $logs,
        ]));
    }

    public function saveSatuSehat()
    {
        $this->ensureTables();
        $branchId = $this->branchId();

        $env       = (string) ($this->request->getPost('environment') ?: 'sandbox');
        $isEnabled = (int) $this->request->getPost('is_enabled') === 1 ? 1 : 0;
        $cfgJson   = json_encode([
            'org_id'        => trim((string) $this->request->getPost('org_id')),
            'client_id'     => trim((string) $this->request->getPost('client_id')),
            'client_secret' => trim((string) $this->request->getPost('client_secret')),
        ], JSON_UNESCAPED_UNICODE);

        $this->upsertConfig($branchId, 'satusehat', $env, $isEnabled, $cfgJson);
        $this->db->table('clinic_settings')->where('branch_id', $branchId)->update(['satusehat_enabled' => $isEnabled]);
        $this->audit->log('UPDATE', 'integration_configs', $branchId, 'Simpan konfigurasi SATUSEHAT (' . $env . ')');

        return redirect()->to('/bridging')->with('success', 'Konfigurasi SATUSEHAT berhasil disimpan.');
    }

    public function saveBpjs()
    {
        $this->ensureTables();
        $branchId = $this->branchId();

        $env       = (string) ($this->request->getPost('environment') ?: 'sandbox');
        $isEnabled = (int) $this->request->getPost('is_enabled') === 1 ? 1 : 0;
        $cfgJson   = json_encode([
            'cons_id'        => trim((string) $this->request->getPost('cons_id')),
            'secret_key'     => trim((string) $this->request->getPost('secret_key')),
            'user_key'       => trim((string) $this->request->getPost('user_key')),
            'pcare_username' => trim((string) $this->request->getPost('pcare_username')),
            'pcare_password' => trim((string) $this->request->getPost('pcare_password')),
            'kd_ppk'         => trim((string) $this->request->getPost('kd_ppk')),
        ], JSON_UNESCAPED_UNICODE);

        $this->upsertConfig($branchId, 'bpjs_pcare', $env, $isEnabled, $cfgJson);
        $this->db->table('clinic_settings')->where('branch_id', $branchId)->update([
            'bpjs_bridging_mode' => $isEnabled ? $env : 'manual',
        ]);
        $this->audit->log('UPDATE', 'integration_configs', $branchId, 'Simpan konfigurasi BPJS PCare (' . $env . ')');

        return redirect()->to('/bridging')->with('success', 'Konfigurasi BPJS PCare berhasil disimpan.');
    }

    private function upsertConfig(int $branchId, string $provider, string $env, int $isEnabled, string $cfgJson): void
    {
        $existing = $this->db->table('integration_configs')
            ->where('branch_id', $branchId)
            ->where('provider', $provider)
            ->get()
            ->getRowArray();

        $encJson = $cfgJson;
        try {
            $encJson = 'ENC:' . base64_encode(\Config\Services::encrypter()->encrypt($cfgJson));
        } catch (\Throwable $e) {
            // Fallback only if encrypter key unavailable
        }

        $data = [
            'environment' => in_array($env, ['simulation', 'sandbox', 'production'], true) ? $env : 'sandbox',
            'is_enabled'  => $isEnabled,
            'config_json' => $encJson,
            'updated_at'  => date('Y-m-d H:i:s'),
        ];

        if ($existing) {
            $this->db->table('integration_configs')->where('id', (int) $existing['id'])->update($data);
        } else {
            $data['branch_id'] = $branchId;
            $data['provider']  = $provider;
            $this->db->table('integration_configs')->insert($data);
        }
    }

    public function testSatuSehat()
    {
        $this->ensureTables();
        $res = (new SatuSehatService($this->branchId()))->testConnection();

        return $res['ok'] ? $this->jsonSuccess($res['message']) : $this->jsonError($res['message']);
    }

    public function testBpjs()
    {
        $this->ensureTables();
        $res = (new BpjsPcareService($this->branchId()))->testConnection();

        return $res['ok'] ? $this->jsonSuccess($res['message']) : $this->jsonError($res['message']);
    }

    public function checkBpjsPeserta()
    {
        $this->ensureTables();
        $number = trim((string) $this->request->getPost('number'));
        $mode   = (string) ($this->request->getPost('mode') ?: 'noka');
        if ($number === '') {
            return $this->jsonError('Nomor Kartu BPJS atau NIK wajib diisi.');
        }

        $res = (new BpjsPcareService($this->branchId()))->checkPeserta($number, $mode);

        return $res['ok']
            ? $this->jsonSuccess($res['message'], ['peserta' => $res['data']])
            : $this->jsonError($res['message']);
    }

    public function pushSatuSehat(int $visitId)
    {
        $this->ensureTables();
        $res = (new SatuSehatService($this->branchId()))->pushVisitEncounter($visitId);

        return $res['ok'] ? $this->jsonSuccess($res['message'], $res) : $this->jsonError($res['message']);
    }

    public function pushBpjs(int $visitId)
    {
        $this->ensureTables();
        $res = (new BpjsPcareService($this->branchId()))->pushKunjungan($visitId);

        return $res['ok'] ? $this->jsonSuccess($res['message'], $res) : $this->jsonError($res['message']);
    }
}
