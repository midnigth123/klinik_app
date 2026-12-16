<?php

namespace App\Libraries;

use Config\Database;
use Config\Services;

class AuditLogLibrary
{
    public function log(
        string $action,
        string $tableName,
        string|int|null $recordId = null,
        ?string $description = null,
        mixed $oldData = null,
        mixed $newData = null,
        ?int $branchId = null
    ): void {
        try {
            $db = Database::connect();
            $session = session();
            $request = Services::request();

            $resolvedBranchId = $branchId ?? ($session->get('active_branch_id') ?? $session->get('branch_id'));

            $db->table('audit_logs')->insert([
                'branch_id'   => $resolvedBranchId ? (int) $resolvedBranchId : null,
                'user_id'     => $session->get('user_id') ? (int) $session->get('user_id') : null,
                'user_name'   => $session->get('full_name') ?? 'System',
                'user_role'   => $session->get('role') ?? 'system',
                'action'      => strtoupper($action),
                'table_name'  => $tableName,
                'record_id'   => $recordId !== null ? (string) $recordId : null,
                'description' => $description,
                'old_data'    => $oldData !== null ? json_encode($oldData, JSON_UNESCAPED_UNICODE) : null,
                'new_data'    => $newData !== null ? json_encode($newData, JSON_UNESCAPED_UNICODE) : null,
                'ip_address'  => $request->getIPAddress(),
                'user_agent'  => substr((string) $request->getUserAgent()->getAgentString(), 0, 250),
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'AuditLogLibrary failed: ' . $e->getMessage());
        }
    }
}
