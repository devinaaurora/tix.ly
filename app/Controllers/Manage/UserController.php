<?php

namespace App\Controllers\Manage;

use App\Models\RoleModel;
use App\Models\UserModel;

/** FR-005 kelola akun, FR-007 aktif/nonaktif. Khusus Super Admin. */
class UserController extends ManageBaseController
{
    public function index()
    {
        $role = (string) $this->request->getGet('role');
        $m    = (new UserModel())->withRole()->orderBy('users.created_at', 'DESC');
        if ($role !== '') {
            $m->where('roles.role_name', $role);
        }
        $counts = array_column(db_connect()->query('SELECT r.role_name, COUNT(u.id) n FROM roles r LEFT JOIN users u ON u.role_id = r.id AND u.deleted_at IS NULL GROUP BY r.id')->getResultArray(), 'n', 'role_name');

        return $this->render('users/index', ['title' => 'Pengguna', 'users' => $m->findAll(), 'role' => $role, 'counts' => $counts]);
    }

    public function new()
    {
        return $this->render('users/form', ['title' => 'Tambah Pengguna', 'u' => null, 'roles' => (new RoleModel())->findAll()]);
    }

    public function create()
    {
        if (! $this->validate($this->rules())) {
            return $this->failValidation();
        }
        $id = (new UserModel())->insert($this->payload(true));
        log_activity('user.create', 'Menambah pengguna ' . $this->request->getPost('email'));

        return redirect()->to(manage_url('users'))->with('success', 'Pengguna ditambahkan.');
    }

    public function edit(int $id)
    {
        $u = (new UserModel())->withRole()->find($id) ?? $this->notFound();

        return $this->render('users/form', ['title' => 'Ubah Pengguna', 'u' => $u, 'roles' => (new RoleModel())->findAll()]);
    }

    public function update(int $id)
    {
        (new UserModel())->find($id) ?? $this->notFound();
        if (! $this->validate($this->rules($id))) {
            return $this->failValidation();
        }
        (new UserModel())->update($id, $this->payload(false));
        log_activity('user.update', "Mengubah pengguna #{$id}");

        return redirect()->to(manage_url('users'))->with('success', 'Data pengguna diperbarui.');
    }

    public function toggle(int $id)
    {
        $u = (new UserModel())->find($id) ?? $this->notFound();
        if ($id === (int) $this->user['id']) {
            return redirect()->back()->with('error', 'Tidak dapat menonaktifkan akun sendiri.');
        }
        $to = $u['status'] === 'active' ? 'inactive' : 'active';
        (new UserModel())->update($id, ['status' => $to]);
        log_activity('user.toggle', "Status {$u['email']} -> {$to}");

        return redirect()->back()->with('success', "Akun {$u['name']} " . ($to === 'active' ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    public function delete(int $id)
    {
        $u = (new UserModel())->find($id) ?? $this->notFound();
        if ($id === (int) $this->user['id']) {
            return redirect()->back()->with('error', 'Tidak dapat menghapus akun sendiri.');
        }
        (new UserModel())->delete($id); // soft delete: histori transaksi tetap
        log_activity('user.delete', "Menghapus pengguna {$u['email']}");

        return redirect()->back()->with('success', 'Pengguna dihapus.');
    }

    private function rules(?int $id = null): array
    {
        return [
            'name'     => 'required|min_length[3]|max_length[120]',
            'email'    => 'required|valid_email|is_unique[users.email,id,' . ($id ?? 0) . ']',
            'phone'    => 'permit_empty|regex_match[/^[0-9+]{9,16}$/]',
            'role_id'  => 'required|is_not_unique[roles.id]',
            'status'   => 'required|in_list[active,inactive]',
            'password' => $id ? 'permit_empty|min_length[8]' : 'required|min_length[8]',
        ];
    }

    private function payload(bool $creating): array
    {
        $p = $this->request->getPost();
        $d = [
            'name'    => trim($p['name']),
            'email'   => strtolower(trim($p['email'])),
            'phone'   => $p['phone'] ?: null,
            'role_id' => (int) $p['role_id'],
            'status'  => $p['status'],
        ];
        if (! empty($p['password'])) {
            $d['password'] = password_hash($p['password'], PASSWORD_DEFAULT);
        }

        return $d;
    }
}
