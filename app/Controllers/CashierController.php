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

        $activeShift = $this->db->table('cashier_shifts')
            ->where('branch_id', $branchId)
            ->where('status', 'open')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        $shiftCashTotal = 0.0;
        $shiftAllTotal  = 0.0;
        if ($activeShift) {
            $shiftInvoices = $this->db->table('invoices')
                ->where('branch_id', $branchId)
                ->where('status', 'lunas')
                ->where('paid_at >=', $activeShift['opened_at'])
                ->get()
                ->getResultArray();
            foreach ($shiftInvoices as $si) {
                $amt = (float) $si['patient_payable_total'];
                $shiftAllTotal += $amt;
                if (($si['payment_method'] ?? '') === 'tunai') {
                    $shiftCashTotal += $amt;
                }
            }
        }

        $recentShifts = $this->db->table('cashier_shifts')
            ->where('branch_id', $branchId)
            ->where('status', 'closed')
            ->orderBy('id', 'DESC')
            ->limit(10)
            ->get()
            ->getResultArray();

        return view('kasir/index', $this->sharedViewData([
            'pageTitle'      => 'Kasir & Pembayaran Klinik',
            'pageSubtitle'   => 'Rekapitulasi tagihan konsultasi, tindakan, lab, dan farmasi (Umum & BPJS)',
            'invoices'       => $invoices,
            'statusFilter'   => $status,
            'activeShift'    => $activeShift,
            'shiftCashTotal' => $shiftCashTotal,
            'shiftAllTotal'  => $shiftAllTotal,
            'recentShifts'   => $recentShifts,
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
            ->where('inv.branch_id', $this->branchId())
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
        $invoice = $this->db->table('invoices')->where('id', $invoiceId)->where('branch_id', $this->branchId())->get()->getRowArray();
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
        $invoice = $this->db->table('invoices')->where('id', $invoiceId)->where('branch_id', $this->branchId())->get()->getRowArray();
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

        $activeShift = $this->db->table('cashier_shifts')
            ->where('branch_id', $this->branchId())
            ->where('status', 'open')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        $now = date('Y-m-d H:i:s');
        $updateInv = [
            'paid_amount'       => $paidAmount,
            'change_amount'     => $changeAmount,
            'payment_method'    => $paymentMethod,
            'payment_reference' => $paymentRef,
            'status'            => $newStatus,
            'paid_at'           => $now,
            'cashier_id'        => (int) $this->session->get('user_id'),
            'shift_id'          => $activeShift ? (int) $activeShift['id'] : null,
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
            ->where('inv.branch_id', $this->branchId())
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

    public function addItem(int $invoiceId)
    {
        $isAjax  = $this->request->isAJAX();
        $invoice = $this->db->table('invoices')->where('id', $invoiceId)->where('branch_id', $this->branchId())->get()->getRowArray();
        if (! $invoice || in_array($invoice['status'], ['lunas', 'klaim_bpjs'], true)) {
            $msg = 'Tagihan tidak ditemukan atau sudah lunas.';
            return $isAjax ? $this->response->setStatusCode(422)->setJSON(['ok' => false, 'message' => $msg]) : redirect()->back()->with('error', $msg);
        }

        $itemName  = trim((string) $this->request->getPost('item_name'));
        $itemType  = (string) ($this->request->getPost('item_type') ?: 'lainnya');
        $qty       = max(1, (int) $this->request->getPost('qty'));
        $unitPrice = max(0.0, (float) $this->request->getPost('unit_price'));

        if ($itemName === '' || ! in_array($itemType, ['tindakan', 'administrasi', 'lainnya'], true)) {
            $msg = 'Nama biaya tambahan tidak valid.';
            return $isAjax ? $this->response->setStatusCode(422)->setJSON(['ok' => false, 'message' => $msg]) : redirect()->back()->with('error', $msg);
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('invoice_items')->insert([
            'invoice_id'   => $invoiceId,
            'item_type'    => $itemType,
            'source_table' => 'manual',
            'source_id'    => null,
            'item_code'    => 'MAN-' . date('His'),
            'item_name'    => $itemName,
            'qty'          => $qty,
            'unit_price'   => $unitPrice,
            'subtotal'     => $qty * $unitPrice,
            'bpjs_covered' => 0,
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);
        (new BillingService())->recalculateInvoice($invoiceId);

        $this->audit->log('ADD_INVOICE_ITEM', 'invoices', $invoiceId, 'Menambah item manual: ' . $itemName . ' x' . $qty);

        if ($isAjax) {
            return $this->response->setJSON(['ok' => true, 'message' => 'Biaya tambahan berhasil ditambahkan.']);
        }
        return redirect()->to('/kasir/detail/' . $invoiceId)->with('success', 'Biaya tambahan berhasil ditambahkan.');
    }

    public function deleteItem(int $invoiceId, int $itemId)
    {
        $isAjax  = $this->request->isAJAX();
        $invoice = $this->db->table('invoices')->where('id', $invoiceId)->where('branch_id', $this->branchId())->get()->getRowArray();
        if (! $invoice || in_array($invoice['status'], ['lunas', 'klaim_bpjs'], true)) {
            $msg = 'Tagihan sudah lunas dan item tidak dapat dihapus.';
            return $isAjax ? $this->response->setStatusCode(422)->setJSON(['ok' => false, 'message' => $msg]) : redirect()->back()->with('error', $msg);
        }

        $item = $this->db->table('invoice_items')
            ->where('id', $itemId)
            ->where('invoice_id', $invoiceId)
            ->where('source_table', 'manual')
            ->get()
            ->getRowArray();
        if (! $item) {
            $msg = 'Hanya item biaya manual yang dapat dihapus dari kasir.';
            return $isAjax ? $this->response->setStatusCode(422)->setJSON(['ok' => false, 'message' => $msg]) : redirect()->back()->with('error', $msg);
        }

        $this->db->table('invoice_items')->where('id', $itemId)->delete();
        (new BillingService())->recalculateInvoice($invoiceId);
        $this->audit->log('DELETE_INVOICE_ITEM', 'invoices', $invoiceId, 'Menghapus item manual: ' . $item['item_name'], $item, null);

        if ($isAjax) {
            return $this->response->setJSON(['ok' => true, 'message' => 'Item biaya tambahan dihapus.']);
        }
        return redirect()->to('/kasir/detail/' . $invoiceId)->with('success', 'Item biaya tambahan dihapus.');
    }

    public function voidPayment(int $invoiceId)
    {
        $isAjax  = $this->request->isAJAX();
        $invoice = $this->db->table('invoices')->where('id', $invoiceId)->where('branch_id', $this->branchId())->get()->getRowArray();
        if (! $invoice || ! in_array($invoice['status'], ['lunas', 'klaim_bpjs'], true)) {
            $msg = 'Hanya tagihan berstatus LUNAS atau KLAIM BPJS yang dapat di-void.';
            return $isAjax ? $this->response->setStatusCode(422)->setJSON(['ok' => false, 'message' => $msg]) : redirect()->back()->with('error', $msg);
        }

        $reason = trim((string) $this->request->getPost('void_reason'));
        if ($reason === '') {
            $msg = 'Alasan Void / pembatalan pembayaran wajib diisi.';
            return $isAjax ? $this->response->setStatusCode(422)->setJSON(['ok' => false, 'message' => $msg]) : redirect()->back()->with('error', $msg);
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transStart();
        $update = [
            'status'            => 'belum_bayar',
            'paid_amount'       => 0.00,
            'change_amount'     => 0.00,
            'payment_method'    => null,
            'payment_reference' => null,
            'paid_at'           => null,
            'void_reason'       => $reason,
            'voided_by'         => (int) $this->session->get('user_id'),
            'voided_at'         => $now,
            'updated_at'        => $now,
        ];
        $this->db->table('invoices')->where('id', $invoiceId)->update($update);
        $this->db->table('visits')->where('id', $invoice['visit_id'])->update([
            'payment_status' => 'belum_bayar',
            'updated_at'     => $now,
        ]);
        $this->db->transComplete();

        $this->audit->log('VOID_PAYMENT', 'invoices', $invoiceId, 'Void pembayaran ' . $invoice['invoice_no'] . ': ' . $reason, $invoice, $update);

        $msg = 'Pembayaran ' . $invoice['invoice_no'] . ' berhasil di-VOID. Status kembali ke Belum Bayar.';
        if ($isAjax) {
            return $this->response->setJSON(['ok' => true, 'message' => $msg]);
        }
        return redirect()->to('/kasir/detail/' . $invoiceId)->with('success', $msg);
    }

    public function openShift()
    {
        $branchId = $this->branchId();
        $existing = $this->db->table('cashier_shifts')->where('branch_id', $branchId)->where('status', 'open')->get()->getRowArray();
        if ($existing) {
            return redirect()->back()->with('error', 'Masih ada shift kasir yang berstatus BUKA (' . $existing['cashier_name'] . '). Tutup terlebih dahulu.');
        }

        $openingCash = max(0.0, (float) $this->request->getPost('opening_cash'));
        $now = date('Y-m-d H:i:s');
        $data = [
            'branch_id'     => $branchId,
            'cashier_id'    => (int) $this->session->get('user_id'),
            'cashier_name'  => (string) $this->session->get('full_name'),
            'opened_at'     => $now,
            'opening_cash'  => $openingCash,
            'expected_cash' => $openingCash,
            'status'        => 'open',
            'notes'         => trim((string) $this->request->getPost('notes')) ?: null,
            'created_at'    => $now,
            'updated_at'    => $now,
        ];

        $this->db->table('cashier_shifts')->insert($data);
        $this->audit->log('OPEN_SHIFT', 'cashier_shifts', $this->db->insertID(), 'Buka shift kasir dengan modal ' . format_rupiah($openingCash), null, $data);

        return redirect()->to('/kasir')->with('success', 'Shift kasir dibuka dengan modal awal ' . format_rupiah($openingCash) . '.');
    }

    public function closeShift(int $shiftId)
    {
        $branchId = $this->branchId();
        $shift = $this->db->table('cashier_shifts')->where('id', $shiftId)->where('branch_id', $branchId)->where('status', 'open')->get()->getRowArray();
        if (! $shift) {
            return redirect()->back()->with('error', 'Shift kasir aktif tidak ditemukan.');
        }

        $cashInvoices = $this->db->table('invoices')
            ->selectSum('patient_payable_total', 'cash_total')
            ->where('branch_id', $branchId)
            ->where('status', 'lunas')
            ->where('payment_method', 'tunai')
            ->where('paid_at >=', $shift['opened_at'])
            ->get()
            ->getRowArray();
        $cashReceived = (float) ($cashInvoices['cash_total'] ?? 0);
        $expectedCash = (float) $shift['opening_cash'] + $cashReceived;
        $actualCash   = max(0.0, (float) $this->request->getPost('actual_cash'));
        $diffCash     = $actualCash - $expectedCash;
        $now          = date('Y-m-d H:i:s');

        $update = [
            'closed_at'     => $now,
            'expected_cash' => $expectedCash,
            'actual_cash'   => $actualCash,
            'diff_cash'     => $diffCash,
            'notes'         => trim((string) $this->request->getPost('notes')) ?: $shift['notes'],
            'status'        => 'closed',
            'updated_at'    => $now,
        ];

        $this->db->table('cashier_shifts')->where('id', $shiftId)->update($update);
        $this->audit->log('CLOSE_SHIFT', 'cashier_shifts', $shiftId, 'Tutup shift kasir | Ekspektasi ' . format_rupiah($expectedCash) . ' | Aktual ' . format_rupiah($actualCash), $shift, $update);

        return redirect()->to('/kasir')->with('success', 'Shift kasir berhasil ditutup. Selisih kas: ' . format_rupiah($diffCash));
    }

    public function shiftPrint(int $shiftId)
    {
        $branchId = $this->branchId();
        $shift = $this->db->table('cashier_shifts')
            ->where('id', $shiftId)
            ->where('branch_id', $branchId)
            ->get()
            ->getRowArray();

        if (! $shift) {
            return redirect()->to('/kasir')->with('error', 'Data shift kasir tidak ditemukan.');
        }

        $endWindow = $shift['closed_at'] ?: date('Y-m-d H:i:s');
        $invRows = $this->db->table('invoices')
            ->where('branch_id', $branchId)
            ->where('status', 'lunas')
            ->where('paid_at >=', $shift['opened_at'])
            ->where('paid_at <=', $endWindow)
            ->get()
            ->getResultArray();

        $methodBreakdown = [];
        $cashTotal = 0.0;
        foreach ($invRows as $inv) {
            $m = strtoupper((string) ($inv['payment_method'] ?: 'TUNAI'));
            $amt = (float) $inv['patient_payable_total'];
            if (! isset($methodBreakdown[$m])) {
                $methodBreakdown[$m] = ['count' => 0, 'total' => 0.0];
            }
            $methodBreakdown[$m]['count']++;
            $methodBreakdown[$m]['total'] += $amt;
            if (($inv['payment_method'] ?? '') === 'tunai') {
                $cashTotal += $amt;
            }
        }

        return view('kasir/print_shift', [
            'clinicSetting'   => $this->setting(),
            'shift'           => $shift,
            'methodBreakdown' => $methodBreakdown,
            'cashTotal'       => $cashTotal,
        ]);
    }
}
