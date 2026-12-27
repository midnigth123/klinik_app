<?php

namespace App\Controllers\Keuangan;

use App\Controllers\BaseController;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReportController extends BaseController
{
    public function index()
    {
        $branchId = $this->branchId();
        $dateFrom = (string) ($this->request->getGet('date_from') ?: date('Y-m-01'));
        $dateTo   = (string) ($this->request->getGet('date_to') ?: date('Y-m-d'));
        $polyId   = (int) $this->request->getGet('polyclinic_id');

        $data = $this->gatherReportData($branchId, $dateFrom, $dateTo, $polyId);

        $polis = $this->db->table('polyclinics')
            ->where('branch_id', $branchId)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        return view('laporan/index', $this->sharedViewData(array_merge($data, [
            'pageTitle'    => 'Laporan & Analitik Klinik',
            'pageSubtitle' => 'Rekap kunjungan, 10 besar penyakit ICD-10, pendapatan kasir, farmasi, dan laboratorium',
            'dateFrom'     => $dateFrom,
            'dateTo'       => $dateTo,
            'filterPolyId' => $polyId,
            'polis'        => $polis,
        ])));
    }

    protected function gatherReportData(int $branchId, string $dateFrom, string $dateTo, int $polyId): array
    {
        // 1. Visits
        $vBuilder = $this->db->table('visits v')
            ->select('v.*, p.no_rm, p.full_name as patient_name, pol.name as poly_name, d.full_name as doctor_name')
            ->join('patients p', 'p.id = v.patient_id')
            ->join('polyclinics pol', 'pol.id = v.polyclinic_id')
            ->join('doctors d', 'd.id = v.doctor_id')
            ->where('v.branch_id', $branchId)
            ->where('v.visit_date >=', $dateFrom)
            ->where('v.visit_date <=', $dateTo)
            ->where('v.queue_status !=', 'batal');

        if ($polyId > 0) {
            $vBuilder->where('v.polyclinic_id', $polyId);
        }
        $visits = $vBuilder->orderBy('v.visit_datetime', 'DESC')->get()->getResultArray();

        $visitByPoly   = [];
        $visitByDoctor = [];
        $visitSummary  = ['total' => count($visits), 'rj_umum' => 0, 'rj_bpjs' => 0, 'igd' => 0];
        foreach ($visits as $v) {
            if ($v['visit_type'] === 'igd') {
                $visitSummary['igd']++;
            } elseif ($v['guarantor_type'] === 'bpjs') {
                $visitSummary['rj_bpjs']++;
            } else {
                $visitSummary['rj_umum']++;
            }
            $visitByPoly[$v['poly_name']] = ($visitByPoly[$v['poly_name']] ?? 0) + 1;
            $visitByDoctor[$v['doctor_name']] = ($visitByDoctor[$v['doctor_name']] ?? 0) + 1;
        }
        arsort($visitByPoly);
        arsort($visitByDoctor);

        // 2. Top 10 ICD-10 Diagnoses
        $cpptBuilder = $this->db->table('rme_cppt c')
            ->select('c.diagnoses_json')
            ->join('visits v', 'v.id = c.visit_id')
            ->where('c.branch_id', $branchId)
            ->where('v.visit_date >=', $dateFrom)
            ->where('v.visit_date <=', $dateTo)
            ->where('v.queue_status !=', 'batal');
        if ($polyId > 0) {
            $cpptBuilder->where('v.polyclinic_id', $polyId);
        }
        $cpptRows = $cpptBuilder->get()->getResultArray();
        $icdCounts = [];
        foreach ($cpptRows as $cr) {
            $diags = json_decode((string) $cr['diagnoses_json'], true) ?: [];
            foreach ($diags as $dg) {
                $code = (string) ($dg['icd10_code'] ?? $dg['code'] ?? '');
                if ($code === '') {
                    continue;
                }
                if (! isset($icdCounts[$code])) {
                    $icdCounts[$code] = ['code' => $code, 'name' => (string) ($dg['icd10_name'] ?? $dg['name'] ?? $code), 'total' => 0];
                }
                $icdCounts[$code]['total']++;
            }
        }
        usort($icdCounts, static fn ($a, $b) => $b['total'] <=> $a['total']);
        $topIcd10 = array_slice($icdCounts, 0, 10);

        // 3. Cashier & Revenue
        $invBuilder = $this->db->table('invoices inv')
            ->select('inv.*, v.visit_date, v.no_registrasi, p.full_name as patient_name, pol.name as poly_name')
            ->join('visits v', 'v.id = inv.visit_id')
            ->join('patients p', 'p.id = inv.patient_id')
            ->join('polyclinics pol', 'pol.id = v.polyclinic_id')
            ->where('inv.branch_id', $branchId)
            ->where('v.visit_date >=', $dateFrom)
            ->where('v.visit_date <=', $dateTo);
        if ($polyId > 0) {
            $invBuilder->where('v.polyclinic_id', $polyId);
        }
        $invoices = $invBuilder->orderBy('inv.id', 'DESC')->get()->getResultArray();

        $revSummary = ['bruto' => 0.0, 'discount' => 0.0, 'bpjs' => 0.0, 'paid_patient' => 0.0, 'unpaid' => 0.0];
        $revByMethod = [];
        foreach ($invoices as $inv) {
            $revSummary['bruto']    += (float) $inv['subtotal'];
            $revSummary['discount'] += (float) $inv['discount_amount'];
            $revSummary['bpjs']     += (float) $inv['bpjs_covered_total'];
            if ($inv['status'] === 'lunas') {
                $amt = (float) $inv['patient_payable_total'];
                $revSummary['paid_patient'] += $amt;
                $m = strtoupper((string) ($inv['payment_method'] ?: 'TUNAI'));
                $revByMethod[$m] = ($revByMethod[$m] ?? 0.0) + $amt;
            } elseif ($inv['status'] === 'belum_bayar') {
                $revSummary['unpaid'] += (float) $inv['patient_payable_total'];
            }
        }

        $revByCategory = $this->db->table('invoice_items ii')
            ->select('ii.item_type, SUM(ii.subtotal) as total_amount, SUM(ii.qty) as total_qty')
            ->join('invoices inv', 'inv.id = ii.invoice_id')
            ->join('visits v', 'v.id = inv.visit_id')
            ->where('inv.branch_id', $branchId)
            ->where('v.visit_date >=', $dateFrom)
            ->where('v.visit_date <=', $dateTo)
            ->whereIn('inv.status', ['lunas', 'klaim_bpjs'])
            ->groupBy('ii.item_type')
            ->get()
            ->getResultArray();

        // 4. Pharmacy Usage & Stock Asset Valuation
        $topMedicines = $this->db->table('prescription_items pi')
            ->select('pi.item_name, pi.unit, SUM(pi.qty_dispensed) as total_qty, SUM(pi.subtotal) as total_sales')
            ->join('prescriptions pr', 'pr.id = pi.prescription_id')
            ->where('pr.branch_id', $branchId)
            ->where('DATE(pr.created_at) >=', $dateFrom)
            ->where('DATE(pr.created_at) <=', $dateTo)
            ->where('pr.status !=', 'batal')
            ->groupBy('pi.item_name, pi.unit')
            ->orderBy('total_qty', 'DESC')
            ->limit(15)
            ->get()
            ->getResultArray();

        $stockAssetRow = $this->db->table('medicine_batches')
            ->select('SUM(qty_remaining) as total_units, SUM(qty_remaining * buy_price) as total_asset_value')
            ->where('branch_id', $branchId)
            ->where('qty_remaining >', 0)
            ->get()
            ->getRowArray();

        // 5. Lab Summary
        $labSummary = $this->db->table('lab_order_items loi')
            ->select('loi.test_code, loi.test_name, COUNT(*) as total_tests, SUM(CASE WHEN loi.flag IN ("tinggi","rendah","kritis") THEN 1 ELSE 0 END) as abnormal_count')
            ->join('lab_orders lo', 'lo.id = loi.lab_order_id')
            ->where('lo.branch_id', $branchId)
            ->where('DATE(lo.ordered_at) >=', $dateFrom)
            ->where('DATE(lo.ordered_at) <=', $dateTo)
            ->where('lo.status !=', 'cancelled')
            ->groupBy('loi.test_code, loi.test_name')
            ->orderBy('total_tests', 'DESC')
            ->get()
            ->getResultArray();

        // 6. Doctor Medical Fees (Jasa Medis Dokter: Konsultasi + Tindakan)
        $docFeeRows = $this->db->table('invoice_items ii')
            ->select('d.id as doctor_id, d.full_name as doctor_name, pol.name as poly_name, COUNT(DISTINCT v.id) as total_visits,
                SUM(CASE WHEN ii.item_type = "konsultasi" THEN ii.subtotal ELSE 0 END) as total_konsul,
                SUM(CASE WHEN ii.item_type = "tindakan" THEN ii.subtotal ELSE 0 END) as total_tindakan')
            ->join('invoices inv', 'inv.id = ii.invoice_id')
            ->join('visits v', 'v.id = inv.visit_id')
            ->join('doctors d', 'd.id = v.doctor_id')
            ->join('polyclinics pol', 'pol.id = v.polyclinic_id')
            ->where('inv.branch_id', $branchId)
            ->where('v.visit_date >=', $dateFrom)
            ->where('v.visit_date <=', $dateTo)
            ->whereIn('inv.status', ['lunas', 'klaim_bpjs'])
            ->whereIn('ii.item_type', ['konsultasi', 'tindakan'])
            ->groupBy('d.id, d.full_name, pol.name')
            ->orderBy('total_tindakan', 'DESC')
            ->get()
            ->getResultArray();

        return compact(
            'visits',
            'visitSummary',
            'visitByPoly',
            'visitByDoctor',
            'topIcd10',
            'invoices',
            'revSummary',
            'revByMethod',
            'revByCategory',
            'topMedicines',
            'stockAssetRow',
            'labSummary',
            'docFeeRows'
        );
    }

    public function exportExcel()
    {
        $branchId = $this->branchId();
        $dateFrom = (string) ($this->request->getGet('date_from') ?: date('Y-m-01'));
        $dateTo   = (string) ($this->request->getGet('date_to') ?: date('Y-m-d'));
        $polyId   = (int) $this->request->getGet('polyclinic_id');

        $data = $this->gatherReportData($branchId, $dateFrom, $dateTo, $polyId);

        $spreadsheet = new Spreadsheet();

        // Sheet 1: Kunjungan
        $s1 = $spreadsheet->getActiveSheet();
        $s1->setTitle('Kunjungan');
        $s1->fromArray(['No. Reg', 'Tanggal', 'No. RM', 'Pasien', 'Jenis', 'Penjamin', 'Poliklinik', 'Dokter', 'Status'], null, 'A1');
        $r = 2;
        foreach ($data['visits'] as $v) {
            $s1->fromArray([
                $v['no_registrasi'], $v['visit_datetime'], $v['no_rm'], $v['patient_name'],
                $v['visit_type'], $v['guarantor_type'], $v['poly_name'], $v['doctor_name'], $v['queue_status'],
            ], null, 'A' . $r++);
        }

        // Sheet 2: Pendapatan Kasir
        $s2 = $spreadsheet->createSheet();
        $s2->setTitle('Pendapatan');
        $s2->fromArray(['No. Invoice', 'No. Reg', 'Tanggal', 'Pasien', 'Poliklinik', 'Penjamin', 'Bruto', 'Diskon', 'Ditanggung BPJS', 'Bayar Pasien', 'Metode', 'Status'], null, 'A1');
        $r = 2;
        foreach ($data['invoices'] as $inv) {
            $s2->fromArray([
                $inv['invoice_no'], $inv['no_registrasi'], $inv['visit_date'], $inv['patient_name'],
                $inv['poly_name'], $inv['guarantor_type'], (float) $inv['subtotal'], (float) $inv['discount_amount'],
                (float) $inv['bpjs_covered_total'], (float) $inv['patient_payable_total'],
                $inv['payment_method'] ?: '-', $inv['status'],
            ], null, 'A' . $r++);
        }

        // Sheet 3: 10 Besar Penyakit
        $s3 = $spreadsheet->createSheet();
        $s3->setTitle('ICD10');
        $s3->fromArray(['Kode ICD-10', 'Diagnosa', 'Jumlah Kasus'], null, 'A1');
        $r = 2;
        foreach ($data['topIcd10'] as $ic) {
            $s3->fromArray([$ic['code'], $ic['name'], (int) $ic['total']], null, 'A' . $r++);
        }

        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        $binary = (string) ob_get_clean();

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="laporan_klinik_' . $dateFrom . '_sd_' . $dateTo . '.xlsx"')
            ->setBody($binary);
    }
}
