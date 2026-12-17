<?php

namespace App\Libraries;

use Config\Database;

class BillingService
{
    protected $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function ensureInvoiceForVisit(int $visitId): array
    {
        $invoice = $this->db->table('invoices')->where('visit_id', $visitId)->get()->getRowArray();
        if ($invoice) {
            return $invoice;
        }

        $visit = $this->db->table('visits v')
            ->select('v.*, b.code as branch_code')
            ->join('branches b', 'b.id = v.branch_id')
            ->where('v.id', $visitId)
            ->get()
            ->getRowArray();

        if (! $visit) {
            throw new \RuntimeException('Kunjungan tidak ditemukan untuk pembuatan tagihan.');
        }

        $todayPrefix = 'INV-' . ($visit['branch_code'] ?? 'PUSAT') . '-' . date('Ymd') . '-';
        $last = $this->db->table('invoices')
            ->like('invoice_no', $todayPrefix, 'after')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        $seq = 1;
        if ($last) {
            $parts = explode('-', $last['invoice_no']);
            $seq = ((int) end($parts)) + 1;
        }

        $now = date('Y-m-d H:i:s');
        $invoiceData = [
            'branch_id'             => (int) $visit['branch_id'],
            'visit_id'              => $visitId,
            'patient_id'            => (int) $visit['patient_id'],
            'invoice_no'            => $todayPrefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
            'guarantor_type'        => $visit['guarantor_type'],
            'subtotal'              => 0,
            'discount_amount'       => 0,
            'bpjs_covered_total'    => 0,
            'patient_payable_total' => 0,
            'paid_amount'           => 0,
            'change_amount'         => 0,
            'status'                => 'belum_bayar',
            'created_at'            => $now,
            'updated_at'            => $now,
        ];

        $this->db->table('invoices')->insert($invoiceData);
        $invoiceData['id'] = (int) $this->db->insertID();

        return $invoiceData;
    }

    public function isInvoiceSettled(int $visitId): bool
    {
        $invoice = $this->db->table('invoices')
            ->select('status')
            ->where('visit_id', $visitId)
            ->get()
            ->getRowArray();

        return $invoice ? in_array($invoice['status'], ['lunas', 'klaim_bpjs'], true) : false;
    }

    /**
     * Sinkronisasi item tagihan berdasarkan sumber (mis. CPPT tindakan, Lab order, Farmasi resep).
     *
     * @param array<int, array{item_code?: string, item_name: string, qty: int|float, unit_price: float, bpjs_covered?: int}> $items
     */
    public function syncSourceItems(int $visitId, string $itemType, string $sourceTable, int $sourceId, array $items): array
    {
        $invoice = $this->ensureInvoiceForVisit($visitId);
        $invoiceId = (int) $invoice['id'];

        if (in_array($invoice['status'], ['lunas', 'klaim_bpjs'], true)) {
            throw new \RuntimeException('Tagihan kunjungan ini sudah berstatus ' . strtoupper($invoice['status']) . ' dan terkunci. Lakukan Void Pembayaran di Kasir terlebih dahulu jika ada perubahan item.');
        }

        $this->db->table('invoice_items')
            ->where('invoice_id', $invoiceId)
            ->where('item_type', $itemType)
            ->where('source_table', $sourceTable)
            ->where('source_id', $sourceId)
            ->delete();

        $isBpjs = ($invoice['guarantor_type'] === 'bpjs');
        $now = date('Y-m-d H:i:s');

        $rows = [];
        foreach ($items as $item) {
            $qty = max(1, (int) ($item['qty'] ?? 1));
            $unitPrice = (float) ($item['unit_price'] ?? 0);
            $subtotal = $qty * $unitPrice;
            $bpjsCovered = $isBpjs ? (int) ($item['bpjs_covered'] ?? 1) : 0;

            $rows[] = [
                'invoice_id'   => $invoiceId,
                'item_type'    => $itemType,
                'source_table' => $sourceTable,
                'source_id'    => $sourceId,
                'item_code'    => $item['item_code'] ?? null,
                'item_name'    => $item['item_name'],
                'qty'          => $qty,
                'unit_price'   => $unitPrice,
                'subtotal'     => $subtotal,
                'bpjs_covered' => $bpjsCovered,
                'created_at'   => $now,
                'updated_at'   => $now,
            ];
        }

        if ($rows !== []) {
            $this->db->table('invoice_items')->insertBatch($rows);
        }

        return $this->recalculateInvoice($invoiceId);
    }

    public function recalculateInvoice(int $invoiceId): array
    {
        $invoice = $this->db->table('invoices')->where('id', $invoiceId)->get()->getRowArray();
        if (! $invoice) {
            return [];
        }

        $items = $this->db->table('invoice_items')->where('invoice_id', $invoiceId)->get()->getResultArray();
        $subtotal = 0.0;
        $bpjsCoveredTotal = 0.0;
        $nonCoveredTotal = 0.0;

        foreach ($items as $it) {
            $line = (float) $it['subtotal'];
            $subtotal += $line;
            if ($invoice['guarantor_type'] === 'bpjs' && (int) $it['bpjs_covered'] === 1) {
                $bpjsCoveredTotal += $line;
            } else {
                $nonCoveredTotal += $line;
            }
        }

        $discount = min((float) $invoice['discount_amount'], $nonCoveredTotal);
        $patientPayable = max(0.0, $nonCoveredTotal - $discount);

        $update = [
            'subtotal'              => $subtotal,
            'bpjs_covered_total'    => $bpjsCoveredTotal,
            'patient_payable_total' => $patientPayable,
            'updated_at'            => date('Y-m-d H:i:s'),
        ];

        $this->db->table('invoices')->where('id', $invoiceId)->update($update);

        return array_merge($invoice, $update);
    }
}
