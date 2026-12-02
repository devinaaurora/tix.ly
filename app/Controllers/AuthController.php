<?php

namespace App\Controllers;

use App\Models\RoleModel;
use App\Models\UserModel;

/**
 * FR-001 Registrasi, FR-002 Login, FR-003 Logout, FR-004 Lupa & reset password.
 * Password di-hash dengan password_hash (bcrypt/argon) — NFR-002.
 */
class AuthController extends BaseController
{
    public function login()
    {
        return view('auth/login', ['title' => 'Masuk']);
    }

    public function processLogin()
    {
        // Batasi percobaan login: 8 kali per menit per IP
        $throttler = service('throttler');
        if ($throttler->check(md5('login' . $this->request->getIPAddress()), 8, MINUTE) === false) {
            return redirect()->back()->withInput()->with('error', 'Terlalu banyak percobaan. Coba lagi dalam ' . $throttler->getTokenTime() . ' detik.');
        }

        if (! $this->validate(['email' => 'required|valid_email', 'password' => 'required'])) {
            return $this->failValidation();
        }

        $users = new UserModel();
        $user  = $users->findByEmail((string) $this->request->getPost('email'));
        if (! $user || ! password_verify((string) $this->request->getPost('password'), $user['password'])) {
            log_activity('auth.failed', 'Login gagal untuk ' . $this->request->getPost('email'), $user['id'] ?? null);

            return redirect()->back()->withInput()->with('error', 'Email atau password salah.');
        }
        if ($user['status'] !== 'active') {
            return redirect()->back()->withInput()->with('error', 'Akun Anda dinonaktifkan. Hubungi admin.');
        }

        $this->startSession($user);
        $users->update($user['id'], ['last_login_at' => date('Y-m-d H:i:s')]);
        log_activity('auth.login', 'Login berhasil', (int) $user['id']);

        $target = session('redirect_after_login');
        session()->remove('redirect_after_login');

        return redirect()->to($target ?: home_url_for_role($user['role_name']))->with('success', 'Selamat datang, ' . $user['name'] . '!');
    }

    public function register()
    {
        return view('auth/register', ['title' => 'Daftar Akun']);
    }

    public function processRegister()
    {
        $rules = [
            'name'             => 'required|min_length[3]|max_length[120]',
            'email'            => 'required|valid_email|is_unique[users.email]',
            'phone'            => 'required|regex_match[/^[0-9+]{9,16}$/]',
            'password'         => 'required|min_length[8]|max_length[72]',
            'password_confirm' => 'required|matches[password]',
        ];
        $messages = [
            'email'            => ['is_unique' => 'Email sudah terdaftar.'],
            'phone'            => ['regex_match' => 'Nomor HP hanya angka (9 sampai 16 digit).'],
            'password_confirm' => ['matches' => 'Konfirmasi password tidak sama.'],
        ];
        if (! $this->validate($rules, $messages)) {
            return $this->failValidation();
        }

        $role  = (new RoleModel())->where('role_name', 'customer')->first();
        $users = new UserModel();
        $id    = $users->insert([
            'role_id'  => $role['id'],
            'name'     => trim((string) $this->request->getPost('name')),
            'email'    => strtolower(trim((string) $this->request->getPost('email'))),
            'phone'    => $this->request->getPost('phone'),
            'password' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'status'   => 'active',
        ]);
        $user = $users->withRole()->find($id);
        $this->startSession($user);
        log_activity('auth.register', 'Registrasi akun customer', (int) $id);

        $target = session('redirect_after_login');
        session()->remove('redirect_after_login');

        return redirect()->to($target ?: site_url('customer/dashboard'))->with('success', 'Akun berhasil dibuat. Selamat datang di tix.ly!');
    }

    public function logout()
    {
        log_activity('auth.logout', 'Logout');
        session()->destroy();

        return redirect()->to(site_url('login'))->with('success', 'Anda sudah keluar.');
    }

    public function forgot()
    {
        return view('auth/forgot', ['title' => 'Lupa Password']);
    }

    public function processForgot()
    {
        if (! $this->validate(['email' => 'required|valid_email'])) {
            return $this->failValidation();
        }
        $users = new UserModel();
        $user  = $users->findByEmail((string) $this->request->getPost('email'));
        $flash = ['success' => 'Jika email terdaftar, tautan reset password sudah dikirim.'];

        if ($user) {
            $token = bin2hex(random_bytes(24));
            $users->update($user['id'], ['reset_token' => hash('sha256', $token), 'reset_expires' => date('Y-m-d H:i:s', strtotime('+30 minutes'))]);
            $link = site_url('reset-password/' . $token);
            if (! is_dir(WRITEPATH . 'outbox')) {
                mkdir(WRITEPATH . 'outbox', 0775, true);
            }
            file_put_contents(WRITEPATH . 'outbox/reset-' . $user['id'] . '.html', "To: {$user['email']}<br>Reset password: <a href=\"{$link}\">{$link}</a>");
            log_activity('auth.forgot', 'Permintaan reset password', (int) $user['id']);
            // Mode pengembangan: tampilkan tautan agar alur dapat diuji tanpa SMTP
            if (ENVIRONMENT !== 'production') {
                $flash['dev_link'] = $link;
            }
        }

        return redirect()->back()->with('success', $flash['success'])->with('dev_link', $flash['dev_link'] ?? null);
    }

    public function reset(string $token)
    {
        $user = $this->userByToken($token);
        if (! $user) {
            return redirect()->to(site_url('forgot-password'))->with('error', 'Tautan reset tidak valid atau sudah kedaluwarsa.');
        }

        return view('auth/reset', ['title' => 'Atur Ulang Password', 'token' => $token]);
    }

    public function processReset()
    {
        $token = (string) $this->request->getPost('token');
        $user  = $this->userByToken($token);
        if (! $user) {
            return redirect()->to(site_url('forgot-password'))->with('error', 'Tautan reset tidak valid atau sudah kedaluwarsa.');
        }
        if (! $this->validate(['password' => 'required|min_length[8]|max_length[72]', 'password_confirm' => 'required|matches[password]'])) {
            return $this->failValidation();
        }
        (new UserModel())->update($user['id'], [
            'password'      => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'reset_token'   => null,
            'reset_expires' => null,
        ]);
        log_activity('auth.reset', 'Password berhasil direset', (int) $user['id']);

        return redirect()->to(site_url('login'))->with('success', 'Password berhasil diperbarui. Silakan masuk.');
    }

    private function userByToken(string $token): ?array
    {
        if (! ctype_xdigit($token)) {
            return null;
        }
        $user = (new UserModel())->where('reset_token', hash('sha256', $token))->first();
        if (! $user || strtotime((string) $user['reset_expires']) < time()) {
            return null;
        }

        return $user;
    }

    private function startSession(array $user): void
    {
        session()->regenerate(true);
        session()->set('auth_user', [
            'id'    => (int) $user['id'],
            'name'  => $user['name'],
            'email' => $user['email'],
            'phone' => $user['phone'],
            'role'  => $user['role_name'],
        ]);
    }
}
