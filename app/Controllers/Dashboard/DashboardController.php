<?php

namespace App\Controllers\Dashboard;

use App\Controllers\BaseController;

class DashboardController extends BaseController
{
    public function index()
    {
        $branchId = $this->branchId();
        $today    = date('Y-m-d');
        $setting  = $this->setting();
        $isIgd    = (int) ($setting['is_igd_enabled'] ?? 1) === 1;

        $visitsToday = $this->db->table('visits')
            ->where('branch_id', $branchId)
            ->where('visit_date', $today)
            ->where('queue_status !=', 'batal')
            ->get()
            ->getResultArray();

        $rjUmumCount = 0;
        $rjBpjsCount = 0;
        $igdCount    = 0;
        $activeQueueCount = 0;

        foreach ($visitsToday as $v) {
            if ($v['visit_type'] === 'igd') {
                $igdCount++;
            } else {
                if ($v['guarantor_type'] === 'bpjs') {
                    $rjBpjsCount++;
                } else {
                    $rjUmumCount++;
                }
            }
            if (in_array($v['queue_status'], ['menunggu', 'dipanggil', 'diperiksa'], true)) {
                $activeQueueCount++;
            }
        }

        $pendingPrescriptions = $this->db->table('prescriptions')
            ->where('branch_id', $branchId)
            ->whereIn('status', ['menunggu_verifikasi', 'disiapkan', 'siap_serah'])
            ->countAllResults();

        $pendingLabs = $this->db->table('lab_orders')
            ->where('branch_id', $branchId)
            ->whereIn('status', ['ordered', 'sampling'])
            ->countAllResults();

        $revenueRow = $this->db->table('invoices')
            ->selectSum('patient_payable_total', 'total_paid')
            ->where('branch_id', $branchId)
            ->where('status', 'lunas')
            ->where('DATE(paid_at)', $today)
            ->get()
            ->getRowArray();
        $todayRevenue = (float) ($revenueRow['total_paid'] ?? 0);

        $unpaidCount = $this->db->table('invoices')
            ->where('branch_id', $branchId)
            ->where('status', 'belum_bayar')
            ->countAllResults();

        // Active queue today (top 10)
        $activeQueues = $this->db->table('visits v')
            ->select('v.*, p.no_rm, p.full_name as patient_name, p.has_allergy, pol.name as poly_name, d.full_name as doctor_name')
            ->join('patients p', 'p.id = v.patient_id')
            ->join('polyclinics pol', 'pol.id = v.polyclinic_id')
            ->join('doctors d', 'd.id = v.doctor_id')
            ->where('v.branch_id', $branchId)
            ->where('v.visit_date', $today)
            ->whereIn('v.queue_status', ['menunggu', 'dipanggil', 'diperiksa'])
            ->orderBy("FIELD(v.queue_status, 'dipanggil', 'diperiksa', 'menunggu')", '', false)
            ->orderBy('v.id', 'ASC')
            ->limit(10)
            ->get()
            ->getResultArray();

        // Low stock medicines
        $lowStocks = $this->db->table('medicines m')
            ->select('m.id, m.code, m.name, m.unit, m.min_stock, COALESCE(SUM(mb.qty_remaining), 0) as total_stock')
            ->join('medicine_batches mb', 'mb.medicine_id = m.id AND mb.qty_remaining > 0 AND mb.expired_date >= CURDATE()', 'left')
            ->where('m.branch_id', $branchId)
            ->where('m.is_active', 1)
            ->groupBy('m.id')
            ->having('total_stock <= m.min_stock', null, false)
            ->limit(6)
            ->get()
            ->getResultArray();

        // 7-day visit trend for Dashboard chart
        $start7 = date('Y-m-d', strtotime('-6 days'));
        $trendRows = $this->db->table('visits')
            ->select('visit_date, COUNT(*) as total')
            ->where('branch_id', $branchId)
            ->where('visit_date >=', $start7)
            ->where('visit_date <=', $today)
            ->where('queue_status !=', 'batal')
            ->groupBy('visit_date')
            ->get()
            ->getResultArray();
        $trendMap = [];
        foreach ($trendRows as $tr) {
            $trendMap[$tr['visit_date']] = (int) $tr['total'];
        }
        $trendLabels = [];
        $trendValues = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-{$i} days"));
            $trendLabels[] = date('d/m', strtotime($d));
            $trendValues[] = $trendMap[$d] ?? 0;
        }

        return view('dashboard/index', $this->sharedViewData([
            'pageTitle'            => 'Dashboard Klinik',
            'pageSubtitle'         => 'Ringkasan operasional harian — ' . format_tgl_indo($today),
            'isIgd'                => $isIgd,
            'rjUmumCount'          => $rjUmumCount,
            'rjBpjsCount'          => $rjBpjsCount,
            'igdCount'             => $igdCount,
            'totalVisitsToday'     => count($visitsToday),
            'activeQueueCount'     => $activeQueueCount,
            'trendLabels'          => $trendLabels,
            'trendValues'          => $trendValues,
            'pendingPrescriptions' => $pendingPrescriptions,
            'pendingLabs'          => $pendingLabs,
            'todayRevenue'         => $todayRevenue,
            'unpaidCount'          => $unpaidCount,
            'activeQueues'         => $activeQueues,
            'lowStocks'            => $lowStocks,
        ]));
    }
}
