<?php

namespace App\Controllers\Farmasi;

use App\Controllers\BaseController;

class PharmacyInventoryController extends BaseController
{
    // =========================================================================
    // 1. MASTER SUPPLIER / PBF
    // =========================================================================
    public function suppliers()
    {
        $branchId = $this->branchId();
        $suppliers = $this->db->table('suppliers')
            ->where('branch_id', $branchId)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        return view('farmasi/suppliers', $this->sharedViewData([
            'pageTitle'    => 'Master Supplier & PBF Farmasi',
            'pageSubtitle' => 'Daftar pemasok resmi obat untuk Purchase Order dan Penerimaan barang',
            'suppliers'    => $suppliers,
        ]));
    }

    public function supplierStore()
    {
        $branchId = $this->branchId();
        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));

        if ($code === '' || $name === '') {
            return redirect()->back()->with('error', 'Kode dan Nama Supplier wajib diisi.');
        }

        if ($this->db->table('suppliers')->where('branch_id', $branchId)->where('code', $code)->countAllResults() > 0) {
            return redirect()->back()->with('error', 'Kode supplier ' . $code . ' sudah digunakan.');
        }

        $now = date('Y-m-d H:i:s');
        $data = [
            'branch_id'  => $branchId,
            'code'       => $code,
            'name'       => $name,
            'phone'      => trim((string) $this->request->getPost('phone')) ?: null,
            'email'      => trim((string) $this->request->getPost('email')) ?: null,
            'address'    => trim((string) $this->request->getPost('address')) ?: null,
            'npwp'       => trim((string) $this->request->getPost('npwp')) ?: null,
            'is_active'  => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        $this->db->table('suppliers')->insert($data);
        $this->audit->log('CREATE', 'suppliers', $this->db->insertID(), 'Menambah supplier: ' . $name, null, $data);

        return redirect()->to('/farmasi/supplier')->with('success', 'Supplier ' . $name . ' berhasil ditambahkan.');
    }

    public function supplierUpdate(int $id)
    {
        $old = $this->db->table('suppliers')->where('id', $id)->where('branch_id', $this->branchId())->get()->getRowArray();
        if (! $old) {
            return redirect()->back()->with('error', 'Supplier tidak ditemukan.');
        }

        $data = [
            'code'       => strtoupper(trim((string) $this->request->getPost('code'))),
            'name'       => trim((string) $this->request->getPost('name')),
            'phone'      => trim((string) $this->request->getPost('phone')) ?: null,
            'email'      => trim((string) $this->request->getPost('email')) ?: null,
            'address'    => trim((string) $this->request->getPost('address')) ?: null,
            'npwp'       => trim((string) $this->request->getPost('npwp')) ?: null,
            'is_active'  => (int) $this->request->getPost('is_active') === 1 ? 1 : 0,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        $this->db->table('suppliers')->where('id', $id)->update($data);
        $this->audit->log('UPDATE', 'suppliers', $id, 'Mengubah supplier: ' . $data['name'], $old, $data);

        return redirect()->to('/farmasi/supplier')->with('success', 'Data supplier berhasil diperbarui.');
    }

    // =========================================================================
    // 2. KARTU STOK & MONITORING OBAT KEDALUWARSA
    // =========================================================================
    public function stockCard()
    {
        $branchId   = $this->branchId();
        $medicineId = (int) $this->request->getGet('medicine_id');
        $moveType   = (string) $this->request->getGet('movement_type');

        $mBuilder = $this->db->table('medicine_stock_movements msm')
            ->select('msm.*, m.code as medicine_code, m.name as medicine_name, m.unit, mb.batch_no, mb.expired_date, u.full_name as actor_name')
            ->join('medicines m', 'm.id = msm.medicine_id')
            ->join('medicine_batches mb', 'mb.id = msm.batch_id')
            ->join('users u', 'u.id = msm.created_by', 'left')
            ->where('msm.branch_id', $branchId);

        if ($medicineId > 0) {
            $mBuilder->where('msm.medicine_id', $medicineId);
        }
        if ($moveType !== '') {
            $mBuilder->where('msm.movement_type', $moveType);
        }
        $movements = $mBuilder->orderBy('msm.id', 'DESC')->limit(400)->get()->getResultArray();

        $nearExpiredDate = date('Y-m-d', strtotime('+90 days'));
        $expiringBatches = $this->db->table('medicine_batches mb')
            ->select('mb.*, m.code as medicine_code, m.name as medicine_name, m.unit')
            ->join('medicines m', 'm.id = mb.medicine_id')
            ->where('mb.branch_id', $branchId)
            ->where('mb.qty_remaining >', 0)
            ->where('mb.expired_date <=', $nearExpiredDate)
            ->orderBy('mb.expired_date', 'ASC')
            ->get()
            ->getResultArray();

        $medicines = $this->db->table('medicines')
            ->where('branch_id', $branchId)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        return view('farmasi/kartu_stok', $this->sharedViewData([
            'pageTitle'       => 'Kartu Stok & Alert Kedaluwarsa',
            'pageSubtitle'    => 'Riwayat mutasi batch obat (masuk, FEFO keluar, opname, retur) dan pemantauan ED <= 90 hari',
            'movements'       => $movements,
            'expiringBatches' => $expiringBatches,
            'medicines'       => $medicines,
            'filterMedId'     => $medicineId,
            'filterMoveType'  => $moveType,
        ]));
    }

    // =========================================================================
    // 3. STOCK OPNAME & PENYESUAIAN / WRITE-OFF EXPIRED
    // =========================================================================
    public function opnameIndex()
    {
        $branchId = $this->branchId();
        $opnames = $this->db->table('stock_opnames so')
            ->select('so.*, u.full_name as creator_name')
            ->join('users u', 'u.id = so.created_by', 'left')
            ->where('so.branch_id', $branchId)
            ->orderBy('so.id', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($opnames as &$op) {
            $op['items'] = $this->db->table('stock_opname_items soi')
                ->select('soi.*, m.name as medicine_name, m.unit, mb.batch_no, mb.expired_date')
                ->join('medicines m', 'm.id = soi.medicine_id')
                ->join('medicine_batches mb', 'mb.id = soi.batch_id')
                ->where('soi.stock_opname_id', $op['id'])
                ->get()
                ->getResultArray();
        }
        unset($op);

        $activeBatches = $this->db->table('medicine_batches mb')
            ->select('mb.*, m.code as medicine_code, m.name as medicine_name, m.unit, m.category')
            ->join('medicines m', 'm.id = mb.medicine_id')
            ->where('mb.branch_id', $branchId)
            ->where('m.is_active', 1)
            ->orderBy('(mb.qty_remaining > 0)', 'DESC', false)
            ->orderBy('m.name', 'ASC')
            ->orderBy('mb.expired_date', 'ASC')
            ->get()
            ->getResultArray();

        $medicineSummary = $this->db->table('medicines m')
            ->select('m.id as medicine_id, m.code as medicine_code, m.name as medicine_name, m.unit, m.category, m.buy_price, COALESCE(SUM(mb.qty_remaining), 0) as total_system_qty, COUNT(mb.id) as batch_count, MIN(CASE WHEN mb.qty_remaining > 0 THEN mb.expired_date ELSE NULL END) as nearest_exp')
            ->join('medicine_batches mb', 'mb.medicine_id = m.id AND mb.branch_id = ' . $branchId, 'left')
            ->where('m.branch_id', $branchId)
            ->where('m.is_active', 1)
            ->groupBy('m.id')
            ->orderBy('m.name', 'ASC')
            ->get()
            ->getResultArray();

        return view('farmasi/opname', $this->sharedViewData([
            'pageTitle'       => 'Stock Opname Borongan & Write-Off Expired',
            'pageSubtitle'    => 'Pilih Mode Per-Obat (ringkas 1 baris per obat) atau Mode Per-Batch / import Excel',
            'opnames'         => $opnames,
            'activeBatches'   => $activeBatches,
            'medicineSummary' => $medicineSummary,
        ]));
    }

    public function opnameStore()
    {
        $branchId   = $this->branchId();
        $opnameDate = (string) ($this->request->getPost('opname_date') ?: date('Y-m-d'));
        $notes      = trim((string) $this->request->getPost('notes')) ?: null;
        $saveScope  = (string) ($this->request->getPost('save_scope') ?: 'diff_only');
        $opnameMode = (string) ($this->request->getPost('opname_mode') ?: 'per_batch');

        if ($opnameMode === 'per_medicine') {
            $medPayload = json_decode((string) $this->request->getPost('opname_meds_json'), true);
            if (! is_array($medPayload) || $medPayload === []) {
                return redirect()->back()->with('error', 'Tidak ada data obat yang dikirim untuk opname.');
            }
            return $this->processPerMedicineOpname($branchId, $opnameDate, $notes, $saveScope, $medPayload);
        }

        $itemsPayload = [];
        $jsonRaw = (string) $this->request->getPost('opname_items_json');
        if ($jsonRaw !== '') {
            $decoded = json_decode($jsonRaw, true);
            if (is_array($decoded)) {
                $itemsPayload = $decoded;
            }
        } else {
            $batchIds = (array) $this->request->getPost('batch_id');
            $physQtys = (array) $this->request->getPost('physical_qty');
            $adjTypes = (array) $this->request->getPost('adjustment_type');
            $reasons  = (array) $this->request->getPost('reason');
            foreach ($batchIds as $idx => $bid) {
                $itemsPayload[] = [
                    'batch_id'        => (int) $bid,
                    'physical_qty'    => max(0, (int) ($physQtys[$idx] ?? 0)),
                    'adjustment_type' => $adjTypes[$idx] ?? 'adjustment',
                    'reason'          => $reasons[$idx] ?? '',
                    'checked'         => true,
                ];
            }
        }

        if ($itemsPayload === []) {
            return redirect()->back()->with('error', 'Tidak ada data batch obat yang dikirim untuk opname.');
        }

        return $this->processBulkOpname($branchId, $opnameDate, $notes, $saveScope, $itemsPayload);
    }

    protected function processPerMedicineOpname(int $branchId, string $opnameDate, ?string $notes, string $saveScope, array $medPayload)
    {
        $branch = $this->db->table('branches')->where('id', $branchId)->get()->getRowArray();
        $prefix = 'OPN-' . ($branch['code'] ?? 'PUSAT') . '-' . date('Ymd') . '-';
        $last   = $this->db->table('stock_opnames')->like('opname_no', $prefix, 'after')->orderBy('id', 'DESC')->get()->getRowArray();
        $seq    = 1;
        if ($last) {
            $parts = explode('-', $last['opname_no']);
            $seq   = ((int) end($parts)) + 1;
        }
        $opnameNo = $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);

        $now    = date('Y-m-d H:i:s');
        $userId = (int) $this->session->get('user_id');

        $this->db->transStart();
        $this->db->table('stock_opnames')->insert([
            'branch_id'   => $branchId,
            'opname_no'   => $opnameNo,
            'opname_date' => $opnameDate,
            'notes'       => ($notes ? $notes . ' ' : '') . '[Mode Per-Obat]',
            'created_by'  => $userId,
            'created_at'  => $now,
        ]);
        $opnameId = (int) $this->db->insertID();

        $processedMeds = 0;
        $adjustedBatches = 0;

        foreach ($medPayload as $row) {
            $medId = (int) ($row['medicine_id'] ?? 0);
            if ($medId <= 0) {
                continue;
            }
            $med = $this->db->table('medicines')->where('id', $medId)->where('branch_id', $branchId)->get()->getRowArray();
            if (! $med) {
                continue;
            }

            $batches = $this->db->table('medicine_batches')
                ->where('branch_id', $branchId)
                ->where('medicine_id', $medId)
                ->orderBy('expired_date', 'ASC')
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();

            $sysTotal  = array_sum(array_map(static fn ($b) => (int) $b['qty_remaining'], $batches));
            $physTotal = max(0, (int) ($row['physical_qty'] ?? $sysTotal));
            $diffTotal = $physTotal - $sysTotal;
            $isChecked = ! empty($row['checked']);

            if ($saveScope === 'checked_only' && ! $isChecked) {
                continue;
            }
            if ($saveScope === 'diff_only' && $diffTotal === 0 && ! $isChecked) {
                continue;
            }

            $reason = trim((string) ($row['reason'] ?? '')) ?: ($diffTotal === 0 ? 'Sesuai hasil hitung fisik' : 'Penyesuaian opname per obat');

            if ($diffTotal < 0) {
                // Deduct shortage from batches with remaining stock in FEFO order
                $toDeduct = abs($diffTotal);
                foreach ($batches as $b) {
                    if ($toDeduct <= 0) {
                        break;
                    }
                    $bQty = (int) $b['qty_remaining'];
                    if ($bQty <= 0) {
                        continue;
                    }
                    $take   = min($toDeduct, $bQty);
                    $newQty = $bQty - $take;
                    $this->db->table('stock_opname_items')->insert([
                        'stock_opname_id' => $opnameId,
                        'medicine_id'     => $medId,
                        'batch_id'        => (int) $b['id'],
                        'system_qty'      => $bQty,
                        'physical_qty'    => $newQty,
                        'diff_qty'        => -$take,
                        'adjustment_type' => 'adjustment',
                        'reason'          => $reason,
                        'created_at'      => $now,
                    ]);
                    $this->db->table('medicine_batches')->where('id', $b['id'])->update(['qty_remaining' => $newQty, 'updated_at' => $now]);
                    $this->db->table('medicine_stock_movements')->insert([
                        'branch_id'      => $branchId,
                        'medicine_id'    => $medId,
                        'batch_id'       => (int) $b['id'],
                        'movement_type'  => 'adjustment',
                        'qty_change'     => -$take,
                        'qty_after'      => $newQty,
                        'reference_type' => 'stock_opname',
                        'reference_id'   => $opnameId,
                        'notes'          => $opnameNo . ' (Per-Obat): ' . $reason,
                        'created_by'     => $userId,
                        'created_at'     => $now,
                    ]);
                    $toDeduct -= $take;
                    $adjustedBatches++;
                }
            } elseif ($diffTotal > 0) {
                // Add surplus to latest batch or create adjustment batch if none exists
                if ($batches !== []) {
                    $target = end($batches);
                    $bId    = (int) $target['id'];
                    $bQty   = (int) $target['qty_remaining'];
                    $newQty = $bQty + $diffTotal;
                    $this->db->table('medicine_batches')->where('id', $bId)->update(['qty_remaining' => $newQty, 'updated_at' => $now]);
                } else {
                    $bQty   = 0;
                    $newQty = $diffTotal;
                    $this->db->table('medicine_batches')->insert([
                        'branch_id'     => $branchId,
                        'medicine_id'   => $medId,
                        'batch_no'      => 'BCH-OPN-' . date('ymd') . '-' . $medId,
                        'expired_date'  => date('Y-m-d', strtotime('+1 year')),
                        'qty_initial'   => $diffTotal,
                        'qty_remaining' => $diffTotal,
                        'buy_price'     => (float) $med['buy_price'],
                        'received_at'   => $opnameDate,
                        'supplier'      => 'Penyesuaian Opname',
                        'created_at'    => $now,
                        'updated_at'    => $now,
                    ]);
                    $bId = (int) $this->db->insertID();
                }

                $this->db->table('stock_opname_items')->insert([
                    'stock_opname_id' => $opnameId,
                    'medicine_id'     => $medId,
                    'batch_id'        => $bId,
                    'system_qty'      => $bQty,
                    'physical_qty'    => $newQty,
                    'diff_qty'        => $diffTotal,
                    'adjustment_type' => 'adjustment',
                    'reason'          => $reason,
                    'created_at'      => $now,
                ]);
                $this->db->table('medicine_stock_movements')->insert([
                    'branch_id'      => $branchId,
                    'medicine_id'    => $medId,
                    'batch_id'       => $bId,
                    'movement_type'  => 'adjustment',
                    'qty_change'     => $diffTotal,
                    'qty_after'      => $newQty,
                    'reference_type' => 'stock_opname',
                    'reference_id'   => $opnameId,
                    'notes'          => $opnameNo . ' (Per-Obat): ' . $reason,
                    'created_by'     => $userId,
                    'created_at'     => $now,
                ]);
                $adjustedBatches++;
            } elseif ($batches !== []) {
                // Zero-diff checked record
                $first = $batches[0];
                $this->db->table('stock_opname_items')->insert([
                    'stock_opname_id' => $opnameId,
                    'medicine_id'     => $medId,
                    'batch_id'        => (int) $first['id'],
                    'system_qty'      => $sysTotal,
                    'physical_qty'    => $physTotal,
                    'diff_qty'        => 0,
                    'adjustment_type' => 'adjustment',
                    'reason'          => $reason,
                    'created_at'      => $now,
                ]);
            }

            $processedMeds++;
        }

        if ($processedMeds === 0) {
            $this->db->transRollback();
            return redirect()->back()->with('error', 'Tidak ada obat yang berubah atau dicentang untuk disimpan.');
        }

        $this->db->transComplete();
        $this->audit->log('STOCK_OPNAME', 'stock_opnames', $opnameId, 'Stock Opname Per-Obat ' . $opnameNo . ' (' . $processedMeds . ' obat, ' . $adjustedBatches . ' batch disesuaikan)');

        return redirect()->to('/farmasi/opname')->with('success', 'Stock Opname Per-Obat ' . $opnameNo . ' berhasil (' . $processedMeds . ' obat diproses, ' . $adjustedBatches . ' batch disesuaikan FEFO).');
    }

    protected function processBulkOpname(int $branchId, string $opnameDate, ?string $notes, string $saveScope, array $itemsPayload)
    {
        $branch = $this->db->table('branches')->where('id', $branchId)->get()->getRowArray();
        $prefix = 'OPN-' . ($branch['code'] ?? 'PUSAT') . '-' . date('Ymd') . '-';
        $last   = $this->db->table('stock_opnames')->like('opname_no', $prefix, 'after')->orderBy('id', 'DESC')->get()->getRowArray();
        $seq    = 1;
        if ($last) {
            $parts = explode('-', $last['opname_no']);
            $seq   = ((int) end($parts)) + 1;
        }
        $opnameNo = $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);

        $now    = date('Y-m-d H:i:s');
        $userId = (int) $this->session->get('user_id');

        $this->db->transStart();
        $this->db->table('stock_opnames')->insert([
            'branch_id'   => $branchId,
            'opname_no'   => $opnameNo,
            'opname_date' => $opnameDate,
            'notes'       => $notes,
            'created_by'  => $userId,
            'created_at'  => $now,
        ]);
        $opnameId = (int) $this->db->insertID();

        $processed = 0;
        $adjusted  = 0;
        foreach ($itemsPayload as $row) {
            $bid = (int) ($row['batch_id'] ?? 0);
            if ($bid <= 0) {
                continue;
            }
            $batch = $this->db->table('medicine_batches')->where('id', $bid)->where('branch_id', $branchId)->get()->getRowArray();
            if (! $batch) {
                continue;
            }

            $sysQty    = (int) $batch['qty_remaining'];
            $physQty   = max(0, (int) ($row['physical_qty'] ?? $sysQty));
            $diff      = $physQty - $sysQty;
            $isChecked = ! empty($row['checked']);

            if ($saveScope === 'checked_only' && ! $isChecked) {
                continue;
            }
            if ($saveScope === 'diff_only' && $diff === 0 && ! $isChecked) {
                continue;
            }

            $type   = (($row['adjustment_type'] ?? 'adjustment') === 'expired') ? 'expired' : 'adjustment';
            $reason = trim((string) ($row['reason'] ?? '')) ?: ($type === 'expired' ? 'Write-off obat kedaluwarsa' : ($diff === 0 ? 'Sesuai hasil hitung fisik' : 'Penyesuaian stock opname'));

            $this->db->table('stock_opname_items')->insert([
                'stock_opname_id' => $opnameId,
                'medicine_id'     => (int) $batch['medicine_id'],
                'batch_id'        => $bid,
                'system_qty'      => $sysQty,
                'physical_qty'    => $physQty,
                'diff_qty'        => $diff,
                'adjustment_type' => $type,
                'reason'          => $reason,
                'created_at'      => $now,
            ]);

            if ($diff !== 0) {
                $this->db->table('medicine_batches')->where('id', $bid)->update([
                    'qty_remaining' => $physQty,
                    'updated_at'    => $now,
                ]);
                $this->db->table('medicine_stock_movements')->insert([
                    'branch_id'      => $branchId,
                    'medicine_id'    => (int) $batch['medicine_id'],
                    'batch_id'       => $bid,
                    'movement_type'  => $type,
                    'qty_change'     => $diff,
                    'qty_after'      => $physQty,
                    'reference_type' => 'stock_opname',
                    'reference_id'   => $opnameId,
                    'notes'          => $opnameNo . ': ' . $reason,
                    'created_by'     => $userId,
                    'created_at'     => $now,
                ]);
                $adjusted++;
            }
            $processed++;
        }

        if ($processed === 0) {
            $this->db->transRollback();
            return redirect()->back()->with('error', 'Tidak ada item yang berubah atau dicentang untuk disimpan.');
        }

        $this->db->transComplete();
        $this->audit->log('STOCK_OPNAME', 'stock_opnames', $opnameId, 'Stock Opname ' . $opnameNo . ' (' . $processed . ' batch, ' . $adjusted . ' disesuaikan)');

        return redirect()->to('/farmasi/opname')->with('success', 'Stock Opname ' . $opnameNo . ' tersimpan (' . $processed . ' batch dicatat, ' . $adjusted . ' batch disesuaikan stoknya).');
    }

    public function opnameTemplate()
    {
        $branchId = $this->branchId();
        $batches = $this->db->table('medicine_batches mb')
            ->select('mb.*, m.code as medicine_code, m.name as medicine_name, m.unit')
            ->join('medicines m', 'm.id = mb.medicine_id')
            ->where('mb.branch_id', $branchId)
            ->where('m.is_active', 1)
            ->orderBy('(mb.qty_remaining > 0)', 'DESC', false)
            ->orderBy('m.name', 'ASC')
            ->orderBy('mb.expired_date', 'ASC')
            ->get()
            ->getResultArray();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Lembar Opname');
        $sheet->fromArray(['batch_id', 'kode_obat', 'nama_obat', 'no_batch', 'expired_date', 'satuan', 'stok_sistem', 'stok_fisik', 'jenis', 'alasan'], null, 'A1');

        $r = 2;
        foreach ($batches as $b) {
            $sheet->fromArray([
                (int) $b['id'],
                $b['medicine_code'],
                $b['medicine_name'],
                $b['batch_no'],
                $b['expired_date'],
                $b['unit'],
                (int) $b['qty_remaining'],
                (int) $b['qty_remaining'],
                'adjustment',
                '',
            ], null, 'A' . $r++);
        }

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        $binary = (string) ob_get_clean();

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="lembar_stock_opname_' . date('Ymd') . '.xlsx"')
            ->setBody($binary);
    }

    public function opnameImport()
    {
        $branchId   = $this->branchId();
        $opnameDate = (string) ($this->request->getPost('opname_date') ?: date('Y-m-d'));
        $notes      = trim((string) $this->request->getPost('notes')) ?: 'Import Excel/CSV Stock Opname Borongan';
        $saveScope  = (string) ($this->request->getPost('save_scope') ?: 'diff_only');
        $file       = $this->request->getFile('opname_file');

        if (! $file || ! $file->isValid()) {
            return redirect()->back()->with('error', 'Pilih file Excel (.xlsx/.xls) atau CSV lembar opname yang valid.');
        }

        $ext = strtolower($file->getExtension() ?: $file->guessExtension());
        if (! in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
            return redirect()->back()->with('error', 'Format file harus .xlsx, .xls, atau .csv.');
        }

        try {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file->getTempName());
            $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Gagal membaca file opname: ' . $e->getMessage());
        }

        if (count($rows) < 2) {
            return redirect()->back()->with('error', 'File lembar opname kosong.');
        }

        $headers = array_map(static fn ($h) => strtolower(trim((string) $h)), $rows[0]);
        $colMap  = array_flip($headers);
        if (! isset($colMap['batch_id']) || ! isset($colMap['stok_fisik'])) {
            return redirect()->back()->with('error', 'Kolom wajib "batch_id" dan "stok_fisik" tidak ditemukan pada file.');
        }

        $itemsPayload = [];
        for ($i = 1; $i < count($rows); $i++) {
            $r = $rows[$i];
            $bid = (int) ($r[$colMap['batch_id']] ?? 0);
            if ($bid <= 0) {
                continue;
            }
            $physRaw = $r[$colMap['stok_fisik']] ?? '';
            if ($physRaw === '' || $physRaw === null) {
                continue;
            }
            $type   = isset($colMap['jenis']) ? strtolower(trim((string) ($r[$colMap['jenis']] ?? 'adjustment'))) : 'adjustment';
            $reason = isset($colMap['alasan']) ? trim((string) ($r[$colMap['alasan']] ?? '')) : '';

            $itemsPayload[] = [
                'batch_id'        => $bid,
                'physical_qty'    => max(0, (int) $physRaw),
                'adjustment_type' => $type === 'expired' ? 'expired' : 'adjustment',
                'reason'          => $reason,
                'checked'         => $saveScope === 'all',
            ];
        }

        return $this->processBulkOpname($branchId, $opnameDate, $notes, $saveScope, $itemsPayload);
    }

    // =========================================================================
    // 4. RETUR OBAT (PASIEN & SUPPLIER)
    // =========================================================================
    public function returnIndex()
    {
        $branchId = $this->branchId();
        $returns = $this->db->table('medicine_returns mr')
            ->select('mr.*, u.full_name as creator_name')
            ->join('users u', 'u.id = mr.created_by', 'left')
            ->where('mr.branch_id', $branchId)
            ->orderBy('mr.id', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($returns as &$ret) {
            $ret['items'] = $this->db->table('medicine_return_items mri')
                ->select('mri.*, m.name as medicine_name, m.unit, mb.batch_no, mb.expired_date')
                ->join('medicines m', 'm.id = mri.medicine_id')
                ->join('medicine_batches mb', 'mb.id = mri.batch_id')
                ->where('mri.medicine_return_id', $ret['id'])
                ->get()
                ->getResultArray();
        }
        unset($ret);

        $batches = $this->db->table('medicine_batches mb')
            ->select('mb.*, m.code as medicine_code, m.name as medicine_name, m.unit')
            ->join('medicines m', 'm.id = mb.medicine_id')
            ->where('mb.branch_id', $branchId)
            ->orderBy('m.name', 'ASC')
            ->orderBy('mb.expired_date', 'ASC')
            ->get()
            ->getResultArray();

        $suppliers = $this->db->table('suppliers')->where('branch_id', $branchId)->where('is_active', 1)->orderBy('name', 'ASC')->get()->getResultArray();

        return view('farmasi/retur', $this->sharedViewData([
            'pageTitle'    => 'Retur Obat Farmasi',
            'pageSubtitle' => 'Pencatatan pengembalian obat dari pasien maupun retur batch ke supplier/PBF',
            'returns'      => $returns,
            'batches'      => $batches,
            'suppliers'    => $suppliers,
        ]));
    }

    public function returnStore()
    {
        $branchId   = $this->branchId();
        $returnType = (string) $this->request->getPost('return_type');
        if (! in_array($returnType, ['patient_return', 'supplier_return'], true)) {
            return redirect()->back()->with('error', 'Jenis retur tidak valid.');
        }

        $batchId = (int) $this->request->getPost('batch_id');
        $qty     = max(1, (int) $this->request->getPost('qty'));
        $batch   = $this->db->table('medicine_batches')->where('id', $batchId)->where('branch_id', $branchId)->get()->getRowArray();
        if (! $batch) {
            return redirect()->back()->with('error', 'Batch obat tidak ditemukan.');
        }

        if ($returnType === 'supplier_return' && (int) $batch['qty_remaining'] < $qty) {
            return redirect()->back()->with('error', 'Stok batch saat ini (' . $batch['qty_remaining'] . ') tidak mencukupi untuk retur ke supplier sejumlah ' . $qty . '.');
        }

        $branch = $this->db->table('branches')->where('id', $branchId)->get()->getRowArray();
        $prefix = 'RET-' . ($branch['code'] ?? 'PUSAT') . '-' . date('Ymd') . '-';
        $last   = $this->db->table('medicine_returns')->like('return_no', $prefix, 'after')->orderBy('id', 'DESC')->get()->getRowArray();
        $seq    = 1;
        if ($last) {
            $parts = explode('-', $last['return_no']);
            $seq   = ((int) end($parts)) + 1;
        }
        $returnNo = $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);

        $now    = date('Y-m-d H:i:s');
        $userId = (int) $this->session->get('user_id');
        $delta  = $returnType === 'patient_return' ? $qty : -$qty;
        $newQty = (int) $batch['qty_remaining'] + $delta;
        $reason = trim((string) $this->request->getPost('reason')) ?: 'Retur obat';

        $this->db->transStart();
        $this->db->table('medicine_returns')->insert([
            'branch_id'     => $branchId,
            'return_no'     => $returnNo,
            'return_type'   => $returnType,
            'reference_no'  => trim((string) $this->request->getPost('reference_no')) ?: null,
            'supplier_name' => $returnType === 'supplier_return' ? (trim((string) $this->request->getPost('supplier_name')) ?: $batch['supplier']) : null,
            'return_date'   => (string) ($this->request->getPost('return_date') ?: date('Y-m-d')),
            'reason'        => $reason,
            'total_qty'     => $qty,
            'created_by'    => $userId,
            'created_at'    => $now,
        ]);
        $retId = (int) $this->db->insertID();

        $this->db->table('medicine_return_items')->insert([
            'medicine_return_id' => $retId,
            'medicine_id'        => (int) $batch['medicine_id'],
            'batch_id'           => $batchId,
            'qty'                => $qty,
            'notes'              => $reason,
            'created_at'         => $now,
        ]);

        $this->db->table('medicine_batches')->where('id', $batchId)->update([
            'qty_remaining' => $newQty,
            'updated_at'    => $now,
        ]);

        $this->db->table('medicine_stock_movements')->insert([
            'branch_id'      => $branchId,
            'medicine_id'    => (int) $batch['medicine_id'],
            'batch_id'       => $batchId,
            'movement_type'  => $returnType === 'patient_return' ? 'in' : 'adjustment',
            'qty_change'     => $delta,
            'qty_after'      => $newQty,
            'reference_type' => 'medicine_return',
            'reference_id'   => $retId,
            'notes'          => $returnNo . ' (' . $returnType . '): ' . $reason,
            'created_by'     => $userId,
            'created_at'     => $now,
        ]);
        $this->db->transComplete();

        $this->audit->log('MEDICINE_RETURN', 'medicine_returns', $retId, 'Retur obat ' . $returnNo . ' (' . $returnType . ', qty ' . $qty . ')');

        return redirect()->to('/farmasi/retur')->with('success', 'Retur obat ' . $returnNo . ' berhasil diproses.');
    }
}
