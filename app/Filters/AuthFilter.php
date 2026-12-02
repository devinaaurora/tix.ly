<?php

namespace App\Filters;

use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/** Wajib login. Akun yang dinonaktifkan admin otomatis dikeluarkan (FR-007). */
class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $user = session('auth_user');
        if (! $user) {
            session()->set('redirect_after_login', current_url(true)->__toString());

            return redirect()->to(site_url('login'))->with('info', 'Silakan masuk terlebih dahulu.');
        }
        $fresh = (new UserModel())->find($user['id']);
        if (! $fresh || $fresh['status'] !== 'active') {
            session()->remove('auth_user');

            return redirect()->to(site_url('login'))->with('error', 'Akun Anda tidak aktif. Hubungi admin.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
