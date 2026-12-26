<?php

namespace App\Libraries;

use Config\Database;

/**
 * Single source of truth for dynamic RBAC role-to-menu permissions.
 */
class RbacRegistry
{
    private static ?array $cachedMatrix = null;

    public static function clearCache(): void
    {
        self::$cachedMatrix = null;
    }

    /**
     * Metadata for every built-in role in the clinic system.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function roles(): array
    {
        return [
            'dokter' => [
                'code'        => 'dokter',
                'label'       => 'Dokter',
                'description' => 'Tenaga medis pemeriksa RME, diagnosa ICD, e-resep & lab.',
                'icon'        => 'bi-heart-pulse-fill',
                'badge_class' => 'bg-primary-subtle text-primary border-primary-subtle',
                'is_locked'   => false,
            ],
            'perawat' => [
                'code'        => 'perawat',
                'label'       => 'Perawat / Bidan',
                'description' => 'Skrining awal, tanda vital (TTV), triase IGD & asisten poli.',
                'icon'        => 'bi-clipboard2-pulse-fill',
                'badge_class' => 'bg-info-subtle text-info-emphasis border-info-subtle',
                'is_locked'   => false,
            ],
            'pendaftaran_kasir' => [
                'code'        => 'pendaftaran_kasir',
                'label'       => 'Pendaftaran & Kasir',
                'description' => 'Front office pendaftaran pasien, antrian & pembayaran kasir.',
                'icon'        => 'bi-cash-coin',
                'badge_class' => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
                'is_locked'   => false,
            ],
            'apoteker' => [
                'code'        => 'apoteker',
                'label'       => 'Apoteker / Farmasi',
                'description' => 'Pelayanan e-resep, stok obat FEFO, PO, penerimaan & opname.',
                'icon'        => 'bi-capsule',
                'badge_class' => 'bg-success-subtle text-success border-success-subtle',
                'is_locked'   => false,
            ],
            'admin' => [
                'code'        => 'admin',
                'label'       => 'Administrator',
                'description' => 'Akses penuh seluruh modul, master data, cabang & RBAC.',
                'icon'        => 'bi-shield-check',
                'badge_class' => 'badge-teal',
                'is_locked'   => true,
            ],
        ];
    }

    /**
     * Grouped menu/feature definitions with their default role matrix.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function menuGroups(): array
    {
        return [
            [
                'key'   => 'pelayanan',
                'title' => 'Utama & Pelayanan Pasien',
                'icon'  => 'bi-hospital',
                'items' => [
                    [
                        'key'     => 'dashboard',
                        'label'   => 'Dashboard Utama',
                        'desc'    => 'Ringkasan kunjungan hari ini, antrian poli & informasi klinik.',
                        'icon'    => 'bi-grid-1x2-fill',
                        'default' => ['admin', 'pendaftaran_kasir', 'perawat', 'dokter', 'apoteker'],
                    ],
                    [
                        'key'     => 'registrasi',
                        'label'   => 'Registrasi Kunjungan & Pasien Baru',
                        'desc'    => 'Daftarkan kunjungan RJ/IGD, booking tanggal & tambah/edit data pasien.',
                        'icon'    => 'bi-person-plus-fill',
                        'default' => ['admin', 'pendaftaran_kasir', 'perawat'],
                    ],
                    [
                        'key'     => 'antrian_rj',
                        'label'   => 'Pasien & Antrian Rawat Jalan',
                        'desc'    => 'Lihat daftar antrian RJ, panggil suara antrian & cetak tiket.',
                        'icon'    => 'bi-people',
                        'default' => ['admin', 'pendaftaran_kasir', 'perawat', 'dokter'],
                    ],
                    [
                        'key'     => 'antrian_igd',
                        'label'   => 'Pasien & Triase IGD',
                        'desc'    => 'Kelola pasien IGD, triase gawat darurat & cetak tiket IGD.',
                        'icon'    => 'bi-exclamation-octagon',
                        'default' => ['admin', 'pendaftaran_kasir', 'perawat', 'dokter'],
                    ],
                    [
                        'key'     => 'rme_rj',
                        'label'   => 'RME Rawat Jalan',
                        'desc'    => 'Workspace RME RJ: Assessment, CPPT SOAP/ICD, E-Resep & surat medis.',
                        'icon'    => 'bi-clipboard2-pulse',
                        'default' => ['admin', 'perawat', 'dokter'],
                    ],
                    [
                        'key'     => 'rme_igd',
                        'label'   => 'RME IGD',
                        'desc'    => 'Workspace RME khusus pasien Instalasi Gawat Darurat.',
                        'icon'    => 'bi-heart-pulse',
                        'default' => ['admin', 'perawat', 'dokter'],
                    ],
                    [
                        'key'     => 'janji_temu',
                        'label'   => 'Janji Temu, Booking Online & WA',
                        'desc'    => 'Kelola jadwal booking pasien, pengingat WhatsApp & check-in antrian.',
                        'icon'    => 'bi-calendar2-check',
                        'default' => ['admin', 'pendaftaran_kasir', 'perawat'],
                    ],
                    [
                        'key'     => 'laboratorium',
                        'label'   => 'Order & Hasil Laboratorium',
                        'desc'    => 'Terima order lab, input hasil pemeriksaan & cetak hasil lab.',
                        'icon'    => 'bi-droplet-half',
                        'default' => ['admin', 'perawat', 'dokter'],
                    ],
                    [
                        'key'     => 'display_tv',
                        'label'   => 'Tautan Display Antrian TV',
                        'desc'    => 'Menampilkan shortcut Display Antrian TV pada sidebar.',
                        'icon'    => 'bi-tv',
                        'default' => ['admin', 'pendaftaran_kasir', 'perawat', 'dokter', 'apoteker'],
                    ],
                    [
                        'key'     => 'antrian_publik',
                        'label'   => 'Cek Antrian Online & Anjungan Kiosk',
                        'desc'    => 'Menampilkan shortcut Cek Antrian Live & Anjungan Mandiri (Kiosk) di sidebar.',
                        'icon'    => 'bi-qr-code-scan',
                        'default' => ['admin', 'pendaftaran_kasir', 'perawat', 'dokter'],
                    ],
                ],
            ],
            [
                'key'   => 'farmasi',
                'title' => 'Farmasi & Logistik Obat',
                'icon'  => 'bi-capsule',
                'items' => [
                    [
                        'key'     => 'farmasi_resep',
                        'label'   => 'Antrian E-Resep & Etiket',
                        'desc'    => 'Proses resep masuk, potong stok FEFO & cetak etiket obat.',
                        'icon'    => 'bi-prescription2',
                        'default' => ['admin', 'apoteker'],
                    ],
                    [
                        'key'     => 'farmasi_po',
                        'label'   => 'Purchase Order (PO)',
                        'desc'    => 'Buat pengadaan PO ke supplier & cetak dokumen PO.',
                        'icon'    => 'bi-cart-plus',
                        'default' => ['admin', 'apoteker'],
                    ],
                    [
                        'key'     => 'farmasi_penerimaan',
                        'label'   => 'Penerimaan Barang (FEFO)',
                        'desc'    => 'Terima faktur barang, catat batch/ED & cetak bukti penerimaan.',
                        'icon'    => 'bi-box-arrow-in-down',
                        'default' => ['admin', 'apoteker'],
                    ],
                    [
                        'key'     => 'farmasi_obat',
                        'label'   => 'Master & Stok Obat',
                        'desc'    => 'Kelola katalog obat, batch, serta import/template Excel obat.',
                        'icon'    => 'bi-box-seam',
                        'default' => ['admin', 'apoteker'],
                    ],
                    [
                        'key'     => 'farmasi_kartu_stok',
                        'label'   => 'Kartu Stok & Kadaluarsa (ED)',
                        'desc'    => 'Pantau riwayat mutasi keluar/masuk obat dan peringatan ED.',
                        'icon'    => 'bi-journal-check',
                        'default' => ['admin', 'apoteker'],
                    ],
                    [
                        'key'     => 'farmasi_opname',
                        'label'   => 'Stock Opname',
                        'desc'    => 'Opname stok fisik borongan (Mode Per-Obat & Per-Batch).',
                        'icon'    => 'bi-clipboard2-check',
                        'default' => ['admin', 'apoteker'],
                    ],
                    [
                        'key'     => 'farmasi_retur',
                        'label'   => 'Retur Obat',
                        'desc'    => 'Catat retur obat ke supplier atau penyesuaian batch rusak.',
                        'icon'    => 'bi-arrow-return-left',
                        'default' => ['admin', 'apoteker'],
                    ],
                    [
                        'key'     => 'farmasi_supplier',
                        'label'   => 'Supplier / PBF',
                        'desc'    => 'Kelola daftar distributor & pemasok obat resmi.',
                        'icon'    => 'bi-truck',
                        'default' => ['admin', 'apoteker'],
                    ],
                    [
                        'key'     => 'inventaris_medis',
                        'label'   => 'BMHP & Inventaris Alat Medis',
                        'desc'    => 'Kelola stok bahan medis habis pakai (BMHP) & jadwal kalibrasi alkes.',
                        'icon'    => 'bi-tools',
                        'default' => ['admin', 'apoteker', 'perawat'],
                    ],
                ],
            ],
            [
                'key'   => 'kasir_laporan',
                'title' => 'Kasir & Laporan Klinik',
                'icon'  => 'bi-cash-coin',
                'items' => [
                    [
                        'key'     => 'kasir',
                        'label'   => 'Pembayaran (Kasir) & Shift',
                        'desc'    => 'Proses tagihan kunjungan, cetak kwitansi, buka/tutup shift & rekap.',
                        'icon'    => 'bi-cash-coin',
                        'default' => ['admin', 'pendaftaran_kasir'],
                    ],
                    [
                        'key'     => 'laporan',
                        'label'   => 'Laporan Klinik & Export Excel',
                        'desc'    => 'Lihat laporan kunjungan, tindakan, farmasi, pendapatan & export.',
                        'icon'    => 'bi-bar-chart-line',
                        'default' => ['admin', 'pendaftaran_kasir', 'dokter', 'apoteker'],
                    ],
                    [
                        'key'     => 'keuangan_operasional',
                        'label'   => 'Keuangan Operasional, Shift & Komisi',
                        'desc'    => 'Kelola pengeluaran kas kecil, jadwal shift staf & komisi asisten.',
                        'icon'    => 'bi-wallet2',
                        'default' => ['admin', 'pendaftaran_kasir'],
                    ],
                    [
                        'key'     => 'paket_perawatan',
                        'label'   => 'Paket Perawatan & Membership',
                        'desc'    => 'Kelola paket bundling tindakan, membership pasien & pemakaian sesi.',
                        'icon'    => 'bi-award',
                        'default' => ['admin', 'pendaftaran_kasir'],
                    ],
                ],
            ],
            [
                'key'   => 'hr_sdm',
                'title' => 'HR, Absensi & Penggajian Karyawan',
                'icon'  => 'bi-fingerprint',
                'items' => [
                    [
                        'key'     => 'hr_absensi',
                        'label'   => 'Absensi Harian & Slip Gaji Saya',
                        'desc'    => 'Clock-in / clock-out harian (GPS), riwayat absensi pribadi & cetak slip gaji sendiri.',
                        'icon'    => 'bi-fingerprint',
                        'default' => ['admin', 'pendaftaran_kasir', 'perawat', 'dokter', 'apoteker'],
                    ],
                    [
                        'key'     => 'hr_payroll',
                        'label'   => 'Kelola HR, Rekap Absensi & Penggajian',
                        'desc'    => 'Input/koreksi absensi semua staf, atur komponen gaji, generate payroll & bayar gaji.',
                        'icon'    => 'bi-person-check',
                        'default' => ['admin'],
                    ],
                ],
            ],
            [
                'key'   => 'master_sistem',
                'title' => 'Master Data & Sistem RBAC',
                'icon'  => 'bi-gear',
                'items' => [
                    [
                        'key'     => 'master_pasien',
                        'label'   => 'Data Pasien & Kartu Pasien',
                        'desc'    => 'Lihat direktori pasien terdaftar & cetak kartu berobat pasien.',
                        'icon'    => 'bi-person-vcard',
                        'default' => ['admin', 'pendaftaran_kasir', 'perawat', 'dokter', 'apoteker'],
                    ],
                    [
                        'key'     => 'master_klinik',
                        'label'   => 'Master Klinik (Poli, Dokter, Tarif, Lab, ICD)',
                        'desc'    => 'Kelola poliklinik, jadwal dokter, tindakan, lab & import ICD-10/9.',
                        'icon'    => 'bi-building-gear',
                        'default' => ['admin'],
                    ],
                    [
                        'key'     => 'sistem_cabang',
                        'label'   => 'Cabang, Pengaturan & Backup SQL',
                        'desc'    => 'Kelola cabang klinik, toggle IGD, pengaturan umum & backup SQL.',
                        'icon'    => 'bi-diagram-3',
                        'default' => ['admin'],
                    ],
                    [
                        'key'     => 'bridging',
                        'label'   => 'Bridging SATUSEHAT & BPJS PCare',
                        'desc'    => 'Konfigurasi kredensial SATUSEHAT/BPJS, cek peserta & kirim data klaim.',
                        'icon'    => 'bi-cloud-check',
                        'default' => ['admin'],
                    ],
                    [
                        'key'     => 'sistem_users',
                        'label'   => 'Manajemen User',
                        'desc'    => 'Tambah, edit & nonaktifkan akun pengguna klinik.',
                        'icon'    => 'bi-people-fill',
                        'default' => ['admin'],
                    ],
                    [
                        'key'     => 'sistem_rbac',
                        'label'   => 'Role Akses (Pengaturan Matriks Menu)',
                        'desc'    => 'Atur menu & modul apa saja yang dapat diakses masing-masing role.',
                        'icon'    => 'bi-key',
                        'default' => ['admin'],
                    ],
                    [
                        'key'     => 'audit_logs',
                        'label'   => 'Audit Log Sistem',
                        'desc'    => 'Pantau log aktivitas pengguna, perubahan data & keamanan sistem.',
                        'icon'    => 'bi-journal-text',
                        'default' => ['admin'],
                    ],
                ],
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function allMenuKeys(): array
    {
        $keys = [];
        foreach (self::menuGroups() as $group) {
            foreach ($group['items'] as $item) {
                $keys[] = $item['key'];
            }
        }
        return $keys;
    }

    /**
     * @return array<string, array<string, bool>>
     */
    public static function defaultMatrix(): array
    {
        $matrix = [];
        $roles  = array_keys(self::roles());
        foreach ($roles as $r) {
            $matrix[$r] = [];
        }

        foreach (self::menuGroups() as $group) {
            foreach ($group['items'] as $item) {
                $key      = $item['key'];
                $defaults = $item['default'];
                foreach ($roles as $r) {
                    $matrix[$r][$key] = ($r === 'admin') || in_array($r, $defaults, true);
                }
            }
        }

        return $matrix;
    }

    /**
     * @return array<string, array<string, bool>>
     */
    public static function getMatrix(): array
    {
        if (self::$cachedMatrix !== null) {
            return self::$cachedMatrix;
        }

        $matrix = self::defaultMatrix();

        try {
            $db = Database::connect();
            if ($db->tableExists('role_permissions')) {
                $rows = $db->table('role_permissions')->get()->getResultArray();
                foreach ($rows as $row) {
                    $r = (string) ($row['role_code'] ?? '');
                    $k = (string) ($row['menu_key'] ?? '');
                    if ($r === 'admin') {
                        continue;
                    }
                    if (isset($matrix[$r]) && array_key_exists($k, $matrix[$r])) {
                        $matrix[$r][$k] = ((int) $row['can_access']) === 1;
                    }
                }
            }
        } catch (\Throwable $e) {
            // Fall back to default matrix if DB isn't migrated yet
        }

        self::$cachedMatrix = $matrix;
        return $matrix;
    }

    public static function hasPermission(?string $roleCode, string $menuKey): bool
    {
        if ($roleCode === null || $roleCode === '') {
            return false;
        }
        if ($roleCode === 'admin') {
            return true;
        }
        $matrix = self::getMatrix();
        return (bool) ($matrix[$roleCode][$menuKey] ?? false);
    }

    /**
     * @param list<string> $menuKeys
     */
    public static function hasAnyPermission(?string $roleCode, array $menuKeys): bool
    {
        if ($roleCode === null || $roleCode === '') {
            return false;
        }
        if ($roleCode === 'admin') {
            return true;
        }
        foreach ($menuKeys as $key) {
            if (self::hasPermission($roleCode, $key)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Persist permission flags for one role.
     *
     * @param list<string> $enabledMenuKeys
     */
    public static function saveRolePermissions(string $roleCode, array $enabledMenuKeys): void
    {
        if ($roleCode === 'admin' || ! isset(self::roles()[$roleCode])) {
            return;
        }

        $db      = Database::connect();
        $now     = date('Y-m-d H:i:s');
        $allKeys = self::allMenuKeys();
        $enabled = array_flip(array_values(array_intersect($allKeys, $enabledMenuKeys)));

        $db->transStart();
        foreach ($allKeys as $menuKey) {
            $flag = isset($enabled[$menuKey]) ? 1 : 0;
            $existing = $db->table('role_permissions')
                ->where('role_code', $roleCode)
                ->where('menu_key', $menuKey)
                ->get()
                ->getRowArray();

            if ($existing) {
                $db->table('role_permissions')
                    ->where('id', $existing['id'])
                    ->update(['can_access' => $flag, 'updated_at' => $now]);
            } else {
                $db->table('role_permissions')->insert([
                    'role_code'  => $roleCode,
                    'menu_key'   => $menuKey,
                    'can_access' => $flag,
                    'updated_at' => $now,
                ]);
            }
        }
        $db->transComplete();
        self::clearCache();
    }

    public static function resetRoleToDefault(string $roleCode): void
    {
        $defaults = self::defaultMatrix()[$roleCode] ?? [];
        $enabled  = array_keys(array_filter($defaults));
        self::saveRolePermissions($roleCode, $enabled);
    }

    public static function resetAllDefaults(): void
    {
        $defaults = self::defaultMatrix();
        foreach (array_keys(self::roles()) as $roleCode) {
            if ($roleCode === 'admin') {
                continue;
            }
            $enabled = array_keys(array_filter($defaults[$roleCode] ?? []));
            self::saveRolePermissions($roleCode, $enabled);
        }
    }
}
