<?php

namespace App\Filters;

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

        $userRole = $session->get('role');
        if ($userRole === 'admin') {
            return; // Administrator has full access
        }

        $allowedRoles = is_array($arguments) ? $arguments : [];
        if ($allowedRoles !== [] && ! in_array($userRole, $allowedRoles, true)) {
            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(403)
                    ->setJSON(['status' => 'error', 'message' => 'Akses ditolak: peran Anda tidak diizinkan.']);
            }
            return redirect()->to('/dashboard')->with('error', 'Akses ditolak: peran Anda tidak memiliki izin untuk membuka menu tersebut.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
