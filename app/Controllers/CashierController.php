<?php

namespace App\Controllers;

use App\Libraries\BillingService;

class CashierController extends BaseController
{
    public function index()
    {
        $branchId = $this->branchId();
        $status   = (string) $this->request->getGet('status');

        $builder = $this->db->table('invoices inv')
            ->select('inv.*, v.no_registrasi, v.visit_datetime, v.visit_type, v.queue_number, p.no_rm, p.full_name as patient_name, pol.name as poly_name')
            ->join('visits v', 'v.id = inv.visit_id')
            ->join('patients p', 'p.id = inv.patient_id')
            ->join('polyclinics pol', 'pol.id = v.polyclinic_id')
            ->where('inv.branch_id', $branchId);

        $invoices = $builder
            ->orderBy("FIELD(inv.status, 'belum_bayar', 'lunas', 'klaim_bpjs', 'batal')", '', false)
            ->orderBy('inv.id', 'DESC')
            ->get()
            ->getResultArray();

        return view('kasir/index', $this->sharedViewData([
            'pageTitle'    => 'Kasir & Pembayaran Klinik',
            'pageSubtitle' => 'Rekapitulasi tagihan konsultasi, tindakan, lab, dan farmasi (Umum & BPJS)',
            'invoices'     => $invoices,
            'statusFilter' => $status,
        ]));
    }

    public function detail(int $invoiceId)
    {
        $isModal = $this->request->isAJAX() || $this->request->getGet('modal') === '1';

        $invoice = $this->db->table('invoices inv')
            ->select('inv.*, v.no_registrasi, v.visit_datetime, v.visit_type, v.bpjs_sep_no, v.queue_number, p.no_rm, p.full_name as patient_name, p.no_bpjs, p.phone, pol.name as poly_name, d.full_name as doctor_name')
            ->join('visits v', 'v.id = inv.visit_id')
            ->join('patients p', 'p.id = inv.patient_id')
            ->join('polyclinics pol', 'pol.id = v.polyclinic_id')
            ->join('doctors d', 'd.id = v.doctor_id')
            ->where('inv.id', $invoiceId)
            ->get()
            ->getRowArray();

        if (! $invoice) {
            if ($isModal) {
                return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Tagihan tidak ditemukan.']);
            }
            return redirect()->to('/kasir')->with('error', 'Tagihan tidak ditemukan.');
        }

        $items = $this->db->table('invoice_items')
            ->where('invoice_id', $invoiceId)
            ->orderBy('item_type', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        if ($isModal) {
            return view('kasir/_detail_content', [
                'invoice' => $invoice,
                'items'   => $items,
                'isModal' => true,
            ]);
        }

        return view('kasir/detail', $this->sharedViewData([
            'pageTitle'    => 'Detail Tagihan — ' . $invoice['invoice_no'],
            'pageSubtitle' => $invoice['patient_name'] . ' (' . $invoice['no_rm'] . ')',
            'invoice'      => $invoice,
            'items'        => $items,
        ]));
    }

    public function toggleBpjsItem(int $invoiceId, int $itemId)
    {
        $isAjax  = $this->request->isAJAX();
        $invoice = $this->db->table('invoices')->where('id', $invoiceId)->get()->getRowArray();
        if (! $invoice || in_array($invoice['status'], ['lunas', 'klaim_bpjs'], true)) {
            if ($isAjax) {
                return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'message' => 'Tagihan sudah diselesaikan dan tidak dapat diubah.']);
            }
            return redirect()->back()->with('error', 'Tagihan sudah diselesaikan dan tidak dapat diubah.');
        }

        $item = $this->db->table('invoice_items')->where('id', $itemId)->where('invoice_id', $invoiceId)->get()->getRowArray();
        if (! $item) {
            if ($isAjax) {
                return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Item tagihan tidak ditemukan.']);
            }
            return redirect()->back()->with('error', 'Item tagihan tidak ditemukan.');
        }

        $newCovered = (int) $item['bpjs_covered'] === 1 ? 0 : 1;
        $this->db->table('invoice_items')->where('id', $itemId)->update([
            'bpjs_covered' => $newCovered,
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);

        (new BillingService())->recalculateInvoice($invoiceId);

        if ($isAjax) {
            return $this->response->setJSON(['ok' => true, 'message' => 'Status penjaminan BPJS item diperbarui.']);
        }

        return redirect()->to('/kasir/detail/' . $invoiceId)->with('success', 'Status penjaminan BPJS item diperbarui.');
    }

    public function pay(int $invoiceId)
    {
        $isAjax  = $this->request->isAJAX();
        $invoice = $this->db->table('invoices')->where('id', $invoiceId)->get()->getRowArray();
        if (! $invoice) {
            if ($isAjax) {
                return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Tagihan tidak ditemukan.']);
            }
            return redirect()->back()->with('error', 'Tagihan tidak ditemukan.');
        }
        if (in_array($invoice['status'], ['lunas', 'klaim_bpjs'], true)) {
            if ($isAjax) {
                return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'message' => 'Tagihan ini sudah dibayar / diklaim.']);
            }
            return redirect()->back()->with('error', 'Tagihan ini sudah dibayar / diklaim.');
        }

        $discount       = max(0.0, (float) $this->request->getPost('discount_amount'));
        $discountReason = trim((string) $this->request->getPost('discount_reason')) ?: null;
        $paymentMethod  = (string) ($this->request->getPost('payment_method') ?: 'tunai');
        $paymentRef     = trim((string) $this->request->getPost('payment_reference')) ?: null;
        $paidAmount     = max(0.0, (float) $this->request->getPost('paid_amount'));
        $notes          = trim((string) $this->request->getPost('notes')) ?: null;

        $this->db->transStart();

        // Save discount first and recalculate payable
        $this->db->table('invoices')->where('id', $invoiceId)->update([
            'discount_amount' => $discount,
            'discount_reason' => $discountReason,
        ]);
        $recalc = (new BillingService())->recalculateInvoice($invoiceId);
        $payable = (float) ($recalc['patient_payable_total'] ?? 0);

        if ($invoice['guarantor_type'] === 'bpjs' && $payable <= 0) {
            $newStatus    = 'klaim_bpjs';
            $paidAmount   = 0.0;
            $changeAmount = 0.0;
            $paymentMethod = 'bpjs_klaim';
        } else {
            if ($paidAmount < $payable) {
                $this->db->transRollback();
                $errMsg = 'Nominal pembayaran (' . format_rupiah($paidAmount) . ') kurang dari tagihan pasien (' . format_rupiah($payable) . ').';
                if ($isAjax) {
                    return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'message' => $errMsg]);
                }
                return redirect()->back()->with('error', $errMsg);
            }
            $changeAmount = max(0.0, $paidAmount - $payable);
            $newStatus    = ($invoice['guarantor_type'] === 'bpjs' && $this->request->getPost('settle_as') === 'klaim_bpjs')
                ? 'klaim_bpjs'
                : 'lunas';
        }

        $now = date('Y-m-d H:i:s');
        $updateInv = [
            'paid_amount'       => $paidAmount,
            'change_amount'     => $changeAmount,
            'payment_method'    => $paymentMethod,
            'payment_reference' => $paymentRef,
            'status'            => $newStatus,
            'paid_at'           => $now,
            'cashier_id'        => (int) $this->session->get('user_id'),
            'notes'             => $notes,
            'updated_at'        => $now,
        ];

        $this->db->table('invoices')->where('id', $invoiceId)->update($updateInv);
        $this->db->table('visits')->where('id', $invoice['visit_id'])->update([
            'payment_status' => $newStatus,
            'updated_at'     => $now,
        ]);

        $this->db->transComplete();

        $this->audit->log(
            'PAYMENT',
            'invoices',
            $invoiceId,
            'Pembayaran tagihan ' . $invoice['invoice_no'] . ' (' . $newStatus . ') sejumlah ' . format_rupiah($payable),
            $invoice,
            $updateInv
        );

        $successMsg = 'Pembayaran berhasil diproses! Status: ' . strtoupper(str_replace('_', ' ', $newStatus));
        if ($isAjax) {
            return $this->response->setJSON([
                'ok'      => true,
                'message' => $successMsg,
                'status'  => $newStatus,
            ]);
        }

        return redirect()->to('/kasir/detail/' . $invoiceId)->with('success', $successMsg);
    }

    public function receipt(int $invoiceId)
    {
        $invoice = $this->db->table('invoices inv')
            ->select('inv.*, v.no_registrasi, v.visit_datetime, v.bpjs_sep_no, p.no_rm, p.full_name as patient_name, p.address, p.no_bpjs, pol.name as poly_name, d.full_name as doctor_name, u.full_name as cashier_name')
            ->join('visits v', 'v.id = inv.visit_id')
            ->join('patients p', 'p.id = inv.patient_id')
            ->join('polyclinics pol', 'pol.id = v.polyclinic_id')
            ->join('doctors d', 'd.id = v.doctor_id')
            ->join('users u', 'u.id = inv.cashier_id', 'left')
            ->where('inv.id', $invoiceId)
            ->get()
            ->getRowArray();

        if (! $invoice) {
            return redirect()->to('/kasir')->with('error', 'Kwitansi tidak ditemukan.');
        }

        $items = $this->db->table('invoice_items')->where('invoice_id', $invoiceId)->get()->getResultArray();
        $this->audit->log('PRINT_RECEIPT', 'invoices', $invoiceId, 'Mencetak kwitansi ' . $invoice['invoice_no']);

        return view('kasir/kwitansi', [
            'clinicSetting' => $this->setting(),
            'invoice'       => $invoice,
            'items'         => $items,
        ]);
    }
}
