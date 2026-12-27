<?php

namespace App\Controllers\Pelayanan;

use App\Controllers\BaseController;

class PackageController extends BaseController
{
    private function ensureTables(): void
    {
        if (! $this->db->tableExists('treatment_packages')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `treatment_packages` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `branch_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `code` VARCHAR(40) NOT NULL,
                `name` VARCHAR(160) NOT NULL,
                `total_sessions` INT NOT NULL DEFAULT 1,
                `price` DECIMAL(15,2) NOT NULL DEFAULT 0,
                `validity_days` INT NOT NULL DEFAULT 365,
                `description` TEXT NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NULL,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }

        if (! $this->db->tableExists('patient_packages')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `patient_packages` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `branch_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `patient_id` BIGINT UNSIGNED NOT NULL,
                `package_id` BIGINT UNSIGNED NOT NULL,
                `package_name` VARCHAR(160) NOT NULL,
                `total_sessions` INT NOT NULL DEFAULT 1,
                `used_sessions` INT NOT NULL DEFAULT 0,
                `price_paid` DECIMAL(15,2) NOT NULL DEFAULT 0,
                `start_date` DATE NOT NULL,
                `expired_date` DATE NULL,
                `status` VARCHAR(20) NOT NULL DEFAULT 'aktif',
                `notes` TEXT NULL,
                `created_by` INT UNSIGNED NULL,
                `created_at` DATETIME NULL,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                KEY `idx_branch_patient_status` (`branch_id`, `patient_id`, `status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
    }

    public function index()
    {
        $this->ensureTables();
        $branchId = $this->branchId();

        $packages = $this->db->table('treatment_packages')
            ->where('branch_id', $branchId)
            ->where('is_active', 1)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        $memberships = $this->db->table('patient_packages pp')
            ->select('pp.*, p.no_rm, p.full_name as patient_name, p.phone')
            ->join('patients p', 'p.id = pp.patient_id')
            ->where('pp.branch_id', $branchId)
            ->orderBy('pp.id', 'DESC')
            ->get()
            ->getResultArray();

        return view('paket_perawatan/index', $this->sharedViewData([
            'pageTitle'    => 'Paket Perawatan & Membership Pasien',
            'pageSubtitle' => 'Kelola paket tindakan (Scaling, Kontrol Behel, Estetika) dan pantau sisa sesi pasien',
            'packages'     => $packages,
            'memberships'  => $memberships,
        ]));
    }

    public function storePackage()
    {
        $this->ensureTables();
        $branchId = $this->branchId();
        $name     = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->back()->with('error', 'Nama paket perawatan wajib diisi.');
        }

        $code = trim((string) $this->request->getPost('code')) ?: ('PKT-' . strtoupper(substr(md5($name . time()), 0, 5)));
        $now  = date('Y-m-d H:i:s');

        $this->db->table('treatment_packages')->insert([
            'branch_id'      => $branchId,
            'code'           => $code,
            'name'           => $name,
            'total_sessions' => max(1, (int) $this->request->getPost('total_sessions')),
            'price'          => max(0, (float) $this->request->getPost('price')),
            'validity_days'  => max(1, (int) ($this->request->getPost('validity_days') ?: 365)),
            'description'    => trim((string) $this->request->getPost('description')) ?: null,
            'is_active'      => 1,
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);

        return redirect()->to('/paket-perawatan#tabMasterPaket')->with('success', 'Master paket ' . $name . ' berhasil dibuat.');
    }

    public function assignToPatient()
    {
        $this->ensureTables();
        $branchId  = $this->branchId();
        $patientId = (int) $this->request->getPost('patient_id');
        $packageId = (int) $this->request->getPost('package_id');

        $patient = $this->db->table('patients')->where('id', $patientId)->get()->getRowArray();
        $package = $this->db->table('treatment_packages')->where('id', $packageId)->where('branch_id', $branchId)->get()->getRowArray();

        if (! $patient || ! $package) {
            return redirect()->back()->with('error', 'Pasien dan Paket Perawatan wajib dipilih.');
        }

        $startDate   = date('Y-m-d');
        $validity    = max(1, (int) $package['validity_days']);
        $expiredDate = date('Y-m-d', strtotime("+{$validity} days"));
        $now         = date('Y-m-d H:i:s');

        $this->db->table('patient_packages')->insert([
            'branch_id'      => $branchId,
            'patient_id'     => $patientId,
            'package_id'     => $packageId,
            'package_name'   => $package['name'],
            'total_sessions' => (int) $package['total_sessions'],
            'used_sessions'  => 0,
            'price_paid'     => (float) $package['price'],
            'start_date'     => $startDate,
            'expired_date'   => $expiredDate,
            'status'         => 'aktif',
            'notes'          => trim((string) $this->request->getPost('notes')) ?: null,
            'created_by'     => (int) $this->session->get('user_id'),
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);

        $this->audit->log('ASSIGN_PACKAGE', 'patient_packages', (int) $this->db->insertID(), 'Daftar paket ' . $package['name'] . ' untuk ' . $patient['full_name']);

        return redirect()->to('/paket-perawatan')->with('success', 'Paket ' . $package['name'] . ' berhasil didaftarkan untuk ' . $patient['full_name'] . '.');
    }

    public function useSession(int $id)
    {
        $this->ensureTables();
        $pp = $this->db->table('patient_packages')->where('id', $id)->where('branch_id', $this->branchId())->get()->getRowArray();
        if (! $pp) {
            return $this->jsonError('Data paket pasien tidak ditemukan.', 404);
        }
        if ($pp['status'] !== 'aktif' || (int) $pp['used_sessions'] >= (int) $pp['total_sessions']) {
            return $this->jsonError('Kuota sesi paket ini sudah habis atau tidak aktif.');
        }

        $used      = (int) $pp['used_sessions'] + 1;
        $newStatus = $used >= (int) $pp['total_sessions'] ? 'selesai' : 'aktif';

        $this->db->table('patient_packages')->where('id', $id)->update([
            'used_sessions' => $used,
            'status'        => $newStatus,
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        $this->audit->log('USE_PACKAGE_SESSION', 'patient_packages', $id, 'Pemakaian sesi ke-' . $used . '/' . $pp['total_sessions'] . ' paket ' . $pp['package_name']);

        return $this->jsonSuccess('Sesi ke-' . $used . ' dari ' . $pp['total_sessions'] . ' berhasil dicatat.');
    }
}
