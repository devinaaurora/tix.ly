<?php

namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Models\ActivityLogModel;
use App\Models\UserModel;

/** Halaman profil: data akun, ubah password, riwayat aktivitas (PRD 9.2). Dipakai semua role. */
class ProfileController extends BaseController
{
    public function index()
    {
        return view('customer/profile', [
            'title'      => 'Profil',
            'user'       => (new UserModel())->withRole()->find(auth_user('id')),
            'activities' => (new ActivityLogModel())->where('user_id', auth_user('id'))->orderBy('id', 'DESC')->findAll(12),
        ]);
    }

    public function update()
    {
        $id = (int) auth_user('id');
        if (! $this->validate([
            'name'  => 'required|min_length[3]|max_length[120]',
            'email' => "required|valid_email|is_unique[users.email,id,{$id}]",
            'phone' => 'required|regex_match[/^[0-9+]{9,16}$/]',
        ], ['email' => ['is_unique' => 'Email sudah dipakai akun lain.'], 'phone' => ['regex_match' => 'Nomor HP hanya angka (9 sampai 16 digit).']])) {
            return $this->failValidation();
        }
        $data = [
            'name'  => trim((string) $this->request->getPost('name')),
            'email' => strtolower(trim((string) $this->request->getPost('email'))),
            'phone' => $this->request->getPost('phone'),
        ];
        (new UserModel())->update($id, $data);
        session()->set('auth_user', array_merge(session('auth_user'), $data));
        log_activity('profile.update', 'Memperbarui data profil');

        return redirect()->back()->with('success', 'Profil diperbarui.');
    }

    public function password()
    {
        $user = (new UserModel())->find(auth_user('id'));
        if (! $this->validate([
            'current_password' => 'required',
            'password'         => 'required|min_length[8]|max_length[72]',
            'password_confirm' => 'required|matches[password]',
        ])) {
            return $this->failValidation();
        }
        if (! password_verify((string) $this->request->getPost('current_password'), $user['password'])) {
            return redirect()->back()->with('error', 'Password saat ini salah.');
        }
        (new UserModel())->update($user['id'], ['password' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT)]);
        log_activity('profile.password', 'Mengubah password');

        return redirect()->back()->with('success', 'Password berhasil diubah.');
    }
}
