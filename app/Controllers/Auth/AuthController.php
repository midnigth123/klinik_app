<?php

namespace App\Controllers\Auth;

use App\Controllers\BaseController;

use App\Libraries\TenantService;

class AuthController extends BaseController
{
    public function login()
    {
        if ($this->session->get('is_logged_in')) {
            $maint = TenantService::getMaintenanceState();
            $isCentralAdmin = ((string) $this->session->get('tenant_db') === '' && (string) $this->session->get('role') === 'admin');
            $isDev = strtolower((string) $this->session->get('username')) === 'dev';
            if ($maint['enabled'] && ! $isDev && ! $isCentralAdmin) {
                $this->session->destroy();
            } else {
                return redirect()->to('/dashboard');
            }
        }

        $setting = clinic_setting();
        return view('auth/login', ['clinicSetting' => $setting]);
    }

    public function attemptLogin()
    {
        $tenantCode = strtolower(trim((string) $this->request->getPost('tenant_code')));
        $identity   = trim((string) $this->request->getPost('identity'));
        $password   = (string) $this->request->getPost('password');

        if ($identity === '' || $password === '') {
            return redirect()->back()->withInput()->with('error', 'Username/Email dan Password wajib diisi.');
        }

        $maint = TenantService::getMaintenanceState();
        if ($maint['enabled'] && strtolower($identity) !== 'dev' && $tenantCode !== '') {
            return redirect()->back()->withInput()->with('error', $maint['message']);
        }

        $tenantDb   = '';
        $tenantName = '';
        $tenantExp  = '';
        $tenantPlan = '';
        if ($tenantCode !== '') {
            TenantService::ensureTenantsTable();
            $central = TenantService::connectCentral();
            $tenant  = $central->table('tenants')->where('code', $tenantCode)->get()->getRowArray();
            if (! $tenant) {
                return redirect()->back()->withInput()->with('error', 'Kode Klinik / Tenant "' . $tenantCode . '" tidak ditemukan.');
            }
            if ((int) ($tenant['is_active'] ?? 1) === 0) {
                return redirect()->back()->withInput()->with('error', 'Klinik "' . $tenant['name'] . '" telah dinonaktifkan (arsip).');
            }
            if ($tenant['status'] !== 'active' && strtolower($identity) !== 'dev') {
                return redirect()->back()->withInput()->with('error', 'Akun klinik "' . $tenant['name'] . '" sedang dinonaktifkan.');
            }
            $expDate = (string) ($tenant['expired_at'] ?? '');
            if ($expDate !== '' && $expDate < date('Y-m-d') && strtolower($identity) !== 'dev') {
                return redirect()->back()->withInput()->with('error', 'Masa langganan klinik "' . $tenant['name'] . '" telah berakhir pada ' . format_tgl_indo($expDate) . '. Hubungi penyedia layanan untuk perpanjangan.');
            }
            $tenantDb   = $tenant['db_name'];
            $tenantName = $tenant['name'];
            $tenantExp  = $expDate;
            $tenantPlan = (string) ($tenant['plan_name'] ?? 'Pro');
            TenantService::switchToDatabase($tenantDb);
            $this->db = \Config\Database::connect();
        } else {
            $this->session->remove(['tenant_code', 'tenant_name', 'tenant_db', 'tenant_expired_at', 'tenant_plan']);
        }

        $throttler = \Config\Services::throttler();
        $throttleKey = 'login_' . md5((string) $this->request->getIPAddress() . '|' . strtolower($identity));
        if (! $throttler->check($throttleKey, 6, MINUTE)) {
            return redirect()->back()->withInput()->with('error', 'Terlalu banyak percobaan login. Silakan tunggu 1 menit sebelum mencoba kembali.');
        }

        $user = $this->db->table('users')
            ->groupStart()
                ->where('username', $identity)
                ->orWhere('email', $identity)
            ->groupEnd()
            ->get()
            ->getRowArray();

        if (! $user || ! password_verify($password, $user['password_hash'])) {
            return redirect()->back()->withInput()->with('error', 'Username/Email atau Password tidak sesuai.');
        }

        if ((int) $user['is_active'] !== 1) {
            return redirect()->back()->withInput()->with('error', 'Akun Anda berstatus non-aktif. Hubungi Administrator.');
        }

        $branchId = (int) ($user['branch_id'] ?? 0);
        if ($branchId <= 0) {
            $mainBranch = $this->db->table('branches')->orderBy('is_main', 'DESC')->orderBy('id', 'ASC')->get()->getRowArray();
            $branchId = $mainBranch ? (int) $mainBranch['id'] : 1;
        }

        $this->session->regenerate(true);
        $isDefaultPass = password_verify('Klinik2026!', $user['password_hash'])
            || password_verify('admin123', $user['password_hash']);

        $this->session->set([
            'is_logged_in'         => true,
            'user_id'              => (int) $user['id'],
            'username'             => $user['username'],
            'full_name'            => $user['full_name'],
            'role'                 => $user['role'],
            'branch_id'            => $branchId,
            'active_branch_id'     => $branchId,
            'tenant_code'          => $tenantCode,
            'tenant_name'          => $tenantName,
            'tenant_db'            => $tenantDb,
            'tenant_expired_at'    => $tenantExp,
            'tenant_plan'          => $tenantPlan,
            'must_change_password' => $isDefaultPass,
        ]);

        $this->db->table('users')->where('id', $user['id'])->update([
            'last_login_at' => date('Y-m-d H:i:s'),
        ]);

        $this->audit->log(
            'LOGIN',
            'users',
            $user['id'],
            'User berhasil login ke sistem: ' . $user['username'] . ' (' . $user['role'] . ')',
            null,
            ['username' => $user['username'], 'role' => $user['role']],
            $branchId
        );

        return redirect()->to('/dashboard')->with('success', 'Selamat datang, ' . $user['full_name'] . '!');
    }

    public function logout()
    {
        if ($this->session->get('is_logged_in')) {
            $this->audit->log(
                'LOGOUT',
                'users',
                $this->session->get('user_id'),
                'User logout dari sistem: ' . $this->session->get('username')
            );
        }

        $this->session->destroy();
        return redirect()->to('/login')->with('success', 'Anda telah keluar dari sistem.');
    }

    public function switchBranch()
    {
        if ($this->session->get('role') !== 'admin') {
            return redirect()->back()->with('error', 'Hanya Administrator yang dapat berpindah cabang aktif.');
        }

        $newBranchId = (int) $this->request->getPost('branch_id');
        $branch = $this->db->table('branches')->where('id', $newBranchId)->where('is_active', 1)->get()->getRowArray();
        if (! $branch) {
            return redirect()->back()->with('error', 'Cabang tidak ditemukan atau non-aktif.');
        }

        $oldBranchId = $this->branchId();
        $this->session->set('active_branch_id', $newBranchId);

        $this->audit->log(
            'SWITCH_BRANCH',
            'branches',
            $newBranchId,
            'Berpindah cabang aktif ke ' . $branch['code'] . ' - ' . $branch['name'],
            ['branch_id' => $oldBranchId],
            ['branch_id' => $newBranchId],
            $newBranchId
        );

        return redirect()->back()->with('success', 'Cabang aktif diganti ke ' . $branch['code'] . ' (' . $branch['name'] . ').');
    }

    public function profile()
    {
        $userId = (int) $this->session->get('user_id');
        $user = $this->db->table('users u')
            ->select('u.*, b.code as branch_code, b.name as branch_name')
            ->join('branches b', 'b.id = u.branch_id', 'left')
            ->where('u.id', $userId)
            ->get()
            ->getRowArray();

        return view('auth/profile', $this->sharedViewData([
            'pageTitle'    => 'Profil Saya & Keamanan Akun',
            'pageSubtitle' => 'Informasi akun pengguna dan pembaruan password mandiri',
            'userProfile'  => $user,
        ]));
    }

    public function updatePassword()
    {
        $userId      = (int) $this->session->get('user_id');
        $currentPass = (string) $this->request->getPost('current_password');
        $newPass     = (string) $this->request->getPost('new_password');
        $confirmPass = (string) $this->request->getPost('confirm_password');

        if ($currentPass === '' || $newPass === '' || strlen($newPass) < 8 || ! preg_match('/[A-Za-z]/', $newPass) || ! preg_match('/\d/', $newPass)) {
            return redirect()->back()->with('error', 'Password baru minimal 8 karakter serta wajib mengandung huruf dan angka.');
        }
        if ($newPass !== $confirmPass) {
            return redirect()->back()->with('error', 'Konfirmasi password baru tidak cocok.');
        }

        $user = $this->db->table('users')->where('id', $userId)->get()->getRowArray();
        if (! $user || ! password_verify($currentPass, $user['password_hash'])) {
            return redirect()->back()->with('error', 'Password lama Anda tidak sesuai.');
        }

        $this->db->table('users')->where('id', $userId)->update([
            'password_hash' => password_hash($newPass, PASSWORD_BCRYPT),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        $this->session->set('must_change_password', false);
        $this->audit->log('CHANGE_PASSWORD', 'users', $userId, 'User memperbarui password secara mandiri: ' . $user['username']);

        return redirect()->to('/profil')->with('success', 'Password Anda berhasil diperbarui.');
    }
}
