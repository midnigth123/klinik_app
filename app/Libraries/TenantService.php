<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\MigrationRunner;
use Config\Database;
use Throwable;

class TenantService
{
    private static ?string $centralDbName = null;
    private static bool $tenantsTableEnsured = false;

    public static function getCentralDbName(): string
    {
        if (self::$centralDbName === null) {
            self::$centralDbName = (string) (config('Database')->default['database'] ?? 'db_klinik');
        }

        return self::$centralDbName;
    }

    public static function connectCentral(): BaseConnection
    {
        $centralDb = self::getCentralDbName();
        $db        = Database::connect();
        $db->setDatabase($centralDb);

        return $db;
    }

    public static function connectTenantFresh(string $dbName): BaseConnection
    {
        $cfg             = config('Database')->default;
        $cfg['database'] = $dbName;

        return Database::connect($cfg, false);
    }

    private static function runMigrationsOn(BaseConnection $tenantDb): void
    {
        $centralDbName = self::getCentralDbName();
        $central       = self::connectCentral();
        $tables        = $central->listTables();

        $tenantDb->query('SET FOREIGN_KEY_CHECKS=0');
        foreach ($tables as $table) {
            if ($table === 'tenants' || ! preg_match('/^[a-zA-Z0-9_]+$/', (string) $table)) {
                continue;
            }
            if (! $tenantDb->tableExists($table)) {
                $tenantDb->query("CREATE TABLE IF NOT EXISTS `{$table}` LIKE `{$centralDbName}`.`{$table}`");
            } else {
                // Sync any newly added columns from central DB to existing tenant table
                $centralCols = $central->query("SHOW COLUMNS FROM `{$centralDbName}`.`{$table}`")->getResultArray();
                $tenantCols  = array_column($tenantDb->query("SHOW COLUMNS FROM `{$table}`")->getResultArray(), 'Field');
                foreach ($centralCols as $col) {
                    if (! preg_match('/^[a-zA-Z0-9_]+$/', (string) ($col['Field'] ?? ''))) {
                        continue;
                    }
                    if (! in_array($col['Field'], $tenantCols, true)) {
                        $nullSql    = ($col['Null'] === 'NO') ? 'NOT NULL' : 'NULL';
                        $defaultSql = $col['Default'] !== null ? ('DEFAULT ' . $tenantDb->escape($col['Default'])) : ($col['Null'] === 'YES' ? 'DEFAULT NULL' : '');
                        $tenantDb->query("ALTER TABLE `{$table}` ADD COLUMN `{$col['Field']}` {$col['Type']} {$nullSql} {$defaultSql}");
                    }
                }
            }
        }
        $tenantDb->query('SET FOREIGN_KEY_CHECKS=1');
    }

    private static function seedTenantDefaults(BaseConnection $tenantDb, string $name, string $adminUser, string $adminPass, string $clinicMode = 'umum'): void
    {
        $now = date('Y-m-d H:i:s');
        $centralDbName = self::getCentralDbName();

        $mainBranch = $tenantDb->table('branches')->orderBy('is_main', 'DESC')->orderBy('id', 'ASC')->get()->getRowArray();
        if (! $mainBranch) {
            $tenantDb->table('branches')->insert([
                'code'       => 'PUSAT',
                'name'       => $name . ' (Pusat)',
                'is_main'    => 1,
                'is_active'  => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $branchId = (int) $tenantDb->insertID();
        } else {
            $branchId = (int) $mainBranch['id'];
        }

        if ($tenantDb->table('clinic_settings')->countAllResults() === 0) {
            $tenantDb->table('clinic_settings')->insert([
                'branch_id'           => $branchId,
                'clinic_name'         => $name,
                'clinic_tagline'      => $clinicMode === 'gigi' ? 'Klinik Gigi & Perawatan Dental Terpadu' : 'Pelayanan Kesehatan Profesional & Terintegrasi',
                'is_igd_enabled'      => $clinicMode === 'gigi' ? 0 : 1,
                'rm_prefix'           => 'RM',
                'rm_digits'           => 6,
                'queue_voice_enabled' => 1,
                'bpjs_bridging_mode'  => 'manual',
                'updated_at'          => $now,
            ]);
        }

        if ($tenantDb->table('users')->where('username', $adminUser)->countAllResults() === 0
            && $tenantDb->table('users')->where('role', 'admin')->where('username !=', 'dev')->countAllResults() === 0
        ) {
            $safeAdminEmail = strtolower(preg_replace('/[^a-zA-Z0-9._-]/', '', $adminUser)) ?: 'admin';
            $tenantDb->table('users')->insert([
                'branch_id'     => $branchId,
                'username'      => $adminUser,
                'email'         => $safeAdminEmail . '@klinik.local',
                'full_name'     => 'Administrator ' . $name,
                'role'          => 'admin',
                'password_hash' => password_hash($adminPass, PASSWORD_BCRYPT),
                'is_active'     => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }

        if ($tenantDb->table('role_permissions')->countAllResults() === 0) {
            $centralRows = $tenantDb->query("SELECT * FROM `{$centralDbName}`.`role_permissions`")->getResultArray();
            if ($centralRows !== []) {
                foreach ($centralRows as &$rp) {
                    unset($rp['id']);
                }
                $tenantDb->table('role_permissions')->insertBatch($centralRows);
            }
        }

        if ($tenantDb->table('icd10_codes')->countAllResults() === 0) {
            $icdRows = $tenantDb->query("SELECT * FROM `{$centralDbName}`.`icd10_codes`")->getResultArray();
            if ($icdRows !== []) {
                foreach ($icdRows as &$ic) {
                    unset($ic['id']);
                }
                $tenantDb->table('icd10_codes')->insertBatch($icdRows);
            }
        }

        self::syncDevUser($tenantDb);
    }

    public static function syncDevUser(BaseConnection $tenantDb): void
    {
        $central = self::connectCentral();
        $now     = date('Y-m-d H:i:s');

        // Ensure 'dev' account exists in Central DB
        $centralDev = $central->table('users')->where('username', 'dev')->get()->getRowArray();
        if (! $centralDev) {
            $mainBranch = $central->table('branches')->orderBy('is_main', 'DESC')->orderBy('id', 'ASC')->get()->getRowArray();
            $devPass    = (string) env('saas.dev_default_password', '');
            if ($devPass === '') {
                $devPass = bin2hex(random_bytes(12));
            }
            $central->table('users')->insert([
                'branch_id'     => $mainBranch ? (int) $mainBranch['id'] : 1,
                'username'      => 'dev',
                'email'         => 'dev@klinik.local',
                'full_name'     => 'Developer Support (Admin)',
                'role'          => 'admin',
                'password_hash' => password_hash($devPass, PASSWORD_BCRYPT),
                'is_active'     => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
            $centralDev = $central->table('users')->where('username', 'dev')->get()->getRowArray();
        }

        if (! $centralDev) {
            return;
        }

        $tenantBranch = $tenantDb->table('branches')->orderBy('is_main', 'DESC')->orderBy('id', 'ASC')->get()->getRowArray();
        $branchId     = $tenantBranch ? (int) $tenantBranch['id'] : 1;

        $existingDev = $tenantDb->table('users')->where('username', 'dev')->get()->getRowArray();
        if ($existingDev) {
            $tenantDb->table('users')->where('id', (int) $existingDev['id'])->update([
                'password_hash' => $centralDev['password_hash'],
                'role'          => 'admin',
                'is_active'     => 1,
                'updated_at'    => $now,
            ]);
        } else {
            $tenantDb->table('users')->insert([
                'branch_id'     => $branchId,
                'username'      => 'dev',
                'email'         => ! empty($centralDev['email']) ? $centralDev['email'] : 'dev@klinik.local',
                'full_name'     => $centralDev['full_name'] ?: 'Developer Support (Admin)',
                'role'          => 'admin',
                'password_hash' => $centralDev['password_hash'],
                'is_active'     => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }
    }

    public static function switchToDatabase(string $dbName): void
    {
        // Capture central DB name before switching
        self::getCentralDbName();

        $dbConfig = config('Database');
        $dbConfig->default['database'] = $dbName;

        $db = Database::connect();
        $db->setDatabase($dbName);
    }

    public static function ensureTenantsTable(): void
    {
        if (self::$tenantsTableEnsured) {
            return;
        }
        self::$tenantsTableEnsured = true;
        $db = self::connectCentral();
        if (! $db->tableExists('tenants')) {
            $db->query("CREATE TABLE IF NOT EXISTS `tenants` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `code` VARCHAR(50) NOT NULL,
                `name` VARCHAR(160) NOT NULL,
                `owner_name` VARCHAR(120) NULL,
                `phone` VARCHAR(40) NULL,
                `db_name` VARCHAR(80) NOT NULL,
                `clinic_mode` VARCHAR(30) NOT NULL DEFAULT 'umum',
                `plan_name` VARCHAR(60) NOT NULL DEFAULT 'Pro',
                `registration_fee` DECIMAL(15,2) NOT NULL DEFAULT 0,
                `expired_at` DATE NULL,
                `status` VARCHAR(20) NOT NULL DEFAULT 'active',
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `last_synced_at` DATETIME NULL,
                `created_at` DATETIME NULL,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_tenant_code` (`code`),
                UNIQUE KEY `uniq_tenant_db` (`db_name`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        } else {
            if (! $db->fieldExists('plan_name', 'tenants')) {
                $db->query("ALTER TABLE `tenants` ADD COLUMN `plan_name` VARCHAR(60) NOT NULL DEFAULT 'Pro' AFTER `db_name`");
            }
            if (! $db->fieldExists('clinic_mode', 'tenants')) {
                $db->query("ALTER TABLE `tenants` ADD COLUMN `clinic_mode` VARCHAR(30) NOT NULL DEFAULT 'umum' AFTER `db_name`");
            }
            if (! $db->fieldExists('registration_fee', 'tenants')) {
                $db->query("ALTER TABLE `tenants` ADD COLUMN `registration_fee` DECIMAL(15,2) NOT NULL DEFAULT 0 AFTER `plan_name`");
            }
            if (! $db->fieldExists('expired_at', 'tenants')) {
                $db->query("ALTER TABLE `tenants` ADD COLUMN `expired_at` DATE NULL AFTER `registration_fee`");
            }
            if (! $db->fieldExists('is_active', 'tenants')) {
                $db->query("ALTER TABLE `tenants` ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `status`");
            }
        }

        if (! $db->tableExists('saas_plans')) {
            $db->query("CREATE TABLE IF NOT EXISTS `saas_plans` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `name` VARCHAR(80) NOT NULL,
                `duration_days` INT NOT NULL DEFAULT 30,
                `price` DECIMAL(15,2) NOT NULL DEFAULT 0,
                `description` VARCHAR(255) NULL,
                `badge_color` VARCHAR(30) NOT NULL DEFAULT 'primary',
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NULL,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $now = date('Y-m-d H:i:s');
            $db->table('saas_plans')->insertBatch([
                ['name' => 'Trial 14 Hari', 'duration_days' => 14, 'price' => 0, 'description' => 'Uji coba gratis seluruh fitur klinik.', 'badge_color' => 'dark', 'is_active' => 1, 'created_at' => $now],
                ['name' => 'Paket 1 Bulan', 'duration_days' => 30, 'price' => 150000, 'description' => 'Cocok untuk klinik baru yang ingin mencoba efisiensi sistem.', 'badge_color' => 'primary', 'is_active' => 1, 'created_at' => $now],
                ['name' => 'Paket 3 Bulan', 'duration_days' => 90, 'price' => 400000, 'description' => 'Hemat Rp 50.000 untuk kelancaran operasional triwulan.', 'badge_color' => 'warning', 'is_active' => 1, 'created_at' => $now],
                ['name' => 'Paket 1 Tahun', 'duration_days' => 365, 'price' => 1500000, 'description' => 'Paling Populer! Hemat Rp 300.000 untuk klinik berkembang.', 'badge_color' => 'success', 'is_active' => 1, 'created_at' => $now],
            ]);
        } else {
            if (! $db->fieldExists('description', 'saas_plans')) {
                $db->query("ALTER TABLE `saas_plans` ADD COLUMN `description` VARCHAR(255) NULL AFTER `price`");
            }
            if (! $db->fieldExists('badge_color', 'saas_plans')) {
                $db->query("ALTER TABLE `saas_plans` ADD COLUMN `badge_color` VARCHAR(30) NOT NULL DEFAULT 'primary' AFTER `description`");
            }
        }

        if (! $db->tableExists('saas_billing_logs')) {
            $db->query("CREATE TABLE IF NOT EXISTS `saas_billing_logs` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `invoice_no` VARCHAR(40) NOT NULL,
                `tenant_id` BIGINT UNSIGNED NOT NULL,
                `tenant_code` VARCHAR(50) NULL,
                `tenant_name` VARCHAR(160) NOT NULL,
                `tenant_phone` VARCHAR(40) NULL,
                `plan_name` VARCHAR(80) NOT NULL,
                `duration_days` INT NOT NULL DEFAULT 30,
                `new_expired_at` DATE NULL,
                `normal_price` DECIMAL(15,2) NOT NULL DEFAULT 0,
                `discount_amount` DECIMAL(15,2) NOT NULL DEFAULT 0,
                `amount` DECIMAL(15,2) NOT NULL DEFAULT 0,
                `type` VARCHAR(30) NOT NULL DEFAULT 'registrasi',
                `notes` VARCHAR(255) NULL,
                `created_at` DATETIME NULL,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        } else {
            foreach ([
                'tenant_code'     => "ALTER TABLE `saas_billing_logs` ADD COLUMN `tenant_code` VARCHAR(50) NULL AFTER `tenant_id`",
                'tenant_phone'    => "ALTER TABLE `saas_billing_logs` ADD COLUMN `tenant_phone` VARCHAR(40) NULL AFTER `tenant_name`",
                'duration_days'   => "ALTER TABLE `saas_billing_logs` ADD COLUMN `duration_days` INT NOT NULL DEFAULT 30 AFTER `plan_name`",
                'new_expired_at'  => "ALTER TABLE `saas_billing_logs` ADD COLUMN `new_expired_at` DATE NULL AFTER `duration_days`",
                'normal_price'    => "ALTER TABLE `saas_billing_logs` ADD COLUMN `normal_price` DECIMAL(15,2) NOT NULL DEFAULT 0 AFTER `new_expired_at`",
                'discount_amount' => "ALTER TABLE `saas_billing_logs` ADD COLUMN `discount_amount` DECIMAL(15,2) NOT NULL DEFAULT 0 AFTER `normal_price`",
            ] as $col => $sql) {
                if (! $db->fieldExists($col, 'saas_billing_logs')) {
                    $db->query($sql);
                }
            }
        }
    }

    public static function getTelegramConfig(): array
    {
        $file = WRITEPATH . 'telegram_alert.json';
        if (! is_file($file)) {
            return ['enabled' => false, 'bot_token' => '', 'chat_id' => ''];
        }
        $d = json_decode((string) file_get_contents($file), true) ?: [];

        return [
            'enabled'   => ! empty($d['enabled']),
            'bot_token' => (string) ($d['bot_token'] ?? ''),
            'chat_id'   => (string) ($d['chat_id'] ?? ''),
        ];
    }

    public static function saveTelegramConfig(bool $enabled, string $botToken, string $chatId): void
    {
        file_put_contents(WRITEPATH . 'telegram_alert.json', json_encode([
            'enabled'   => $enabled,
            'bot_token' => trim($botToken),
            'chat_id'   => trim($chatId),
        ], JSON_UNESCAPED_UNICODE));
    }

    public static function sendTelegramMessage(string $text, ?string $overrideToken = null, ?string $overrideChatId = null): array
    {
        $cfg   = self::getTelegramConfig();
        $token = trim((string) ($overrideToken !== null && $overrideToken !== '' ? $overrideToken : $cfg['bot_token']));
        $chat  = trim((string) ($overrideChatId !== null && $overrideChatId !== '' ? $overrideChatId : $cfg['chat_id']));
        if ($token === '' || $chat === '') {
            return ['ok' => false, 'message' => 'Bot Token dan Chat ID Telegram belum diisi.'];
        }
        $url = 'https://api.telegram.org/bot' . urlencode($token) . '/sendMessage';
        $ch  = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_TIMEOUT        => 12,
            CURLOPT_POSTFIELDS     => http_build_query([
                'chat_id'    => $chat,
                'text'       => $text,
                'parse_mode' => 'HTML',
            ]),
        ]);
        $resp = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);

        return ($code >= 200 && $code < 300)
            ? ['ok' => true, 'message' => 'Pesan uji coba berhasil dikirim ke Telegram!']
            : ['ok' => false, 'message' => 'Gagal kirim Telegram: ' . ($err ?: ('HTTP ' . $code . ' ' . $resp))];
    }

    public static function sendEmergencyAlert(string $message, int $cooldownSeconds = 180): void
    {
        $cfg = self::getTelegramConfig();
        if (! $cfg['enabled'] || $cfg['bot_token'] === '' || $cfg['chat_id'] === '') {
            return;
        }

        $lockFile = WRITEPATH . 'telegram_last_alert.txt';
        if (is_file($lockFile)) {
            $last = (int) file_get_contents($lockFile);
            if ((time() - $last) < $cooldownSeconds) {
                return;
            }
        }

        @file_put_contents($lockFile, (string) time());
        self::sendTelegramMessage($message);
    }

    public static function getMaintenanceState(): array
    {
        $file = WRITEPATH . 'maintenance.json';
        if (! is_file($file)) {
            return ['enabled' => false, 'message' => '', 'updated_at' => null];
        }
        $data = json_decode((string) file_get_contents($file), true);

        return [
            'enabled'    => ! empty($data['enabled']),
            'message'    => (string) ($data['message'] ?? 'Sistem sedang dalam pemeliharaan (maintenance). Silakan coba beberapa saat lagi.'),
            'updated_at' => $data['updated_at'] ?? null,
        ];
    }

    public static function setMaintenanceState(bool $enabled, string $message = ''): void
    {
        $file = WRITEPATH . 'maintenance.json';
        if (! $enabled) {
            if (is_file($file)) {
                @unlink($file);
            }
            return;
        }

        $payload = [
            'enabled'    => true,
            'message'    => trim($message) ?: 'Sistem sedang dalam pemeliharaan (maintenance) terjadwal. Seluruh layanan sementara dinonaktifkan.',
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        file_put_contents($file, json_encode($payload, JSON_UNESCAPED_UNICODE));
    }

    public static function getBroadcastState(): array
    {
        $file = WRITEPATH . 'broadcast.json';
        if (! is_file($file)) {
            return ['enabled' => false, 'level' => 'warning', 'message' => '', 'updated_at' => null];
        }
        $data = json_decode((string) file_get_contents($file), true);

        return [
            'enabled'    => ! empty($data['enabled']),
            'level'      => (string) ($data['level'] ?? 'warning'),
            'message'    => (string) ($data['message'] ?? ''),
            'updated_at' => $data['updated_at'] ?? null,
        ];
    }

    public static function setBroadcastState(bool $enabled, string $message = '', string $level = 'warning'): void
    {
        $file = WRITEPATH . 'broadcast.json';
        if (! $enabled || trim($message) === '') {
            if (is_file($file)) {
                @unlink($file);
            }
            return;
        }

        $payload = [
            'enabled'    => true,
            'level'      => in_array($level, ['warning', 'info', 'danger'], true) ? $level : 'warning',
            'message'    => trim($message),
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        file_put_contents($file, json_encode($payload, JSON_UNESCAPED_UNICODE));
    }

    private static function createDatabaseWithPrivileges(string $dbName): array
    {
        $cfg = config('Database')->default;
        $host = $cfg['hostname'] ?? 'db';
        $port = (int) ($cfg['port'] ?? 3306);
        $appUser = $cfg['username'] ?? 'klinik_user';
        $appPass = $cfg['password'] ?? '';

        // Try with app user first; fallback to configured DB admin credentials from .env
        $attempts = [
            [$appUser, $appPass],
        ];
        $adminUser = (string) env('database.admin.username', '');
        $adminPass = (string) env('database.admin.password', '');
        if ($adminUser !== '' && $adminPass !== '') {
            $attempts[] = [$adminUser, $adminPass];
        }

        $lastErr = '';
        foreach ($attempts as [$user, $pass]) {
            if ($user === '') {
                continue;
            }
            try {
                $mysqli = @new \mysqli($host, $user, $pass, '', $port);
                if ($mysqli->connect_errno) {
                    $lastErr = $mysqli->connect_error;
                    continue;
                }
                $safeDb = $mysqli->real_escape_string($dbName);
                if (! $mysqli->query("CREATE DATABASE IF NOT EXISTS `{$safeDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")) {
                    $lastErr = $mysqli->error;
                    $mysqli->close();
                    continue;
                }
                if ($user !== $appUser && $appUser !== '') {
                    $safeUser = $mysqli->real_escape_string($appUser);
                    foreach (['%', 'localhost'] as $grantHost) {
                        try {
                            $mysqli->query("GRANT ALL PRIVILEGES ON `{$safeDb}`.* TO '{$safeUser}'@'{$grantHost}'");
                        } catch (Throwable $ignored) {
                            // Host tertentu (mis. localhost di Docker) mungkin tidak ada di mysql.user
                        }
                    }
                    try {
                        $mysqli->query('FLUSH PRIVILEGES');
                    } catch (Throwable $ignored) {
                    }
                }
                $mysqli->close();

                return ['ok' => true];
            } catch (Throwable $e) {
                $lastErr = $e->getMessage();
            }
        }

        log_message('error', 'TenantService::createDatabaseWithPrivileges failed for {db}: {err}', [
            'db'  => $dbName,
            'err' => $lastErr,
        ]);

        return ['ok' => false, 'message' => 'Gagal membuat database tenant: ' . $lastErr];
    }

    public static function provisionTenant(array $input): array
    {
        self::ensureTenantsTable();
        $central = self::connectCentral();

        $code = strtolower(preg_replace('/[^a-zA-Z0-9_]/', '_', trim((string) ($input['code'] ?? ''))));
        $code = trim($code, '_');
        $name = trim((string) ($input['name'] ?? ''));

        if ($code === '' || $name === '') {
            return ['ok' => false, 'message' => 'Kode Tenant dan Nama Klinik wajib diisi.'];
        }

        $exists = $central->table('tenants')->where('code', $code)->countAllResults() > 0;
        if ($exists) {
            return ['ok' => false, 'message' => 'Kode tenant "' . $code . '" sudah terdaftar.'];
        }

        $customDb = strtolower(preg_replace('/[^a-zA-Z0-9_]/', '_', trim((string) ($input['db_name'] ?? ''))));
        $customDb = trim($customDb, '_');
        $dbName   = $customDb !== '' ? $customDb : ('db_klinik_' . $code);

        $create = self::createDatabaseWithPrivileges($dbName);
        if (! $create['ok']) {
            return $create;
        }

        $now        = date('Y-m-d H:i:s');
        $clinicMode = (string) ($input['clinic_mode'] ?? 'umum');
        $planName   = trim((string) ($input['plan_name'] ?? 'Pro')) ?: 'Pro';
        $regFee     = max(0, (float) ($input['total_fee'] ?? 0));
        $expInput   = trim((string) ($input['expired_at'] ?? ''));
        $expiredAt  = preg_match('/^\d{4}-\d{2}-\d{2}$/', $expInput) ? $expInput : date('Y-m-d', strtotime('+30 days'));
        $status     = in_array((string) ($input['status'] ?? 'active'), ['active', 'suspended'], true) ? (string) $input['status'] : 'active';

        $central->table('tenants')->insert([
            'code'             => $code,
            'name'             => $name,
            'owner_name'       => trim((string) ($input['owner_name'] ?? '')) ?: null,
            'phone'            => trim((string) ($input['phone'] ?? '')) ?: null,
            'db_name'          => $dbName,
            'clinic_mode'      => $clinicMode,
            'plan_name'        => $planName,
            'registration_fee' => $regFee,
            'expired_at'       => $expiredAt,
            'status'           => $status,
            'created_at'       => $now,
            'updated_at'       => $now,
        ]);
        $tenantId = (int) $central->insertID();

        // Record initial billing log
        $normalPrice = max($regFee, (float) ($input['normal_price'] ?? $regFee));
        $discAmount  = max(0, $normalPrice - $regFee);
        $central->table('saas_billing_logs')->insert([
            'invoice_no'      => 'INV-SAAS-' . date('YmdHis'),
            'tenant_id'       => $tenantId,
            'tenant_code'     => $code,
            'tenant_name'     => $name,
            'tenant_phone'    => trim((string) ($input['phone'] ?? '')) ?: null,
            'plan_name'       => $planName,
            'duration_days'   => max(1, (int) ($input['duration_days'] ?? 30)),
            'new_expired_at'  => $expiredAt,
            'normal_price'    => $normalPrice,
            'discount_amount' => $discAmount,
            'amount'          => $regFee,
            'type'            => 'registrasi',
            'notes'           => 'Registrasi tenant baru',
            'created_at'      => $now,
        ]);

        // Run migrations & seed basic data on the new tenant DB
        try {
            $tenantDb = self::connectTenantFresh($dbName);
            self::runMigrationsOn($tenantDb);

            $adminUser = trim((string) ($input['admin_username'] ?? 'admin')) ?: 'admin';
            $adminPass = (string) ($input['admin_password'] ?? 'admin123') ?: 'admin123';
            self::seedTenantDefaults($tenantDb, $name, $adminUser, $adminPass, $clinicMode);
            $tenantDb->close();

            $central->table('tenants')->where('id', $tenantId)->update([
                'last_synced_at' => $now,
                'updated_at'     => $now,
            ]);

            return [
                'ok'      => true,
                'message' => "Tenant {$name} berhasil dibuat dengan database {$dbName} (Admin: {$adminUser}).",
            ];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => 'Database dibuat, tetapi migrasi/seeding gagal: ' . $e->getMessage()];
        }
    }

    public static function syncAllTenants(): array
    {
        self::ensureTenantsTable();
        $central = self::connectCentral();
        $tenants = $central->table('tenants')->where('status', 'active')->where('is_active', 1)->get()->getResultArray();

        $results = [];
        $now     = date('Y-m-d H:i:s');

        foreach ($tenants as $t) {
            $dbName = $t['db_name'];
            try {
                $tenantDb = self::connectTenantFresh($dbName);
                self::runMigrationsOn($tenantDb);
                self::seedTenantDefaults($tenantDb, $t['name'], 'admin', 'admin123');
                self::syncDevUser($tenantDb);
                $tenantDb->close();

                $central->table('tenants')->where('id', (int) $t['id'])->update([
                    'last_synced_at' => $now,
                    'updated_at'     => $now,
                ]);
                $results[] = ['code' => $t['code'], 'db' => $dbName, 'ok' => true, 'message' => 'Skema tersinkronisasi'];
            } catch (Throwable $e) {
                $results[] = ['code' => $t['code'], 'db' => $dbName, 'ok' => false, 'message' => $e->getMessage()];
            }
        }

        return $results;
    }

    public static function syncDevAllTenants(): array
    {
        self::ensureTenantsTable();
        $central = self::connectCentral();
        $tenants = $central->table('tenants')->where('status', 'active')->where('is_active', 1)->get()->getResultArray();
        $ok      = 0;
        $fail    = 0;
        foreach ($tenants as $t) {
            try {
                $tenantDb = self::connectTenantFresh($t['db_name']);
                self::syncDevUser($tenantDb);
                $tenantDb->close();
                $ok++;
            } catch (Throwable $e) {
                $fail++;
            }
        }

        return ['ok_count' => $ok, 'fail_count' => $fail];
    }

    public static function exportDatabaseSql(string $dbName): string
    {
        $db     = self::connectTenantFresh($dbName);
        $tables = $db->listTables();
        $sql    = "-- Backup Database Tenant: {$dbName} (" . date('Y-m-d H:i:s') . ")\nSET FOREIGN_KEY_CHECKS=0;\n\n";

        foreach ($tables as $table) {
            if (! preg_match('/^[a-zA-Z0-9_]+$/', (string) $table)) {
                continue;
            }
            $createRow = $db->query("SHOW CREATE TABLE `{$table}`")->getRowArray();
            $createSql = $createRow['Create Table'] ?? '';
            if ($createSql !== '') {
                $sql .= "DROP TABLE IF EXISTS `{$table}`;\n{$createSql};\n\n";
            }
            $rows = $db->table($table)->get()->getResultArray();
            if ($rows !== []) {
                $cols    = array_map(static fn ($c) => "`{$c}`", array_keys($rows[0]));
                $colList = implode(', ', $cols);
                foreach (array_chunk($rows, 100) as $chunk) {
                    $values = [];
                    foreach ($chunk as $r) {
                        $escaped  = array_map(static fn ($v) => $v === null ? 'NULL' : $db->escape((string) $v), array_values($r));
                        $values[] = '(' . implode(', ', $escaped) . ')';
                    }
                    $sql .= "INSERT INTO `{$table}` ({$colList}) VALUES\n" . implode(",\n", $values) . ";\n\n";
                }
            }
        }
        $db->close();
        $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";

        return $sql;
    }

    public static function updateTenant(int $id, array $input): array
    {
        self::ensureTenantsTable();
        $central = self::connectCentral();
        $tenant  = $central->table('tenants')->where('id', $id)->get()->getRowArray();
        if (! $tenant) {
            return ['ok' => false, 'message' => 'Tenant tidak ditemukan.'];
        }

        $code = strtolower(preg_replace('/[^a-zA-Z0-9_]/', '_', trim((string) ($input['code'] ?? ''))));
        $code = trim($code, '_');
        $name = trim((string) ($input['name'] ?? ''));

        if ($code === '' || $name === '') {
            return ['ok' => false, 'message' => 'Kode Tenant dan Nama Klinik wajib diisi.'];
        }

        $dup = $central->table('tenants')
            ->where('code', $code)
            ->where('id !=', $id)
            ->countAllResults() > 0;
        if ($dup) {
            return ['ok' => false, 'message' => 'Kode tenant "' . $code . '" sudah digunakan oleh tenant lain.'];
        }

        $clinicMode = (string) ($input['clinic_mode'] ?? ($tenant['clinic_mode'] ?? 'umum'));
        if (! in_array($clinicMode, ['umum', 'gigi', 'spesialis'], true)) {
            $clinicMode = 'umum';
        }

        $central->table('tenants')->where('id', $id)->update([
            'code'        => $code,
            'name'        => $name,
            'owner_name'  => trim((string) ($input['owner_name'] ?? '')) ?: null,
            'phone'       => trim((string) ($input['phone'] ?? '')) ?: null,
            'clinic_mode' => $clinicMode,
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);

        // Sinkronkan nama klinik ke clinic_settings di database tenant
        if (! empty($tenant['db_name'])) {
            try {
                $tenantDb = self::connectTenantFresh($tenant['db_name']);
                $tenantDb->table('clinic_settings')->update([
                    'clinic_name' => $name,
                    'updated_at'  => date('Y-m-d H:i:s'),
                ]);
                $tenantDb->close();
            } catch (Throwable $ignored) {
            }
        }

        return [
            'ok'      => true,
            'message' => 'Data tenant ' . $name . ' (' . $code . ') berhasil diperbarui.',
        ];
    }

    public static function deleteTenant(int $id, bool $dropDatabase = false): array
    {
        self::ensureTenantsTable();
        $central = self::connectCentral();
        $tenant  = $central->table('tenants')->where('id', $id)->get()->getRowArray();
        if (! $tenant) {
            return ['ok' => false, 'message' => 'Tenant tidak ditemukan.'];
        }

        $central->table('tenants')->where('id', $id)->update([
            'is_active'  => 0,
            'status'     => 'suspended',
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return [
            'ok'      => true,
            'message' => 'Tenant ' . $tenant['name'] . ' (' . $tenant['code'] . ') telah dinonaktifkan (is_active = 0) dan dipindahkan ke arsip.',
        ];
    }

    public static function restoreTenant(int $id): array
    {
        self::ensureTenantsTable();
        $central = self::connectCentral();
        $tenant  = $central->table('tenants')->where('id', $id)->get()->getRowArray();
        if (! $tenant) {
            return ['ok' => false, 'message' => 'Tenant tidak ditemukan.'];
        }

        $central->table('tenants')->where('id', $id)->update([
            'is_active'  => 1,
            'status'     => 'active',
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return [
            'ok'      => true,
            'message' => 'Tenant ' . $tenant['name'] . ' (' . $tenant['code'] . ') berhasil diaktifkan kembali.',
        ];
    }
}
