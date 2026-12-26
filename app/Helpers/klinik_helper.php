<?php

use Config\Database;

if (! function_exists('format_rupiah')) {
    function format_rupiah(float|int|string|null $amount, bool $withPrefix = true): string
    {
        $val = (float) ($amount ?? 0);
        $formatted = number_format($val, 0, ',', '.');
        return $withPrefix ? 'Rp ' . $formatted : $formatted;
    }
}

if (! function_exists('hitung_umur')) {
    function hitung_umur(?string $birthDate): string
    {
        if (empty($birthDate)) {
            return '-';
        }
        try {
            $dob = new DateTime($birthDate);
            $now = new DateTime();
            $diff = $now->diff($dob);
            if ($diff->y >= 1) {
                return $diff->y . ' thn ' . $diff->m . ' bln';
            }
            if ($diff->m >= 1) {
                return $diff->m . ' bln ' . $diff->d . ' hr';
            }
            return $diff->d . ' hr';
        } catch (\Throwable $e) {
            return '-';
        }
    }
}

if (! function_exists('format_tgl_indo')) {
    function format_tgl_indo(?string $datetime, bool $withTime = false): string
    {
        if (empty($datetime)) {
            return '-';
        }
        $bulan = [
            1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
            'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
        ];
        $ts = strtotime($datetime);
        if (! $ts) {
            return $datetime;
        }
        $tgl = date('d', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
        return $withTime ? $tgl . ' ' . date('H:i', $ts) : $tgl;
    }
}

if (! function_exists('role_label')) {
    function role_label(?string $role): string
    {
        return match ($role) {
            'admin'             => 'Administrator',
            'pendaftaran_kasir' => 'Pendaftaran & Kasir',
            'perawat'           => 'Perawat / Bidan',
            'dokter'            => 'Dokter',
            'apoteker'          => 'Apoteker / Farmasi',
            default             => ucfirst((string) $role),
        };
    }
}

if (! function_exists('can_access')) {
    function can_access(array $roles): bool
    {
        $role = session()->get('role');
        if ($role === 'admin') {
            return true;
        }
        return in_array($role, $roles, true);
    }
}

if (! function_exists('can_menu')) {
    function can_menu(string $menuKey): bool
    {
        return \App\Libraries\RbacRegistry::hasPermission((string) session()->get('role'), $menuKey);
    }
}

if (! function_exists('can_any_menu')) {
    function can_any_menu(array $menuKeys): bool
    {
        return \App\Libraries\RbacRegistry::hasAnyPermission((string) session()->get('role'), $menuKeys);
    }
}

if (! function_exists('active_branch_id')) {
    function active_branch_id(): int
    {
        static $cachedBranchId = null;
        $session = session();
        $branchId = $session->get('active_branch_id') ?? $session->get('branch_id');
        if ($branchId) {
            return (int) $branchId;
        }
        if ($cachedBranchId !== null) {
            return $cachedBranchId;
        }
        $db = Database::connect();
        $main = $db->table('branches')->orderBy('is_main', 'DESC')->orderBy('id', 'ASC')->get()->getRowArray();
        $cachedBranchId = $main ? (int) $main['id'] : 1;

        return $cachedBranchId;
    }
}

if (! function_exists('clinic_setting')) {
    function clinic_setting(?int $branchId = null): array
    {
        static $cachedSettings = [];
        $bid = $branchId ?? active_branch_id();
        $cacheKey = (string) session()->get('tenant_db') . ':' . $bid;
        if (isset($cachedSettings[$cacheKey])) {
            return $cachedSettings[$cacheKey];
        }

        $db = Database::connect();
        $setting = $db->table('clinic_settings')->where('branch_id', $bid)->get()->getRowArray();
        if (! $setting) {
            $setting = $db->table('clinic_settings')->orderBy('id', 'ASC')->get()->getRowArray();
        }
        $cachedSettings[$cacheKey] = $setting ?? [
            'clinic_name'         => (string) (session()->get('tenant_name') ?: 'SIMKlinik Pro'),
            'clinic_tagline'      => 'Sistem RME Klinik Terpadu',
            'clinic_address'      => '-',
            'clinic_phone'        => '-',
            'is_igd_enabled'      => 1,
            'rm_prefix'           => 'RM',
            'rm_digits'           => 6,
            'queue_voice_enabled' => 1,
            'bpjs_bridging_mode'  => 'manual',
            'satusehat_enabled'   => 1,
        ];

        return $cachedSettings[$cacheKey];
    }
}

if (! function_exists('queue_status_badge')) {
    function queue_status_badge(string $status): string
    {
        return match ($status) {
            'menunggu'  => '<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Menunggu</span>',
            'dipanggil' => '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Dipanggil</span>',
            'diperiksa' => '<span class="badge bg-primary-subtle text-primary border border-primary-subtle">Diperiksa</span>',
            'selesai'   => '<span class="badge bg-success-subtle text-success border border-success-subtle">Selesai</span>',
            'batal'     => '<span class="badge bg-danger-subtle text-danger border border-danger-subtle">Batal</span>',
            default     => '<span class="badge bg-light text-dark">' . esc($status) . '</span>',
        };
    }
}

if (! function_exists('payment_status_badge')) {
    function payment_status_badge(string $status): string
    {
        return match ($status) {
            'belum_bayar' => '<span class="badge badge-rose">Belum Bayar</span>',
            'cicilan'     => '<span class="badge badge-amber">Cicilan</span>',
            'lunas'       => '<span class="badge badge-emerald">Lunas</span>',
            'klaim_bpjs'  => '<span class="badge badge-teal">Klaim BPJS</span>',
            'batal'       => '<span class="badge bg-secondary">Batal</span>',
            default       => '<span class="badge bg-light text-dark">' . esc($status) . '</span>',
        };
    }
}

if (! function_exists('triage_badge')) {
    function triage_badge(?string $level): string
    {
        return match ($level) {
            'merah'  => '<span class="badge bg-danger">Triase Merah (Gawat Darurat)</span>',
            'kuning' => '<span class="badge bg-warning text-dark">Triase Kuning (Urgent)</span>',
            'hijau'  => '<span class="badge bg-success">Triase Hijau (Non-Urgent)</span>',
            'hitam'  => '<span class="badge bg-dark">Triase Hitam</span>',
            default  => '<span class="badge bg-light text-muted">-</span>',
        };
    }
}
