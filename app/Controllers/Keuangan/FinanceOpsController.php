<?php

namespace App\Controllers\Keuangan;

use App\Controllers\BaseController;

class FinanceOpsController extends BaseController
{
    private function ensureTables(): void
    {
        if (! $this->db->tableExists('clinic_expenses')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `clinic_expenses` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `branch_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `expense_date` DATE NOT NULL,
                `category` VARCHAR(50) NOT NULL DEFAULT 'operasional',
                `description` VARCHAR(255) NOT NULL,
                `amount` DECIMAL(15,2) NOT NULL DEFAULT 0,
                `created_by` INT UNSIGNED NULL,
                `created_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                KEY `idx_branch_date` (`branch_id`, `expense_date`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }

        if (! $this->db->tableExists('staff_shifts')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `staff_shifts` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `branch_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `staff_name` VARCHAR(120) NOT NULL,
                `role_label` VARCHAR(60) NOT NULL DEFAULT 'Perawat / Asisten',
                `shift_date` DATE NOT NULL,
                `shift_name` VARCHAR(40) NOT NULL DEFAULT 'Pagi (08:00 - 15:00)',
                `notes` VARCHAR(255) NULL,
                `created_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                KEY `idx_branch_shift` (`branch_id`, `shift_date`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }

        if (! $this->db->tableExists('assistant_commissions')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `assistant_commissions` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `branch_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `comm_date` DATE NOT NULL,
                `staff_name` VARCHAR(120) NOT NULL,
                `action_name` VARCHAR(180) NOT NULL,
                `amount` DECIMAL(15,2) NOT NULL DEFAULT 0,
                `notes` VARCHAR(255) NULL,
                `created_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                KEY `idx_branch_comm` (`branch_id`, `comm_date`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
    }

    public function index()
    {
        $this->ensureTables();
        $branchId = $this->branchId();
        $dateFrom = (string) ($this->request->getGet('date_from') ?: date('Y-m-01'));
        $dateTo   = (string) ($this->request->getGet('date_to') ?: date('Y-m-d'));

        // Income from paid invoices
        $revRow = $this->db->table('invoices')
            ->selectSum('paid_amount', 'total_income')
            ->where('branch_id', $branchId)
            ->where('status', 'lunas')
            ->where('DATE(paid_at) >=', $dateFrom)
            ->where('DATE(paid_at) <=', $dateTo)
            ->get()
            ->getRowArray();
        $totalIncome = (float) ($revRow['total_income'] ?? 0);

        $expenses = $this->db->table('clinic_expenses')
            ->where('branch_id', $branchId)
            ->where('expense_date >=', $dateFrom)
            ->where('expense_date <=', $dateTo)
            ->orderBy('expense_date', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();
        $totalExpenses = array_sum(array_map(static fn ($e) => (float) $e['amount'], $expenses));

        $commissions = $this->db->table('assistant_commissions')
            ->where('branch_id', $branchId)
            ->where('comm_date >=', $dateFrom)
            ->where('comm_date <=', $dateTo)
            ->orderBy('comm_date', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();
        $totalCommissions = array_sum(array_map(static fn ($c) => (float) $c['amount'], $commissions));

        $shifts = $this->db->table('staff_shifts')
            ->where('branch_id', $branchId)
            ->where('shift_date >=', $dateFrom)
            ->where('shift_date <=', $dateTo)
            ->orderBy('shift_date', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $netProfit = $totalIncome - ($totalExpenses + $totalCommissions);

        return view('keuangan_ops/index', $this->sharedViewData([
            'pageTitle'        => 'Keuangan Operasional, Shift & Komisi',
            'pageSubtitle'     => 'Catat pengeluaran kas kecil, hitung laba rugi bersih, jadwal shift staf, dan komisi asisten',
            'dateFrom'         => $dateFrom,
            'dateTo'           => $dateTo,
            'totalIncome'      => $totalIncome,
            'totalExpenses'    => $totalExpenses,
            'totalCommissions' => $totalCommissions,
            'netProfit'        => $netProfit,
            'expenses'         => $expenses,
            'commissions'      => $commissions,
            'shifts'           => $shifts,
        ]));
    }

    public function storeExpense()
    {
        $this->ensureTables();
        $desc   = trim((string) $this->request->getPost('description'));
        $amount = max(0, (float) $this->request->getPost('amount'));
        if ($desc === '' || $amount <= 0) {
            return redirect()->back()->with('error', 'Keterangan dan nominal pengeluaran wajib diisi.');
        }

        $this->db->table('clinic_expenses')->insert([
            'branch_id'    => $this->branchId(),
            'expense_date' => trim((string) $this->request->getPost('expense_date')) ?: date('Y-m-d'),
            'category'     => (string) ($this->request->getPost('category') ?: 'operasional'),
            'description'  => $desc,
            'amount'       => $amount,
            'created_by'   => (int) $this->session->get('user_id'),
            'created_at'   => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('/keuangan-operasional')->with('success', 'Pengeluaran berhasil dicatat.');
    }

    public function deleteExpense(int $id)
    {
        $this->ensureTables();
        $this->db->table('clinic_expenses')->where('id', $id)->where('branch_id', $this->branchId())->delete();

        return redirect()->to('/keuangan-operasional')->with('success', 'Data pengeluaran dihapus.');
    }

    public function storeShift()
    {
        $this->ensureTables();
        $name = trim((string) $this->request->getPost('staff_name'));
        if ($name === '') {
            return redirect()->back()->with('error', 'Nama staf wajib diisi.');
        }

        $this->db->table('staff_shifts')->insert([
            'branch_id'  => $this->branchId(),
            'staff_name' => $name,
            'role_label' => trim((string) $this->request->getPost('role_label')) ?: 'Perawat / Asisten',
            'shift_date' => trim((string) $this->request->getPost('shift_date')) ?: date('Y-m-d'),
            'shift_name' => trim((string) $this->request->getPost('shift_name')) ?: 'Pagi (08:00 - 15:00)',
            'notes'      => trim((string) $this->request->getPost('notes')) ?: null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('/keuangan-operasional#tabShift')->with('success', 'Jadwal shift staf ditambahkan.');
    }

    public function storeCommission()
    {
        $this->ensureTables();
        $staff  = trim((string) $this->request->getPost('staff_name'));
        $action = trim((string) $this->request->getPost('action_name'));
        $amount = max(0, (float) $this->request->getPost('amount'));
        if ($staff === '' || $action === '' || $amount <= 0) {
            return redirect()->back()->with('error', 'Nama asisten, tindakan, dan nominal komisi wajib diisi.');
        }

        $this->db->table('assistant_commissions')->insert([
            'branch_id'   => $this->branchId(),
            'comm_date'   => trim((string) $this->request->getPost('comm_date')) ?: date('Y-m-d'),
            'staff_name'  => $staff,
            'action_name' => $action,
            'amount'      => $amount,
            'notes'       => trim((string) $this->request->getPost('notes')) ?: null,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('/keuangan-operasional#tabKomisi')->with('success', 'Komisi asisten berhasil dicatat.');
    }
}
