<?php

namespace App\Commands;

use App\Libraries\TenantService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class SyncTenants extends BaseCommand
{
    protected $group       = 'SaaS';
    protected $name        = 'tenants:sync';
    protected $description = 'Sinkronisasi skema & user dev ke seluruh database tenant aktif tanpa batas timeout HTTP.';

    public function run(array $params)
    {
        CLI::write('Memulai sinkronisasi seluruh tenant aktif...', 'cyan');
        $results = TenantService::syncAllTenants();
        if ($results === []) {
            CLI::write('Tidak ada tenant aktif.', 'yellow');
            return;
        }

        $ok   = 0;
        $fail = 0;
        foreach ($results as $r) {
            if ($r['ok']) {
                $ok++;
                CLI::write("[OK] {$r['code']} ({$r['db']}): {$r['message']}", 'green');
            } else {
                $fail++;
                CLI::error("[FAIL] {$r['code']} ({$r['db']}): {$r['message']}");
            }
        }

        CLI::write("Selesai: {$ok} berhasil, {$fail} gagal.", $fail === 0 ? 'green' : 'yellow');
    }
}
