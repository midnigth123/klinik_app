<?php

namespace App\Controllers\Dashboard;

use App\Controllers\BaseController;

class NotificationController extends BaseController
{
    public function poll()
    {
        $branchId = $this->branchId();
        $today    = date('Y-m-d');
        $items    = [];

        if (can_any_menu(['antrian_rj', 'rme_rj'])) {
            $queueCnt = $this->db->table('visits')
                ->where('branch_id', $branchId)
                ->where('visit_date', $today)
                ->whereIn('queue_status', ['menunggu', 'dipanggil'])
                ->countAllResults();
            if ($queueCnt > 0) {
                $items[] = [
                    'icon'  => 'bi-people-fill text-teal',
                    'title' => $queueCnt . ' Pasien Menunggu / Dipanggil',
                    'sub'   => 'Antrian Poliklinik hari ini',
                    'url'   => base_url('antrian'),
                ];
            }
        }

        if (can_menu('farmasi_resep')) {
            $rxCnt = $this->db->table('prescriptions')
                ->where('branch_id', $branchId)
                ->whereIn('status', ['menunggu_verifikasi', 'disiapkan'])
                ->countAllResults();
            if ($rxCnt > 0) {
                $items[] = [
                    'icon'  => 'bi-capsule text-emerald',
                    'title' => $rxCnt . ' E-Resep Menunggu Proses',
                    'sub'   => 'Antrian Farmasi FEFO',
                    'url'   => base_url('farmasi'),
                ];
            }
        }

        if (can_menu('kasir')) {
            $unpaidCnt = $this->db->table('invoices')
                ->where('branch_id', $branchId)
                ->where('status', 'belum_bayar')
                ->countAllResults();
            if ($unpaidCnt > 0) {
                $items[] = [
                    'icon'  => 'bi-cash-coin text-amber',
                    'title' => $unpaidCnt . ' Tagihan Belum Lunas',
                    'sub'   => 'Menunggu pembayaran di Kasir',
                    'url'   => base_url('kasir'),
                ];
            }
        }

        if (can_any_menu(['registrasi', 'antrian_rj']) && $this->db->tableExists('appointments')) {
            $appCnt = $this->db->table('appointments')
                ->where('branch_id', $branchId)
                ->where('appointment_date', $today)
                ->whereIn('status', ['terjadwal', 'dikonfirmasi'])
                ->countAllResults();
            if ($appCnt > 0) {
                $items[] = [
                    'icon'  => 'bi-calendar2-check text-primary',
                    'title' => $appCnt . ' Janji Temu Hari Ini',
                    'sub'   => 'Menunggu check-in pasien',
                    'url'   => base_url('janji-temu'),
                ];
            }
        }

        return $this->response->setJSON([
            'ok'    => true,
            'count' => count($items),
            'items' => $items,
        ]);
    }
}
