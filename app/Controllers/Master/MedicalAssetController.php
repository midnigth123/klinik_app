<?php

namespace App\Controllers\Master;

use App\Controllers\BaseController;

class MedicalAssetController extends BaseController
{
    private function ensureTables(): void
    {
        if (! $this->db->tableExists('medical_consumables')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `medical_consumables` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `branch_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `code` VARCHAR(40) NOT NULL,
                `name` VARCHAR(160) NOT NULL,
                `category` VARCHAR(40) NOT NULL DEFAULT 'bmhp_umum',
                `unit` VARCHAR(30) NOT NULL DEFAULT 'Pcs',
                `stock_qty` INT NOT NULL DEFAULT 0,
                `min_stock` INT NOT NULL DEFAULT 5,
                `unit_cost` DECIMAL(15,2) NOT NULL DEFAULT 0,
                `notes` TEXT NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NULL,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                KEY `idx_branch_cat` (`branch_id`, `category`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }

        if (! $this->db->tableExists('medical_consumable_logs')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `medical_consumable_logs` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `branch_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `consumable_id` BIGINT UNSIGNED NOT NULL,
                `type` VARCHAR(10) NOT NULL DEFAULT 'in',
                `qty` INT NOT NULL DEFAULT 0,
                `notes` TEXT NULL,
                `user_id` INT UNSIGNED NULL,
                `user_name` VARCHAR(120) NULL,
                `created_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                KEY `idx_consumable` (`consumable_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }

        if (! $this->db->tableExists('medical_assets')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `medical_assets` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `branch_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `asset_code` VARCHAR(40) NOT NULL,
                `name` VARCHAR(160) NOT NULL,
                `polyclinic_id` INT UNSIGNED NULL,
                `brand_model` VARCHAR(120) NULL,
                `serial_no` VARCHAR(80) NULL,
                `last_service_date` DATE NULL,
                `next_calibration_date` DATE NULL,
                `status` VARCHAR(30) NOT NULL DEFAULT 'laik',
                `notes` TEXT NULL,
                `created_at` DATETIME NULL,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                KEY `idx_branch_status` (`branch_id`, `status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
    }

    public function index()
    {
        $this->ensureTables();
        $branchId = $this->branchId();

        $consumables = $this->db->table('medical_consumables')
            ->where('branch_id', $branchId)
            ->where('is_active', 1)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        $logs = $this->db->table('medical_consumable_logs l')
            ->select('l.*, c.name as item_name, c.unit')
            ->join('medical_consumables c', 'c.id = l.consumable_id')
            ->where('l.branch_id', $branchId)
            ->orderBy('l.id', 'DESC')
            ->limit(20)
            ->get()
            ->getResultArray();

        $assets = $this->db->table('medical_assets a')
            ->select('a.*, pol.name as poly_name')
            ->join('polyclinics pol', 'pol.id = a.polyclinic_id', 'left')
            ->where('a.branch_id', $branchId)
            ->orderBy('a.next_calibration_date', 'ASC')
            ->get()
            ->getResultArray();

        $polis = $this->db->table('polyclinics')
            ->where('branch_id', $branchId)
            ->where('is_active', 1)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        return view('inventaris_medis/index', $this->sharedViewData([
            'pageTitle'    => 'BMHP, Alkes & Kalibrasi Alat Medis',
            'pageSubtitle' => 'Kontrol stok bahan medis habis pakai (BMHP) serta jadwal servis & kalibrasi alat medis',
            'consumables'  => $consumables,
            'logs'         => $logs,
            'assets'       => $assets,
            'polis'        => $polis,
        ]));
    }

    public function storeConsumable()
    {
        $this->ensureTables();
        $branchId = $this->branchId();
        $name     = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->back()->with('error', 'Nama BMHP / Alkes wajib diisi.');
        }

        $code = trim((string) $this->request->getPost('code')) ?: ('BMHP-' . strtoupper(substr(md5($name . time()), 0, 5)));
        $qty  = max(0, (int) $this->request->getPost('stock_qty'));
        $now  = date('Y-m-d H:i:s');

        $this->db->table('medical_consumables')->insert([
            'branch_id'  => $branchId,
            'code'       => $code,
            'name'       => $name,
            'category'   => (string) ($this->request->getPost('category') ?: 'bmhp_umum'),
            'unit'       => trim((string) $this->request->getPost('unit')) ?: 'Pcs',
            'stock_qty'  => $qty,
            'min_stock'  => max(0, (int) $this->request->getPost('min_stock')),
            'unit_cost'  => max(0, (float) $this->request->getPost('unit_cost')),
            'notes'      => trim((string) $this->request->getPost('notes')) ?: null,
            'is_active'  => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $itemId = (int) $this->db->insertID();

        if ($qty > 0) {
            $this->db->table('medical_consumable_logs')->insert([
                'branch_id'     => $branchId,
                'consumable_id' => $itemId,
                'type'          => 'in',
                'qty'           => $qty,
                'notes'         => 'Stok awal',
                'user_id'       => (int) $this->session->get('user_id'),
                'user_name'     => (string) $this->session->get('full_name'),
                'created_at'    => $now,
            ]);
        }

        $this->audit->log('CREATE', 'medical_consumables', $itemId, 'Tambah BMHP: ' . $name);

        return redirect()->to('/inventaris-medis')->with('success', 'Item BMHP ' . $name . ' berhasil ditambahkan.');
    }

    public function adjustConsumable(int $id)
    {
        $this->ensureTables();
        $branchId = $this->branchId();
        $item     = $this->db->table('medical_consumables')->where('id', $id)->where('branch_id', $branchId)->get()->getRowArray();
        if (! $item) {
            return $this->jsonError('Item BMHP tidak ditemukan.', 404);
        }

        $type  = (string) $this->request->getPost('type');
        $qty   = max(1, (int) $this->request->getPost('qty'));
        $notes = trim((string) $this->request->getPost('notes')) ?: ($type === 'in' ? 'Stok masuk' : 'Pemakaian klinis');

        if (! in_array($type, ['in', 'out'], true)) {
            return $this->jsonError('Tipe mutasi tidak valid.');
        }

        $newStock = $type === 'in' ? ((int) $item['stock_qty'] + $qty) : ((int) $item['stock_qty'] - $qty);
        if ($newStock < 0) {
            return $this->jsonError('Stok tidak mencukupi (tersedia: ' . (int) $item['stock_qty'] . ').');
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('medical_consumables')->where('id', $id)->update([
            'stock_qty'  => $newStock,
            'updated_at' => $now,
        ]);

        $this->db->table('medical_consumable_logs')->insert([
            'branch_id'     => $branchId,
            'consumable_id' => $id,
            'type'          => $type,
            'qty'           => $qty,
            'notes'         => $notes,
            'user_id'       => (int) $this->session->get('user_id'),
            'user_name'     => (string) $this->session->get('full_name'),
            'created_at'    => $now,
        ]);

        return $this->jsonSuccess('Stok ' . $item['name'] . ' diperbarui menjadi ' . $newStock . ' ' . $item['unit'] . '.');
    }

    public function storeAsset()
    {
        $this->ensureTables();
        $branchId = $this->branchId();
        $name     = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->back()->with('error', 'Nama alat medis wajib diisi.');
        }

        $code = trim((string) $this->request->getPost('asset_code')) ?: ('ALT-' . strtoupper(substr(md5($name . time()), 0, 5)));
        $now  = date('Y-m-d H:i:s');

        $this->db->table('medical_assets')->insert([
            'branch_id'             => $branchId,
            'asset_code'            => $code,
            'name'                  => $name,
            'polyclinic_id'         => ((int) $this->request->getPost('polyclinic_id')) ?: null,
            'brand_model'           => trim((string) $this->request->getPost('brand_model')) ?: null,
            'serial_no'             => trim((string) $this->request->getPost('serial_no')) ?: null,
            'last_service_date'     => trim((string) $this->request->getPost('last_service_date')) ?: null,
            'next_calibration_date' => trim((string) $this->request->getPost('next_calibration_date')) ?: null,
            'status'                => (string) ($this->request->getPost('status') ?: 'laik'),
            'notes'                 => trim((string) $this->request->getPost('notes')) ?: null,
            'created_at'            => $now,
            'updated_at'            => $now,
        ]);

        $this->audit->log('CREATE', 'medical_assets', (int) $this->db->insertID(), 'Tambah alat medis: ' . $name);

        return redirect()->to('/inventaris-medis#tabAssets')->with('success', 'Alat medis ' . $name . ' berhasil didaftarkan.');
    }

    public function updateAssetService(int $id)
    {
        $this->ensureTables();
        $asset = $this->db->table('medical_assets')->where('id', $id)->where('branch_id', $this->branchId())->get()->getRowArray();
        if (! $asset) {
            return $this->jsonError('Alat medis tidak ditemukan.', 404);
        }

        $this->db->table('medical_assets')->where('id', $id)->update([
            'last_service_date'     => trim((string) $this->request->getPost('last_service_date')) ?: date('Y-m-d'),
            'next_calibration_date' => trim((string) $this->request->getPost('next_calibration_date')) ?: null,
            'status'                => (string) ($this->request->getPost('status') ?: 'laik'),
            'notes'                 => trim((string) $this->request->getPost('notes')) ?: $asset['notes'],
            'updated_at'            => date('Y-m-d H:i:s'),
        ]);

        return $this->jsonSuccess('Status servis & kalibrasi ' . $asset['name'] . ' diperbarui.');
    }
}
