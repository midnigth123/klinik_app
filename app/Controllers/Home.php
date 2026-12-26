<?php

namespace App\Controllers;

use App\Libraries\TenantService;

class Home extends BaseController
{
    public function index(): string
    {
        $plans = [];
        try {
            TenantService::ensureTenantsTable();
            $central = TenantService::connectCentral();
            if ($central->tableExists('saas_plans')) {
                $plans = $central->table('saas_plans')
                    ->where('is_active', 1)
                    ->orderBy('duration_days', 'ASC')
                    ->orderBy('price', 'ASC')
                    ->get()
                    ->getResultArray();
            }
        } catch (\Throwable $e) {
            $plans = [];
        }

        return view('landing/index', [
            'plans'        => $plans,
            'contactPhone' => '082283148034',
            'contactWa'    => '6282283148034',
            'isLoggedIn'   => (bool) session()->get('is_logged_in'),
        ]);
    }
}
