<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * FR-006 RBAC. Pemakaian: ['filter' => 'role:admin,organizer']
 */
class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $user = session('auth_user');
        if (! $user) {
            return redirect()->to(site_url('login'))->with('info', 'Silakan masuk terlebih dahulu.');
        }
        if ($arguments && ! in_array($user['role'], (array) $arguments, true)) {
            log_activity('access.denied', 'Akses ditolak ke ' . $request->getUri()->getPath(), (int) $user['id']);

            return service('response')->setStatusCode(403)->setBody(view('errors/forbidden'));
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
