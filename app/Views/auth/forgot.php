<?= $this->extend('layouts/main') ?>
<?php $this->setVar('bare', true) ?>
<?php $this->setVar('noNav', true) ?>
<?= $this->section('content') ?>
<div class="auth-center">
  <?= view('partials/stickers', ['set' => 'auth']) ?>
  <span class="bubble b-lg" style="left:22%;top:52%"></span><span class="bubble b-md d2" style="right:20%;bottom:8%"></span><span class="bubble b-sm d3" style="left:30%;top:10%"></span>
  <div class="auth-form"><div class="box"><div class="text-center mb-3"><a class="brand justify-content-center" href="<?= site_url('/') ?>" title="Kembali ke beranda"><span class="brand-badge"><img src="<?= base_url('assets/img/logo-mark.svg') ?>" alt=""></span> <?= esc(app_setting('app_name')) ?></a></div><div class="auth-card">
    <span class="small-caps">Pemulihan akun</span>
    <h1 class="mt-2 mb-1" style="font-size:2.2rem">Lupa password?</h1>
    <p class="text-muted mb-4">Masukkan email akunmu. Kami kirim tautan untuk mengatur ulang password (berlaku 30 menit).</p>
    <?php if (session('dev_link')): ?>
      <div class="flash flash-info mb-3"><i class="bi bi-envelope-paper"></i><div>Aplikasi sedang berjalan dalam mode pengembangan, jadi email disimpan di <code>writable/outbox</code>.<br><a href="<?= esc(session('dev_link')) ?>" class="fw-semibold">Buka tautan reset →</a></div></div>
    <?php endif; ?>
    <form action="<?= site_url('auth/forgot') ?>" method="post"><?= csrf_field() ?>
      <label class="form-label">Email</label>
      <div class="input-icon mb-3"><i class="bi bi-envelope"></i><input class="form-control" type="email" name="email" required></div>
      <button class="btn btn-primary w-100">Kirim tautan reset</button>
    </form>
    <p class="mt-4 small"><a href="<?= site_url('login') ?>"><i class="bi bi-arrow-left"></i> Kembali ke halaman masuk</a></p>
  </div></div></div>
</div>
<?= $this->endSection() ?>
