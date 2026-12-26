<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

class SatuSehatService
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
            ->where('provider', 'satusehat')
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
            'org_id'           => (string) ($cfg['org_id'] ?? ''),
            'client_id'        => (string) ($cfg['client_id'] ?? ''),
            'client_secret'    => (string) ($cfg['client_secret'] ?? ''),
            'last_tested_at'   => $row['last_tested_at'] ?? null,
            'last_test_status' => $row['last_test_status'] ?? null,
        ];
    }

    private function baseUrls(string $env): array
    {
        if ($env === 'production') {
            return [
                'auth' => 'https://api-satusehat.kemkes.go.id/oauth2/v1',
                'fhir' => 'https://api-satusehat.kemkes.go.id/fhir-r4/v1',
            ];
        }

        return [
            'auth' => 'https://api-satusehat-stg.dto.kemkes.go.id/oauth2/v1',
            'fhir' => 'https://api-satusehat-stg.dto.kemkes.go.id/fhir-r4/v1',
        ];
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

    public function getAccessToken(): array
    {
        $cfg = $this->getConfig();
        if ($cfg['client_id'] === '' || $cfg['client_secret'] === '') {
            return ['ok' => false, 'message' => 'Client ID dan Client Secret SATUSEHAT belum diisi.'];
        }

        $urls = $this->baseUrls($cfg['environment']);
        $res  = $this->httpRequest(
            'POST',
            $urls['auth'] . '/accesstoken?grant_type=client_credentials',
            ['Content-Type: application/x-www-form-urlencoded'],
            http_build_query([
                'client_id'     => $cfg['client_id'],
                'client_secret' => $cfg['client_secret'],
            ])
        );

        $json = json_decode($res['body'], true);
        if ($res['code'] >= 200 && $res['code'] < 300 && ! empty($json['access_token'])) {
            return ['ok' => true, 'token' => $json['access_token'], 'fhir_url' => $urls['fhir']];
        }

        $err = $res['error'] ?: ($json['issue'][0]['details']['text'] ?? $json['error_description'] ?? ('HTTP ' . $res['code']));

        return ['ok' => false, 'message' => 'Gagal otentikasi SATUSEHAT: ' . $err, 'raw' => $res['body']];
    }

    public function testConnection(): array
    {
        $cfg = $this->getConfig();
        if ($cfg['environment'] === 'simulation') {
            $now = date('Y-m-d H:i:s');
            $this->db->table('integration_configs')
                ->where('branch_id', $this->branchId)
                ->where('provider', 'satusehat')
                ->update(['last_tested_at' => $now, 'last_test_status' => 'connected', 'updated_at' => $now]);

            return ['ok' => true, 'message' => 'Koneksi OAuth2 SATUSEHAT (Mode Simulasi Lokal) berhasil.'];
        }

        $auth = $this->getAccessToken();
        $now  = date('Y-m-d H:i:s');

        $this->db->table('integration_configs')
            ->where('branch_id', $this->branchId)
            ->where('provider', 'satusehat')
            ->update([
                'last_tested_at'   => $now,
                'last_test_status' => $auth['ok'] ? 'connected' : 'failed',
                'updated_at'       => $now,
            ]);

        return $auth['ok']
            ? ['ok' => true, 'message' => 'Koneksi OAuth2 SATUSEHAT berhasil (' . strtoupper($this->getConfig()['environment']) . ').']
            : $auth;
    }

    public function lookupPatientByNik(string $nik, ?int $patientId = null): array
    {
        $cfg = $this->getConfig();
        if ($cfg['environment'] === 'simulation') {
            $ihsId = 'P' . strtoupper(substr(md5($nik), 0, 10));
            $simBody = json_encode(['resourceType' => 'Bundle', 'total' => 1, 'entry' => [['resource' => ['id' => $ihsId]]]], JSON_UNESCAPED_UNICODE);
            $this->logTransaction('Patient', null, $patientId, 'SIMULATION://fhir-r4/v1/Patient?nik=' . $nik, 'GET', null, 200, $simBody, $ihsId, 'success', null);
            if ($patientId) {
                $this->db->table('patients')->where('id', $patientId)->update(['ihs_patient_id' => $ihsId]);
            }

            return ['ok' => true, 'ihs_id' => $ihsId, 'message' => '[SIMULASI] IHS Pasien ditemukan: ' . $ihsId];
        }

        $auth = $this->getAccessToken();
        if (! $auth['ok']) {
            return $auth;
        }

        $endpoint = $auth['fhir_url'] . '/Patient?identifier=' . urlencode('https://fhir.kemkes.go.id/id/nik|' . $nik);
        $res      = $this->httpRequest('GET', $endpoint, [
            'Authorization: Bearer ' . $auth['token'],
            'Accept: application/json',
        ]);

        $json  = json_decode($res['body'], true);
        $ihsId = $json['entry'][0]['resource']['id'] ?? null;
        $ok    = $res['code'] >= 200 && $res['code'] < 300 && ! empty($ihsId);

        $this->logTransaction('Patient', null, $patientId, $endpoint, 'GET', null, $res['code'], $res['body'], $ihsId, $ok ? 'success' : 'failed', $ok ? null : ($res['error'] ?: 'Patient IHS tidak ditemukan'));

        if ($ok && $patientId) {
            $this->db->table('patients')->where('id', $patientId)->update(['ihs_patient_id' => $ihsId]);
        }

        return $ok
            ? ['ok' => true, 'ihs_id' => $ihsId, 'message' => 'IHS Pasien ditemukan: ' . $ihsId]
            : ['ok' => false, 'message' => 'IHS Pasien tidak ditemukan di SATUSEHAT (HTTP ' . $res['code'] . ').'];
    }

    public function pushVisitEncounter(int $visitId): array
    {
        $cfg = $this->getConfig();
        if (! $cfg['is_enabled']) {
            return ['ok' => false, 'message' => 'Bridging SATUSEHAT belum diaktifkan pada pengaturan cabang ini.'];
        }

        $visit = $this->db->table('visits v')
            ->select('v.*, p.full_name as patient_name, p.nik, p.ihs_patient_id, pol.name as poly_name, pol.satusehat_location_id, d.full_name as doctor_name, d.ihs_practitioner_id')
            ->join('patients p', 'p.id = v.patient_id')
            ->join('polyclinics pol', 'pol.id = v.polyclinic_id')
            ->join('doctors d', 'd.id = v.doctor_id')
            ->where('v.id', $visitId)
            ->where('v.branch_id', $this->branchId)
            ->get()
            ->getRowArray();

        if (! $visit) {
            return ['ok' => false, 'message' => 'Data kunjungan tidak ditemukan.'];
        }

        if ($cfg['environment'] === 'simulation') {
            $patientIhs = (string) ($visit['ihs_patient_id'] ?? '');
            if ($patientIhs === '') {
                $patientIhs = 'P' . strtoupper(substr(md5((string) ($visit['nik'] ?: $visit['patient_id'])), 0, 10));
                $this->db->table('patients')->where('id', (int) $visit['patient_id'])->update(['ihs_patient_id' => $patientIhs]);
            }
            $encId = 'SIM-ENC-' . strtoupper(substr(md5($visit['no_registrasi'] . time()), 0, 12));
            $simPayload = json_encode(['resourceType' => 'Encounter', 'status' => 'finished', 'subject' => 'Patient/' . $patientIhs], JSON_UNESCAPED_UNICODE);
            $simResp    = json_encode(['resourceType' => 'Encounter', 'id' => $encId, 'status' => 'finished'], JSON_UNESCAPED_UNICODE);
            $this->logTransaction('Encounter', $visitId, (int) $visit['patient_id'], 'SIMULATION://fhir-r4/v1/Encounter', 'POST', $simPayload, 201, $simResp, $encId, 'success', null);
            $this->db->table('visits')->where('id', $visitId)->update(['encounter_ihs_id' => $encId]);

            return ['ok' => true, 'encounter_id' => $encId, 'message' => '[SIMULASI] Encounter berhasil dikirim ke SATUSEHAT (' . $encId . ').'];
        }

        $auth = $this->getAccessToken();
        if (! $auth['ok']) {
            return $auth;
        }

        $patientIhs = (string) ($visit['ihs_patient_id'] ?? '');
        if ($patientIhs === '' && ! empty($visit['nik'])) {
            $lookup = $this->lookupPatientByNik((string) $visit['nik'], (int) $visit['patient_id']);
            if ($lookup['ok']) {
                $patientIhs = $lookup['ihs_id'];
            }
        }

        $orgId = $cfg['org_id'] ?: '1000001';
        $startIso = date('c', strtotime($visit['visit_datetime'] ?: 'now'));
        $endIso   = date('c', strtotime($visit['finished_at'] ?: 'now'));

        $payload = [
            'resourceType' => 'Encounter',
            'status'       => 'finished',
            'class'        => [
                'system'  => 'http://terminology.hl7.org/CodeSystem/v3-ActCode',
                'code'    => ($visit['visit_type'] ?? 'rawat_jalan') === 'igd' ? 'EMER' : 'AMB',
                'display' => ($visit['visit_type'] ?? 'rawat_jalan') === 'igd' ? 'emergency' : 'ambulatory',
            ],
            'subject' => [
                'reference' => 'Patient/' . ($patientIhs ?: 'UNKNOWN'),
                'display'   => $visit['patient_name'],
            ],
            'participant' => [[
                'type' => [[
                    'coding' => [[
                        'system'  => 'http://terminology.hl7.org/CodeSystem/v3-ParticipationType',
                        'code'    => 'ATND',
                        'display' => 'attender',
                    ]],
                ]],
                'individual' => [
                    'reference' => 'Practitioner/' . ($visit['ihs_practitioner_id'] ?: 'UNKNOWN'),
                    'display'   => $visit['doctor_name'],
                ],
            ]],
            'period' => [
                'start' => $startIso,
                'end'   => $endIso,
            ],
            'location' => [[
                'location' => [
                    'reference' => 'Location/' . ($visit['satusehat_location_id'] ?: 'UNKNOWN'),
                    'display'   => $visit['poly_name'],
                ],
            ]],
            'statusHistory' => [[
                'status' => 'finished',
                'period' => ['start' => $startIso, 'end' => $endIso],
            ]],
            'serviceProvider' => [
                'reference' => 'Organization/' . $orgId,
            ],
            'identifier' => [[
                'system' => 'http://sys-ids.kemkes.go.id/encounter/' . $orgId,
                'value'  => $visit['no_registrasi'],
            ]],
        ];

        $endpoint    = $auth['fhir_url'] . '/Encounter';
        $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE);
        $res         = $this->httpRequest('POST', $endpoint, [
            'Authorization: Bearer ' . $auth['token'],
            'Content-Type: application/json',
        ], $payloadJson);

        $json  = json_decode($res['body'], true);
        $encId = $json['id'] ?? null;
        $ok    = $res['code'] >= 200 && $res['code'] < 300 && ! empty($encId);

        $this->logTransaction(
            'Encounter',
            $visitId,
            (int) $visit['patient_id'],
            $endpoint,
            'POST',
            $payloadJson,
            $res['code'],
            $res['body'],
            $encId,
            $ok ? 'success' : 'failed',
            $ok ? null : ($res['error'] ?: ($json['issue'][0]['diagnostics'] ?? ('HTTP ' . $res['code'])))
        );

        if ($ok) {
            $this->db->table('visits')->where('id', $visitId)->update(['encounter_ihs_id' => $encId]);
            return ['ok' => true, 'encounter_id' => $encId, 'message' => 'Encounter berhasil dikirim ke SATUSEHAT (' . $encId . ').'];
        }

        return ['ok' => false, 'message' => 'Gagal kirim Encounter ke SATUSEHAT (HTTP ' . $res['code'] . '). Cek detail di Log Bridging.'];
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
            'provider'        => 'satusehat',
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
