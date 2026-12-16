<?php

namespace App\Controllers;

use App\Libraries\AuditLogLibrary;
use CodeIgniter\Controller;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Session\Session;
use Config\Database;
use Psr\Log\LoggerInterface;

abstract class BaseController extends Controller
{
    /**
     * @var CLIRequest|IncomingRequest
     */
    protected $request;

    /**
     * @var list<string>
     */
    protected $helpers = ['url', 'form', 'klinik'];

    protected BaseConnection $db;
    protected Session $session;
    protected AuditLogLibrary $audit;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->db      = Database::connect();
        $this->session = session();
        $this->audit   = new AuditLogLibrary();
    }

    protected function branchId(): int
    {
        return active_branch_id();
    }

    protected function setting(): array
    {
        return clinic_setting($this->branchId());
    }

    protected function currentUser(): array
    {
        return [
            'id'        => (int) $this->session->get('user_id'),
            'username'  => (string) $this->session->get('username'),
            'full_name' => (string) $this->session->get('full_name'),
            'role'      => (string) $this->session->get('role'),
            'branch_id' => $this->branchId(),
        ];
    }

    protected function sharedViewData(array $extra = []): array
    {
        $branchId = $this->branchId();
        $branches = $this->db->table('branches')->where('is_active', 1)->orderBy('is_main', 'DESC')->orderBy('name', 'ASC')->get()->getResultArray();
        $activeBranch = null;
        foreach ($branches as $b) {
            if ((int) $b['id'] === $branchId) {
                $activeBranch = $b;
                break;
            }
        }
        if (! $activeBranch && $branches !== []) {
            $activeBranch = $branches[0];
        }

        return array_merge([
            'currentUser'  => $this->currentUser(),
            'clinicSetting'=> $this->setting(),
            'branches'     => $branches,
            'activeBranch' => $activeBranch,
        ], $extra);
    }

    protected function jsonSuccess(string $message, array $data = [], int $statusCode = 200): ResponseInterface
    {
        return $this->response
            ->setStatusCode($statusCode)
            ->setJSON([
                'status'     => 'success',
                'message'    => $message,
                'data'       => $data,
                'csrf_token' => csrf_hash(),
            ]);
    }

    protected function jsonError(string $message, int $statusCode = 422, array $errors = []): ResponseInterface
    {
        return $this->response
            ->setStatusCode($statusCode)
            ->setJSON([
                'status'     => 'error',
                'message'    => $message,
                'errors'     => $errors,
                'csrf_token' => csrf_hash(),
            ]);
    }
}
