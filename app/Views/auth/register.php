<?= $this->extend('layouts/main') ?>
<?php $this->setVar('bare', true) ?>
<?php $this->setVar('noNav', true) ?>
<?= $this->section('content') ?>
<div class="auth-center">
  <?= view('partials/stickers', ['set' => 'auth']) ?>
  <span class="bubble b-lg" style="left:22%;top:52%"></span><span class="bubble b-md d2" style="right:20%;bottom:8%"></span><span class="bubble b-sm d3" style="left:30%;top:10%"></span>
  <div class="auth-form">
    <div class="box"><div class="text-center mb-3"><a class="brand justify-content-center" href="<?= site_url('/') ?>" title="Kembali ke beranda"><span class="brand-badge"><img src="<?= base_url('assets/img/logo-mark.svg') ?>" alt=""></span> <?= esc(app_setting('app_name')) ?></a></div><div class="auth-card">
      <span class="small-caps">Akun customer</span>
      <h1 class="mt-2 mb-1" style="font-size:2.2rem">Buat akun baru</h1>
      <p class="text-muted mb-4">Sudah punya akun? <a href="<?= site_url('login') ?>" class="fw-semibold">Masuk</a></p>
      <form action="<?= site_url('auth/register') ?>" method="post">
        <?= csrf_field() ?>
        <div class="mb-3"><label class="form-label">Nama lengkap</label><div class="input-icon"><i class="bi bi-person"></i><input class="form-control" name="name" value="<?= esc(old('name')) ?>" required></div></div>
        <div class="row g-3 mb-3">
          <div class="col-sm-7"><label class="form-label">Email</label><div class="input-icon"><i class="bi bi-envelope"></i><input class="form-control" type="email" name="email" value="<?= esc(old('email')) ?>" required></div></div>
          <div class="col-sm-5"><label class="form-label">No. HP</label><div class="input-icon"><i class="bi bi-phone"></i><input class="form-control" name="phone" value="<?= esc(old('phone')) ?>" placeholder="08…" required></div></div>
        </div>
        <div class="row g-3 mb-2">
          <div class="col-sm-6"><label class="form-label">Password</label><input class="form-control" type="password" name="password" minlength="8" required><div class="form-text">Minimal 8 karakter.</div></div>
          <div class="col-sm-6"><label class="form-label">Ulangi password</label><input class="form-control" type="password" name="password_confirm" required></div>
        </div>
        <button class="btn btn-primary btn-lg w-100 mt-3">Daftar</button>
      </form>
    </div></div>
  </div>
</div>
<?= $this->endSection() ?>
