<?php

namespace App\Controllers\Farmasi;

use App\Controllers\BaseController;

class PharmacyProcurementController extends BaseController
{
    // =========================================================================
    // 1. PURCHASE ORDER (PO) FARMASI
    // =========================================================================
    public function poIndex()
    {
        $branchId = $this->branchId();
        $status   = (string) $this->request->getGet('status');

        $builder = $this->db->table('purchase_orders po')
            ->select('po.*, u.full_name as creator_name')
            ->join('users u', 'u.id = po.created_by', 'left')
            ->where('po.branch_id', $branchId);

        $orders = $builder->orderBy('po.id', 'DESC')->get()->getResultArray();
        foreach ($orders as &$o) {
            $o['items'] = $this->db->table('purchase_order_items poi')
                ->select('poi.*, m.code as medicine_code, m.name as medicine_name')
                ->join('medicines m', 'm.id = poi.medicine_id')
                ->where('poi.purchase_order_id', $o['id'])
                ->get()
                ->getResultArray();
        }
        unset($o);

        $medicines = $this->db->table('medicines')
            ->where('branch_id', $branchId)
            ->where('is_active', 1)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        $suppliers = $this->db->table('suppliers')
            ->where('branch_id', $branchId)
            ->where('is_active', 1)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        return view('farmasi/po_index', $this->sharedViewData([
            'pageTitle'    => 'Purchase Order (PO) Farmasi',
            'pageSubtitle' => 'Pengadaan obat ke PBF/Supplier hingga proses penerimaan stok',
            'orders'       => $orders,
            'medicines'    => $medicines,
            'suppliers'    => $suppliers,
            'statusFilter' => $status,
        ]));
    }

    public function poStore()
    {
        $branchId     = $this->branchId();
        $supplierName = trim((string) $this->request->getPost('supplier_name'));
        $orderDate    = (string) ($this->request->getPost('order_date') ?: date('Y-m-d'));
        $expectedDate = (string) $this->request->getPost('expected_date');
        $status       = (string) $this->request->getPost('status') === 'ordered' ? 'ordered' : 'draft';
        $medIds       = (array) $this->request->getPost('medicine_id');
        $qtys         = (array) $this->request->getPost('qty_ordered');
        $prices       = (array) $this->request->getPost('unit_price');

        if ($supplierName === '' || $medIds === []) {
            return redirect()->back()->with('error', 'Nama supplier dan minimal 1 item obat wajib diisi.');
        }

        $branch = $this->db->table('branches')->where('id', $branchId)->get()->getRowArray();
        $prefix = 'PO-' . ($branch['code'] ?? 'PUSAT') . '-' . date('Ymd') . '-';
        $last   = $this->db->table('purchase_orders')->like('po_number', $prefix, 'after')->orderBy('id', 'DESC')->get()->getRowArray();
        $seq    = 1;
        if ($last) {
            $parts = explode('-', $last['po_number']);
            $seq   = ((int) end($parts)) + 1;
        }
        $poNumber = $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);

        $now    = date('Y-m-d H:i:s');
        $userId = (int) $this->session->get('user_id');

        $poItems     = [];
        $totalAmount = 0.0;
        foreach ($medIds as $idx => $mid) {
            $mid = (int) $mid;
            if ($mid <= 0) {
                continue;
            }
            $med = $this->db->table('medicines')->where('id', $mid)->get()->getRowArray();
            if (! $med) {
                continue;
            }
            $qty      = max(1, (int) ($qtys[$idx] ?? 1));
            $price    = max(0.0, (float) ($prices[$idx] ?? $med['buy_price']));
            $subtotal = $qty * $price;
            $totalAmount += $subtotal;

            $poItems[] = [
                'medicine_id'  => $mid,
                'qty_ordered'  => $qty,
                'qty_received' => 0,
                'unit'         => $med['unit'],
                'unit_price'   => $price,
                'subtotal'     => $subtotal,
                'created_at'   => $now,
                'updated_at'   => $now,
            ];
        }

        if ($poItems === []) {
            return redirect()->back()->with('error', 'Item obat PO tidak valid.');
        }

        $this->db->transStart();
        $poData = [
            'branch_id'      => $branchId,
            'po_number'      => $poNumber,
            'supplier_name'  => $supplierName,
            'supplier_phone' => trim((string) $this->request->getPost('supplier_phone')) ?: null,
            'order_date'     => $orderDate,
            'expected_date'  => $expectedDate ?: null,
            'status'         => $status,
            'total_amount'   => $totalAmount,
            'notes'          => trim((string) $this->request->getPost('notes')) ?: null,
            'created_by'     => $userId,
            'approved_by'    => $status === 'ordered' ? $userId : null,
            'approved_at'    => $status === 'ordered' ? $now : null,
            'created_at'     => $now,
            'updated_at'     => $now,
        ];
        $this->db->table('purchase_orders')->insert($poData);
        $poId = (int) $this->db->insertID();

        foreach ($poItems as &$item) {
            $item['purchase_order_id'] = $poId;
        }
        unset($item);
        $this->db->table('purchase_order_items')->insertBatch($poItems);
        $this->db->transComplete();

        $this->audit->log('CREATE', 'purchase_orders', $poId, 'Membuat Purchase Order ' . $poNumber . ' ke ' . $supplierName, null, $poData);

        return redirect()->to('/farmasi/po')->with('success', 'Purchase Order ' . $poNumber . ' berhasil dibuat.');
    }

    public function poUpdateStatus(int $poId)
    {
        $po = $this->db->table('purchase_orders')->where('id', $poId)->get()->getRowArray();
        if (! $po) {
            return redirect()->back()->with('error', 'PO tidak ditemukan.');
        }

        $target = (string) $this->request->getPost('status');
        if (! in_array($target, ['ordered', 'cancelled'], true)) {
            return redirect()->back()->with('error', 'Status target tidak valid.');
        }
        if (in_array($po['status'], ['received', 'cancelled'], true)) {
            return redirect()->back()->with('error', 'PO yang sudah selesai atau dibatalkan tidak dapat diubah.');
        }

        $now = date('Y-m-d H:i:s');
        $update = ['status' => $target, 'updated_at' => $now];
        if ($target === 'ordered') {
            $update['approved_by'] = (int) $this->session->get('user_id');
            $update['approved_at'] = $now;
        }

        $this->db->table('purchase_orders')->where('id', $poId)->update($update);
        $this->audit->log('UPDATE', 'purchase_orders', $poId, 'Status PO ' . $po['po_number'] . ' diubah ke ' . $target, ['status' => $po['status']], $update);

        return redirect()->to('/farmasi/po')->with('success', 'Status PO ' . $po['po_number'] . ' berhasil diperbarui.');
    }

    // =========================================================================
    // 2. PENERIMAAN OBAT & KONVERSI KE STOK BATCH (EXP DATE / FEFO)
    // =========================================================================
    public function penerimaanIndex()
    {
        $branchId = $this->branchId();

        $receipts = $this->db->table('goods_receipts gr')
            ->select('gr.*, po.po_number, u.full_name as receiver_name')
            ->join('purchase_orders po', 'po.id = gr.purchase_order_id', 'left')
            ->join('users u', 'u.id = gr.received_by', 'left')
            ->where('gr.branch_id', $branchId)
            ->orderBy('gr.id', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($receipts as &$r) {
            $r['items'] = $this->db->table('goods_receipt_items gri')
                ->select('gri.*, m.name as medicine_name, m.unit, mb.qty_remaining')
                ->join('medicines m', 'm.id = gri.medicine_id')
                ->join('medicine_batches mb', 'mb.id = gri.medicine_batch_id', 'left')
                ->where('gri.goods_receipt_id', $r['id'])
                ->get()
                ->getResultArray();
        }
        unset($r);

        $openPos = $this->db->table('purchase_orders')
            ->where('branch_id', $branchId)
            ->whereIn('status', ['ordered', 'partial_received'])
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        return view('farmasi/penerimaan_index', $this->sharedViewData([
            'pageTitle'    => 'Penerimaan Obat & Batch Exp Date',
            'pageSubtitle' => 'Terima barang dari PO atau langsung menjadi stok batch FEFO berdasarkan tanggal kedaluwarsa',
            'receipts'     => $receipts,
            'openPos'      => $openPos,
        ]));
    }

    public function penerimaanCreate(?int $poId = null)
    {
        $branchId = $this->branchId();
        $po = null;
        $poItems = [];

        if ($poId) {
            $po = $this->db->table('purchase_orders')->where('id', $poId)->where('branch_id', $branchId)->get()->getRowArray();
            if ($po) {
                $poItems = $this->db->table('purchase_order_items poi')
                    ->select('poi.*, m.code as medicine_code, m.name as medicine_name, m.unit')
                    ->join('medicines m', 'm.id = poi.medicine_id')
                    ->where('poi.purchase_order_id', $poId)
                    ->where('poi.qty_ordered > poi.qty_received', null, false)
                    ->get()
                    ->getResultArray();
            }
        }

        $openPos = $this->db->table('purchase_orders')
            ->where('branch_id', $branchId)
            ->whereIn('status', ['ordered', 'partial_received'])
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $medicines = $this->db->table('medicines')
            ->where('branch_id', $branchId)
            ->where('is_active', 1)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        $batchPrefix = 'BCH-' . date('ymd') . '-';
        $lastBatch = $this->db->table('medicine_batches')
            ->like('batch_no', $batchPrefix, 'after')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();
        $nextBatchSeq = 1;
        if ($lastBatch) {
            $parts = explode('-', $lastBatch['batch_no']);
            $nextBatchSeq = ((int) end($parts)) + 1;
        }

        $suppliers = $this->db->table('suppliers')
            ->where('branch_id', $branchId)
            ->where('is_active', 1)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        return view('farmasi/penerimaan_create', $this->sharedViewData([
            'pageTitle'    => 'Form Penerimaan Obat (Masuk Stok FEFO)',
            'pageSubtitle' => 'Catat nomor batch dan expired date untuk konversi otomatis ke stok aktif',
            'selectedPo'   => $po,
            'poItems'      => $poItems,
            'openPos'      => $openPos,
            'medicines'    => $medicines,
            'suppliers'    => $suppliers,
            'batchPrefix'  => $batchPrefix,
            'nextBatchSeq' => $nextBatchSeq,
        ]));
    }

    public function penerimaanStore()
    {
        $branchId      = $this->branchId();
        $poId          = (int) $this->request->getPost('purchase_order_id');
        $supplierName  = trim((string) $this->request->getPost('supplier_name'));
        $receivedDate  = (string) ($this->request->getPost('received_date') ?: date('Y-m-d'));
        $invoiceSupNo  = trim((string) $this->request->getPost('invoice_supplier_no')) ?: null;

        $medIds     = (array) $this->request->getPost('medicine_id');
        $poItemIds  = (array) $this->request->getPost('purchase_order_item_id');
        $batchNos   = (array) $this->request->getPost('batch_no');
        $expDates   = (array) $this->request->getPost('expired_date');
        $qtys       = (array) $this->request->getPost('qty_received');
        $buyPrices  = (array) $this->request->getPost('buy_price');

        if ($supplierName === '' || $medIds === []) {
            return redirect()->back()->withInput()->with('error', 'Supplier dan minimal 1 item penerimaan wajib diisi.');
        }

        $branch = $this->db->table('branches')->where('id', $branchId)->get()->getRowArray();
        $prefix = 'GRN-' . ($branch['code'] ?? 'PUSAT') . '-' . date('Ymd') . '-';
        $last   = $this->db->table('goods_receipts')->like('receipt_number', $prefix, 'after')->orderBy('id', 'DESC')->get()->getRowArray();
        $seq    = 1;
        if ($last) {
            $parts = explode('-', $last['receipt_number']);
            $seq   = ((int) end($parts)) + 1;
        }
        $receiptNo = $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);

        $now    = date('Y-m-d H:i:s');
        $userId = (int) $this->session->get('user_id');

        $validLines  = [];
        $totalAmount = 0.0;
        $autoSeq     = 1;
        $batchPrefix = 'BCH-' . date('ymd') . '-';
        $lastBatch   = $this->db->table('medicine_batches')->like('batch_no', $batchPrefix, 'after')->orderBy('id', 'DESC')->get()->getRowArray();
        if ($lastBatch) {
            $parts   = explode('-', $lastBatch['batch_no']);
            $autoSeq = ((int) end($parts)) + 1;
        }

        foreach ($medIds as $idx => $mid) {
            $mid     = (int) $mid;
            $qty     = (int) ($qtys[$idx] ?? 0);
            $batchNo = strtoupper(trim((string) ($batchNos[$idx] ?? '')));
            if ($batchNo === '') {
                $batchNo = $batchPrefix . str_pad((string) $autoSeq++, 3, '0', STR_PAD_LEFT);
            }
            $expDate = trim((string) ($expDates[$idx] ?? ''));
            $price   = max(0.0, (float) ($buyPrices[$idx] ?? 0));

            if ($mid <= 0 || $qty <= 0) {
                continue;
            }
            if ($expDate === '') {
                return redirect()->back()->withInput()->with('error', 'Setiap item obat yang diterima wajib memiliki Expired Date!');
            }

            $subtotal = $qty * $price;
            $totalAmount += $subtotal;

            $validLines[] = [
                'medicine_id'            => $mid,
                'purchase_order_item_id' => ! empty($poItemIds[$idx]) ? (int) $poItemIds[$idx] : null,
                'batch_no'               => $batchNo,
                'expired_date'           => $expDate,
                'qty_received'           => $qty,
                'buy_price'              => $price,
                'subtotal'               => $subtotal,
            ];
        }

        if ($validLines === []) {
            return redirect()->back()->withInput()->with('error', 'Tidak ada item penerimaan yang valid (jumlah harus > 0).');
        }

        $this->db->transStart();

        $grnData = [
            'branch_id'           => $branchId,
            'purchase_order_id'   => $poId > 0 ? $poId : null,
            'receipt_number'      => $receiptNo,
            'invoice_supplier_no' => $invoiceSupNo,
            'supplier_name'       => $supplierName,
            'received_date'       => $receivedDate,
            'total_amount'        => $totalAmount,
            'notes'               => trim((string) $this->request->getPost('notes')) ?: null,
            'received_by'         => $userId,
            'created_at'          => $now,
            'updated_at'          => $now,
        ];
        $this->db->table('goods_receipts')->insert($grnData);
        $grnId = (int) $this->db->insertID();

        foreach ($validLines as $line) {
            // 1. Insert active batch into medicine_batches (FEFO stock by expired_date)
            $this->db->table('medicine_batches')->insert([
                'branch_id'     => $branchId,
                'medicine_id'   => $line['medicine_id'],
                'batch_no'      => $line['batch_no'],
                'expired_date'  => $line['expired_date'],
                'qty_initial'   => $line['qty_received'],
                'qty_remaining' => $line['qty_received'],
                'buy_price'     => $line['buy_price'],
                'received_at'   => $receivedDate,
                'supplier'      => $supplierName,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
            $batchId = (int) $this->db->insertID();

            // 2. Record stock movement 'in'
            $this->db->table('medicine_stock_movements')->insert([
                'branch_id'      => $branchId,
                'medicine_id'    => $line['medicine_id'],
                'batch_id'       => $batchId,
                'movement_type'  => 'in',
                'qty_change'     => $line['qty_received'],
                'qty_after'      => $line['qty_received'],
                'reference_type' => 'goods_receipt',
                'reference_id'   => $grnId,
                'notes'          => 'Penerimaan ' . $receiptNo . ' | Batch ' . $line['batch_no'] . ' | ED ' . $line['expired_date'],
                'created_by'     => $userId,
                'created_at'     => $now,
            ]);

            // 3. Insert goods_receipt_items
            $this->db->table('goods_receipt_items')->insert([
                'goods_receipt_id'       => $grnId,
                'purchase_order_item_id' => $line['purchase_order_item_id'],
                'medicine_id'            => $line['medicine_id'],
                'batch_no'               => $line['batch_no'],
                'expired_date'           => $line['expired_date'],
                'qty_received'           => $line['qty_received'],
                'buy_price'              => $line['buy_price'],
                'subtotal'               => $line['subtotal'],
                'medicine_batch_id'      => $batchId,
                'created_at'             => $now,
                'updated_at'             => $now,
            ]);

            // 4. Update master buy_price if provided
            if ($line['buy_price'] > 0) {
                $this->db->table('medicines')->where('id', $line['medicine_id'])->update([
                    'buy_price'  => $line['buy_price'],
                    'updated_at' => $now,
                ]);
            }

            // 5. Increment PO item qty_received if linked to a PO
            if ($line['purchase_order_item_id']) {
                $this->db->table('purchase_order_items')
                    ->where('id', $line['purchase_order_item_id'])
                    ->set('qty_received', 'qty_received + ' . (int) $line['qty_received'], false)
                    ->set('updated_at', $now)
                    ->update();
            }
        }

        // Update PO status (received vs partial_received)
        if ($poId > 0) {
            $allPoItems = $this->db->table('purchase_order_items')->where('purchase_order_id', $poId)->get()->getResultArray();
            $allDone = true;
            $anyDone = false;
            foreach ($allPoItems as $pi) {
                if ((int) $pi['qty_received'] > 0) {
                    $anyDone = true;
                }
                if ((int) $pi['qty_received'] < (int) $pi['qty_ordered']) {
                    $allDone = false;
                }
            }
            $newPoStatus = $allDone ? 'received' : ($anyDone ? 'partial_received' : 'ordered');
            $this->db->table('purchase_orders')->where('id', $poId)->update([
                'status'     => $newPoStatus,
                'updated_at' => $now,
            ]);
        }

        $this->db->transComplete();

        $this->audit->log(
            'STOCK_RECEIVE_FEFO',
            'goods_receipts',
            $grnId,
            'Penerimaan obat ' . $receiptNo . ' dari ' . $supplierName . ' masuk ke stok batch FEFO',
            null,
            ['grn' => $grnData, 'items' => $validLines]
        );

        return redirect()->to('/farmasi/penerimaan')->with('success', 'Penerimaan ' . $receiptNo . ' berhasil! Seluruh item otomatis menjadi stok aktif berdasarkan Expired Date (FEFO).');
    }

    public function poPrint(int $poId)
    {
        $po = $this->db->table('purchase_orders po')
            ->select('po.*, uc.full_name as creator_name, ua.full_name as approver_name')
            ->join('users uc', 'uc.id = po.created_by', 'left')
            ->join('users ua', 'ua.id = po.approved_by', 'left')
            ->where('po.id', $poId)
            ->where('po.branch_id', $this->branchId())
            ->get()
            ->getRowArray();

        if (! $po) {
            return redirect()->to('/farmasi/po')->with('error', 'Purchase Order tidak ditemukan.');
        }

        $items = $this->db->table('purchase_order_items poi')
            ->select('poi.*, m.code as medicine_code, m.name as medicine_name')
            ->join('medicines m', 'm.id = poi.medicine_id')
            ->where('poi.purchase_order_id', $poId)
            ->get()
            ->getResultArray();

        return view('farmasi/print_po', [
            'clinicSetting' => $this->setting(),
            'po'            => $po,
            'items'         => $items,
        ]);
    }

    public function grnPrint(int $grnId)
    {
        $grn = $this->db->table('goods_receipts gr')
            ->select('gr.*, po.po_number, u.full_name as receiver_name')
            ->join('purchase_orders po', 'po.id = gr.purchase_order_id', 'left')
            ->join('users u', 'u.id = gr.received_by', 'left')
            ->where('gr.id', $grnId)
            ->where('gr.branch_id', $this->branchId())
            ->get()
            ->getRowArray();

        if (! $grn) {
            return redirect()->to('/farmasi/penerimaan')->with('error', 'Bukti penerimaan tidak ditemukan.');
        }

        $items = $this->db->table('goods_receipt_items gri')
            ->select('gri.*, m.code as medicine_code, m.name as medicine_name, m.unit')
            ->join('medicines m', 'm.id = gri.medicine_id')
            ->where('gri.goods_receipt_id', $grnId)
            ->get()
            ->getResultArray();

        return view('farmasi/print_grn', [
            'clinicSetting' => $this->setting(),
            'grn'           => $grn,
            'items'         => $items,
        ]);
    }
}
