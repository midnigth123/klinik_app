<?php

namespace App\Controllers;

class LabController extends BaseController
{
    public function index()
    {
        $branchId = $this->branchId();
        $orders = $this->db->table('lab_orders lo')
            ->select('lo.*, p.no_rm, p.full_name as patient_name, p.gender, p.birth_date, v.no_registrasi, d.full_name as doctor_name')
            ->join('patients p', 'p.id = lo.patient_id')
            ->join('visits v', 'v.id = lo.visit_id')
            ->join('doctors d', 'd.id = lo.doctor_id')
            ->where('lo.branch_id', $branchId)
            ->orderBy("FIELD(lo.status, 'ordered', 'sampling', 'completed', 'cancelled')", '', false)
            ->orderBy('lo.id', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($orders as &$o) {
            $o['items'] = $this->db->table('lab_order_items')
                ->where('lab_order_id', $o['id'])
                ->get()
                ->getResultArray();
        }
        unset($o);

        return view('lab/index', $this->sharedViewData([
            'pageTitle'    => 'Order & Hasil Laboratorium',
            'pageSubtitle' => 'Input hasil pemeriksaan lab dan flag nilai rujukan (terbaca langsung di RME)',
            'orders'       => $orders,
        ]));
    }

    public function saveResults(int $orderId)
    {
        $order = $this->db->table('lab_orders')->where('id', $orderId)->get()->getRowArray();
        if (! $order) {
            return redirect()->back()->with('error', 'Order Lab tidak ditemukan.');
        }

        $itemIds = (array) $this->request->getPost('item_id');
        $values  = (array) $this->request->getPost('result_value');
        $flags   = (array) $this->request->getPost('flag');
        $notes   = (array) $this->request->getPost('notes');
        $status  = (string) ($this->request->getPost('status') ?: 'completed');
        $now     = date('Y-m-d H:i:s');

        $this->db->transStart();
        foreach ($itemIds as $idx => $iid) {
            $this->db->table('lab_order_items')
                ->where('id', (int) $iid)
                ->where('lab_order_id', $orderId)
                ->update([
                    'result_value' => trim((string) ($values[$idx] ?? '')) ?: null,
                    'flag'         => ($flags[$idx] ?? '') !== '' ? (string) $flags[$idx] : null,
                    'notes'        => trim((string) ($notes[$idx] ?? '')) ?: null,
                    'updated_at'   => $now,
                ]);
        }

        $this->db->table('lab_orders')->where('id', $orderId)->update([
            'status'       => $status,
            'completed_at' => $status === 'completed' ? $now : null,
            'completed_by' => $status === 'completed' ? (int) $this->session->get('user_id') : null,
            'updated_at'   => $now,
        ]);
        $this->db->transComplete();

        $this->audit->log('UPDATE', 'lab_orders', $orderId, 'Input hasil laboratorium order ' . $order['order_no'] . ' (' . $status . ')', $order, ['status' => $status]);

        return redirect()->to('/laboratorium')->with('success', 'Hasil laboratorium ' . $order['order_no'] . ' berhasil disimpan.');
    }
}
