<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="container"><div class="empty py-5">
  <img src="<?= base_url('assets/img/locked.svg') ?>" style="width:220px" alt="">
  <h1 class="mt-2">Akses ditolak</h1>
  <p>Halaman ini tidak tersedia untuk peran <b><?= role_label(auth_user('role')) ?></b>.</p>
  <a href="<?= home_url_for_role(auth_user('role')) ?>" class="btn btn-primary">Kembali ke halaman saya</a>
</div></div>
<?= $this->endSection() ?>
