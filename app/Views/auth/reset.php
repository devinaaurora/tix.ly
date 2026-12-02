<?= $this->extend('layouts/main') ?>
<?php $this->setVar('bare', true) ?>
<?php $this->setVar('noNav', true) ?>
<?= $this->section('content') ?>
<div class="auth-center">
  <?= view('partials/stickers', ['set' => 'auth']) ?>
  <span class="bubble b-lg" style="left:22%;top:52%"></span><span class="bubble b-md d2" style="right:20%;bottom:8%"></span><span class="bubble b-sm d3" style="left:30%;top:10%"></span>
  <div class="auth-form"><div class="box"><div class="text-center mb-3"><a class="brand justify-content-center" href="<?= site_url('/') ?>" title="Kembali ke beranda"><span class="brand-badge"><img src="<?= base_url('assets/img/logo-mark.svg') ?>" alt=""></span> <?= esc(app_setting('app_name')) ?></a></div><div class="auth-card">
    <h1 class="mb-1" style="font-size:2.2rem">Atur password baru</h1>
    <p class="text-muted mb-4">Gunakan minimal 8 karakter.</p>
    <form action="<?= site_url('auth/reset') ?>" method="post"><?= csrf_field() ?>
      <input type="hidden" name="token" value="<?= esc($token) ?>">
      <div class="mb-3"><label class="form-label">Password baru</label><input class="form-control" type="password" name="password" minlength="8" required></div>
      <div class="mb-3"><label class="form-label">Ulangi password</label><input class="form-control" type="password" name="password_confirm" required></div>
      <button class="btn btn-primary w-100">Simpan password</button>
    </form>
  </div></div></div>
</div>
<?= $this->endSection() ?>
