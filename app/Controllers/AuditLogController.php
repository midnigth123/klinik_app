<?php

namespace App\Controllers;

class AuditLogController extends BaseController
{
    public function index()
    {
        $branchId = $this->branchId();
        $action   = (string) $this->request->getGet('action');
        $table    = (string) $this->request->getGet('table_name');

        $builder = $this->db->table('audit_logs')
            ->where('branch_id', $branchId);

        if ($action !== '') {
            $builder->where('action', $action);
        }
        if ($table !== '') {
            $builder->where('table_name', $table);
        }

        $logs = $builder->orderBy('id', 'DESC')->limit(200)->get()->getResultArray();

        $actions = $this->db->table('audit_logs')->select('action')->distinct()->orderBy('action', 'ASC')->get()->getResultArray();
        $tables  = $this->db->table('audit_logs')->select('table_name')->distinct()->orderBy('table_name', 'ASC')->get()->getResultArray();

        return view('audit_logs/index', $this->sharedViewData([
            'pageTitle'    => 'Audit Log Sistem RME',
            'pageSubtitle' => 'Rekam jejak aktivitas pengguna, perubahan data, finalisasi RME, & addendum',
            'logs'         => $logs,
            'actions'      => array_column($actions, 'action'),
            'tables'       => array_column($tables, 'table_name'),
            'filterAction' => $action,
            'filterTable'  => $table,
        ]));
    }
}
