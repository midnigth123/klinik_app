<?php

namespace App\Controllers\Sistem;

use App\Controllers\BaseController;

class AuditLogController extends BaseController
{
    public function index()
    {
        $branchId = $this->branchId();
        $action   = (string) $this->request->getGet('action');
        $table    = (string) $this->request->getGet('table_name');
        $dateFrom = (string) $this->request->getGet('date_from');
        $dateTo   = (string) $this->request->getGet('date_to');
        $export   = (string) $this->request->getGet('export');

        $builder = $this->db->table('audit_logs')
            ->where('branch_id', $branchId);

        if ($action !== '') {
            $builder->where('action', $action);
        }
        if ($table !== '') {
            $builder->where('table_name', $table);
        }
        if ($dateFrom !== '') {
            $builder->where('DATE(created_at) >=', $dateFrom);
        }
        if ($dateTo !== '') {
            $builder->where('DATE(created_at) <=', $dateTo);
        }

        $limit = ($dateFrom !== '' || $dateTo !== '' || $export === 'csv') ? 2000 : 500;
        $logs = $builder->orderBy('id', 'DESC')->limit($limit)->get()->getResultArray();

        if ($export === 'csv') {
            $fh = fopen('php://temp', 'r+');
            fwrite($fh, "\xEF\xBB\xBF");
            fputcsv($fh, ['Waktu', 'User', 'Role', 'Aksi', 'Tabel', 'Record ID', 'Deskripsi', 'IP']);
            foreach ($logs as $l) {
                fputcsv($fh, [
                    $l['created_at'],
                    $l['user_name'],
                    $l['user_role'],
                    $l['action'],
                    $l['table_name'],
                    $l['record_id'],
                    $l['description'],
                    $l['ip_address'],
                ]);
            }
            rewind($fh);
            $csv = (string) stream_get_contents($fh);
            fclose($fh);

            return $this->response
                ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
                ->setHeader('Content-Disposition', 'attachment; filename="audit_logs_' . date('Ymd_His') . '.csv"')
                ->setBody($csv);
        }

        $actions = $this->db->table('audit_logs')->select('action')->distinct()->orderBy('action', 'ASC')->get()->getResultArray();
        $tables  = $this->db->table('audit_logs')->select('table_name')->distinct()->orderBy('table_name', 'ASC')->get()->getResultArray();

        return view('audit_logs/index', $this->sharedViewData([
            'pageTitle'      => 'Audit Log Sistem RME',
            'pageSubtitle'   => 'Rekam jejak aktivitas pengguna, perubahan data, finalisasi RME, & addendum',
            'logs'           => $logs,
            'actions'        => array_column($actions, 'action'),
            'tables'         => array_column($tables, 'table_name'),
            'filterAction'   => $action,
            'filterTable'    => $table,
            'filterDateFrom' => $dateFrom,
            'filterDateTo'   => $dateTo,
        ]));
    }
}
