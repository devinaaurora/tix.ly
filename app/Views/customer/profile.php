<?= $this->extend(in_array(auth_user('role'), ['admin', 'organizer'], true) ? 'layouts/manage' : 'layouts/main') ?>
<?= $this->section('content') ?>
<div class="<?= in_array(auth_user('role'), ['admin', 'organizer'], true) ? '' : 'container' ?>">
  <div class="page-head d-flex align-items-center gap-3">
    <span class="avatar" style="width:64px;height:64px;font-size:1.3rem"><?= esc(initials($user['name'])) ?></span>
    <div><span class="small-caps"><?= role_label($user['role_name']) ?></span><h1><?= esc($user['name']) ?></h1></div>
  </div>
  <div class="row g-4">
    <div class="col-lg-7">
      <div class="card-x mb-4"><div class="card-head"><h5>Data akun</h5></div><div class="card-body">
        <form action="<?= site_url('profile') ?>" method="post"><?= csrf_field() ?>
          <div class="mb-3"><label class="form-label">Nama</label><input class="form-control" name="name" value="<?= esc(old('name', $user['name'])) ?>"></div>
          <div class="row g-3"><div class="col-md-7"><label class="form-label">Email</label><input class="form-control" name="email" type="email" value="<?= esc(old('email', $user['email'])) ?>"></div>
          <div class="col-md-5"><label class="form-label">No. HP</label><input class="form-control" name="phone" value="<?= esc(old('phone', $user['phone'])) ?>"></div></div>
          <button class="btn btn-primary mt-3">Simpan perubahan</button>
        </form>
      </div></div>
      <div class="card-x"><div class="card-head"><h5>Ubah password</h5></div><div class="card-body">
        <form action="<?= site_url('profile/password') ?>" method="post"><?= csrf_field() ?>
          <div class="mb-3"><label class="form-label">Password saat ini</label><input class="form-control" type="password" name="current_password"></div>
          <div class="row g-3"><div class="col-md-6"><label class="form-label">Password baru</label><input class="form-control" type="password" name="password"></div>
          <div class="col-md-6"><label class="form-label">Ulangi</label><input class="form-control" type="password" name="password_confirm"></div></div>
          <button class="btn btn-ghost mt-3">Perbarui password</button>
        </form>
      </div></div>
    </div>
    <div class="col-lg-5">
      <div class="card-x"><div class="card-head"><h5>Aktivitas terakhir</h5><span class="small text-muted">audit log</span></div><div class="card-body">
        <ul class="timeline">
          <?php foreach ($activities as $i => $a): ?><li class="<?= $i % 2 ? 'peach' : '' ?>"><?= esc($a['description']) ?><small><?= tgl($a['created_at'], false, true) ?> · <?= esc($a['ip_address']) ?></small></li><?php endforeach; ?>
        </ul>
      </div></div>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
