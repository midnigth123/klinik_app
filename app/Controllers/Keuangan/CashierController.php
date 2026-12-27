<?php

namespace App\Controllers\Keuangan;

use App\Controllers\BaseController;

use App\Libraries\BillingService;
use App\Libraries\ShiftMasterService;

class CashierController extends BaseController
{
    private function getActiveShift(): ?array
    {
        return $this->db->table('cashier_shifts')
            ->where('branch_id', $this->branchId())
            ->where('status', 'open')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray() ?: null;
    }

    public function index()
    {
        $this->ensureInstallmentsTable();
        $branchId = $this->branchId();
        $status   = (string) $this->request->getGet('status');

        $builder = $this->db->table('invoices inv')
            ->select('inv.*, v.no_registrasi, v.visit_datetime, v.visit_type, v.queue_number, p.no_rm, p.full_name as patient_name, pol.name as poly_name')
            ->join('visits v', 'v.id = inv.visit_id')
            ->join('patients p', 'p.id = inv.patient_id')
            ->join('polyclinics pol', 'pol.id = v.polyclinic_id')
            ->where('inv.branch_id', $branchId);

        $invoices = $builder
            ->orderBy("FIELD(inv.status, 'belum_bayar', 'cicilan', 'lunas', 'klaim_bpjs', 'batal')", '', false)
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

        $shiftMasters = ShiftMasterService::listForBranch($branchId, true);

        return view('kasir/index', $this->sharedViewData([
            'pageTitle'      => 'Kasir & Pembayaran Klinik',
            'pageSubtitle'   => 'Rekapitulasi tagihan konsultasi, tindakan, lab, dan farmasi (Umum & BPJS)',
            'invoices'       => $invoices,
            'statusFilter'   => $status,
            'activeShift'    => $activeShift,
            'shiftMasters'   => $shiftMasters,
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

        $this->ensureInstallmentsTable();
        $installments = $this->db->table('invoice_installments')
            ->where('invoice_id', $invoiceId)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
        $totalInstallmentsPaid = array_sum(array_map(static fn ($r) => (float) $r['amount'], $installments));

        $activeShift = $this->getActiveShift();

        if ($isModal) {
            return view('kasir/_detail_content', [
                'invoice'               => $invoice,
                'items'                 => $items,
                'installments'          => $installments,
                'totalInstallmentsPaid' => $totalInstallmentsPaid,
                'activeShift'           => $activeShift,
                'isModal'               => true,
            ]);
        }

        return view('kasir/detail', $this->sharedViewData([
            'pageTitle'             => 'Detail Tagihan — ' . $invoice['invoice_no'],
            'pageSubtitle'          => $invoice['patient_name'] . ' (' . $invoice['no_rm'] . ')',
            'invoice'               => $invoice,
            'items'                 => $items,
            'installments'          => $installments,
            'totalInstallmentsPaid' => $totalInstallmentsPaid,
            'activeShift'           => $activeShift,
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

        $activeShift = $this->getActiveShift();
        if (! $activeShift) {
            $errMsg = 'Shift kasir belum dibuka. Silakan klik "Buka Shift Kasir" terlebih dahulu sebelum memproses pembayaran.';
            if ($isAjax) {
                return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'message' => $errMsg]);
            }
            return redirect()->back()->with('error', $errMsg);
        }

        $discount       = max(0.0, (float) $this->request->getPost('discount_amount'));
        $discountReason = trim((string) $this->request->getPost('discount_reason')) ?: null;
        $paymentMethod  = (string) ($this->request->getPost('payment_method') ?: 'tunai');
        $paymentRef     = trim((string) $this->request->getPost('payment_reference')) ?: null;
        $paidAmount     = max(0.0, (float) $this->request->getPost('paid_amount'));
        $notes          = trim((string) $this->request->getPost('notes')) ?: null;

        $payIdemKey = 'pay_idem_' . $invoiceId . '_' . (int) $this->session->get('user_id') . '_' . md5($paidAmount . '|' . $paymentMethod . '|' . $discount);
        if (! \Config\Services::throttler()->check($payIdemKey, 1, 5)) {
            $errMsg = 'Pembayaran sedang diproses, mohon tunggu beberapa detik.';
            if ($isAjax) {
                return $this->response->setStatusCode(429)->setJSON(['ok' => false, 'message' => $errMsg]);
            }
            return redirect()->back()->with('error', $errMsg);
        }

        $this->db->transStart();

        $lockedInv = $this->db->query('SELECT `id`, `status` FROM `invoices` WHERE `id` = ? FOR UPDATE', [$invoiceId])->getRowArray();
        if (! $lockedInv || in_array($lockedInv['status'], ['lunas', 'klaim_bpjs'], true)) {
            $this->db->transRollback();
            $errMsg = 'Tagihan ini sudah dilunasi sebelumnya.';
            if ($isAjax) {
                return $this->response->setStatusCode(409)->setJSON(['ok' => false, 'message' => $errMsg]);
            }
            return redirect()->back()->with('error', $errMsg);
        }

        // Save discount first and recalculate payable
        $this->db->table('invoices')->where('id', $invoiceId)->update([
            'discount_amount' => $discount,
            'discount_reason' => $discountReason,
        ]);
        $recalc = (new BillingService())->recalculateInvoice($invoiceId);
        $payable = (float) ($recalc['patient_payable_total'] ?? 0);

        $this->ensureInstallmentsTable();
        $dpRow = $this->db->table('invoice_installments')
            ->selectSum('amount', 'total_dp')
            ->where('invoice_id', $invoiceId)
            ->get()
            ->getRowArray();
        $alreadyPaid = (float) ($dpRow['total_dp'] ?? 0);
        $remainingPayable = max(0.0, $payable - $alreadyPaid);

        if ($invoice['guarantor_type'] === 'bpjs' && $remainingPayable <= 0) {
            $newStatus    = 'klaim_bpjs';
            $paidAmount   = $alreadyPaid;
            $changeAmount = 0.0;
            $paymentMethod = 'bpjs_klaim';
        } else {
            if ($paidAmount < $remainingPayable) {
                $this->db->transRollback();
                $errMsg = 'Nominal pembayaran (' . format_rupiah($paidAmount) . ') kurang dari sisa tagihan (' . format_rupiah($remainingPayable) . '). Gunakan fitur Cicilan / DP untuk bayar bertahap.';
                if ($isAjax) {
                    return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'message' => $errMsg]);
                }
                return redirect()->back()->with('error', $errMsg);
            }
            $changeAmount = max(0.0, $paidAmount - $remainingPayable);
            $paidAmount   = $alreadyPaid + $paidAmount;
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

        if ($this->db->transStatus() === false) {
            if ($isAjax) {
                return $this->response->setStatusCode(500)->setJSON(['ok' => false, 'message' => 'Gagal memproses pembayaran karena gangguan transaksi database.']);
            }
            return redirect()->back()->with('error', 'Gagal memproses pembayaran karena gangguan transaksi database.');
        }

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

    private function ensureInstallmentsTable(): void
    {
        if (! $this->db->tableExists('invoice_installments')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `invoice_installments` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `branch_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `invoice_id` BIGINT UNSIGNED NOT NULL,
                `amount` DECIMAL(15,2) NOT NULL DEFAULT 0,
                `payment_method` VARCHAR(30) NOT NULL DEFAULT 'tunai',
                `payment_reference` VARCHAR(100) NULL,
                `notes` TEXT NULL,
                `cashier_id` INT UNSIGNED NULL,
                `cashier_name` VARCHAR(120) NULL,
                `paid_at` DATETIME NULL,
                `created_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                KEY `idx_invoice_id` (`invoice_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }

        $col = $this->db->query("SHOW COLUMNS FROM `invoices` LIKE 'status'")->getRowArray();
        if ($col && stripos((string) ($col['Type'] ?? ''), 'cicilan') === false) {
            $this->db->query("ALTER TABLE `invoices` MODIFY COLUMN `status` ENUM('belum_bayar','cicilan','lunas','klaim_bpjs','batal') NOT NULL DEFAULT 'belum_bayar'");
        }
        $vCol = $this->db->query("SHOW COLUMNS FROM `visits` LIKE 'payment_status'")->getRowArray();
        if ($vCol && stripos((string) ($vCol['Type'] ?? ''), 'cicilan') === false) {
            $this->db->query("ALTER TABLE `visits` MODIFY COLUMN `payment_status` ENUM('belum_bayar','cicilan','lunas','klaim_bpjs','batal') NOT NULL DEFAULT 'belum_bayar'");
        }
        $this->db->query("UPDATE `invoices` SET `status` = 'cicilan' WHERE `status` = 'belum_bayar' AND `paid_amount` > 0");
    }

    public function addInstallment(int $invoiceId)
    {
        $this->ensureInstallmentsTable();
        $branchId = $this->branchId();
        $invoice  = $this->db->table('invoices')->where('id', $invoiceId)->where('branch_id', $branchId)->get()->getRowArray();

        if (! $invoice) {
            return $this->jsonError('Tagihan tidak ditemukan.', 404);
        }
        if (in_array($invoice['status'], ['lunas', 'klaim_bpjs'], true)) {
            return $this->jsonError('Tagihan ini sudah lunas.');
        }
        if (! $this->getActiveShift()) {
            return $this->jsonError('Shift kasir belum dibuka. Silakan buka shift kasir terlebih dahulu sebelum menerima DP / cicilan.', 422);
        }

        $amount = max(0.0, (float) $this->request->getPost('amount'));
        if ($amount <= 0) {
            return $this->jsonError('Nominal cicilan / DP harus lebih dari 0.');
        }

        $method = (string) ($this->request->getPost('payment_method') ?: 'tunai');
        $notes  = trim((string) $this->request->getPost('notes')) ?: 'Pembayaran DP / Cicilan';
        $now    = date('Y-m-d H:i:s');

        // Idempotency guard (mencegah double-submit cicilan identik dalam 5 detik)
        $idemKey = 'dp_idem_' . $invoiceId . '_' . (int) $this->session->get('user_id') . '_' . md5($amount . '|' . $method . '|' . $notes);
        if (! \Config\Services::throttler()->check($idemKey, 1, 5)) {
            return $this->jsonError('Permintaan cicilan sedang diproses, mohon tunggu beberapa detik.', 429);
        }

        $this->db->transStart();
        $lockedInv = $this->db->query('SELECT `id`, `status` FROM `invoices` WHERE `id` = ? FOR UPDATE', [$invoiceId])->getRowArray();
        if (! $lockedInv || in_array($lockedInv['status'], ['lunas', 'klaim_bpjs'], true)) {
            $this->db->transRollback();
            return $this->jsonError('Tagihan ini sudah lunas.', 409);
        }
        $this->db->table('invoice_installments')->insert([
            'branch_id'      => $branchId,
            'invoice_id'     => $invoiceId,
            'amount'         => $amount,
            'payment_method' => $method,
            'notes'          => $notes,
            'cashier_id'     => (int) $this->session->get('user_id'),
            'cashier_name'   => (string) $this->session->get('full_name'),
            'paid_at'        => $now,
            'created_at'     => $now,
        ]);

        $dpRow = $this->db->table('invoice_installments')
            ->selectSum('amount', 'total_dp')
            ->where('invoice_id', $invoiceId)
            ->get()
            ->getRowArray();
        $totalPaid = (float) ($dpRow['total_dp'] ?? 0);
        $payable   = (float) $invoice['patient_payable_total'];

        $updateInv = [
            'paid_amount' => $totalPaid,
            'updated_at'  => $now,
        ];
        if ($totalPaid >= $payable && $payable > 0) {
            $updateInv['status']         = 'lunas';
            $updateInv['payment_method'] = $method;
            $updateInv['change_amount']  = max(0.0, $totalPaid - $payable);
            $updateInv['paid_at']        = $now;
            $updateInv['cashier_id']     = (int) $this->session->get('user_id');

            $this->db->table('visits')->where('id', $invoice['visit_id'])->update([
                'payment_status' => 'lunas',
                'updated_at'     => $now,
            ]);
        } else {
            $updateInv['status'] = 'cicilan';
            $this->db->table('visits')->where('id', $invoice['visit_id'])->update([
                'payment_status' => 'cicilan',
                'updated_at'     => $now,
            ]);
        }

        $this->db->table('invoices')->where('id', $invoiceId)->update($updateInv);
        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            return $this->jsonError('Gagal menyimpan cicilan karena gangguan transaksi database.', 500);
        }

        $this->audit->log('INSTALLMENT', 'invoices', $invoiceId, 'Catat DP/Cicilan ' . format_rupiah($amount));

        $msg = ($totalPaid >= $payable && $payable > 0)
            ? 'Cicilan dicatat & tagihan kini LUNAS!'
            : 'DP / Cicilan ' . format_rupiah($amount) . ' berhasil dicatat.';

        return $this->jsonSuccess($msg);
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

        if ($this->db->transStatus() === false) {
            if ($isAjax) {
                return $this->response->setStatusCode(500)->setJSON(['ok' => false, 'message' => 'Gagal melakukan VOID pembayaran.']);
            }
            return redirect()->back()->with('error', 'Gagal melakukan VOID pembayaran.');
        }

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
        ShiftMasterService::ensureTable($branchId);

        $existing = $this->db->table('cashier_shifts')->where('branch_id', $branchId)->where('status', 'open')->get()->getRowArray();
        if ($existing) {
            return redirect()->back()->with('error', 'Masih ada shift kasir yang berstatus BUKA (' . $existing['cashier_name'] . '). Tutup terlebih dahulu.');
        }

        $shiftMasterId = (int) $this->request->getPost('shift_master_id');
        $shiftMaster   = $shiftMasterId > 0
            ? $this->db->table('shift_masters')->where('id', $shiftMasterId)->where('branch_id', $branchId)->get()->getRowArray()
            : null;
        $shiftName = $shiftMaster
            ? ($shiftMaster['name'] . ' (' . substr($shiftMaster['start_time'], 0, 5) . ' - ' . substr($shiftMaster['end_time'], 0, 5) . ')')
            : null;

        $openingCash = max(0.0, (float) $this->request->getPost('opening_cash'));
        $notes       = trim((string) $this->request->getPost('notes')) ?: $shiftName;
        $now         = date('Y-m-d H:i:s');
        $data        = [
            'branch_id'     => $branchId,
            'cashier_id'    => (int) $this->session->get('user_id'),
            'cashier_name'  => (string) $this->session->get('full_name'),
            'shift_name'    => $shiftName,
            'opened_at'     => $now,
            'opening_cash'  => $openingCash,
            'expected_cash' => $openingCash,
            'status'        => 'open',
            'notes'         => $notes,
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

    private function buildShiftReportData(int $branchId, string $dateFrom, string $dateTo, string $shiftFilter, int $cashierId): array
    {
        ShiftMasterService::ensureTable($branchId);
        $this->ensureInstallmentsTable();

        $q = $this->db->table('cashier_shifts')
            ->where('branch_id', $branchId)
            ->where('DATE(opened_at) >=', $dateFrom)
            ->where('DATE(opened_at) <=', $dateTo);

        if ($shiftFilter !== '') {
            $q->like('shift_name', $shiftFilter, 'after');
        }
        if ($cashierId > 0) {
            $q->where('cashier_id', $cashierId);
        }

        $shifts = $q->orderBy('opened_at', 'DESC')->orderBy('id', 'DESC')->get()->getResultArray();
        $now    = date('Y-m-d H:i:s');

        $rows    = [];
        $summary = ['total_shifts' => count($shifts), 'total_received' => 0.0, 'total_tunai' => 0.0, 'total_non_tunai' => 0.0];

        foreach ($shifts as $sh) {
            $endWindow = $sh['closed_at'] ?: $now;
            $invs = $this->db->table('invoices inv')
                ->select('inv.id, inv.invoice_no, inv.payment_method, inv.patient_payable_total, inv.paid_at, p.full_name as patient_name, p.no_rm')
                ->join('visits v', 'v.id = inv.visit_id', 'left')
                ->join('patients p', 'p.id = v.patient_id', 'left')
                ->where('inv.branch_id', $branchId)
                ->where('inv.status', 'lunas')
                ->groupStart()
                    ->where('inv.shift_id', (int) $sh['id'])
                    ->orGroupStart()
                        ->where('inv.shift_id IS NULL', null, false)
                        ->where('inv.paid_at >=', $sh['opened_at'])
                        ->where('inv.paid_at <=', $endWindow)
                    ->groupEnd()
                ->groupEnd()
                ->orderBy('inv.paid_at', 'ASC')
                ->get()
                ->getResultArray();

            $byMethod = ['tunai' => 0.0, 'qris' => 0.0, 'debit' => 0.0, 'transfer' => 0.0];
            $trxList  = [];
            foreach ($invs as $inv) {
                $m   = strtolower((string) ($inv['payment_method'] ?: 'tunai'));
                $amt = (float) $inv['patient_payable_total'];
                if (isset($byMethod[$m])) {
                    $byMethod[$m] += $amt;
                }
                $trxList[] = [
                    'invoice_no'   => $inv['invoice_no'],
                    'patient_name' => $inv['patient_name'] ?: '-',
                    'no_rm'        => $inv['no_rm'] ?: '-',
                    'method'       => strtoupper($m),
                    'amount'       => $amt,
                    'paid_at'      => $inv['paid_at'],
                ];
            }

            $totalIn  = array_sum($byMethod);
            $nonTunai = $byMethod['qris'] + $byMethod['debit'] + $byMethod['transfer'];
            $expected = $sh['status'] === 'open'
                ? ((float) $sh['opening_cash'] + $byMethod['tunai'])
                : (float) $sh['expected_cash'];

            $summary['total_received']  += $totalIn;
            $summary['total_tunai']     += $byMethod['tunai'];
            $summary['total_non_tunai'] += $nonTunai;

            $rows[] = [
                'shift'         => $sh,
                'by_method'     => $byMethod,
                'total_in'      => $totalIn,
                'non_tunai'     => $nonTunai,
                'expected_cash' => $expected,
                'trx_count'     => count($trxList),
                'transactions'  => $trxList,
            ];
        }

        return ['rows' => $rows, 'summary' => $summary];
    }

    public function shiftReport()
    {
        $branchId    = $this->branchId();
        $dateFrom    = (string) ($this->request->getGet('from') ?: date('Y-m-01'));
        $dateTo      = (string) ($this->request->getGet('to') ?: date('Y-m-d'));
        $shiftFilter = trim((string) $this->request->getGet('shift'));
        $cashierId   = (int) $this->request->getGet('cashier_id');

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
            $dateFrom = date('Y-m-01');
        }
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
            $dateTo = date('Y-m-d');
        }

        $report       = $this->buildShiftReportData($branchId, $dateFrom, $dateTo, $shiftFilter, $cashierId);
        $shiftMasters = ShiftMasterService::listForBranch($branchId, false);
        $cashiers     = $this->db->table('cashier_shifts')
            ->select('cashier_id, cashier_name')
            ->where('branch_id', $branchId)
            ->groupBy('cashier_id, cashier_name')
            ->orderBy('cashier_name', 'ASC')
            ->get()
            ->getResultArray();

        return view('kasir/shift_report', $this->sharedViewData([
            'pageTitle'    => 'Laporan Per Shift Kasir',
            'pageSubtitle' => 'Rekap penerimaan kas, metode pembayaran, selisih laci & rincian transaksi per shift',
            'dateFrom'     => $dateFrom,
            'dateTo'       => $dateTo,
            'shiftFilter'  => $shiftFilter,
            'cashierId'    => $cashierId,
            'shiftMasters' => $shiftMasters,
            'cashiers'     => $cashiers,
            'rows'         => $report['rows'],
            'summary'      => $report['summary'],
        ]));
    }

    public function shiftReportExport()
    {
        $branchId    = $this->branchId();
        $dateFrom    = (string) ($this->request->getGet('from') ?: date('Y-m-01'));
        $dateTo      = (string) ($this->request->getGet('to') ?: date('Y-m-d'));
        $shiftFilter = trim((string) $this->request->getGet('shift'));
        $cashierId   = (int) $this->request->getGet('cashier_id');

        $report = $this->buildShiftReportData($branchId, $dateFrom, $dateTo, $shiftFilter, $cashierId);

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Shift Kasir');

        $headers = ['ID Shift', 'Nama Shift', 'Kasir', 'Waktu Buka', 'Waktu Tutup', 'Status', 'Modal Awal', 'Tunai', 'QRIS', 'Debit', 'Transfer', 'Total Masuk', 'Ekspektasi Kas', 'Aktual Kas', 'Selisih', 'Jml Trx'];
        $colIdx  = 1;
        foreach ($headers as $h) {
            $sheet->setCellValue([$colIdx++, 1], $h);
        }

        $rowNum = 2;
        foreach ($report['rows'] as $r) {
            $sh = $r['shift'];
            $bm = $r['by_method'];
            $vals = [
                (int) $sh['id'],
                $sh['shift_name'] ?: '-',
                $sh['cashier_name'],
                $sh['opened_at'],
                $sh['closed_at'] ?: 'Masih Buka',
                strtoupper((string) $sh['status']),
                (float) $sh['opening_cash'],
                (float) $bm['tunai'],
                (float) $bm['qris'],
                (float) $bm['debit'],
                (float) $bm['transfer'],
                (float) $r['total_in'],
                (float) $r['expected_cash'],
                $sh['actual_cash'] !== null ? (float) $sh['actual_cash'] : 0,
                $sh['diff_cash'] !== null ? (float) $sh['diff_cash'] : 0,
                (int) $r['trx_count'],
            ];
            $c = 1;
            foreach ($vals as $v) {
                $sheet->setCellValue([$c++, $rowNum], $v);
            }
            $rowNum++;
        }

        $filename = 'Laporan_Shift_Kasir_' . $dateFrom . '_sd_' . $dateTo . '.xlsx';
        $writer   = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        ob_start();
        $writer->save('php://output');
        $xlsxData = ob_get_clean();

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($xlsxData);
    }
}
