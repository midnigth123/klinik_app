<?php

namespace App\Libraries;

use Config\Database;

class ShiftMasterService
{
    public static function ensureTable(int $branchId = 1): void
    {
        $db = Database::connect();
        if (! $db->tableExists('shift_masters')) {
            $db->query("CREATE TABLE IF NOT EXISTS `shift_masters` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `branch_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `code` VARCHAR(20) NOT NULL,
                `name` VARCHAR(80) NOT NULL,
                `start_time` VARCHAR(10) NOT NULL DEFAULT '07:00',
                `end_time` VARCHAR(10) NOT NULL DEFAULT '14:00',
                `default_opening_cash` DECIMAL(14,2) NOT NULL DEFAULT 200000.00,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NULL,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                KEY `idx_branch_active` (`branch_id`, `is_active`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }

        $count = $db->table('shift_masters')->where('branch_id', $branchId)->countAllResults();
        if ($count === 0) {
            $now = date('Y-m-d H:i:s');
            $db->table('shift_masters')->insertBatch([
                [
                    'branch_id'            => $branchId,
                    'code'                 => 'PAGI',
                    'name'                 => 'Shift Pagi',
                    'start_time'           => '07:00',
                    'end_time'             => '14:00',
                    'default_opening_cash' => 200000.00,
                    'is_active'            => 1,
                    'created_at'           => $now,
                    'updated_at'           => $now,
                ],
                [
                    'branch_id'            => $branchId,
                    'code'                 => 'SORE',
                    'name'                 => 'Shift Sore',
                    'start_time'           => '14:00',
                    'end_time'             => '21:00',
                    'default_opening_cash' => 200000.00,
                    'is_active'            => 1,
                    'created_at'           => $now,
                    'updated_at'           => $now,
                ],
                [
                    'branch_id'            => $branchId,
                    'code'                 => 'MALAM',
                    'name'                 => 'Shift Malam',
                    'start_time'           => '21:00',
                    'end_time'             => '07:00',
                    'default_opening_cash' => 200000.00,
                    'is_active'            => 1,
                    'created_at'           => $now,
                    'updated_at'           => $now,
                ],
            ]);
        }

        if ($db->tableExists('cashier_shifts') && ! $db->fieldExists('shift_name', 'cashier_shifts')) {
            $db->query("ALTER TABLE `cashier_shifts` ADD COLUMN `shift_name` VARCHAR(100) NULL AFTER `cashier_name`");
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function listForBranch(int $branchId, bool $activeOnly = true): array
    {
        self::ensureTable($branchId);
        $db = Database::connect();
        $q  = $db->table('shift_masters')->where('branch_id', $branchId);
        if ($activeOnly) {
            $q->where('is_active', 1);
        }
        return $q->orderBy('start_time', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray();
    }
}
