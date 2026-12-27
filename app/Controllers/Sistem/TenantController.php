<?php

namespace App\Controllers\Sistem;

use App\Controllers\BaseController;

use App\Libraries\TenantService;

class TenantController extends BaseController
{
    private function guardCentralAdmin()
    {
        if ((string) $this->session->get('tenant_db') !== '') {
            return redirect()->to('/dashboard')->with('error', 'Kelola Tenant hanya tersedia dari akun Pusat (Central Admin).');
        }
        if ((string) $this->session->get('role') !== 'admin') {
            return redirect()->to('/dashboard')->with('error', 'Akses ditolak.');
        }

        return null;
    }

    public function index()
    {
        if ($redir = $this->guardCentralAdmin()) {
            return $redir;
        }

        TenantService::ensureTenantsTable();
        $central         = TenantService::connectCentral();
        $tenants         = $central->table('tenants')->where('is_active', 1)->orderBy('id', 'DESC')->get()->getResultArray();
        $archivedTenants = $central->table('tenants')->where('is_active', 0)->orderBy('updated_at', 'DESC')->get()->getResultArray();
        $plans           = $central->table('saas_plans')->where('is_active', 1)->orderBy('duration_days', 'ASC')->get()->getResultArray();
        $billingLogs = $central->table('saas_billing_logs')->orderBy('id', 'DESC')->limit(50)->get()->getResultArray();

        $migFiles = glob(APPPATH . 'Database/Migrations/*.php') ?: [];
        $migrations = array_map(static fn ($f) => basename($f, '.php'), $migFiles);
        rsort($migrations);

        $nocStats = [
            'php_version'   => PHP_VERSION,
            'server_time'   => date('d M Y H:i:s'),
            'disk_free_gb'  => round((float) @disk_free_space(ROOTPATH) / 1073741824, 2),
            'total_tenants' => count($tenants),
            'active_tenants'=> count(array_filter($tenants, static fn ($t) => $t['status'] === 'active')),
            'central_tables'=> count($central->listTables()),
        ];

        return view('tenants/index', $this->sharedViewData([
            'pageTitle'       => 'Manajemen Tenant (Multi-Database)',
            'pageSubtitle'    => 'Daftarkan klinik client, atur masa langganan, & saklar global maintenance mode',
            'tenants'         => $tenants,
            'archivedTenants' => $archivedTenants,
            'plans'           => $plans,
            'billingLogs'  => $billingLogs,
            'migrations'   => $migrations,
            'nocStats'     => $nocStats,
            'telegram'     => TenantService::getTelegramConfig(),
            'centralDb'    => TenantService::getCentralDbName(),
            'maintenance'  => TenantService::getMaintenanceState(),
            'broadcast'    => TenantService::getBroadcastState(),
        ]));
    }

    public function store()
    {
        if ($redir = $this->guardCentralAdmin()) {
            return $redir;
        }

        $res = TenantService::provisionTenant($this->request->getPost());

        return $res['ok']
            ? redirect()->to('/tenants')->with('success', $res['message'])
            : redirect()->to('/tenants')->with('error', $res['message']);
    }

    public function update(int $id)
    {
        if ($redir = $this->guardCentralAdmin()) {
            return $redir;
        }

        $res = TenantService::updateTenant($id, $this->request->getPost());

        return $res['ok']
            ? redirect()->to('/tenants')->with('success', $res['message'])
            : redirect()->to('/tenants')->with('error', $res['message']);
    }

    public function syncAll()
    {
        if ($redir = $this->guardCentralAdmin()) {
            return $redir;
        }

        $results = TenantService::syncAllTenants();
        $okCount = count(array_filter($results, static fn ($r) => $r['ok']));
        $failCount = count($results) - $okCount;

        if ($results === []) {
            return $this->jsonSuccess('Belum ada tenant aktif untuk disinkronkan.', ['results' => []]);
        }

        $msg = "Sinkronisasi selesai: {$okCount} tenant berhasil, {$failCount} gagal.";
        if ($failCount > 0) {
            $errDetails = array_map(
                static fn ($r) => $r['code'] . ': ' . $r['message'],
                array_filter($results, static fn ($r) => ! $r['ok'])
            );
            $msg .= ' (' . implode(' | ', $errDetails) . ')';
        }

        return $failCount === 0
            ? $this->jsonSuccess($msg, ['results' => $results])
            : $this->jsonError($msg, 422, ['results' => $results]);
    }

    public function toggleStatus(int $id)
    {
        if ($redir = $this->guardCentralAdmin()) {
            return $redir;
        }

        TenantService::ensureTenantsTable();
        $central = TenantService::connectCentral();
        $tenant  = $central->table('tenants')->where('id', $id)->get()->getRowArray();
        if (! $tenant) {
            return redirect()->to('/tenants')->with('error', 'Tenant tidak ditemukan.');
        }

        $newStatus = $tenant['status'] === 'active' ? 'suspended' : 'active';
        $central->table('tenants')->where('id', $id)->update([
            'status'     => $newStatus,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('/tenants')->with('success', 'Status tenant ' . $tenant['name'] . ' diubah menjadi ' . strtoupper($newStatus) . '.');
    }

    public function delete(int $id)
    {
        if ($redir = $this->guardCentralAdmin()) {
            return $redir;
        }

        $res = TenantService::deleteTenant($id, false);

        return $res['ok']
            ? redirect()->to('/tenants')->with('success', $res['message'])
            : redirect()->to('/tenants')->with('error', $res['message']);
    }

    public function restore(int $id)
    {
        if ($redir = $this->guardCentralAdmin()) {
            return $redir;
        }

        $res = TenantService::restoreTenant($id);

        return $res['ok']
            ? redirect()->to('/tenants')->with('success', $res['message'])
            : redirect()->to('/tenants')->with('error', $res['message']);
    }

    public function enterTenant(int $id)
    {
        if ($redir = $this->guardCentralAdmin()) {
            return $redir;
        }

        TenantService::ensureTenantsTable();
        $central = TenantService::connectCentral();
        $tenant  = $central->table('tenants')->where('id', $id)->get()->getRowArray();
        if (! $tenant || $tenant['status'] !== 'active') {
            return redirect()->to('/tenants')->with('error', 'Tenant tidak ditemukan atau sedang nonaktif.');
        }

        $tenantDb   = TenantService::connectTenantFresh($tenant['db_name']);
        $mainBranch = $tenantDb->table('branches')->orderBy('is_main', 'DESC')->orderBy('id', 'ASC')->get()->getRowArray();
        $branchId   = $mainBranch ? (int) $mainBranch['id'] : 1;
        $tenantDb->close();

        $this->session->set([
            'tenant_code'      => $tenant['code'],
            'tenant_name'      => $tenant['name'],
            'tenant_db'        => $tenant['db_name'],
            'branch_id'        => $branchId,
            'active_branch_id' => $branchId,
        ]);

        return redirect()->to('/dashboard')->with('success', 'Berhasil masuk ke workspace tenant: ' . $tenant['name']);
    }

    public function exitTenant()
    {
        if (strtolower((string) $this->session->get('username')) !== 'dev') {
            return redirect()->to('/dashboard')->with('error', 'Akses ditolak. Hanya akun Dev yang dapat kembali ke Database Pusat.');
        }

        $this->session->remove(['tenant_code', 'tenant_name', 'tenant_db']);
        TenantService::switchToDatabase(TenantService::getCentralDbName());
        $central    = TenantService::connectCentral();
        $mainBranch = $central->table('branches')->orderBy('is_main', 'DESC')->orderBy('id', 'ASC')->get()->getRowArray();
        $branchId   = $mainBranch ? (int) $mainBranch['id'] : 1;

        $this->session->set([
            'branch_id'        => $branchId,
            'active_branch_id' => $branchId,
        ]);

        return redirect()->to('/tenants')->with('success', 'Kembali ke Database Pusat.');
    }

    public function updateSubscription(int $id)
    {
        if ($redir = $this->guardCentralAdmin()) {
            return $redir;
        }

        TenantService::ensureTenantsTable();
        $central = TenantService::connectCentral();
        $tenant  = $central->table('tenants')->where('id', $id)->get()->getRowArray();
        if (! $tenant) {
            return redirect()->to('/tenants')->with('error', 'Tenant tidak ditemukan.');
        }

        $planName    = trim((string) ($this->request->getPost('plan_name') ?: $tenant['plan_name'] ?: 'Pro'));
        $expiredAt   = trim((string) $this->request->getPost('expired_at'));
        $status      = (string) ($this->request->getPost('status') ?: 'active');
        $fee         = max(0, (float) $this->request->getPost('renewal_fee'));
        $normalPrice = max($fee, (float) $this->request->getPost('normal_price'));
        $discAmount  = max(0, $normalPrice - $fee);
        $payMethod   = trim((string) ($this->request->getPost('payment_method') ?: 'Transfer Bank'));
        $notes       = trim((string) $this->request->getPost('notes'));
        $days        = max(0, (int) $this->request->getPost('duration_days'));

        $central->table('tenants')->where('id', $id)->update([
            'plan_name'  => $planName,
            'expired_at' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $expiredAt) ? $expiredAt : null,
            'status'     => in_array($status, ['active', 'suspended'], true) ? $status : 'active',
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        if ($fee > 0 || $days > 0) {
            $central->table('saas_billing_logs')->insert([
                'invoice_no'      => 'INV-REN-' . date('YmdHis'),
                'tenant_id'       => $id,
                'tenant_code'     => $tenant['code'],
                'tenant_name'     => $tenant['name'],
                'tenant_phone'    => $tenant['phone'] ?? null,
                'plan_name'       => $planName,
                'duration_days'   => $days > 0 ? $days : 30,
                'new_expired_at'  => preg_match('/^\d{4}-\d{2}-\d{2}$/', $expiredAt) ? $expiredAt : null,
                'normal_price'    => $normalPrice,
                'discount_amount' => $discAmount,
                'amount'          => $fee,
                'type'            => 'perpanjangan',
                'notes'           => ($notes !== '' ? $notes . ' • ' : '') . $payMethod,
                'created_at'      => date('Y-m-d H:i:s'),
            ]);
        }

        // Sync schema & dev user on this tenant DB as well
        try {
            $tDb = TenantService::connectTenantFresh($tenant['db_name']);
            TenantService::syncDevUser($tDb);
            $tDb->close();
        } catch (\Throwable $e) {
            // Ignore if DB unreachable
        }

        return redirect()->to('/tenants')->with('success', 'Lisensi & paket langganan ' . $tenant['name'] . ' berhasil diperbarui.');
    }

    public function storePlan()
    {
        if ($redir = $this->guardCentralAdmin()) {
            return $redir;
        }
        TenantService::ensureTenantsTable();
        $planId = (int) $this->request->getPost('plan_id');
        $name   = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->to('/tenants')->with('error', 'Nama paket wajib diisi.');
        }

        $badgeColor = (string) ($this->request->getPost('badge_color') ?: 'primary');
        if (! in_array($badgeColor, ['primary', 'warning', 'success', 'dark', 'info', 'danger'], true)) {
            $badgeColor = 'primary';
        }

        $data = [
            'name'          => $name,
            'duration_days' => max(1, (int) $this->request->getPost('duration_days')),
            'price'         => max(0, (float) $this->request->getPost('price')),
            'description'   => trim((string) $this->request->getPost('description')) ?: null,
            'badge_color'   => $badgeColor,
        ];

        $central = TenantService::connectCentral();
        if ($planId > 0) {
            $central->table('saas_plans')->where('id', $planId)->update($data);
            return redirect()->to('/tenants')->with('success', 'Paket "' . $name . '" berhasil diperbarui.');
        }

        $data['is_active']  = 1;
        $data['created_at'] = date('Y-m-d H:i:s');
        $central->table('saas_plans')->insert($data);

        return redirect()->to('/tenants')->with('success', 'Master paket "' . $name . '" berhasil ditambahkan.');
    }

    public function deletePlan(int $id)
    {
        if ($redir = $this->guardCentralAdmin()) {
            return $redir;
        }
        TenantService::ensureTenantsTable();
        TenantService::connectCentral()->table('saas_plans')->where('id', $id)->delete();

        return redirect()->to('/tenants')->with('success', 'Master paket berhasil dihapus.');
    }

    public function saveTelegram()
    {
        if ($redir = $this->guardCentralAdmin()) {
            return $redir;
        }
        TenantService::saveTelegramConfig(
            (int) $this->request->getPost('enabled') === 1,
            (string) $this->request->getPost('bot_token'),
            (string) $this->request->getPost('chat_id')
        );

        return redirect()->to('/tenants')->with('success', 'Pengaturan Bot Alert Telegram berhasil disimpan.');
    }

    public function testTelegram()
    {
        if ($redir = $this->guardCentralAdmin()) {
            return $this->jsonError('Akses ditolak.', 403);
        }
        $token = trim((string) $this->request->getPost('bot_token'));
        $chat  = trim((string) $this->request->getPost('chat_id'));
        $res   = TenantService::sendTelegramMessage(
            "<b>[SIMKLINIK NOC]</b>\nTes koneksi Bot Alert Server berhasil pada " . date('d M Y H:i:s'),
            $token !== '' ? $token : null,
            $chat !== '' ? $chat : null
        );
        if ($res['ok'] && $token !== '' && $chat !== '') {
            TenantService::saveTelegramConfig(true, $token, $chat);
        }

        return $res['ok'] ? $this->jsonSuccess($res['message']) : $this->jsonError($res['message']);
    }

    public function syncDevOnly()
    {
        if ($redir = $this->guardCentralAdmin()) {
            return $this->jsonError('Akses ditolak.', 403);
        }
        $res = TenantService::syncDevAllTenants();

        return $this->jsonSuccess("Akun dev berhasil disinkronkan ke {$res['ok_count']} database tenant ({$res['fail_count']} gagal).");
    }

    public function backupTenant(int $id)
    {
        if ($redir = $this->guardCentralAdmin()) {
            return $redir;
        }
        TenantService::ensureTenantsTable();
        $tenant = TenantService::connectCentral()->table('tenants')->where('id', $id)->get()->getRowArray();
        if (! $tenant) {
            return redirect()->to('/tenants')->with('error', 'Tenant tidak ditemukan.');
        }

        $sql      = TenantService::exportDatabaseSql($tenant['db_name']);
        $filename = 'backup_' . $tenant['code'] . '_' . date('Ymd_His') . '.sql';

        $this->audit->log('EXPORT_BACKUP', 'tenants', $id, 'Mengunduh backup SQL tenant: ' . $tenant['code'] . ' (' . $tenant['db_name'] . ')');

        return $this->response
            ->setHeader('Content-Type', 'application/sql')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($sql);
    }

    public function toggleMaintenance()
    {
        if ($redir = $this->guardCentralAdmin()) {
            return $redir;
        }

        $enabled = (int) $this->request->getPost('enabled') === 1;
        $message = trim((string) $this->request->getPost('message'));
        TenantService::setMaintenanceState($enabled, $message);

        $statusText = $enabled
            ? 'Global Maintenance Mode DIAKTIFKAN. Seluruh tenant terkunci sementara (akun dev tetap dapat masuk).'
            : 'Global Maintenance Mode DINONAKTIFKAN. Seluruh tenant kembali normal.';

        return redirect()->to('/tenants')->with('success', $statusText);
    }

    public function saveBroadcast()
    {
        if ($redir = $this->guardCentralAdmin()) {
            return $redir;
        }

        $enabled = (int) $this->request->getPost('enabled') === 1;
        $level   = (string) ($this->request->getPost('level') ?: 'warning');
        $message = trim((string) $this->request->getPost('message'));

        TenantService::setBroadcastState($enabled, $message, $level);

        $msg = ($enabled && $message !== '')
            ? 'Broadcast pemberitahuan berhasil ditayangkan ke seluruh halaman & tenant.'
            : 'Broadcast pemberitahuan dinonaktifkan.';

        return redirect()->to('/tenants')->with('success', $msg);
    }

    public function healthCheck()
    {
        try {
            $central = TenantService::connectCentral();
            $central->query('SELECT 1');
            $tenantCount = $central->tableExists('tenants')
                ? $central->table('tenants')->where('status', 'active')->countAllResults()
                : 0;

            return $this->response->setJSON([
                'status'         => 'ok',
                'service'        => 'SIMKLINIK SaaS',
                'database'       => 'connected',
                'active_tenants' => $tenantCount,
                'timestamp'      => date('c'),
            ]);
        } catch (\Throwable $e) {
            TenantService::sendEmergencyAlert(
                "🚨 <b>[SIMKLINIK ALERT - SERVER/DB OFFLINE]</b>\n"
                . "Endpoint: <code>/health</code>\n"
                . "Waktu: " . date('d M Y H:i:s') . " WIB"
            );

            return $this->response->setStatusCode(503)->setJSON([
                'status'  => 'error',
                'message' => 'Service unavailable',
            ]);
        }
    }

    public function nocStatus()
    {
        if ($redir = $this->guardCentralAdmin()) {
            return $redir;
        }
        $t0 = microtime(true);
        $centralOk = true;
        $centralTables = 0;
        try {
            TenantService::ensureTenantsTable();
            $central = TenantService::connectCentral();
            $central->query('SELECT 1');
            $centralTables = count($central->listTables());
            $tenants = $central->table('tenants')->orderBy('id', 'ASC')->get()->getResultArray();
        } catch (\Throwable $e) {
            $centralOk = false;
            $tenants   = [];
            TenantService::sendEmergencyAlert(
                "🚨 <b>[SIMKLINIK NOC - CENTRAL DB OFFLINE]</b>\n"
                . "Error: " . htmlspecialchars($e->getMessage()) . "\n"
                . "Waktu: " . date('d M Y H:i:s') . " WIB"
            );
        }
        $centralLatencyMs = round((microtime(true) - $t0) * 1000, 1);

        $tenantHealth = [];
        $allTenantsOk = true;
        foreach ($tenants as $t) {
            $s0 = microtime(true);
            $ok = true;
            $tablesCount = 0;
            $errMsg = null;
            try {
                $tDb = TenantService::connectTenantFresh($t['db_name']);
                $tDb->query('SELECT 1');
                $tablesCount = count($tDb->listTables());
                $tDb->close();
            } catch (\Throwable $e) {
                $ok = false;
                $allTenantsOk = false;
                $errMsg = $e->getMessage();
                TenantService::sendEmergencyAlert(
                    "⚠️ <b>[SIMKLINIK NOC - TENANT DB OFFLINE]</b>\n"
                    . "Tenant: <b>" . htmlspecialchars($t['name']) . "</b> (<code>" . htmlspecialchars($t['db_name']) . "</code>)\n"
                    . "Error: " . htmlspecialchars($errMsg) . "\n"
                    . "Waktu: " . date('d M Y H:i:s') . " WIB"
                );
            }
            $lat = round((microtime(true) - $s0) * 1000, 1);
            $tenantHealth[] = array_merge($t, [
                'db_ok'        => $ok,
                'latency_ms'   => $lat,
                'tables_count' => $tablesCount,
                'error'        => $errMsg,
            ]);
        }

        $diskFree  = (float) @disk_free_space(ROOTPATH);
        $diskTotal = (float) @disk_total_space(ROOTPATH);
        $diskUsedPct = $diskTotal > 0 ? round((($diskTotal - $diskFree) / $diskTotal) * 100, 1) : 0;

        return view('tenants/noc_status', [
            'centralOk'        => $centralOk,
            'centralDb'        => TenantService::getCentralDbName(),
            'centralTables'    => $centralTables,
            'centralLatencyMs' => $centralLatencyMs,
            'allOperational'   => $centralOk && $allTenantsOk,
            'tenantHealth'     => $tenantHealth,
            'maintenance'      => TenantService::getMaintenanceState(),
            'broadcast'        => TenantService::getBroadcastState(),
            'telegram'         => TenantService::getTelegramConfig(),
            'diskFreeGb'       => round($diskFree / 1073741824, 2),
            'diskTotalGb'      => round($diskTotal / 1073741824, 2),
            'diskUsedPct'      => $diskUsedPct,
            'memUsageMb'       => round(memory_get_usage(true) / 1048576, 1),
        ]);
    }
}
