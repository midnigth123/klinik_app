<?php

namespace App\Commands;

use App\Libraries\BpjsPcareService;
use App\Libraries\SatuSehatService;
use App\Libraries\TenantService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\BaseConnection;
use Throwable;

class RetryBridging extends BaseCommand
{
    protected $group       = 'Bridging';
    protected $name        = 'bridging:retry';
    protected $description = 'Mengirim ulang log bridging SATUSEHAT/BPJS yang gagal dengan exponential backoff (maks 3x).';

    public function run(array $params)
    {
        $central = TenantService::connectCentral();
        $this->processDb($central, 'central');

        if ($central->tableExists('tenants')) {
            $tenants = $central->table('tenants')
                ->where('status', 'active')
                ->where('is_active', 1)
                ->get()
                ->getResultArray();
            foreach ($tenants as $t) {
                try {
                    $tdb = TenantService::connectTenantFresh($t['db_name']);
                    $this->processDb($tdb, $t['code']);
                    $tdb->close();
                } catch (Throwable $e) {
                    CLI::error("[{$t['code']}] Gagal koneksi DB: " . $e->getMessage());
                }
            }
        }
    }

    private function processDb(BaseConnection $db, string $label): void
    {
        if (! $db->tableExists('bridging_logs')) {
            return;
        }
        if (! $db->fieldExists('retry_count', 'bridging_logs')) {
            $db->query("ALTER TABLE `bridging_logs` ADD COLUMN `retry_count` TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER `status`");
        }
        if (! $db->fieldExists('next_retry_at', 'bridging_logs')) {
            $db->query("ALTER TABLE `bridging_logs` ADD COLUMN `next_retry_at` DATETIME NULL AFTER `retry_count`");
        }

        $now  = date('Y-m-d H:i:s');
        $rows = $db->table('bridging_logs')
            ->where('status', 'failed')
            ->where('retry_count <', 3)
            ->groupStart()
                ->where('next_retry_at IS NULL', null, false)
                ->orWhere('next_retry_at <=', $now)
            ->groupEnd()
            ->orderBy('id', 'ASC')
            ->limit(25)
            ->get()
            ->getResultArray();

        if ($rows === []) {
            return;
        }

        TenantService::switchToDatabase($db->getDatabase());
        foreach ($rows as $row) {
            $attempt = ((int) $row['retry_count']) + 1;
            $ok      = false;
            $errMsg  = '';

            try {
                if (($row['provider'] ?? '') === 'satusehat' && ! empty($row['visit_id'])) {
                    $res = (new SatuSehatService((int) $row['branch_id']))->syncVisit((int) $row['visit_id']);
                    $ok  = ! empty($res['ok']);
                    $errMsg = (string) ($res['message'] ?? '');
                } elseif (($row['provider'] ?? '') === 'bpjs_pcare' && ! empty($row['visit_id'])) {
                    $res = (new BpjsPcareService((int) $row['branch_id']))->registerVisit((int) $row['visit_id']);
                    $ok  = ! empty($res['ok']);
                    $errMsg = (string) ($res['message'] ?? '');
                }
            } catch (Throwable $e) {
                $errMsg = $e->getMessage();
            }

            $backoffMinutes = (int) pow(2, $attempt) * 5; // 10m, 20m, 40m
            $db->table('bridging_logs')->where('id', (int) $row['id'])->update([
                'status'        => $ok ? 'retried_ok' : 'failed',
                'retry_count'   => $attempt,
                'next_retry_at' => $ok ? null : date('Y-m-d H:i:s', strtotime("+{$backoffMinutes} minutes")),
                'error_message' => $ok ? null : ($errMsg ?: $row['error_message']),
                'updated_at'    => date('Y-m-d H:i:s'),
            ]);
            CLI::write("[{$label}] Log #{$row['id']} ({$row['provider']}) attempt #{$attempt}: " . ($ok ? 'OK' : 'FAIL'));
        }
    }
}
