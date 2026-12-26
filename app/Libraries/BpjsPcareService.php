<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

class BpjsPcareService
{
    private BaseConnection $db;
    private int $branchId;

    public function __construct(int $branchId)
    {
        $this->db       = Database::connect();
        $this->branchId = $branchId;
    }

    public function getConfig(): array
    {
        $row = $this->db->table('integration_configs')
            ->where('branch_id', $this->branchId)
            ->where('provider', 'bpjs_pcare')
            ->get()
            ->getRowArray();

        $rawJson = $row ? (string) $row['config_json'] : '';
        if (str_starts_with($rawJson, 'ENC:')) {
            try {
                $rawJson = (string) \Config\Services::encrypter()->decrypt(base64_decode(substr($rawJson, 4)));
            } catch (\Throwable $e) {
                $rawJson = '{}';
            }
        }
        $cfg = $rawJson !== '' ? (json_decode($rawJson, true) ?: []) : [];

        return [
            'environment'      => $row['environment'] ?? 'sandbox',
            'is_enabled'       => (int) ($row['is_enabled'] ?? 0) === 1,
            'cons_id'          => (string) ($cfg['cons_id'] ?? ''),
            'secret_key'       => (string) ($cfg['secret_key'] ?? ''),
            'user_key'         => (string) ($cfg['user_key'] ?? ''),
            'pcare_username'   => (string) ($cfg['pcare_username'] ?? ''),
            'pcare_password'   => (string) ($cfg['pcare_password'] ?? ''),
            'kd_ppk'           => (string) ($cfg['kd_ppk'] ?? ''),
            'last_tested_at'   => $row['last_tested_at'] ?? null,
            'last_test_status' => $row['last_test_status'] ?? null,
        ];
    }

    private function baseUrl(string $env): string
    {
        return $env === 'production'
            ? 'https://apijkn.bpjs-kesehatan.go.id/pcare-rest'
            : 'https://apijkn-dev.bpjs-kesehatan.go.id/pcare-rest-dev';
    }

    private function buildHeaders(array $cfg): array
    {
        $timestamp = (string) time();
        $data      = $cfg['cons_id'] . '&' . $timestamp;
        $signature = base64_encode(hash_hmac('sha256', $data, $cfg['secret_key'], true));
        $auth      = base64_encode($cfg['pcare_username'] . ':' . $cfg['pcare_password'] . ':095');

        return [
            'timestamp' => $timestamp,
            'headers'   => [
                'X-cons-id: ' . $cfg['cons_id'],
                'X-timestamp: ' . $timestamp,
                'X-signature: ' . $signature,
                'X-authorization: Basic ' . $auth,
                'user_key: ' . $cfg['user_key'],
                'Content-Type: application/json',
            ],
        ];
    }

    private function decryptPayload(string $encrypted, string $consId, string $secretKey, string $timestamp): ?string
    {
        $key     = $consId . $secretKey . $timestamp;
        $keyHash = hex2bin(hash('sha256', $key));
        $iv      = substr($keyHash, 0, 16);
        $output  = openssl_decrypt(base64_decode($encrypted), 'AES-256-CBC', $keyHash, OPENSSL_RAW_DATA, $iv);

        return $output === false ? null : $output;
    }

    private function httpRequest(string $method, string $url, array $headers = [], ?string $body = null): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST  => strtoupper($method),
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }

        $resp  = curl_exec($ch);
        $code  = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        return [
            'code'  => $code,
            'body'  => $resp === false ? '' : (string) $resp,
            'error' => $error,
        ];
    }

    public function testConnection(): array
    {
        $cfg = $this->getConfig();
        if ($cfg['environment'] === 'simulation') {
            $now = date('Y-m-d H:i:s');
            $this->db->table('integration_configs')
                ->where('branch_id', $this->branchId)
                ->where('provider', 'bpjs_pcare')
                ->update(['last_tested_at' => $now, 'last_test_status' => 'connected', 'updated_at' => $now]);

            return ['ok' => true, 'message' => 'Koneksi BPJS PCare (Mode Simulasi Lokal) berhasil.'];
        }

        if ($cfg['cons_id'] === '' || $cfg['secret_key'] === '' || $cfg['user_key'] === '') {
            return ['ok' => false, 'message' => 'Cons ID, Secret Key, dan User Key BPJS PCare belum diisi.'];
        }

        $hdr      = $this->buildHeaders($cfg);
        $endpoint = $this->baseUrl($cfg['environment']) . '/poli/fktp/0/5';
        $res      = $this->httpRequest('GET', $endpoint, $hdr['headers']);
        $json     = json_decode($res['body'], true);
        $metaCode = (int) ($json['metaData']['code'] ?? 0);
        $ok       = $res['code'] >= 200 && $res['code'] < 300 && $metaCode === 200;

        $now = date('Y-m-d H:i:s');
        $this->db->table('integration_configs')
            ->where('branch_id', $this->branchId)
            ->where('provider', 'bpjs_pcare')
            ->update([
                'last_tested_at'   => $now,
                'last_test_status' => $ok ? 'connected' : 'failed',
                'updated_at'       => $now,
            ]);

        if ($ok) {
            return ['ok' => true, 'message' => 'Koneksi BPJS PCare berhasil (' . strtoupper($cfg['environment']) . ').'];
        }

        $errMsg = $res['error'] ?: ($json['metaData']['message'] ?? ('HTTP ' . $res['code']));

        return ['ok' => false, 'message' => 'Gagal terhubung ke BPJS PCare: ' . $errMsg];
    }

    public function checkPeserta(string $number, string $mode = 'noka'): array
    {
        $cfg = $this->getConfig();
        if ($cfg['environment'] === 'simulation') {
            $patient = $this->db->table('patients')
                ->groupStart()
                    ->where('nik', $number)
                    ->orWhere('no_bpjs', $number)
                ->groupEnd()
                ->get()
                ->getRowArray();

            $noKartu = $patient && ! empty($patient['no_bpjs'])
                ? $patient['no_bpjs']
                : (strlen($number) === 13 ? $number : ('0001' . substr(preg_replace('/\D+/', '', $number) . '000000000', 0, 9)));

            $decoded = [
                'noKartu'     => $noKartu,
                'nama'        => $patient['full_name'] ?? 'PESERTA SIMULASI BPJS',
                'nik'         => $patient['nik'] ?? ($mode === 'nik' ? $number : '3271000000000001'),
                'ketAktif'    => 'AKTIF',
                'jnsPeserta'  => ['nama' => 'PEKERJA MANDIRI / PBPU'],
                'kdProviderPst' => ['nmProvider' => 'KLINIK PRATAMA SIMULASI'],
            ];

            $this->logTransaction(
                'Peserta',
                null,
                $patient ? (int) $patient['id'] : null,
                'SIMULATION://pcare-rest/peserta/' . $number,
                'GET',
                null,
                200,
                json_encode($decoded, JSON_UNESCAPED_UNICODE),
                $noKartu,
                'success',
                null
            );

            return ['ok' => true, 'data' => $decoded, 'message' => '[SIMULASI] Data peserta BPJS ditemukan (AKTIF).'];
        }

        if ($cfg['cons_id'] === '' || $cfg['secret_key'] === '' || $cfg['user_key'] === '') {
            return ['ok' => false, 'message' => 'Kredensial BPJS PCare belum dikonfigurasi.'];
        }

        $hdr      = $this->buildHeaders($cfg);
        $path     = $mode === 'nik' ? ('/peserta/nik/' . urlencode($number)) : ('/peserta/' . urlencode($number));
        $endpoint = $this->baseUrl($cfg['environment']) . $path;
        $res      = $this->httpRequest('GET', $endpoint, $hdr['headers']);
        $json     = json_decode($res['body'], true);
        $metaCode = (int) ($json['metaData']['code'] ?? 0);
        $ok       = $res['code'] >= 200 && $res['code'] < 300 && $metaCode === 200;

        $decoded = null;
        if ($ok && ! empty($json['response']) && is_string($json['response'])) {
            $plain   = $this->decryptPayload($json['response'], $cfg['cons_id'], $cfg['secret_key'], $hdr['timestamp']);
            $decoded = $plain ? json_decode($plain, true) : null;
        } elseif ($ok && is_array($json['response'] ?? null)) {
            $decoded = $json['response'];
        }

        $this->logTransaction(
            'Peserta',
            null,
            null,
            $endpoint,
            'GET',
            null,
            $res['code'],
            $res['body'],
            $decoded['noKartu'] ?? null,
            $ok ? 'success' : 'failed',
            $ok ? null : ($res['error'] ?: ($json['metaData']['message'] ?? ('HTTP ' . $res['code'])))
        );

        if ($ok) {
            return ['ok' => true, 'data' => $decoded, 'message' => 'Data peserta BPJS ditemukan.'];
        }

        return ['ok' => false, 'message' => $json['metaData']['message'] ?? ('Peserta tidak ditemukan (HTTP ' . $res['code'] . ').')];
    }

    public function pushKunjungan(int $visitId): array
    {
        $cfg = $this->getConfig();
        if (! $cfg['is_enabled']) {
            return ['ok' => false, 'message' => 'Bridging BPJS PCare belum diaktifkan pada pengaturan cabang ini.'];
        }

        $visit = $this->db->table('visits v')
            ->select('v.*, p.no_bpjs, p.full_name as patient_name, pol.code as poly_code, d.full_name as doctor_name')
            ->join('patients p', 'p.id = v.patient_id')
            ->join('polyclinics pol', 'pol.id = v.polyclinic_id')
            ->join('doctors d', 'd.id = v.doctor_id')
            ->where('v.id', $visitId)
            ->where('v.branch_id', $this->branchId)
            ->get()
            ->getRowArray();

        if (! $visit) {
            return ['ok' => false, 'message' => 'Kunjungan tidak ditemukan.'];
        }

        if ($cfg['environment'] === 'simulation') {
            $noKunjungan = 'SIM-PCARE-' . date('Ymd') . '-' . str_pad((string) $visitId, 4, '0', STR_PAD_LEFT);
            $simResp     = json_encode(['metaData' => ['code' => 201, 'message' => 'CREATED'], 'response' => [['field' => 'noKunjungan', 'message' => $noKunjungan]]], JSON_UNESCAPED_UNICODE);
            $this->logTransaction('Kunjungan', $visitId, (int) $visit['patient_id'], 'SIMULATION://pcare-rest/kunjungan', 'POST', json_encode(['noRegistrasi' => $visit['no_registrasi']]), 201, $simResp, $noKunjungan, 'success', null);

            return ['ok' => true, 'message' => '[SIMULASI] Kunjungan berhasil dikirim ke BPJS PCare (' . $noKunjungan . ').'];
        }

        if (empty($visit['no_bpjs'])) {
            return ['ok' => false, 'message' => 'Pasien tidak memiliki No. Kartu BPJS.'];
        }

        $assessment = $this->db->table('rme_assessments')->where('visit_id', $visitId)->get()->getRowArray();
        $cppt       = $this->db->table('rme_cppt')->where('visit_id', $visitId)->orderBy('id', 'DESC')->get()->getRowArray();
        $diags      = $cppt ? (json_decode((string) $cppt['diagnoses_json'], true) ?: []) : [];
        $kdDiag1    = (string) ($diags[0]['icd10_code'] ?? $diags[0]['code'] ?? 'Z00.0');

        $payload = [
            'noKunjungan'  => null,
            'noKartu'      => $visit['no_bpjs'],
            'tglDaftar'    => date('d-m-Y', strtotime($visit['visit_date'])),
            'kdPoli'       => $visit['poly_code'] ?: '001',
            'keluhan'      => $assessment['chief_complaint'] ?? ($visit['chief_complaint'] ?: 'Konsultasi'),
            'kdSadar'      => '01',
            'sistole'      => (int) ($assessment['bp_systolic'] ?? 120),
            'diastole'     => (int) ($assessment['bp_diastolic'] ?? 80),
            'beratBadan'   => (int) ($assessment['weight_kg'] ?? 60),
            'tinggiBadan'  => (int) ($assessment['height_cm'] ?? 165),
            'respRate'     => (int) ($assessment['respiratory_rate'] ?? 20),
            'heartRate'    => (int) ($assessment['heart_rate'] ?? 80),
            'terapi'       => $cppt['plan_note'] ?? 'Edukasi & terapi sesuai indikasi',
            'kdStatusPulang' => '3',
            'tglPulang'    => date('d-m-Y'),
            'kdDiag1'      => $kdDiag1,
        ];

        $hdr         = $this->buildHeaders($cfg);
        $endpoint    = $this->baseUrl($cfg['environment']) . '/kunjungan';
        $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE);
        $res         = $this->httpRequest('POST', $endpoint, $hdr['headers'], $payloadJson);
        $json        = json_decode($res['body'], true);
        $metaCode    = (int) ($json['metaData']['code'] ?? 0);
        $ok          = $res['code'] >= 200 && $res['code'] < 300 && in_array($metaCode, [200, 201], true);

        $noKunjungan = $json['response'][0]['message'] ?? $json['response']['noKunjungan'] ?? null;

        $this->logTransaction(
            'Kunjungan',
            $visitId,
            (int) $visit['patient_id'],
            $endpoint,
            'POST',
            $payloadJson,
            $res['code'],
            $res['body'],
            is_string($noKunjungan) ? $noKunjungan : null,
            $ok ? 'success' : 'failed',
            $ok ? null : ($res['error'] ?: ($json['metaData']['message'] ?? ('HTTP ' . $res['code'])))
        );

        if ($ok) {
            return ['ok' => true, 'message' => 'Kunjungan berhasil dikirim ke BPJS PCare.'];
        }

        return ['ok' => false, 'message' => 'Gagal kirim ke BPJS PCare: ' . ($json['metaData']['message'] ?? ('HTTP ' . $res['code']))];
    }

    private function logTransaction(
        string $resourceType,
        ?int $visitId,
        ?int $patientId,
        string $endpoint,
        string $method,
        ?string $payload,
        int $code,
        string $respBody,
        ?string $extId,
        string $status,
        ?string $err
    ): void {
        $now = date('Y-m-d H:i:s');
        $this->db->table('bridging_logs')->insert([
            'branch_id'       => $this->branchId,
            'provider'        => 'bpjs_pcare',
            'resource_type'   => $resourceType,
            'visit_id'        => $visitId,
            'patient_id'      => $patientId,
            'endpoint'        => $endpoint,
            'http_method'     => $method,
            'request_payload' => $payload,
            'response_code'   => $code,
            'response_body'   => $respBody,
            'external_id'     => $extId,
            'status'          => $status,
            'error_message'   => $err,
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);
    }
}
