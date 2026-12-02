<?= $this->extend('layouts/manage') ?>
<?= $this->section('content') ?>
<?= view('manage/_head', ['heading' => 'Pengguna', 'sub' => 'Kelola akun & hak akses (RBAC).', 'actions' => '<a class="btn btn-primary" href="' . manage_url('users/new') . '"><i class="bi bi-person-plus"></i> Tambah pengguna</a>']) ?>
<div class="d-flex flex-wrap gap-2 mb-3">
  <a class="chip <?= $role === '' ? 'active' : '' ?>" href="<?= manage_url('users') ?>">Semua <span class="count"><?= array_sum($counts) ?></span></a>
  <?php foreach (['admin', 'organizer', 'officer', 'customer'] as $r): ?><a class="chip <?= $role === $r ? 'active' : '' ?>" href="<?= manage_url('users?role=' . $r) ?>"><?= role_label($r) ?> <span class="count"><?= $counts[$r] ?? 0 ?></span></a><?php endforeach; ?>
</div>
<div class="card-x"><div class="table-responsive"><table class="table table-x js-table" data-page-length="15">
  <thead><tr><th>Nama</th><th>Role</th><th>Telepon</th><th>Login terakhir</th><th>Status</th><th></th></tr></thead>
  <tbody><?php foreach ($users as $u): ?>
    <tr><td><div class="d-flex align-items-center gap-2"><span class="avatar" style="width:34px;height:34px;font-size:.72rem"><?= initials($u['name']) ?></span><div><b><?= esc($u['name']) ?></b><div class="small text-muted"><?= esc($u['email']) ?></div></div></div></td>
      <td><span class="chip"><?= role_label($u['role_name']) ?></span></td><td class="small"><?= esc($u['phone'] ?? '-') ?></td>
      <td class="small" data-order="<?= $u['last_login_at'] ?>"><?= $u['last_login_at'] ? tgl($u['last_login_at'], false, true) : '-' ?></td><td><?= status_badge($u['status']) ?></td>
      <td class="text-end text-nowrap">
        <a class="btn btn-soft btn-sm" href="<?= manage_url('users/' . $u['id'] . '/edit') ?>"><i class="bi bi-pencil"></i></a>
        <form class="d-inline" method="post" action="<?= manage_url('users/' . $u['id'] . '/toggle') ?>"><?= csrf_field() ?><button class="btn btn-ghost btn-sm"><?= $u['status'] === 'active' ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
        <form class="d-inline" method="post" action="<?= manage_url('users/' . $u['id']) ?>" data-confirm="Hapus pengguna <?= esc($u['name'], 'attr') ?>?"><?= csrf_field() ?><input type="hidden" name="_method" value="DELETE"><button class="btn btn-ghost btn-sm"><i class="bi bi-trash"></i></button></form>
      </td></tr>
  <?php endforeach; ?></tbody>
</table></div></div>
<?= $this->endSection() ?>
