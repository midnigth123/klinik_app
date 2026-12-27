<?php

namespace App\Controllers\Farmasi;

use App\Controllers\BaseController;

use App\Libraries\BillingService;

class PharmacyController extends BaseController
{
    public function index()
    {
        $branchId = $this->branchId();
        $statusFilter = (string) $this->request->getGet('status');

        $builder = $this->db->table('prescriptions pr')
            ->select('pr.*, p.no_rm, p.full_name as patient_name, p.has_allergy, p.allergy_notes, v.no_registrasi, v.guarantor_type, v.queue_number, d.full_name as doctor_name')
            ->join('patients p', 'p.id = pr.patient_id')
            ->join('visits v', 'v.id = pr.visit_id')
            ->join('doctors d', 'd.id = pr.doctor_id')
            ->where('pr.branch_id', $branchId);

        $prescriptions = $builder
            ->orderBy("FIELD(pr.status, 'menunggu_verifikasi', 'disiapkan', 'siap_serah', 'diserahkan', 'batal')", '', false)
            ->orderBy('pr.id', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($prescriptions as &$rx) {
            $items = $this->db->table('prescription_items')->where('prescription_id', $rx['id'])->get()->getResultArray();
            foreach ($items as &$it) {
                if (! $it['is_racikan'] && $it['medicine_id']) {
                    $stockRow = $this->db->table('medicine_batches')
                        ->selectSum('qty_remaining', 'avail')
                        ->where('medicine_id', $it['medicine_id'])
                        ->where('branch_id', $branchId)
                        ->where('expired_date >=', date('Y-m-d'))
                        ->get()
                        ->getRowArray();
                    $it['available_stock'] = (int) ($stockRow['avail'] ?? 0);
                } else {
                    $it['available_stock'] = null;
                }
            }
            unset($it);
            $rx['items'] = $items;
        }
        unset($rx);

        return view('farmasi/index', $this->sharedViewData([
            'pageTitle'     => 'Farmasi & Antrian E-Resep',
            'pageSubtitle'  => 'Verifikasi resep, penyesuaian jumlah, pemotongan stok FEFO, & cetak etiket obat',
            'prescriptions' => $prescriptions,
            'statusFilter'  => $statusFilter,
        ]));
    }

    public function updateItemsAndStatus(int $id)
    {
        $branchId = $this->branchId();
        $rx = $this->db->table('prescriptions')->where('id', $id)->where('branch_id', $branchId)->get()->getRowArray();
        if (! $rx) {
            return redirect()->back()->with('error', 'Resep tidak ditemukan.');
        }

        if (in_array($rx['status'], ['diserahkan', 'batal'], true)) {
            return redirect()->back()->with('error', 'Resep yang sudah diserahkan atau dibatalkan tidak dapat diubah.');
        }

        $targetStatus = (string) $this->request->getPost('status');
        $itemIds      = (array) $this->request->getPost('item_id');
        $qtys         = (array) $this->request->getPost('qty_dispensed');
        $signas       = (array) $this->request->getPost('signa');
        $now          = date('Y-m-d H:i:s');
        $userId       = (int) $this->session->get('user_id');

        $billing = new BillingService();
        $isInvoiceSettled = $billing->isInvoiceSettled((int) $rx['visit_id']);
        if ($isInvoiceSettled && $targetStatus === 'batal') {
            return redirect()->back()->with('error', 'Tagihan kunjungan sudah LUNAS / KLAIM BPJS. Lakukan Void di Kasir terlebih dahulu sebelum membatalkan resep.');
        }

        $this->db->transStart();

        // Update adjusted qty & signa (block qty change if invoice is already settled)
        foreach ($itemIds as $idx => $iid) {
            $item = $this->db->table('prescription_items')->where('id', (int) $iid)->where('prescription_id', $id)->get()->getRowArray();
            if (! $item) {
                continue;
            }
            $newQty   = max(1, (int) ($qtys[$idx] ?? $item['qty_dispensed']));
            if ($isInvoiceSettled && $newQty !== (int) $item['qty_dispensed']) {
                $this->db->transRollback();
                return redirect()->back()->with('error', 'Tagihan kunjungan sudah LUNAS. Jumlah obat tidak boleh diubah sebelum Void di Kasir.');
            }
            $newSigna = trim((string) ($signas[$idx] ?? $item['signa'])) ?: $item['signa'];
            $subtotal = $item['is_racikan'] ? (float) $item['subtotal'] : ((float) $item['unit_price'] * $newQty);

            $this->db->table('prescription_items')->where('id', $item['id'])->update([
                'qty_dispensed' => $newQty,
                'signa'         => $newSigna,
                'subtotal'      => $subtotal,
                'updated_at'    => $now,
            ]);
        }

        $updateRx = ['status' => $targetStatus, 'updated_at' => $now];
        if ($targetStatus === 'disiapkan' && ! $rx['verified_at']) {
            $updateRx['verified_by'] = $userId;
            $updateRx['verified_at'] = $now;
        }

        // If dispensing ("diserahkan"), deduct stock strictly via FEFO
        if ($targetStatus === 'diserahkan') {
            $items = $this->db->table('prescription_items')->where('prescription_id', $id)->get()->getResultArray();
            try {
                foreach ($items as $item) {
                    $allocations = [];
                    if ((int) $item['is_racikan'] === 0 && $item['medicine_id']) {
                        $allocations = $this->deductFefo(
                            (int) $rx['branch_id'],
                            (int) $item['medicine_id'],
                            (int) $item['qty_dispensed'],
                            $id,
                            $rx['prescription_no'],
                            $userId,
                            $now
                        );
                    } elseif ((int) $item['is_racikan'] === 1 && ! empty($item['racikan_details_json'])) {
                        $comps = json_decode($item['racikan_details_json'], true) ?: [];
                        foreach ($comps as $comp) {
                            $cMedId = (int) ($comp['medicine_id'] ?? 0);
                            $cQty   = (int) ($comp['qty'] ?? 0);
                            if ($cMedId > 0 && $cQty > 0) {
                                $compAlloc = $this->deductFefo(
                                    (int) $rx['branch_id'],
                                    $cMedId,
                                    $cQty,
                                    $id,
                                    $rx['prescription_no'] . ' (Racikan)',
                                    $userId,
                                    $now
                                );
                                $allocations = array_merge($allocations, $compAlloc);
                            }
                        }
                    }

                    $this->db->table('prescription_items')->where('id', $item['id'])->update([
                        'batch_allocations_json' => json_encode($allocations, JSON_UNESCAPED_UNICODE),
                        'updated_at'             => $now,
                    ]);
                }
            } catch (\RuntimeException $e) {
                $this->db->transRollback();
                return redirect()->back()->with('error', $e->getMessage());
            }

            $updateRx['dispensed_by'] = $userId;
            $updateRx['dispensed_at'] = $now;
            if (! $rx['verified_at']) {
                $updateRx['verified_by'] = $userId;
                $updateRx['verified_at'] = $now;
            }
        }

        $this->db->table('prescriptions')->where('id', $id)->update($updateRx);

        // Sync pharmacy items to Cashier Invoice when siap_serah or diserahkan (skip overwrite if already settled)
        if (! $isInvoiceSettled) {
            if (in_array($targetStatus, ['siap_serah', 'diserahkan'], true)) {
                $latestItems = $this->db->table('prescription_items')->where('prescription_id', $id)->get()->getResultArray();
                $billItems   = [];
                foreach ($latestItems as $li) {
                    $billItems[] = [
                        'item_code'    => 'RX-' . $id,
                        'item_name'    => 'Obat: ' . $li['item_name'],
                        'qty'          => (int) $li['qty_dispensed'],
                        'unit_price'   => (float) $li['unit_price'],
                        'bpjs_covered' => (int) $li['bpjs_covered'],
                    ];
                }
                $billing->syncSourceItems((int) $rx['visit_id'], 'farmasi', 'prescriptions', $id, $billItems);
            } elseif ($targetStatus === 'batal') {
                $billing->syncSourceItems((int) $rx['visit_id'], 'farmasi', 'prescriptions', $id, []);
            }
        }

        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            return redirect()->back()->with('error', 'Gagal memproses resep karena gangguan transaksi database. Silakan coba lagi.');
        }

        $this->audit->log(
            $targetStatus === 'diserahkan' ? 'DISPENSE_FEFO' : 'UPDATE',
            'prescriptions',
            $id,
            'Status resep ' . $rx['prescription_no'] . ' diubah menjadi ' . $targetStatus,
            ['status' => $rx['status']],
            ['status' => $targetStatus]
        );

        return redirect()->to('/farmasi')->with('success', 'Resep ' . $rx['prescription_no'] . ' diperbarui menjadi ' . strtoupper(str_replace('_', ' ', $targetStatus)) . '.');
    }

    /**
     * Pemotongan stok otomatis berbasis FEFO (First Expired First Out).
     */
    protected function deductFefo(
        int $branchId,
        int $medicineId,
        int $qtyNeeded,
        int $rxId,
        string $rxNo,
        int $userId,
        string $now
    ): array {
        $med = $this->db->table('medicines')->where('id', $medicineId)->get()->getRowArray();
        $medName = $med ? $med['name'] : 'Obat #' . $medicineId;

        $batches = $this->db->query(
            'SELECT * FROM `medicine_batches` WHERE `branch_id` = ? AND `medicine_id` = ? AND `qty_remaining` > 0 AND `expired_date` >= ? ORDER BY `expired_date` ASC, `id` ASC FOR UPDATE',
            [$branchId, $medicineId, date('Y-m-d')]
        )->getResultArray();

        $totalAvailable = array_sum(array_column($batches, 'qty_remaining'));
        if ($totalAvailable < $qtyNeeded) {
            throw new \RuntimeException('Stok FEFO tidak mencukupi untuk ' . $medName . ' (Butuh: ' . $qtyNeeded . ', Tersedia: ' . $totalAvailable . ').');
        }

        $remaining   = $qtyNeeded;
        $allocations = [];

        foreach ($batches as $batch) {
            if ($remaining <= 0) {
                break;
            }
            $take = min($remaining, (int) $batch['qty_remaining']);
            $newQty = (int) $batch['qty_remaining'] - $take;

            $this->db->table('medicine_batches')->where('id', $batch['id'])->update([
                'qty_remaining' => $newQty,
                'updated_at'    => $now,
            ]);

            $this->db->table('medicine_stock_movements')->insert([
                'branch_id'      => $branchId,
                'medicine_id'    => $medicineId,
                'batch_id'       => (int) $batch['id'],
                'movement_type'  => 'out_dispense',
                'qty_change'     => -$take,
                'qty_after'      => $newQty,
                'reference_type' => 'prescription',
                'reference_id'   => $rxId,
                'notes'          => 'Penyerahan FEFO resep ' . $rxNo,
                'created_by'     => $userId,
                'created_at'     => $now,
            ]);

            $allocations[] = [
                'medicine_id'  => $medicineId,
                'medicine'     => $medName,
                'batch_id'     => (int) $batch['id'],
                'batch_no'     => $batch['batch_no'],
                'expired_date' => $batch['expired_date'],
                'qty_taken'    => $take,
            ];

            $remaining -= $take;
        }

        return $allocations;
    }

    public function printLabel(int $id)
    {
        $rx = $this->db->table('prescriptions pr')
            ->select('pr.*, p.no_rm, p.full_name as patient_name, p.birth_date, v.no_registrasi, d.full_name as doctor_name')
            ->join('patients p', 'p.id = pr.patient_id')
            ->join('visits v', 'v.id = pr.visit_id')
            ->join('doctors d', 'd.id = pr.doctor_id')
            ->where('pr.id', $id)
            ->where('pr.branch_id', $this->branchId())
            ->get()
            ->getRowArray();

        if (! $rx) {
            return redirect()->to('/farmasi')->with('error', 'Resep tidak ditemukan.');
        }

        $items = $this->db->table('prescription_items')->where('prescription_id', $id)->get()->getResultArray();
        $this->audit->log('PRINT_LABEL', 'prescriptions', $id, 'Mencetak etiket obat untuk ' . $rx['prescription_no']);

        return view('farmasi/etiket', [
            'clinicSetting' => $this->setting(),
            'rx'            => $rx,
            'items'         => $items,
        ]);
    }
}
