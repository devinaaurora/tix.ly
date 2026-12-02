<?= $this->extend('layouts/main') ?>
<?php $this->setVar('bare', true) ?>
<?php $this->setVar('noNav', true) ?>
<?= $this->section('content') ?>
<div class="auth-center">
  <?= view('partials/stickers', ['set' => 'auth']) ?>
  <span class="bubble b-lg" style="left:22%;top:52%"></span><span class="bubble b-md d2" style="right:20%;bottom:8%"></span><span class="bubble b-sm d3" style="left:30%;top:10%"></span>
  <div class="auth-form">
    <div class="box"><div class="text-center mb-3"><a class="brand justify-content-center" href="<?= site_url('/') ?>" title="Kembali ke beranda"><span class="brand-badge"><img src="<?= base_url('assets/img/logo-mark.svg') ?>" alt=""></span> <?= esc(app_setting('app_name')) ?></a></div><div class="auth-card">
      <span class="small-caps">Selamat datang kembali</span>
      <h1 class="mt-2 mb-1" style="font-size:2.2rem">Masuk ke akunmu</h1>
      <p class="text-muted mb-4">Belum punya akun? <a href="<?= site_url('register') ?>" class="fw-semibold">Daftar gratis</a></p>
      <form action="<?= site_url('auth/login') ?>" method="post" id="loginForm">
        <?= csrf_field() ?>
        <div class="mb-3"><label class="form-label" for="email">Email</label>
          <div class="input-icon"><i class="bi bi-envelope"></i><input class="form-control" type="email" id="email" name="email" value="<?= esc(old('email')) ?>" placeholder="nama@email.com" required autofocus></div></div>
        <div class="mb-2"><label class="form-label d-flex justify-content-between" for="password">Password <a href="<?= site_url('forgot-password') ?>" class="fw-semibold small">Lupa password?</a></label>
          <div class="input-icon"><i class="bi bi-lock"></i><input class="form-control" type="password" id="password" name="password" placeholder="••••••••" required></div></div>
        <button class="btn btn-primary btn-lg w-100 mt-3">Masuk</button>
      </form>
      <?php if (ENVIRONMENT !== 'production'): ?>
      <hr class="perf">
      <div class="demo-acc">
        <div class="small-caps mb-2">Akun demo · password: password123</div>
        <div class="row g-2">
          <?php foreach ([['admin@tixly.test', 'Super Admin'], ['organizer@tixly.test', 'Event Organizer'], ['officer@tixly.test', 'Ticket Officer'], ['customer@tixly.test', 'Customer']] as [$em, $r]): ?>
            <div class="col-6"><button type="button" onclick="document.getElementById('email').value='<?= $em ?>';document.getElementById('password').value='password123';"><b><?= $r ?></b><span class="text-muted"><?= $em ?></span></button></div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    </div></div>
  </div>
</div>
<?= $this->endSection() ?>
