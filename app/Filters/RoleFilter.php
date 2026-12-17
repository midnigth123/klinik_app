<?php

namespace App\Filters;

use App\Libraries\RbacRegistry;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        if (! $session->get('is_logged_in')) {
            return redirect()->to('/login');
        }

        $userRole = (string) $session->get('role');
        if ($userRole === 'admin') {
            return; // Administrator always has full access
        }

        $args = is_array($arguments) ? $arguments : [];
        if ($args === []) {
            return;
        }

        $permKeys     = [];
        $allowedRoles = [];
        foreach ($args as $arg) {
            $arg = trim((string) $arg);
            if ($arg === '') {
                continue;
            }
            if (str_starts_with($arg, 'perm.')) {
                $permKeys[] = substr($arg, 5);
            } else {
                $allowedRoles[] = $arg;
            }
        }

        $isAuthorized = false;
        if ($allowedRoles !== [] && in_array($userRole, $allowedRoles, true)) {
            $isAuthorized = true;
        }
        if (! $isAuthorized && $permKeys !== [] && RbacRegistry::hasAnyPermission($userRole, $permKeys)) {
            $isAuthorized = true;
        }

        if (! $isAuthorized) {
            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(403)
                    ->setJSON(['status' => 'error', 'message' => 'Akses ditolak: peran Anda tidak diizinkan untuk menu/aksi ini.']);
            }
            return redirect()->to('/dashboard')->with('error', 'Akses ditolak: peran Anda tidak memiliki hak akses untuk membuka menu tersebut.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
