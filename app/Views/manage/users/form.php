<?= $this->extend('layouts/manage') ?>
<?= $this->section('content') ?>
<?php $v = static fn ($k, $d = '') => old($k, $u[$k] ?? $d); ?>
<?= view('manage/_head', ['crumb' => '<a href="' . manage_url('users') . '">Pengguna</a> / ' . ($u ? 'Ubah' : 'Baru'), 'heading' => $u ? 'Ubah pengguna' : 'Tambah pengguna']) ?>
<div class="row"><div class="col-lg-7">
<form class="card-x" method="post" action="<?= $u ? manage_url('users/' . $u['id']) : manage_url('users') ?>"><?= csrf_field() ?>
  <?php if ($u): ?><input type="hidden" name="_method" value="PUT"><?php endif; ?>
  <div class="card-body">
    <div class="mb-3"><label class="form-label">Nama</label><input class="form-control" name="name" value="<?= esc($v('name')) ?>" required></div>
    <div class="row g-3 mb-3"><div class="col-md-7"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?= esc($v('email')) ?>" required></div><div class="col-md-5"><label class="form-label">Telepon</label><input class="form-control" name="phone" value="<?= esc($v('phone')) ?>"></div></div>
    <div class="row g-3 mb-3">
      <div class="col-md-6"><label class="form-label">Role</label><select class="form-select" name="role_id"><?php foreach ($roles as $r): ?><option value="<?= $r['id'] ?>" <?= (string) $v('role_id', 4) === (string) $r['id'] ? 'selected' : '' ?>><?= role_label($r['role_name']) ?> (<?= esc($r['description']) ?>)</option><?php endforeach; ?></select></div>
      <div class="col-md-6"><label class="form-label">Status</label><select class="form-select" name="status"><option value="active">Aktif</option><option value="inactive" <?= $v('status') === 'inactive' ? 'selected' : '' ?>>Nonaktif</option></select></div>
    </div>
    <label class="form-label">Password <?= $u ? '<span class="text-muted fw-normal">(kosongkan jika tidak diubah)</span>' : '' ?></label><input class="form-control" type="password" name="password" <?= $u ? '' : 'required' ?>>
  </div>
  <div class="card-body pt-0 d-flex gap-2"><button class="btn btn-primary">Simpan</button><a class="btn btn-ghost" href="<?= manage_url('users') ?>">Batal</a></div>
</form></div>
<div class="col-lg-5"><div class="panel-cream p-4 small"><h6>Hak akses</h6>
  <div class="kv"><span>Super Admin</span><span>akses penuh</span></div><div class="kv"><span>Event Organizer</span><span>acara miliknya</span></div><div class="kv"><span>Ticket Officer</span><span>scan QR acara yang ditugaskan</span></div><div class="kv"><span>Customer</span><span>pesan & bayar tiket</span></div></div></div>
</div>
<?= $this->endSection() ?>
